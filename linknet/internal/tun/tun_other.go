//go:build !linux

package tun

import "errors"

// Create 在当前平台尚未实现真实 TUN 设备；仅支持内存设备与编译。
func Create(name string) (Device, error) {
	return nil, errors.New("linknet: 当前构建暂不支持该平台的 TUN 设备（目前仅支持 Linux）")
}
