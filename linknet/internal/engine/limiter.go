package engine

import (
	"math"
	"net/netip"
	"sync"
	"time"
)

const (
	limiterRate  = 20.0 // 每秒补充的令牌数
	limiterBurst = 60.0 // 突发上限
	limiterGC    = 10 * time.Minute
)

// sourceLimiter 按来源 IP 对握手报文做令牌桶限速，降低伪造报文带来的 CPU 消耗。
type sourceLimiter struct {
	mu      sync.Mutex
	buckets map[netip.Addr]*tokenBucket
	lastGC  time.Time
}

type tokenBucket struct {
	tokens float64
	last   time.Time
}

func newSourceLimiter(now time.Time) *sourceLimiter {
	return &sourceLimiter{buckets: make(map[netip.Addr]*tokenBucket), lastGC: now}
}

func (l *sourceLimiter) allow(addr netip.Addr, now time.Time) bool {
	l.mu.Lock()
	defer l.mu.Unlock()

	b := l.buckets[addr]
	if b == nil {
		b = &tokenBucket{tokens: limiterBurst, last: now}
		l.buckets[addr] = b
	}
	if elapsed := now.Sub(b.last).Seconds(); elapsed > 0 {
		b.tokens = math.Min(limiterBurst, b.tokens+elapsed*limiterRate)
		b.last = now
	}
	if now.Sub(l.lastGC) > limiterGC {
		l.lastGC = now
		for a, bb := range l.buckets {
			if now.Sub(bb.last) > limiterGC {
				delete(l.buckets, a)
			}
		}
	}
	if b.tokens < 1 {
		return false
	}
	b.tokens--
	return true
}
