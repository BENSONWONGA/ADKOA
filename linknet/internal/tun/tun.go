// Package tun 提供虚拟网卡抽象：Linux 上创建真实 TUN 设备，
// 另含内存设备用于自检与测试（无需 root）。
package tun

import (
	"os"
	"sync"
)

// Device 是虚拟网卡的最小抽象，读写的是完整 IP 报文。
type Device interface {
	Read(p []byte) (int, error)
	Write(p []byte) (int, error)
	Close() error
}

// MemDevice 是内存虚拟网卡：Feed 模拟内核投递出向报文，Packets 读取程序写回内核的报文。
// 用于 linknet selftest 与集成测试。
type MemDevice struct {
	in     chan []byte
	out    chan []byte
	closed chan struct{}
	once   sync.Once
}

// NewMemDevice 创建内存设备，queue 为每个方向最多缓存的报文数。
func NewMemDevice(queue int) *MemDevice {
	if queue <= 0 {
		queue = 64
	}
	return &MemDevice{
		in:     make(chan []byte, queue),
		out:    make(chan []byte, queue),
		closed: make(chan struct{}),
	}
}

// Read 从设备读取一个报文（内核 → 本程序）。
func (m *MemDevice) Read(p []byte) (int, error) {
	select {
	case pkt := <-m.in:
		return copy(p, pkt), nil
	case <-m.closed:
		return 0, os.ErrClosed
	}
}

// Write 向设备写入一个报文（本程序 → 内核）。
func (m *MemDevice) Write(p []byte) (int, error) {
	cp := make([]byte, len(p))
	copy(cp, p)
	select {
	case m.out <- cp:
		return len(p), nil
	case <-m.closed:
		return 0, os.ErrClosed
	}
}

// Feed 注入一个出向 IP 报文，模拟本机内核要发往外部的流量。
func (m *MemDevice) Feed(pkt []byte) error {
	cp := make([]byte, len(pkt))
	copy(cp, pkt)
	select {
	case m.in <- cp:
		return nil
	case <-m.closed:
		return os.ErrClosed
	}
}

// Packets 返回程序写入设备的报文通道。
func (m *MemDevice) Packets() <-chan []byte {
	return m.out
}

// Close 关闭设备。
func (m *MemDevice) Close() error {
	m.once.Do(func() { close(m.closed) })
	return nil
}
