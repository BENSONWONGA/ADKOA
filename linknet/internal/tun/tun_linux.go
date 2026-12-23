//go:build linux

package tun

import (
	"bytes"
	"fmt"
	"os"
	"syscall"
	"unsafe"
)

const (
	tunSetIFF = 0x400454ca
	iffTun    = 0x0001
	iffNoPI   = 0x1000
)

// ifreq 对应 Linux 内核的 struct ifreq（用于 TUNSETIFF）。
type ifreq struct {
	Name  [16]byte
	Flags uint16
	_     [22]byte
}

type linuxDevice struct {
	f    *os.File
	name string
}

// Create 创建一个 TUN 虚拟网卡。需要 root 或 CAP_NET_ADMIN 权限。
// name 为空时使用默认名 linknet0。
func Create(name string) (Device, error) {
	if name == "" {
		name = "linknet0"
	}
	if len(name) >= 16 {
		return nil, fmt.Errorf("linknet: 接口名 %q 过长（最多 15 字节）", name)
	}
	// 以非阻塞方式打开：让 Go 运行时把 TUN 交给 epoll 管理，
	// 这样 Close 能可靠唤醒阻塞中的 Read。
	f, err := os.OpenFile("/dev/net/tun", os.O_RDWR|syscall.O_NONBLOCK, 0)
	if err != nil {
		return nil, fmt.Errorf("linknet: 打开 /dev/net/tun 失败（需要 root 或 CAP_NET_ADMIN 权限）: %w", err)
	}

	var req ifreq
	copy(req.Name[:], name)
	req.Flags = iffTun | iffNoPI

	raw, err := f.SyscallConn()
	if err != nil {
		_ = f.Close()
		return nil, err
	}
	var ioctlErr syscall.Errno
	if err := raw.Control(func(fd uintptr) {
		_, _, errno := syscall.Syscall(syscall.SYS_IOCTL, fd, uintptr(tunSetIFF), uintptr(unsafe.Pointer(&req)))
		ioctlErr = errno
	}); err != nil {
		_ = f.Close()
		return nil, err
	}
	if ioctlErr != 0 {
		_ = f.Close()
		if ioctlErr == syscall.EPERM {
			return nil, fmt.Errorf("linknet: 创建 TUN 设备需要 root 或 CAP_NET_ADMIN 权限: %w", ioctlErr)
		}
		return nil, fmt.Errorf("linknet: 创建 TUN 设备失败: %w", ioctlErr)
	}

	actual := string(bytes.TrimRight(req.Name[:], "\x00"))
	return &linuxDevice{f: f, name: actual}, nil
}

func (d *linuxDevice) Read(p []byte) (int, error) {
	return d.f.Read(p)
}

func (d *linuxDevice) Write(p []byte) (int, error) {
	return d.f.Write(p)
}

func (d *linuxDevice) Close() error {
	return d.f.Close()
}
