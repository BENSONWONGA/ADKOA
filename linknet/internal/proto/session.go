package proto

import (
	"bytes"
	"crypto/cipher"
	"encoding/binary"
	"errors"
	"sync"
	"sync/atomic"
	"time"
)

// Session 是一条已完成握手的加密会话，双向密钥由握手派生。
// 同一会话中发送与接收计数器独立，接收侧带 128 位滑动窗口防重放。
type Session struct {
	// SID 是会话标识，出现在每个数据报文中。
	SID [SidSize]byte
	// Created 是会话建立时间，用于定时换钥。
	Created time.Time
	// InitiatedAt 是握手请求的时间戳（纳秒），用于两端确定性地选择较新会话。
	InitiatedAt int64
	// InitiatorPub 是握手发起方的静态公钥，与 InitiatedAt 一起决定会话新旧。
	InitiatorPub [KeySize]byte

	send cipher.AEAD
	recv cipher.AEAD

	sendCounter atomic.Uint64

	replayMu sync.Mutex
	replay   replayWindow
}

func newSession(prk []byte, responder bool, now time.Time, initiatedAt int64, initiatorPub []byte) (*Session, error) {
	i2r, err := newAEAD(hkdfExpand(prk, "linknet v1 i2r", KeySize))
	if err != nil {
		return nil, err
	}
	r2i, err := newAEAD(hkdfExpand(prk, "linknet v1 r2i", KeySize))
	if err != nil {
		return nil, err
	}
	if len(initiatorPub) != KeySize {
		return nil, ErrAuth
	}
	s := &Session{Created: now, InitiatedAt: initiatedAt}
	copy(s.InitiatorPub[:], initiatorPub)
	copy(s.SID[:], hkdfExpand(prk, "linknet v1 sid", SidSize))
	if responder {
		s.send, s.recv = r2i, i2r
	} else {
		s.send, s.recv = i2r, r2i
	}
	return s, nil
}

// SendCounter 返回已发送的数据报文数量。
func (s *Session) SendCounter() uint64 {
	return s.sendCounter.Load()
}

// Seal 加密一个 IP 报文。payload 为空时生成保活报文。
func (s *Session) Seal(payload []byte) ([]byte, error) {
	ctr := s.sendCounter.Add(1)
	if ctr == 0 {
		return nil, errors.New("linknet: 发送计数器耗尽，需要重新握手")
	}
	out := make([]byte, dataHeaderLen+len(payload)+TagSize)
	out[0] = MsgData
	copy(out[1:1+SidSize], s.SID[:])
	binary.BigEndian.PutUint64(out[1+SidSize:dataHeaderLen], ctr)
	s.send.Seal(out[dataHeaderLen:dataHeaderLen], makeNonce(ctr), payload, out[:dataHeaderLen])
	return out, nil
}

// Open 校验并解密一个数据报文。先认证再检查重放，避免伪造计数器造成误判。
func (s *Session) Open(pkt []byte) ([]byte, error) {
	if len(pkt) < dataHeaderLen+TagSize {
		return nil, ErrShortPacket
	}
	if pkt[0] != MsgData {
		return nil, ErrWrongSession
	}
	if !bytes.Equal(pkt[1:1+SidSize], s.SID[:]) {
		return nil, ErrWrongSession
	}
	ctr := binary.BigEndian.Uint64(pkt[1+SidSize : dataHeaderLen])
	if ctr == 0 {
		return nil, ErrShortPacket
	}
	plain, err := s.recv.Open(nil, makeNonce(ctr), pkt[dataHeaderLen:], pkt[:dataHeaderLen])
	if err != nil {
		return nil, ErrAuth
	}
	s.replayMu.Lock()
	ok := s.replay.accept(ctr)
	s.replayMu.Unlock()
	if !ok {
		return nil, ErrReplayPacket
	}
	return plain, nil
}

// replayWindow 是 128 位的滑动窗口，bit i 表示 highest-i 号报文已收到。
type replayWindow struct {
	highest uint64
	bitmap  [2]uint64
}

func (w *replayWindow) accept(counter uint64) bool {
	if counter == 0 {
		return false
	}
	if counter > w.highest {
		w.shift(counter - w.highest)
		w.highest = counter
		w.bitmap[0] |= 1
		return true
	}
	diff := w.highest - counter
	if diff >= 128 {
		return false
	}
	word, bit := diff/64, uint(diff%64)
	if w.bitmap[word]&(1<<bit) != 0 {
		return false
	}
	w.bitmap[word] |= 1 << bit
	return true
}

// shift 将窗口整体向高位移动 n 位，丢弃滑出窗口的记录。
func (w *replayWindow) shift(n uint64) {
	if n >= 128 {
		w.bitmap[0], w.bitmap[1] = 0, 0
		return
	}
	if n >= 64 {
		w.bitmap[1] = w.bitmap[0]
		w.bitmap[0] = 0
		n -= 64
	}
	if n == 0 {
		return
	}
	hi := w.bitmap[1]<<n | w.bitmap[0]>>(64-n)
	lo := w.bitmap[0] << n
	w.bitmap[0], w.bitmap[1] = lo, hi
}
