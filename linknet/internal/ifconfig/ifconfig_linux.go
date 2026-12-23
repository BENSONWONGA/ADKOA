//go:build linux

// Package ifconfig 调用 iproute2 配置虚拟网卡地址、MTU 与路由。
package ifconfig

import (
	"fmt"
	"os/exec"
	"strconv"
	"strings"
)

// Configure 配置网卡：地址、MTU、启用，并添加对端路由。
func Configure(name, address string, mtu int, routes []string) error {
	steps := [][]string{
		{"addr", "replace", address, "dev", name},
		{"link", "set", "dev", name, "mtu", strconv.Itoa(mtu)},
		{"link", "set", "dev", name, "up"},
	}
	for _, args := range steps {
		if _, err := ip(args...); err != nil {
			return err
		}
	}
	for _, r := range routes {
		if _, err := ip("route", "replace", r, "dev", name); err != nil {
			return err
		}
	}
	return nil
}

func ip(args ...string) (string, error) {
	cmd := exec.Command("ip", args...)
	out, err := cmd.CombinedOutput()
	if err != nil {
		return string(out), fmt.Errorf("linknet: 执行 ip %s 失败: %w: %s",
			strings.Join(args, " "), err, strings.TrimSpace(string(out)))
	}
	return string(out), nil
}
