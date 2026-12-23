package config

import (
	"fmt"
	"strings"
	"testing"
	"time"

	"linknet/internal/proto"
)

func testKeys(t *testing.T) (privA, pubA, privB, pubB [proto.KeySize]byte) {
	t.Helper()
	var err error
	if privA, err = proto.GeneratePrivateKey(); err != nil {
		t.Fatal(err)
	}
	if privB, err = proto.GeneratePrivateKey(); err != nil {
		t.Fatal(err)
	}
	if pubA, err = proto.PublicKey(privA); err != nil {
		t.Fatal(err)
	}
	if pubB, err = proto.PublicKey(privB); err != nil {
		t.Fatal(err)
	}
	return
}

func validYAML(t *testing.T) string {
	privA, _, _, pubB := testKeys(t)
	return fmt.Sprintf(`
node:
  name: node-a
  private_key: %q
  listen: 0.0.0.0:51820
interface:
  address: 10.8.0.1/24
peers:
  - name: node-b
    public_key: %q
    endpoint: 203.0.113.20:51820
    allowed_ips: ["10.8.0.2/32", "192.168.2.0/24"]
`, proto.EncodeKey(privA), proto.EncodeKey(pubB))
}

func TestParseDefaults(t *testing.T) {
	c, err := Parse([]byte(validYAML(t)))
	if err != nil {
		t.Fatalf("解析失败: %v", err)
	}
	rt, err := c.Validate()
	if err != nil {
		t.Fatalf("校验失败: %v", err)
	}
	if rt.InterfaceName != "linknet0" || rt.MTU != 1420 {
		t.Fatalf("默认网卡参数错误: %+v", rt)
	}
	if !rt.StatusEnabled || rt.StatusListen != "127.0.0.1:51821" {
		t.Fatalf("默认状态面板参数错误: %+v", rt)
	}
	if rt.LogLevel != "info" || !rt.AutoRoutes {
		t.Fatalf("默认日志/路由参数错误: %+v", rt)
	}
	if len(rt.Peers) != 1 || rt.Peers[0].Keepalive != 25*time.Second {
		t.Fatalf("默认对端参数错误: %+v", rt.Peers)
	}
	if got := rt.Peers[0].AllowedIPs[1].String(); got != "192.168.2.0/24" {
		t.Fatalf("allowed_ips 解析错误: %s", got)
	}
}

func TestParseCustomKeepalive(t *testing.T) {
	c, err := Parse([]byte(validYAML(t) + "    keepalive: 40s\n"))
	if err != nil {
		t.Fatalf("解析失败: %v", err)
	}
	rt, err := c.Validate()
	if err != nil {
		t.Fatalf("校验失败: %v", err)
	}
	if rt.Peers[0].Keepalive != 40*time.Second {
		t.Fatalf("keepalive 未生效: %v", rt.Peers[0].Keepalive)
	}
}

func TestUnknownFieldRejected(t *testing.T) {
	y := strings.Replace(validYAML(t), "node:", "unknown_field: 1\nnode:", 1)
	if _, err := Parse([]byte(y)); err == nil {
		t.Fatal("未知字段应被拒绝")
	}
}

func TestInvalidPrivateKey(t *testing.T) {
	_, _, _, pubB := testKeys(t)
	y := fmt.Sprintf(`
node:
  private_key: "not-a-valid-key"
  listen: 0.0.0.0:51820
interface:
  address: 10.8.0.1/24
peers:
  - public_key: %q
    endpoint: 203.0.113.20:51820
    allowed_ips: ["10.8.0.2/32"]
`, proto.EncodeKey(pubB))
	c, err := Parse([]byte(y))
	if err != nil {
		t.Fatalf("解析失败: %v", err)
	}
	if _, err := c.Validate(); err == nil {
		t.Fatal("非法私钥应被拒绝")
	}
}

func TestDuplicatePeerKey(t *testing.T) {
	privA, _, _, pubB := testKeys(t)
	y := fmt.Sprintf(`
node:
  private_key: %q
  listen: 0.0.0.0:51820
interface:
  address: 10.8.0.1/24
peers:
  - name: p1
    public_key: %q
    endpoint: 203.0.113.1:51820
    allowed_ips: ["10.8.0.2/32"]
  - name: p2
    public_key: %q
    endpoint: 203.0.113.2:51820
    allowed_ips: ["10.8.0.3/32"]
`, proto.EncodeKey(privA), proto.EncodeKey(pubB), proto.EncodeKey(pubB))
	c, err := Parse([]byte(y))
	if err != nil {
		t.Fatalf("解析失败: %v", err)
	}
	if _, err := c.Validate(); err == nil {
		t.Fatal("重复公钥应被拒绝")
	}
}
