package engine

import (
	"net/netip"
	"sort"
)

type route struct {
	prefix netip.Prefix
	peer   *peer
}

// router 保存所有对端的 allowed_ips，按前缀长度降序做最长前缀匹配。
type router struct {
	routes []route
}

func newRouter(peers []*peer) *router {
	r := &router{}
	for _, p := range peers {
		for _, pref := range p.allowed {
			r.routes = append(r.routes, route{prefix: pref, peer: p})
		}
	}
	sort.SliceStable(r.routes, func(i, j int) bool {
		return r.routes[i].prefix.Bits() > r.routes[j].prefix.Bits()
	})
	return r
}

func (r *router) match(addr netip.Addr) *peer {
	for _, rt := range r.routes {
		if rt.prefix.Contains(addr) {
			return rt.peer
		}
	}
	return nil
}
