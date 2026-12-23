//go:build !linux

package ifconfig

import "errors"

// Configure 在当前平台尚未实现网卡配置。
func Configure(name, address string, mtu int, routes []string) error {
	return errors.New("linknet: 当前构建暂不支持该平台的网卡配置（目前仅支持 Linux）")
}
