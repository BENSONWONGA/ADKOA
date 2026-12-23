package main

import (
	"bytes"
	"context"
	"encoding/binary"
	"errors"
	"flag"
	"fmt"
	"io"
	"log/slog"
	"net"
	"net/netip"
	"time"

	"linknet/internal/engine"
	"linknet/internal/proto"
	"linknet/internal/tun"
)

// cmdSelftest 在本机用两块内存网卡和两个引擎跑通完整链路：
// X25519 握手、会话密钥派生、AES-256-GCM 加密转发、双向收发。
func cmdSelftest(args []string) error {
	fs := flag.NewFlagSet("selftest", flag.ExitOnError)
	fs.Parse(args)

	fmt.Println("[1/4] 生成两对 X25519 密钥 ...")
	privA, err := proto.GeneratePrivateKey()
	if err != nil {
		return err
	}
	pubA, err := proto.PublicKey(privA)
	if err != nil {
		return err
	}
	privB, err := proto.GeneratePrivateKey()
	if err != nil {
		return err
	}
	pubB, err := proto.PublicKey(privB)
	if err != nil {
		return err
	}

	portA, err := pickFreeUDPPort()
	if err != nil {
		return err
	}
	portB, err := pickFreeUDPPort()
	if err != nil {
		return err
	}
	fmt.Printf("[2/4] 启动内存节点 A(127.0.0.1:%d) 与 B(127.0.0.1:%d) ...\n", portA, portB)

	discard := slog.New(slog.NewTextHandler(io.Discard, nil))
	devA := tun.NewMemDevice(64)
	devB := tun.NewMemDevice(64)
	loop := net.IPv4(127, 0, 0, 1)

	engA, err := engine.New(engine.Options{
		NodeName:         "selftest-a",
		InterfaceName:    "mem-a",
		InterfaceAddress: "10.99.0.1/32",
		PrivateKey:       privA,
		ListenAddr:       &net.UDPAddr{IP: loop, Port: portA},
		Logger:           discard,
	}, []engine.PeerConfig{{
		Name:       "selftest-b",
		PublicKey:  pubB,
		Endpoint:   &net.UDPAddr{IP: loop, Port: portB},
		AllowedIPs: []netip.Prefix{netip.MustParsePrefix("10.99.0.2/32")},
	}}, devA)
	if err != nil {
		return fmt.Errorf("创建节点 A 失败: %w", err)
	}
	engB, err := engine.New(engine.Options{
		NodeName:         "selftest-b",
		InterfaceName:    "mem-b",
		InterfaceAddress: "10.99.0.2/32",
		PrivateKey:       privB,
		ListenAddr:       &net.UDPAddr{IP: loop, Port: portB},
		Logger:           discard,
	}, []engine.PeerConfig{{
		Name:       "selftest-a",
		PublicKey:  pubA,
		Endpoint:   &net.UDPAddr{IP: loop, Port: portA},
		AllowedIPs: []netip.Prefix{netip.MustParsePrefix("10.99.0.1/32")},
	}}, devB)
	if err != nil {
		return fmt.Errorf("创建节点 B 失败: %w", err)
	}

	ctx, cancel := context.WithCancel(context.Background())
	defer cancel()
	go func() { _ = engA.Run(ctx) }()
	go func() { _ = engB.Run(ctx) }()

	fmt.Println("[3/4] 等待双方完成加密握手 ...")
	if err := waitAllConnected(engA, 5*time.Second); err != nil {
		return fmt.Errorf("A 侧握手失败: %w", err)
	}
	if err := waitAllConnected(engB, 5*time.Second); err != nil {
		return fmt.Errorf("B 侧握手失败: %w", err)
	}

	fmt.Println("[4/4] 通过加密隧道双向收发测试报文 ...")
	pkt := ipv4Packet("10.99.0.1", "10.99.0.2", []byte("linknet-selftest-payload"))
	if err := devA.Feed(pkt); err != nil {
		return err
	}
	got, err := waitPacket(devB, 3*time.Second)
	if err != nil {
		return fmt.Errorf("A → B 报文未到达: %w", err)
	}
	if !bytes.Equal(got, pkt) {
		return errors.New("A → B 报文内容不一致")
	}

	rev := ipv4Packet("10.99.0.2", "10.99.0.1", []byte("pong"))
	if err := devB.Feed(rev); err != nil {
		return err
	}
	got, err = waitPacket(devA, 3*time.Second)
	if err != nil {
		return fmt.Errorf("B → A 报文未到达: %w", err)
	}
	if !bytes.Equal(got, rev) {
		return errors.New("B → A 报文内容不一致")
	}

	statA := engA.Status()
	fmt.Printf("自检通过：握手正常（会话建立于 %s），双向密文转发正常。\n",
		statA.Peers[0].LastHandshake)
	return nil
}

func pickFreeUDPPort() (int, error) {
	l, err := net.ListenUDP("udp", &net.UDPAddr{IP: net.IPv4(127, 0, 0, 1), Port: 0})
	if err != nil {
		return 0, fmt.Errorf("分配本地端口失败: %w", err)
	}
	defer l.Close()
	addr, ok := l.LocalAddr().(*net.UDPAddr)
	if !ok {
		return 0, errors.New("无法获取本地 UDP 端口")
	}
	return addr.Port, nil
}

func waitAllConnected(e *engine.Engine, timeout time.Duration) error {
	deadline := time.Now().Add(timeout)
	for time.Now().Before(deadline) {
		st := e.Status()
		all := len(st.Peers) > 0
		for _, p := range st.Peers {
			if !p.Connected {
				all = false
				break
			}
		}
		if all {
			return nil
		}
		time.Sleep(20 * time.Millisecond)
	}
	return errors.New("握手超时")
}

func waitPacket(dev *tun.MemDevice, timeout time.Duration) ([]byte, error) {
	select {
	case pkt := <-dev.Packets():
		return pkt, nil
	case <-time.After(timeout):
		return nil, errors.New("等待报文超时")
	}
}

// ipv4Packet 构造一个最小 IPv4/UDP 报文头，仅用于验证隧道转发路径。
func ipv4Packet(src, dst string, payload []byte) []byte {
	pkt := make([]byte, 20+len(payload))
	pkt[0] = 0x45
	binary.BigEndian.PutUint16(pkt[2:4], uint16(len(pkt)))
	pkt[8] = 64
	pkt[9] = 17
	copy(pkt[12:16], net.ParseIP(src).To4())
	copy(pkt[16:20], net.ParseIP(dst).To4())
	copy(pkt[20:], payload)
	return pkt
}
