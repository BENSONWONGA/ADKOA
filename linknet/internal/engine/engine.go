package engine

import (
	"bytes"
	"context"
	"errors"
	"fmt"
	"log/slog"
	"net"
	"net/netip"
	"os"
	"sync"
	"sync/atomic"
	"time"

	"linknet/internal/proto"
	"linknet/internal/tun"
)

const (
	// DefaultMTU 是虚拟网卡默认 MTU（扣除加密开销后适配 1500 字节物理链路）。
	DefaultMTU = 1420
	// DefaultKeepalive 是无流量时保活报文间隔。
	DefaultKeepalive = 25 * time.Second
	// DefaultRekeyAfter 是会话换钥周期。
	DefaultRekeyAfter = 120 * time.Second

	sessionMaxAge        = 180 * time.Second
	handshakeRetry       = 2 * time.Second
	previousSessionGrace = 30 * time.Second
	// adoptGrace 内建立的新会话走确定性排序；超过该时长仍收到对端的合法握手，
	// 说明对端已重启或在主动换钥，直接采用对端会话，避免时钟偏差导致无法收敛。
	adoptGrace        = 5 * time.Second
	maxPendingRetries = 5
	maxSendPackets    = 1 << 40
)

// Options 是引擎的启动参数。
type Options struct {
	NodeName         string
	InterfaceName    string
	InterfaceAddress string
	PrivateKey       [proto.KeySize]byte
	ListenAddr       *net.UDPAddr
	MTU              int
	Logger           *slog.Logger
}

// PeerConfig 描述一个对端节点。
type PeerConfig struct {
	Name         string
	PublicKey    [proto.KeySize]byte
	PresharedKey [proto.KeySize]byte
	Endpoint     *net.UDPAddr
	AllowedIPs   []netip.Prefix
	Keepalive    time.Duration
}

type peer struct {
	name      string
	pub       [proto.KeySize]byte
	psk       [proto.KeySize]byte
	endpoint  *net.UDPAddr
	allowed   []netip.Prefix
	keepalive time.Duration

	mu         sync.Mutex
	current    *proto.Session
	previous   *proto.Session
	prevExpire time.Time
	pending    *proto.InitHandshake
	pendingAt  time.Time
	attempts   int
	lastInitTS int64

	lastSent      atomic.Int64
	lastHandshake atomic.Int64

	rxBytes   atomic.Uint64
	txBytes   atomic.Uint64
	rxPackets atomic.Uint64
	txPackets atomic.Uint64
	rxErrors  atomic.Uint64
	txDropped atomic.Uint64
}

type sidEntry struct {
	p      *peer
	s      *proto.Session
	expire time.Time // 零值表示当前会话，不自动过期
}

// Engine 是 linknet 的数据面引擎。
type Engine struct {
	opts   Options
	priv   [proto.KeySize]byte
	pub    [proto.KeySize]byte
	udp    *net.UDPConn
	dev    tun.Device
	peers  []*peer
	byPub  map[[proto.KeySize]byte]*peer
	routes *router
	log    *slog.Logger
	start  time.Time

	sidMu    sync.RWMutex
	sessions map[[proto.SidSize]byte]sidEntry

	limiter *sourceLimiter
}

// New 创建引擎并绑定 UDP 监听端口。
func New(opts Options, peers []PeerConfig, dev tun.Device) (*Engine, error) {
	if dev == nil {
		return nil, errors.New("linknet: 缺少 TUN 设备")
	}
	if opts.Logger == nil {
		opts.Logger = slog.Default()
	}
	if opts.MTU <= 0 {
		opts.MTU = DefaultMTU
	}
	pub, err := proto.PublicKey(opts.PrivateKey)
	if err != nil {
		return nil, err
	}
	if opts.ListenAddr == nil {
		return nil, errors.New("linknet: 缺少 UDP 监听地址")
	}
	udp, err := net.ListenUDP("udp", opts.ListenAddr)
	if err != nil {
		return nil, fmt.Errorf("linknet: 监听 UDP %s 失败: %w", opts.ListenAddr, err)
	}
	_ = udp.SetReadBuffer(4 << 20)
	_ = udp.SetWriteBuffer(4 << 20)

	e := &Engine{
		opts:     opts,
		priv:     opts.PrivateKey,
		pub:      pub,
		udp:      udp,
		dev:      dev,
		byPub:    make(map[[proto.KeySize]byte]*peer, len(peers)),
		log:      opts.Logger,
		start:    time.Now(),
		sessions: make(map[[proto.SidSize]byte]sidEntry),
		limiter:  newSourceLimiter(time.Now()),
	}
	for _, pc := range peers {
		if pc.Endpoint == nil {
			_ = udp.Close()
			return nil, fmt.Errorf("linknet: 对端 %s 缺少 endpoint", pc.Name)
		}
		if len(pc.AllowedIPs) == 0 {
			_ = udp.Close()
			return nil, fmt.Errorf("linknet: 对端 %s 缺少 allowed_ips", pc.Name)
		}
		if pc.PublicKey == e.pub {
			_ = udp.Close()
			return nil, fmt.Errorf("linknet: 对端 %s 的公钥不能与本节点相同", pc.Name)
		}
		if _, dup := e.byPub[pc.PublicKey]; dup {
			_ = udp.Close()
			return nil, fmt.Errorf("linknet: 对端公钥重复（%s）", pc.Name)
		}
		p := &peer{
			name:      pc.Name,
			pub:       pc.PublicKey,
			psk:       pc.PresharedKey,
			endpoint:  pc.Endpoint,
			allowed:   pc.AllowedIPs,
			keepalive: pc.Keepalive,
		}
		if p.keepalive <= 0 {
			p.keepalive = DefaultKeepalive
		}
		e.peers = append(e.peers, p)
		e.byPub[p.pub] = p
	}
	if len(e.peers) == 0 {
		_ = udp.Close()
		return nil, errors.New("linknet: 至少需要一个对端")
	}
	e.routes = newRouter(e.peers)
	return e, nil
}

// LocalAddr 返回实际的 UDP 监听地址（端口为 0 时由内核分配）。
func (e *Engine) LocalAddr() *net.UDPAddr {
	addr, _ := e.udp.LocalAddr().(*net.UDPAddr)
	return addr
}

// Run 启动数据面并阻塞到 ctx 取消。
func (e *Engine) Run(ctx context.Context) error {
	ctx, cancel := context.WithCancel(ctx)
	defer cancel()

	var wg sync.WaitGroup
	report := func(name string, err error) {
		if err != nil {
			e.log.Error("数据循环退出", "loop", name, "err", err)
			cancel()
		}
	}

	wg.Add(2)
	go func() {
		defer wg.Done()
		report("udp", e.readUDP(ctx))
	}()
	go func() {
		defer wg.Done()
		report("tun", e.readTUN(ctx))
	}()
	wg.Add(1)
	go func() {
		defer wg.Done()
		e.maintenanceLoop(ctx)
	}()

	for _, p := range e.peers {
		e.maybeHandshake(p, true)
	}
	e.log.Info("linknet 引擎已启动",
		"listen", e.udp.LocalAddr().String(),
		"iface", e.opts.InterfaceName,
		"peers", len(e.peers))

	<-ctx.Done()
	_ = e.udp.Close()
	_ = e.dev.Close()
	wg.Wait()
	e.log.Info("linknet 引擎已停止")
	return nil
}

func (e *Engine) readUDP(ctx context.Context) error {
	buf := make([]byte, 65535)
	for {
		n, src, err := e.udp.ReadFromUDP(buf)
		if err != nil {
			if ctx.Err() != nil || errors.Is(err, net.ErrClosed) {
				return nil
			}
			return fmt.Errorf("linknet: UDP 读取失败: %w", err)
		}
		if n < 1 {
			continue
		}
		pkt := buf[:n]
		switch pkt[0] {
		case proto.MsgInit:
			e.handleInit(pkt, src)
		case proto.MsgResp:
			e.handleResp(pkt)
		case proto.MsgData:
			e.handleData(pkt)
		}
	}
}

func (e *Engine) handleInit(pkt []byte, src *net.UDPAddr) {
	if len(pkt) != proto.InitMsgLen {
		return
	}
	if !e.limiter.allow(src.AddrPort().Addr(), time.Now()) {
		return
	}
	var static [proto.KeySize]byte
	copy(static[:], pkt[1+proto.KeySize:1+2*proto.KeySize])
	p := e.byPub[static]
	if p == nil {
		return
	}

	p.mu.Lock()
	lastTS := p.lastInitTS
	p.mu.Unlock()

	sess, resp, ts, err := proto.ProcessInit(pkt, e.priv, p.pub, p.psk, lastTS, time.Now())
	if err != nil {
		p.rxErrors.Add(1)
		e.log.Debug("拒绝握手请求", "peer", p.name, "remote", src.String(), "err", err)
		return
	}

	p.mu.Lock()
	p.lastInitTS = ts
	p.mu.Unlock()

	e.installSession(p, sess, false)
	if _, err := e.udp.WriteToUDP(resp, src); err != nil {
		e.log.Debug("发送握手响应失败", "peer", p.name, "err", err)
		return
	}
	e.log.Info("握手完成", "peer", p.name, "role", "responder", "remote", src.String())
}

func (e *Engine) handleResp(pkt []byte) {
	if len(pkt) != proto.RespMsgLen {
		return
	}
	var static [proto.KeySize]byte
	copy(static[:], pkt[1:1+proto.KeySize])
	p := e.byPub[static]
	if p == nil {
		return
	}
	p.mu.Lock()
	hs := p.pending
	p.mu.Unlock()
	if hs == nil {
		return
	}
	sess, err := hs.CompleteInit(pkt)
	if err != nil {
		p.rxErrors.Add(1)
		e.log.Debug("握手响应校验失败", "peer", p.name, "err", err)
		return
	}
	e.installSession(p, sess, true)
	e.log.Info("握手完成", "peer", p.name, "role", "initiator")
}

func (e *Engine) installSession(p *peer, s *proto.Session, initiatorSide bool) {
	now := time.Now()

	p.mu.Lock()
	current := p.current
	var currentSID [proto.SidSize]byte
	if current != nil {
		currentSID = current.SID
	}
	becameCurrent := false
	var displaced *proto.Session
	// 响应方会话：当前会话已建立一段时间后仍收到对端的合法握手，
	// 视为对端重启/主动换钥，直接采用；启动瞬间的交叉握手仍按时间戳排序收敛。
	forceAdopt := !initiatorSide && current != nil && now.Sub(current.Created) > adoptGrace
	switch {
	case current == nil:
		p.current = s
		becameCurrent = true
	case s.SID == current.SID:
		// 同一会话重复安装，忽略
	case forceAdopt || sessionNewer(s, current):
		displaced = current
		p.current = s
		becameCurrent = true
		p.previous = displaced
		p.prevExpire = now.Add(previousSessionGrace)
	default:
		if p.previous == nil || sessionNewer(s, p.previous) {
			p.previous = s
			p.prevExpire = now.Add(previousSessionGrace)
		}
	}
	if initiatorSide {
		p.pending = nil
		p.attempts = 0
	}
	p.mu.Unlock()

	p.lastHandshake.Store(now.UnixNano())

	e.sidMu.Lock()
	if becameCurrent {
		e.sessions[s.SID] = sidEntry{p: p, s: s}
		if displaced != nil && displaced.SID != s.SID {
			if ent, ok := e.sessions[displaced.SID]; ok {
				ent.expire = now.Add(previousSessionGrace)
				e.sessions[displaced.SID] = ent
			}
		}
	} else if current == nil || s.SID != currentSID {
		e.sessions[s.SID] = sidEntry{p: p, s: s, expire: now.Add(previousSessionGrace)}
	}
	e.sidMu.Unlock()
}

// sessionNewer 以（握手时间戳，发起方公钥）做确定性排序：
// 两端看到同一组会话时必然选出同一个当前会话。
func sessionNewer(a, b *proto.Session) bool {
	if a == nil {
		return false
	}
	if b == nil {
		return true
	}
	if a.InitiatedAt != b.InitiatedAt {
		return a.InitiatedAt > b.InitiatedAt
	}
	return bytes.Compare(a.InitiatorPub[:], b.InitiatorPub[:]) > 0
}

func (e *Engine) handleData(pkt []byte) {
	if len(pkt) < 1+proto.SidSize+8+proto.TagSize {
		return
	}
	var sid [proto.SidSize]byte
	copy(sid[:], pkt[1:1+proto.SidSize])

	e.sidMu.RLock()
	ent, ok := e.sessions[sid]
	e.sidMu.RUnlock()
	if !ok {
		return
	}
	plain, err := ent.s.Open(pkt)
	if err != nil {
		ent.p.rxErrors.Add(1)
		return
	}
	ent.p.rxPackets.Add(1)
	ent.p.rxBytes.Add(uint64(len(plain)))
	if len(plain) == 0 {
		return // 保活报文
	}
	if _, err := e.dev.Write(plain); err != nil {
		ent.p.rxErrors.Add(1)
		e.log.Debug("写入 TUN 失败", "peer", ent.p.name, "err", err)
	}
}

func (e *Engine) readTUN(ctx context.Context) error {
	buf := make([]byte, 65535)
	for {
		n, err := e.dev.Read(buf)
		if err != nil {
			if ctx.Err() != nil || errors.Is(err, os.ErrClosed) || errors.Is(err, net.ErrClosed) {
				return nil
			}
			return fmt.Errorf("linknet: TUN 读取失败: %w", err)
		}
		if n < 20 {
			continue
		}
		pkt := buf[:n]
		dst, ok := destination(pkt)
		if !ok {
			continue
		}
		p := e.routes.match(dst)
		if p == nil {
			continue
		}
		e.sendPacket(p, pkt)
	}
}

func destination(pkt []byte) (netip.Addr, bool) {
	switch pkt[0] >> 4 {
	case 4:
		if len(pkt) < 20 {
			return netip.Addr{}, false
		}
		var a [4]byte
		copy(a[:], pkt[16:20])
		return netip.AddrFrom4(a), true
	case 6:
		if len(pkt) < 40 {
			return netip.Addr{}, false
		}
		var a [16]byte
		copy(a[:], pkt[24:40])
		return netip.AddrFrom16(a), true
	default:
		return netip.Addr{}, false
	}
}

func (e *Engine) sendPacket(p *peer, payload []byte) {
	p.mu.Lock()
	s := p.current
	p.mu.Unlock()

	now := time.Now()
	if s == nil || now.Sub(s.Created) > sessionMaxAge || s.SendCounter() > maxSendPackets {
		p.txDropped.Add(1)
		e.maybeHandshake(p, false)
		return
	}
	pkt, err := s.Seal(payload)
	if err != nil {
		p.txDropped.Add(1)
		e.maybeHandshake(p, false)
		return
	}
	if _, err := e.udp.WriteToUDP(pkt, p.endpoint); err != nil {
		p.txDropped.Add(1)
		e.log.Debug("UDP 发送失败", "peer", p.name, "err", err)
		return
	}
	p.txPackets.Add(1)
	p.txBytes.Add(uint64(len(payload)))
	p.lastSent.Store(now.UnixNano())
}

func (e *Engine) maybeHandshake(p *peer, force bool) {
	now := time.Now()

	p.mu.Lock()
	if !force {
		if p.pending != nil {
			if now.Sub(p.pendingAt) < handshakeRetry {
				p.mu.Unlock()
				return
			}
			// 响应超时：重新生成握手。即使当前会话仍新鲜也允许有限次重试，
			// 覆盖「握手响应丢失但数据面还在用旧会话」的情况。
			if p.current != nil && now.Sub(p.current.Created) < DefaultRekeyAfter && p.attempts >= maxPendingRetries {
				p.mu.Unlock()
				return
			}
		} else if p.current != nil && now.Sub(p.current.Created) < DefaultRekeyAfter {
			p.mu.Unlock()
			return
		}
	}
	hs, err := proto.NewInitHandshake(e.priv, p.pub, p.psk)
	if err != nil {
		p.mu.Unlock()
		e.log.Error("构造握手失败", "peer", p.name, "err", err)
		return
	}
	p.pending = hs
	p.pendingAt = now
	p.attempts++
	attempts := p.attempts
	p.mu.Unlock()

	if _, err := e.udp.WriteToUDP(hs.Message(), p.endpoint); err != nil {
		e.log.Debug("发送握手请求失败", "peer", p.name, "err", err)
		return
	}
	switch {
	case attempts == 10:
		e.log.Warn("握手多次未成功，请检查对端 endpoint、防火墙与密钥", "peer", p.name, "attempts", attempts)
	case attempts > 1 && attempts%10 != 0:
		e.log.Debug("重试握手", "peer", p.name, "attempt", attempts)
	case attempts%100 == 0:
		e.log.Warn("握手仍未成功", "peer", p.name, "attempts", attempts)
	}
}

func (e *Engine) maintenanceLoop(ctx context.Context) {
	t := time.NewTicker(time.Second)
	defer t.Stop()
	for {
		select {
		case <-ctx.Done():
			return
		case now := <-t.C:
			for _, p := range e.peers {
				e.maintainPeer(p, now)
			}
			e.cleanupSessions(now)
		}
	}
}

func (e *Engine) maintainPeer(p *peer, now time.Time) {
	p.mu.Lock()
	s := p.current
	pending := p.pending
	pendingAt := p.pendingAt
	prevExpire := p.prevExpire
	p.mu.Unlock()

	if s == nil {
		if pending == nil || now.Sub(pendingAt) >= handshakeRetry {
			e.maybeHandshake(p, false)
		}
		return
	}
	if now.Sub(s.Created) >= DefaultRekeyAfter || s.SendCounter() > maxSendPackets {
		e.maybeHandshake(p, false)
		return
	}
	if pending != nil && now.Sub(pendingAt) >= handshakeRetry {
		e.maybeHandshake(p, false)
	}
	if last := p.lastSent.Load(); now.Sub(time.Unix(0, last)) >= p.keepalive {
		e.sendKeepalive(p, s)
	}
	if !prevExpire.IsZero() && now.After(prevExpire) {
		p.mu.Lock()
		p.previous = nil
		p.prevExpire = time.Time{}
		p.mu.Unlock()
	}
}

func (e *Engine) sendKeepalive(p *peer, s *proto.Session) {
	pkt, err := s.Seal(nil)
	if err != nil {
		return
	}
	if _, err := e.udp.WriteToUDP(pkt, p.endpoint); err != nil {
		e.log.Debug("发送保活报文失败", "peer", p.name, "err", err)
		return
	}
	p.lastSent.Store(time.Now().UnixNano())
}

func (e *Engine) cleanupSessions(now time.Time) {
	e.sidMu.Lock()
	for sid, ent := range e.sessions {
		if !ent.expire.IsZero() && now.After(ent.expire) {
			delete(e.sessions, sid)
		}
	}
	e.sidMu.Unlock()
}
