// linknet 是一个面向双公网 IP 场景的点对点组网工具。
package main

import (
	"bytes"
	"context"
	"encoding/json"
	"flag"
	"fmt"
	"io"
	"log/slog"
	"net"
	"net/http"
	"os"
	"os/signal"
	"strings"
	"syscall"
	"text/tabwriter"
	"time"

	"linknet/internal/config"
	"linknet/internal/engine"
	"linknet/internal/ifconfig"
	"linknet/internal/proto"
	"linknet/internal/status"
	"linknet/internal/tun"
)

const defaultConfig = "/etc/linknet/config.yaml"

var version = "dev"

func main() {
	if len(os.Args) < 2 {
		usage()
		os.Exit(2)
	}
	var err error
	switch os.Args[1] {
	case "up":
		err = cmdUp(os.Args[2:])
	case "status":
		err = cmdStatus(os.Args[2:])
	case "check":
		err = cmdCheck(os.Args[2:])
	case "genkey":
		err = cmdGenKey(os.Args[2:])
	case "selftest":
		err = cmdSelftest(os.Args[2:])
	case "version", "-v", "--version":
		fmt.Printf("linknet %s\n", version)
	case "help", "-h", "--help":
		usage()
	default:
		fmt.Fprintf(os.Stderr, "未知子命令: %s\n\n", os.Args[1])
		usage()
		os.Exit(2)
	}
	if err != nil {
		fmt.Fprintf(os.Stderr, "错误: %v\n", err)
		os.Exit(1)
	}
}

func usage() {
	fmt.Fprint(os.Stderr, `linknet - 双公网 IP 点对点组网工具

用法:
  linknet up       -c /etc/linknet/config.yaml    启动组网（需要 root）
  linknet status   -c config.yaml [--json]        查看运行状态
  linknet check    -c config.yaml                 校验配置并输出本机公钥
  linknet genkey                                  生成一对新密钥
  linknet selftest                                本机双端加密链路自检（无需 root）
  linknet version                                 显示版本
`)
}

func cmdGenKey(args []string) error {
	fs := flag.NewFlagSet("genkey", flag.ExitOnError)
	fs.Parse(args)

	priv, err := proto.GeneratePrivateKey()
	if err != nil {
		return err
	}
	pub, err := proto.PublicKey(priv)
	if err != nil {
		return err
	}
	fmt.Println("# 本机私钥：写入本节点 node.private_key，不要外传")
	fmt.Printf("private_key: %q\n", proto.EncodeKey(priv))
	fmt.Println()
	fmt.Println("# 本机公钥：写入对端配置的 peers[].public_key")
	fmt.Printf("public_key: %q\n", proto.EncodeKey(pub))
	return nil
}

func cmdCheck(args []string) error {
	fs := flag.NewFlagSet("check", flag.ExitOnError)
	cfgPath := fs.String("c", defaultConfig, "配置文件路径")
	fs.Parse(args)

	cfg, err := config.Load(*cfgPath)
	if err != nil {
		return err
	}
	rt, err := cfg.Validate()
	if err != nil {
		return err
	}
	if _, err := net.ResolveUDPAddr("udp", rt.ListenAddr); err != nil {
		return fmt.Errorf("node.listen %q 无法解析: %w", rt.ListenAddr, err)
	}
	for _, p := range rt.Peers {
		if _, err := net.ResolveUDPAddr("udp", p.Endpoint); err != nil {
			return fmt.Errorf("peers[%s].endpoint %q 无法解析: %w", p.Name, p.Endpoint, err)
		}
	}

	fmt.Println("配置有效:", *cfgPath)
	fmt.Println("节点名称:", rt.NodeName)
	fmt.Println("本机公钥:", proto.EncodeKey(rt.PublicKey))
	fmt.Printf("监听地址: %s\n", rt.ListenAddr)
	fmt.Printf("虚拟网卡: %s  %s  mtu=%d\n", rt.InterfaceName, rt.Address, rt.MTU)
	fmt.Printf("状态面板: %s（enabled=%v）\n", rt.StatusListen, rt.StatusEnabled)
	for _, p := range rt.Peers {
		ips := make([]string, 0, len(p.AllowedIPs))
		for _, pref := range p.AllowedIPs {
			ips = append(ips, pref.String())
		}
		fmt.Printf("对端 %-12s endpoint=%-24s allowed=%s\n", p.Name, p.Endpoint, strings.Join(ips, ","))
	}
	return nil
}

func cmdUp(args []string) error {
	fs := flag.NewFlagSet("up", flag.ExitOnError)
	cfgPath := fs.String("c", defaultConfig, "配置文件路径")
	verbose := fs.Bool("v", false, "输出调试日志")
	fs.Parse(args)

	cfg, err := config.Load(*cfgPath)
	if err != nil {
		return err
	}
	rt, err := cfg.Validate()
	if err != nil {
		return err
	}
	logger := newLogger(rt.LogLevel, *verbose)
	slog.SetDefault(logger)

	listenAddr, err := net.ResolveUDPAddr("udp", rt.ListenAddr)
	if err != nil {
		return fmt.Errorf("node.listen %q 无法解析: %w", rt.ListenAddr, err)
	}
	peers := make([]engine.PeerConfig, 0, len(rt.Peers))
	for _, p := range rt.Peers {
		endpoint, err := net.ResolveUDPAddr("udp", p.Endpoint)
		if err != nil {
			return fmt.Errorf("peers[%s].endpoint %q 无法解析: %w", p.Name, p.Endpoint, err)
		}
		peers = append(peers, engine.PeerConfig{
			Name:         p.Name,
			PublicKey:    p.PublicKey,
			PresharedKey: p.PresharedKey,
			Endpoint:     endpoint,
			AllowedIPs:   p.AllowedIPs,
			Keepalive:    p.Keepalive,
		})
	}

	dev, err := tun.Create(rt.InterfaceName)
	if err != nil {
		return err
	}
	defer dev.Close()

	var routes []string
	if rt.AutoRoutes {
		for _, p := range rt.Peers {
			for _, pref := range p.AllowedIPs {
				if pref.Bits() == 0 {
					logger.Warn("跳过默认路由（0 位前缀），请自行管理路由", "peer", p.Name, "prefix", pref.String())
					continue
				}
				routes = append(routes, pref.String())
			}
		}
	}
	if err := ifconfig.Configure(rt.InterfaceName, rt.Address, rt.MTU, routes); err != nil {
		return err
	}

	eng, err := engine.New(engine.Options{
		NodeName:         rt.NodeName,
		InterfaceName:    rt.InterfaceName,
		InterfaceAddress: rt.Address,
		PrivateKey:       rt.PrivateKey,
		ListenAddr:       listenAddr,
		MTU:              rt.MTU,
		Logger:           logger,
	}, peers, dev)
	if err != nil {
		return err
	}

	ctx, stop := signal.NotifyContext(context.Background(), os.Interrupt, syscall.SIGTERM)
	defer stop()

	logger.Info("虚拟网卡已就绪", "name", rt.InterfaceName, "address", rt.Address, "mtu", rt.MTU)
	if rt.StatusEnabled {
		go func() {
			if err := status.Serve(ctx, rt.StatusListen, eng); err != nil {
				logger.Error("状态服务退出", "err", err)
			}
		}()
		logger.Info("状态面板已启动", "url", fmt.Sprintf("http://%s/", rt.StatusListen))
	}
	return eng.Run(ctx)
}

func cmdStatus(args []string) error {
	fs := flag.NewFlagSet("status", flag.ExitOnError)
	cfgPath := fs.String("c", defaultConfig, "配置文件路径")
	asJSON := fs.Bool("json", false, "以 JSON 输出")
	fs.Parse(args)

	cfg, err := config.Load(*cfgPath)
	if err != nil {
		return err
	}
	rt, err := cfg.Validate()
	if err != nil {
		return err
	}
	if !rt.StatusEnabled {
		return fmt.Errorf("配置中已禁用状态面板（status.enabled=false）")
	}
	url, err := statusURL(rt.StatusListen)
	if err != nil {
		return err
	}

	client := &http.Client{Timeout: 3 * time.Second}
	resp, err := client.Get(url)
	if err != nil {
		return fmt.Errorf("无法连接本地状态服务 %s: %w（linknet up 是否在运行？）", url, err)
	}
	defer resp.Body.Close()
	if resp.StatusCode != http.StatusOK {
		return fmt.Errorf("状态服务返回 HTTP %d", resp.StatusCode)
	}
	body, err := io.ReadAll(resp.Body)
	if err != nil {
		return err
	}
	if *asJSON {
		var buf bytes.Buffer
		if err := json.Indent(&buf, body, "", "  "); err != nil {
			fmt.Println(string(body))
			return nil
		}
		fmt.Println(buf.String())
		return nil
	}

	var st engine.Status
	if err := json.Unmarshal(body, &st); err != nil {
		return fmt.Errorf("解析状态响应失败: %w", err)
	}
	printStatus(st)
	return nil
}

func statusURL(listen string) (string, error) {
	host, port, err := net.SplitHostPort(listen)
	if err != nil {
		return "", fmt.Errorf("status.listen %q 无效: %w", listen, err)
	}
	if host == "" || host == "0.0.0.0" || host == "::" {
		host = "127.0.0.1"
	}
	return "http://" + net.JoinHostPort(host, port) + "/api/status", nil
}

func printStatus(st engine.Status) {
	w := tabwriter.NewWriter(os.Stdout, 0, 4, 2, ' ', 0)
	fmt.Fprintf(w, "节点\t%s\t接口\t%s %s\t监听\t%s\t运行\t%s\n",
		st.Node, st.Interface, st.Address, st.Listen, formatUptime(st.UptimeSeconds))
	fmt.Fprintln(w, "对端\t端点\t状态\t最近握手\t接收\t发送\t错误/丢弃")
	for _, p := range st.Peers {
		state := "等待握手"
		if p.Connected {
			state = "已连接"
		}
		age := "—"
		if p.HandshakeAgeSecs != nil {
			age = fmt.Sprintf("%d 秒前", *p.HandshakeAgeSecs)
		}
		fmt.Fprintf(w, "%s\t%s\t%s\t%s\t%s\t%s\t%d/%d\n",
			p.Name, p.Endpoint, state, age,
			formatBytes(p.RxBytes), formatBytes(p.TxBytes),
			p.RxErrors, p.TxDropped)
	}
	w.Flush()
}

func formatUptime(seconds int64) string {
	d := seconds / 86400
	h := seconds % 86400 / 3600
	m := seconds % 3600 / 60
	s := seconds % 60
	switch {
	case d > 0:
		return fmt.Sprintf("%d 天 %d 小时", d, h)
	case h > 0:
		return fmt.Sprintf("%d 小时 %d 分", h, m)
	case m > 0:
		return fmt.Sprintf("%d 分 %d 秒", m, s)
	default:
		return fmt.Sprintf("%d 秒", s)
	}
}

func formatBytes(n uint64) string {
	const unit = 1024
	if n < unit {
		return fmt.Sprintf("%d B", n)
	}
	div, exp := uint64(unit), 0
	for v := n / unit; v >= unit && exp < 4; v /= unit {
		div *= unit
		exp++
	}
	return fmt.Sprintf("%.1f %cB", float64(n)/float64(div), "KMGTP"[exp])
}

func newLogger(levelName string, verbose bool) *slog.Logger {
	level := slog.LevelInfo
	switch levelName {
	case "debug":
		level = slog.LevelDebug
	case "warn":
		level = slog.LevelWarn
	case "error":
		level = slog.LevelError
	}
	if verbose {
		level = slog.LevelDebug
	}
	return slog.New(slog.NewTextHandler(os.Stderr, &slog.HandlerOptions{Level: level}))
}
