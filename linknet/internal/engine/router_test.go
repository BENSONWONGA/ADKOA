package engine

import (
	"net/netip"
	"testing"
	"time"
)

func mustPeer(t *testing.T, name string, cidrs ...string) *peer {
	t.Helper()
	p := &peer{name: name}
	for _, c := range cidrs {
		p.allowed = append(p.allowed, netip.MustParsePrefix(c))
	}
	return p
}

func TestRouterLongestPrefix(t *testing.T) {
	pA := mustPeer(t, "a", "10.0.0.0/8", "10.1.0.0/16")
	pB := mustPeer(t, "b", "10.1.2.0/24")
	pC := mustPeer(t, "c", "fd00::/8")
	r := newRouter([]*peer{pA, pB, pC})

	cases := []struct {
		addr string
		want *peer
	}{
		{"10.1.2.3", pB},
		{"10.1.3.3", pA},
		{"10.9.9.9", pA},
		{"192.168.1.1", nil},
		{"fd00::1", pC},
	}
	for _, c := range cases {
		got := r.match(netip.MustParseAddr(c.addr))
		if got != c.want {
			t.Fatalf("%s 路由匹配错误: got=%v want=%v", c.addr, got, c.want)
		}
	}
}

func TestDestination(t *testing.T) {
	v4 := make([]byte, 20)
	v4[0] = 0x45
	copy(v4[16:20], []byte{10, 8, 0, 2})
	if addr, ok := destination(v4); !ok || addr.String() != "10.8.0.2" {
		t.Fatalf("IPv4 目的地址解析错误: %v %v", addr, ok)
	}

	v6 := make([]byte, 40)
	v6[0] = 0x60
	for i := 0; i < 16; i++ {
		v6[24+i] = byte(i + 1)
	}
	if addr, ok := destination(v6); !ok || !addr.Is6() {
		t.Fatalf("IPv6 目的地址解析错误: %v %v", addr, ok)
	}

	if _, ok := destination([]byte{0x00}); ok {
		t.Fatal("非法报文不应解析成功")
	}
	if _, ok := destination([]byte{0x45, 0x00}); ok {
		t.Fatal("过短的 IPv4 报文不应解析成功")
	}
}

func TestLimiter(t *testing.T) {
	l := newSourceLimiter(time.Now())
	addr := netip.MustParseAddr("203.0.113.9")
	now := time.Now()
	allowed := 0
	for i := 0; i < int(limiterBurst)+10; i++ {
		if l.allow(addr, now) {
			allowed++
		}
	}
	if allowed != int(limiterBurst) {
		t.Fatalf("令牌桶突发额度错误: %d", allowed)
	}
	// 一秒钟后应补充 20 个令牌。
	later := now.Add(time.Second)
	n := 0
	for i := 0; i < 30; i++ {
		if l.allow(addr, later) {
			n++
		}
	}
	if n != int(limiterRate) {
		t.Fatalf("令牌补充错误: %d", n)
	}
}
