package proto

import (
	"bytes"
	"encoding/hex"
	"errors"
	"testing"
	"time"
)

func mustHex(t *testing.T, s string) []byte {
	t.Helper()
	b, err := hex.DecodeString(s)
	if err != nil {
		t.Fatalf("hex 解码失败: %v", err)
	}
	return b
}

// 验证 HKDF 实现与 RFC 5869 测试向量（Test Case 1）一致。
func TestHKDF(t *testing.T) {
	ikm := bytes.Repeat([]byte{0x0b}, 22)
	salt := mustHex(t, "000102030405060708090a0b0c")
	info := string(mustHex(t, "f0f1f2f3f4f5f6f7f8f9"))

	prk := hkdfExtract(salt, ikm)
	wantPRK := mustHex(t, "077709362c2e32df0ddc3f0dc47bba6390b6c73bb50f9c3122ec844ad7c2b3e5")
	if !bytes.Equal(prk, wantPRK) {
		t.Fatalf("PRK 不匹配:\n got %x\nwant %x", prk, wantPRK)
	}
	okm := hkdfExpand(prk, info, 42)
	wantOKM := mustHex(t, "3cb25f25faacd57a90434f64d0362f2a2d2d0a90cf1a5a4c5db02d56ecc4c5bf34007208d5b887185865")
	if !bytes.Equal(okm, wantOKM) {
		t.Fatalf("OKM 不匹配:\n got %x\nwant %x", okm, wantOKM)
	}
}

func newKeyPair(t *testing.T) (priv, pub [KeySize]byte) {
	t.Helper()
	priv, err := GeneratePrivateKey()
	if err != nil {
		t.Fatalf("生成密钥失败: %v", err)
	}
	pub, err = PublicKey(priv)
	if err != nil {
		t.Fatalf("推导公钥失败: %v", err)
	}
	return priv, pub
}

func TestHandshakeAndData(t *testing.T) {
	privA, pubA := newKeyPair(t)
	privB, pubB := newKeyPair(t)
	var psk [KeySize]byte

	hs, err := NewInitHandshake(privA, pubB, psk)
	if err != nil {
		t.Fatalf("构造握手失败: %v", err)
	}
	sessB, resp, ts, err := ProcessInit(hs.Message(), privB, pubA, psk, 0, time.Now())
	if err != nil {
		t.Fatalf("响应方处理握手失败: %v", err)
	}
	sessA, err := hs.CompleteInit(resp)
	if err != nil {
		t.Fatalf("发起方完成握手失败: %v", err)
	}
	if sessA.SID != sessB.SID {
		t.Fatalf("两端会话 ID 不一致: %x vs %x", sessA.SID, sessB.SID)
	}
	if ts == 0 {
		t.Fatal("握手时间戳异常")
	}

	plain := []byte("linknet test packet")
	pkt, err := sessA.Seal(plain)
	if err != nil {
		t.Fatalf("加密失败: %v", err)
	}
	got, err := sessB.Open(pkt)
	if err != nil {
		t.Fatalf("解密失败: %v", err)
	}
	if !bytes.Equal(got, plain) {
		t.Fatalf("明文不一致: %q", got)
	}

	// 同一报文重放必须被拒绝。
	if _, err := sessB.Open(pkt); !errors.Is(err, ErrReplayPacket) {
		t.Fatalf("重放报文未被拒绝: %v", err)
	}

	// 反向发送。
	back, err := sessB.Seal([]byte("pong"))
	if err != nil {
		t.Fatalf("反向加密失败: %v", err)
	}
	if got, err := sessA.Open(back); err != nil || string(got) != "pong" {
		t.Fatalf("反向解密失败: %v %q", err, got)
	}

	// 篡改密文必须认证失败。
	bad, _ := sessA.Seal([]byte("tamper-me"))
	bad[len(bad)-1] ^= 0xff
	if _, err := sessB.Open(bad); !errors.Is(err, ErrAuth) {
		t.Fatalf("篡改报文未被拒绝: %v", err)
	}

	// 保活报文（空载荷）。
	keep, err := sessA.Seal(nil)
	if err != nil {
		t.Fatalf("保活加密失败: %v", err)
	}
	if got, err := sessB.Open(keep); err != nil || len(got) != 0 {
		t.Fatalf("保活报文处理失败: %v len=%d", err, len(got))
	}
}

func TestPSKMismatch(t *testing.T) {
	privA, pubA := newKeyPair(t)
	privB, pubB := newKeyPair(t)
	var pskA, pskB [KeySize]byte
	pskA[0] = 1
	pskB[0] = 2

	hs, err := NewInitHandshake(privA, pubB, pskA)
	if err != nil {
		t.Fatalf("构造握手失败: %v", err)
	}
	if _, _, _, err := ProcessInit(hs.Message(), privB, pubA, pskB, 0, time.Now()); !errors.Is(err, ErrAuth) {
		t.Fatalf("PSK 不一致时应认证失败，实际: %v", err)
	}
}

func TestHandshakeReplayAndExpiry(t *testing.T) {
	privA, pubA := newKeyPair(t)
	privB, pubB := newKeyPair(t)
	var psk [KeySize]byte

	hs, err := NewInitHandshake(privA, pubB, psk)
	if err != nil {
		t.Fatalf("构造握手失败: %v", err)
	}
	_, _, ts, err := ProcessInit(hs.Message(), privB, pubA, psk, 0, time.Now())
	if err != nil {
		t.Fatalf("首次握手失败: %v", err)
	}

	// 完全相同的握手报文重放：时间戳不再递增。
	if _, _, _, err := ProcessInit(hs.Message(), privB, pubA, psk, ts, time.Now().Add(time.Second)); !errors.Is(err, ErrStaleHandshake) {
		t.Fatalf("握手重放未被拒绝: %v", err)
	}
	// 超出时间容差。
	if _, _, _, err := ProcessInit(hs.Message(), privB, pubA, psk, 0, time.Now().Add(3*HandshakeTolerance)); !errors.Is(err, ErrStaleHandshake) {
		t.Fatalf("过期握手未被拒绝: %v", err)
	}
}

func TestReplayWindow(t *testing.T) {
	var w replayWindow
	for i := uint64(1); i <= 5; i++ {
		if !w.accept(i) {
			t.Fatalf("计数器 %d 应被接受", i)
		}
	}
	if w.accept(5) {
		t.Fatal("重复计数器应被拒绝")
	}
	if w.accept(0) {
		t.Fatal("计数器 0 应被拒绝")
	}
	if !w.accept(200) {
		t.Fatal("跳跃后的大计数器应被接受")
	}
	if !w.accept(100) {
		t.Fatal("窗口内的新计数器应被接受")
	}
	if w.accept(50) {
		t.Fatal("滑出窗口的计数器应被拒绝")
	}
	if !w.accept(201) {
		t.Fatal("连续计数器应被接受")
	}
}
