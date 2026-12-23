package status

import (
	"context"
	"encoding/json"
	"io"
	"log/slog"
	"net"
	"net/http"
	"net/netip"
	"strings"
	"testing"
	"time"

	"linknet/internal/engine"
	"linknet/internal/proto"
	"linknet/internal/tun"
)

func TestStatusEndpoint(t *testing.T) {
	priv, err := proto.GeneratePrivateKey()
	if err != nil {
		t.Fatal(err)
	}
	peerPriv, err := proto.GeneratePrivateKey()
	if err != nil {
		t.Fatal(err)
	}
	peerPub, err := proto.PublicKey(peerPriv)
	if err != nil {
		t.Fatal(err)
	}
	logger := slog.New(slog.NewTextHandler(io.Discard, nil))

	dev := tun.NewMemDevice(8)
	eng, err := engine.New(engine.Options{
		NodeName:         "status-test",
		InterfaceName:    "mem0",
		InterfaceAddress: "10.77.0.1/32",
		PrivateKey:       priv,
		ListenAddr:       &net.UDPAddr{IP: net.IPv4(127, 0, 0, 1), Port: 0},
		Logger:           logger,
	}, []engine.PeerConfig{{
		Name:       "peer",
		PublicKey:  peerPub,
		Endpoint:   &net.UDPAddr{IP: net.IPv4(127, 0, 0, 1), Port: 9},
		AllowedIPs: []netip.Prefix{netip.MustParsePrefix("10.77.0.2/32")},
	}}, dev)
	if err != nil {
		t.Fatalf("创建引擎失败: %v", err)
	}

	ctx, cancel := context.WithCancel(context.Background())
	defer cancel()
	go func() { _ = eng.Run(ctx) }()

	l, err := net.Listen("tcp", "127.0.0.1:0")
	if err != nil {
		t.Fatal(err)
	}
	addr := l.Addr().String()
	_ = l.Close()
	go func() { _ = Serve(ctx, addr, eng) }()

	var resp *http.Response
	deadline := time.Now().Add(3 * time.Second)
	for time.Now().Before(deadline) {
		resp, err = http.Get("http://" + addr + "/api/status")
		if err == nil {
			break
		}
		time.Sleep(20 * time.Millisecond)
	}
	if err != nil {
		t.Fatalf("状态接口不可用: %v", err)
	}
	defer resp.Body.Close()

	var st engine.Status
	if err := json.NewDecoder(resp.Body).Decode(&st); err != nil {
		t.Fatalf("解析状态 JSON 失败: %v", err)
	}
	if st.Node != "status-test" || st.Interface != "mem0" {
		t.Fatalf("状态内容异常: %+v", st)
	}
	if len(st.Peers) != 1 || st.Peers[0].Name != "peer" {
		t.Fatalf("对端状态异常: %+v", st.Peers)
	}

	pageResp, err := http.Get("http://" + addr + "/")
	if err != nil {
		t.Fatalf("状态页面不可用: %v", err)
	}
	defer pageResp.Body.Close()
	body, err := io.ReadAll(pageResp.Body)
	if err != nil {
		t.Fatal(err)
	}
	if !strings.Contains(string(body), "linknet 状态") {
		t.Fatalf("状态页面内容异常")
	}
}
