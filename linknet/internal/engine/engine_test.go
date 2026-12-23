package engine_test

import (
	"bytes"
	"context"
	"encoding/binary"
	"io"
	"log/slog"
	"net"
	"net/netip"
	"testing"
	"time"

	"linknet/internal/engine"
	"linknet/internal/proto"
	"linknet/internal/tun"
)

func mustKeyPair(t *testing.T) (priv, pub [proto.KeySize]byte) {
	t.Helper()
	priv, err := proto.GeneratePrivateKey()
	if err != nil {
		t.Fatalf("生成密钥失败: %v", err)
	}
	pub, err = proto.PublicKey(priv)
	if err != nil {
		t.Fatalf("推导公钥失败: %v", err)
	}
	return priv, pub
}

func freePort(t *testing.T) int {
	t.Helper()
	l, err := net.ListenUDP("udp", &net.UDPAddr{IP: net.IPv4(127, 0, 0, 1), Port: 0})
	if err != nil {
		t.Fatalf("分配端口失败: %v", err)
	}
	defer l.Close()
	return l.LocalAddr().(*net.UDPAddr).Port
}

type testNode struct {
	eng *engine.Engine
	dev *tun.MemDevice
}

func startPair(t *testing.T, pskA, pskB [proto.KeySize]byte) (*testNode, *testNode) {
	t.Helper()
	privA, pubA := mustKeyPair(t)
	privB, pubB := mustKeyPair(t)
	portA := freePort(t)
	portB := freePort(t)
	loop := net.IPv4(127, 0, 0, 1)
	logger := slog.New(slog.NewTextHandler(io.Discard, nil))

	a := &testNode{dev: tun.NewMemDevice(64)}
	b := &testNode{dev: tun.NewMemDevice(64)}

	engA, err := engine.New(engine.Options{
		NodeName:         "a",
		InterfaceName:    "mem-a",
		InterfaceAddress: "10.99.0.1/32",
		PrivateKey:       privA,
		ListenAddr:       &net.UDPAddr{IP: loop, Port: portA},
		Logger:           logger,
	}, []engine.PeerConfig{{
		Name:         "b",
		PublicKey:    pubB,
		PresharedKey: pskA,
		Endpoint:     &net.UDPAddr{IP: loop, Port: portB},
		AllowedIPs:   []netip.Prefix{netip.MustParsePrefix("10.99.0.2/32")},
	}}, a.dev)
	if err != nil {
		t.Fatalf("创建节点 A 失败: %v", err)
	}
	engB, err := engine.New(engine.Options{
		NodeName:         "b",
		InterfaceName:    "mem-b",
		InterfaceAddress: "10.99.0.2/32",
		PrivateKey:       privB,
		ListenAddr:       &net.UDPAddr{IP: loop, Port: portB},
		Logger:           logger,
	}, []engine.PeerConfig{{
		Name:         "a",
		PublicKey:    pubA,
		PresharedKey: pskB,
		Endpoint:     &net.UDPAddr{IP: loop, Port: portA},
		AllowedIPs:   []netip.Prefix{netip.MustParsePrefix("10.99.0.1/32")},
	}}, b.dev)
	if err != nil {
		t.Fatalf("创建节点 B 失败: %v", err)
	}
	a.eng, b.eng = engA, engB

	ctx, cancel := context.WithCancel(context.Background())
	t.Cleanup(func() {
		cancel()
		time.Sleep(80 * time.Millisecond)
	})
	go func() { _ = engA.Run(ctx) }()
	go func() { _ = engB.Run(ctx) }()
	return a, b
}

func waitConnected(t *testing.T, e *engine.Engine) {
	t.Helper()
	deadline := time.Now().Add(5 * time.Second)
	for time.Now().Before(deadline) {
		st := e.Status()
		if len(st.Peers) == 1 && st.Peers[0].Connected {
			return
		}
		time.Sleep(20 * time.Millisecond)
	}
	t.Fatal("等待握手超时")
}

func recvPacket(t *testing.T, dev *tun.MemDevice, timeout time.Duration) []byte {
	t.Helper()
	select {
	case pkt := <-dev.Packets():
		return pkt
	case <-time.After(timeout):
		t.Fatal("等待报文超时")
		return nil
	}
}

func ipv4(src, dst string, payload []byte) []byte {
	pkt := make([]byte, 20+len(payload))
	pkt[0] = 0x45
	binary.BigEndian.PutUint16(pkt[2:4], uint16(len(pkt)))
	pkt[9] = 17
	copy(pkt[12:16], net.ParseIP(src).To4())
	copy(pkt[16:20], net.ParseIP(dst).To4())
	copy(pkt[20:], payload)
	return pkt
}

func TestEncryptedExchange(t *testing.T) {
	var zero [proto.KeySize]byte
	a, b := startPair(t, zero, zero)
	waitConnected(t, a.eng)
	waitConnected(t, b.eng)

	// A → B
	var pkt = ipv4("10.99.0.1", "10.99.0.2", []byte("hello over linknet"))
	if err := a.dev.Feed(pkt); err != nil {
		t.Fatalf("注入报文失败: %v", err)
	}
	if got := recvPacket(t, b.dev, 3*time.Second); !bytes.Equal(got, pkt) {
		t.Fatalf("A → B 报文不一致: %x", got)
	}

	// B → A
	rev := ipv4("10.99.0.2", "10.99.0.1", []byte("reply"))
	if err := b.dev.Feed(rev); err != nil {
		t.Fatalf("注入反向报文失败: %v", err)
	}
	if got := recvPacket(t, a.dev, 3*time.Second); !bytes.Equal(got, rev) {
		t.Fatalf("B → A 报文不一致: %x", got)
	}

	// 状态统计应记录收发。
	sa := a.eng.Status()
	if sa.Peers[0].TxPackets == 0 || sa.Peers[0].RxPackets == 0 {
		t.Fatalf("流量统计异常: %+v", sa.Peers[0])
	}
}

func TestPSKMismatchBlocksTraffic(t *testing.T) {
	var pskA, pskB [proto.KeySize]byte
	pskA[0], pskB[0] = 1, 2
	a, b := startPair(t, pskA, pskB)

	time.Sleep(1200 * time.Millisecond)
	if a.eng.Status().Peers[0].Connected {
		t.Fatal("PSK 不一致时不应建立会话")
	}

	if err := a.dev.Feed(ipv4("10.99.0.1", "10.99.0.2", []byte("should-drop"))); err != nil {
		t.Fatal(err)
	}
	select {
	case pkt := <-b.dev.Packets():
		t.Fatalf("PSK 不一致却收到报文: %x", pkt)
	case <-time.After(500 * time.Millisecond):
		// 预期被丢弃
	}
}

func TestUnroutedPacketDropped(t *testing.T) {
	var zero [proto.KeySize]byte
	a, b := startPair(t, zero, zero)
	waitConnected(t, a.eng)

	// 目的地址不在任何 allowed_ips 内，不应被转发。
	if err := a.dev.Feed(ipv4("10.99.0.1", "192.0.2.9", []byte("no-route"))); err != nil {
		t.Fatal(err)
	}
	select {
	case pkt := <-b.dev.Packets():
		t.Fatalf("未匹配路由的报文不应转发: %x", pkt)
	case <-time.After(400 * time.Millisecond):
	}
}
