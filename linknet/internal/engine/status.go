package engine

import (
	"time"

	"linknet/internal/proto"
)

// Status 是引擎的只读快照，用于状态面板与 linknet status 命令。
type Status struct {
	Node          string       `json:"node"`
	Interface     string       `json:"interface,omitempty"`
	Address       string       `json:"address,omitempty"`
	Listen        string       `json:"listen"`
	MTU           int          `json:"mtu"`
	UptimeSeconds int64        `json:"uptime_seconds"`
	Peers         []PeerStatus `json:"peers"`
}

// PeerStatus 是单个对端的运行状态。
type PeerStatus struct {
	Name             string   `json:"name"`
	Endpoint         string   `json:"endpoint"`
	PublicKey        string   `json:"public_key"`
	AllowedIPs       []string `json:"allowed_ips"`
	Connected        bool     `json:"connected"`
	LastHandshake    string   `json:"last_handshake,omitempty"`
	HandshakeAgeSecs *int64   `json:"handshake_age_seconds,omitempty"`
	RxBytes          uint64   `json:"rx_bytes"`
	TxBytes          uint64   `json:"tx_bytes"`
	RxPackets        uint64   `json:"rx_packets"`
	TxPackets        uint64   `json:"tx_packets"`
	RxErrors         uint64   `json:"rx_errors"`
	TxDropped        uint64   `json:"tx_dropped"`
}

// Status 返回当前运行状态快照。
func (e *Engine) Status() Status {
	st := Status{
		Node:          e.opts.NodeName,
		Interface:     e.opts.InterfaceName,
		Address:       e.opts.InterfaceAddress,
		MTU:           e.opts.MTU,
		UptimeSeconds: int64(time.Since(e.start).Seconds()),
	}
	if addr := e.LocalAddr(); addr != nil {
		st.Listen = addr.String()
	}
	now := time.Now()
	for _, p := range e.peers {
		p.mu.Lock()
		connected := p.current != nil
		p.mu.Unlock()

		ps := PeerStatus{
			Name:      p.name,
			Endpoint:  p.endpoint.String(),
			PublicKey: proto.EncodeKey(p.pub),
			Connected: connected,
			RxBytes:   p.rxBytes.Load(),
			TxBytes:   p.txBytes.Load(),
			RxPackets: p.rxPackets.Load(),
			TxPackets: p.txPackets.Load(),
			RxErrors:  p.rxErrors.Load(),
			TxDropped: p.txDropped.Load(),
		}
		for _, pref := range p.allowed {
			ps.AllowedIPs = append(ps.AllowedIPs, pref.String())
		}
		if ns := p.lastHandshake.Load(); ns > 0 {
			tm := time.Unix(0, ns)
			ps.LastHandshake = tm.Format(time.RFC3339)
			age := int64(now.Sub(tm).Seconds())
			if age < 0 {
				age = 0
			}
			ps.HandshakeAgeSecs = &age
		}
		st.Peers = append(st.Peers, ps)
	}
	return st
}
