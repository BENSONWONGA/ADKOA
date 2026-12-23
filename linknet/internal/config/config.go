// Package config 负责 linknet 的 YAML 配置读取、默认值与校验。
package config

import (
	"bytes"
	"fmt"
	"net/netip"
	"os"
	"strings"
	"time"

	"gopkg.in/yaml.v3"

	"linknet/internal/proto"
)

// Duration 支持 "25s"、"1m30s" 这类带单位的时长写法。
type Duration struct {
	time.Duration
}

// UnmarshalYAML 实现 yaml 自定义解析。
func (d *Duration) UnmarshalYAML(node *yaml.Node) error {
	var s string
	if err := node.Decode(&s); err == nil {
		if strings.TrimSpace(s) == "" {
			return nil
		}
		v, err := time.ParseDuration(s)
		if err != nil {
			return fmt.Errorf("非法时长 %q（示例：25s、2m）", s)
		}
		d.Duration = v
		return nil
	}
	var seconds int64
	if err := node.Decode(&seconds); err == nil {
		d.Duration = time.Duration(seconds) * time.Second
		return nil
	}
	return fmt.Errorf("非法时长格式")
}

// Config 是配置文件结构。
type Config struct {
	Node      NodeConfig      `yaml:"node"`
	Interface InterfaceConfig `yaml:"interface"`
	Peers     []PeerConfig    `yaml:"peers"`
	Status    StatusConfig    `yaml:"status"`
	LogLevel  string          `yaml:"log_level"`
}

// NodeConfig 是本节点身份。
type NodeConfig struct {
	Name       string `yaml:"name"`
	PrivateKey string `yaml:"private_key"`
	Listen     string `yaml:"listen"`
}

// InterfaceConfig 是虚拟网卡参数。
type InterfaceConfig struct {
	Name       string `yaml:"name"`
	Address    string `yaml:"address"`
	MTU        int    `yaml:"mtu"`
	AutoRoutes *bool  `yaml:"auto_routes"`
}

// PeerConfig 是对端节点参数。
type PeerConfig struct {
	Name         string   `yaml:"name"`
	PublicKey    string   `yaml:"public_key"`
	Endpoint     string   `yaml:"endpoint"`
	PresharedKey string   `yaml:"preshared_key"`
	AllowedIPs   []string `yaml:"allowed_ips"`
	Keepalive    Duration `yaml:"keepalive"`
}

// StatusConfig 是只读状态面板参数。
type StatusConfig struct {
	Listen  string `yaml:"listen"`
	Enabled *bool  `yaml:"enabled"`
}

// Runtime 是校验完成、可直接用于启动的配置。
type Runtime struct {
	NodeName      string
	PrivateKey    [proto.KeySize]byte
	PublicKey     [proto.KeySize]byte
	ListenAddr    string
	InterfaceName string
	Address       string
	MTU           int
	AutoRoutes    bool
	StatusListen  string
	StatusEnabled bool
	LogLevel      string
	Peers         []PeerRuntime
}

// PeerRuntime 是校验完成的对端配置。
type PeerRuntime struct {
	Name         string
	PublicKey    [proto.KeySize]byte
	PresharedKey [proto.KeySize]byte
	Endpoint     string
	AllowedIPs   []netip.Prefix
	Keepalive    time.Duration
}

// Load 读取并解析配置文件（严格模式，未知字段会报错）。
func Load(path string) (*Config, error) {
	data, err := os.ReadFile(path)
	if err != nil {
		return nil, fmt.Errorf("linknet: 读取配置 %s 失败: %w", path, err)
	}
	return Parse(data)
}

// Parse 解析 YAML 配置内容。
func Parse(data []byte) (*Config, error) {
	var c Config
	dec := yaml.NewDecoder(bytes.NewReader(data))
	dec.KnownFields(true)
	if err := dec.Decode(&c); err != nil {
		return nil, fmt.Errorf("linknet: 解析配置失败: %w", err)
	}
	return &c, nil
}

// Validate 校验配置并补齐默认值。
func (c *Config) Validate() (*Runtime, error) {
	rt := &Runtime{}

	if strings.TrimSpace(c.Node.Name) == "" {
		host, err := os.Hostname()
		if err != nil || host == "" {
			host = "linknet-node"
		}
		c.Node.Name = host
	}
	rt.NodeName = c.Node.Name

	priv, err := proto.DecodeKey(c.Node.PrivateKey)
	if err != nil {
		return nil, fmt.Errorf("node.private_key 无效: 请先执行 linknet genkey 生成密钥")
	}
	pub, err := proto.PublicKey(priv)
	if err != nil {
		return nil, err
	}
	rt.PrivateKey, rt.PublicKey = priv, pub

	if strings.TrimSpace(c.Node.Listen) == "" {
		return nil, fmt.Errorf("node.listen 不能为空（示例：0.0.0.0:51820）")
	}
	rt.ListenAddr = c.Node.Listen

	rt.InterfaceName = c.Interface.Name
	if rt.InterfaceName == "" {
		rt.InterfaceName = "linknet0"
	}
	if len(rt.InterfaceName) >= 16 {
		return nil, fmt.Errorf("interface.name %q 过长（Linux 接口名最多 15 字节）", rt.InterfaceName)
	}

	if strings.TrimSpace(c.Interface.Address) == "" {
		return nil, fmt.Errorf("interface.address 不能为空（示例：10.8.0.1/24）")
	}
	addr := strings.TrimSpace(c.Interface.Address)
	if !strings.Contains(addr, "/") {
		ip, err := netip.ParseAddr(addr)
		if err != nil {
			return nil, fmt.Errorf("interface.address %q 不是合法的 IP 或 CIDR", addr)
		}
		if ip.Is4() {
			addr += "/32"
		} else {
			addr += "/128"
		}
	}
	if _, err := netip.ParsePrefix(addr); err != nil {
		return nil, fmt.Errorf("interface.address %q 不是合法的 CIDR: %w", c.Interface.Address, err)
	}
	rt.Address = addr

	rt.MTU = c.Interface.MTU
	if rt.MTU == 0 {
		rt.MTU = 1420
	}
	if rt.MTU < 576 || rt.MTU > 9000 {
		return nil, fmt.Errorf("interface.mtu %d 超出合理范围（576–9000）", rt.MTU)
	}
	rt.AutoRoutes = true
	if c.Interface.AutoRoutes != nil {
		rt.AutoRoutes = *c.Interface.AutoRoutes
	}

	rt.StatusListen = c.Status.Listen
	if rt.StatusListen == "" {
		rt.StatusListen = "127.0.0.1:51821"
	}
	rt.StatusEnabled = true
	if c.Status.Enabled != nil {
		rt.StatusEnabled = *c.Status.Enabled
	}

	rt.LogLevel = strings.ToLower(strings.TrimSpace(c.LogLevel))
	switch rt.LogLevel {
	case "":
		rt.LogLevel = "info"
	case "debug", "info", "warn", "error":
	default:
		return nil, fmt.Errorf("log_level %q 无效（可选 debug/info/warn/error）", c.LogLevel)
	}

	if len(c.Peers) == 0 {
		return nil, fmt.Errorf("至少需要配置一个 peers 节点")
	}
	seen := make(map[[proto.KeySize]byte]string, len(c.Peers))
	for i, pc := range c.Peers {
		pr := PeerRuntime{
			Name:      pc.Name,
			Endpoint:  strings.TrimSpace(pc.Endpoint),
			Keepalive: pc.Keepalive.Duration,
		}
		if pr.Name == "" {
			pr.Name = fmt.Sprintf("peer-%d", i+1)
		}
		pubKey, err := proto.DecodeKey(pc.PublicKey)
		if err != nil {
			return nil, fmt.Errorf("peers[%s].public_key 无效: %w", pr.Name, err)
		}
		if pubKey == rt.PublicKey {
			return nil, fmt.Errorf("peers[%s].public_key 与本节点公钥相同", pr.Name)
		}
		if other, ok := seen[pubKey]; ok {
			return nil, fmt.Errorf("peers[%s] 与 peers[%s] 公钥重复", pr.Name, other)
		}
		seen[pubKey] = pr.Name
		pr.PublicKey = pubKey

		if strings.TrimSpace(pc.PresharedKey) != "" {
			psk, err := proto.DecodeKey(pc.PresharedKey)
			if err != nil {
				return nil, fmt.Errorf("peers[%s].preshared_key 无效: %w", pr.Name, err)
			}
			pr.PresharedKey = psk
		}

		if pr.Endpoint == "" {
			return nil, fmt.Errorf("peers[%s].endpoint 不能为空（示例：203.0.113.20:51820）", pr.Name)
		}
		if !strings.Contains(pr.Endpoint, ":") {
			return nil, fmt.Errorf("peers[%s].endpoint 必须带端口（示例：203.0.113.20:51820）", pr.Name)
		}

		if len(pc.AllowedIPs) == 0 {
			return nil, fmt.Errorf("peers[%s].allowed_ips 不能为空（示例：10.8.0.2/32）", pr.Name)
		}
		for _, s := range pc.AllowedIPs {
			pref, err := netip.ParsePrefix(strings.TrimSpace(s))
			if err != nil {
				return nil, fmt.Errorf("peers[%s].allowed_ips %q 不是合法 CIDR: %w", pr.Name, s, err)
			}
			pr.AllowedIPs = append(pr.AllowedIPs, pref.Masked())
		}

		if pr.Keepalive <= 0 {
			pr.Keepalive = 25 * time.Second
		}
		rt.Peers = append(rt.Peers, pr)
	}
	return rt, nil
}
