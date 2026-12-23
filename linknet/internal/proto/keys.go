package proto

import (
	"bytes"
	"crypto/ecdh"
	"crypto/rand"
	"encoding/base64"
	"errors"
	"fmt"
	"strings"
)

// KeySize 是 X25519 公私钥的字节长度。
const KeySize = 32

// ErrInvalidKey 表示密钥格式非法。
var ErrInvalidKey = errors.New("linknet: 密钥必须是 32 字节的 base64 字符串")

// GeneratePrivateKey 生成一把 X25519 私钥。
func GeneratePrivateKey() ([KeySize]byte, error) {
	var out [KeySize]byte
	k, err := ecdh.X25519().GenerateKey(rand.Reader)
	if err != nil {
		return out, fmt.Errorf("linknet: 生成密钥失败: %w", err)
	}
	copy(out[:], k.Bytes())
	return out, nil
}

// PublicKey 由私钥推导公钥。
func PublicKey(priv [KeySize]byte) ([KeySize]byte, error) {
	var out [KeySize]byte
	k, err := ecdh.X25519().NewPrivateKey(priv[:])
	if err != nil {
		return out, fmt.Errorf("linknet: 私钥无效: %w", err)
	}
	copy(out[:], k.PublicKey().Bytes())
	return out, nil
}

// EncodeKey 将密钥编码为 base64（便于写入配置文件）。
func EncodeKey(k [KeySize]byte) string {
	return base64.StdEncoding.EncodeToString(k[:])
}

// DecodeKey 解析 base64 编码的 32 字节密钥。
func DecodeKey(s string) ([KeySize]byte, error) {
	var out [KeySize]byte
	b, err := base64.StdEncoding.DecodeString(strings.TrimSpace(s))
	if err != nil || len(b) != KeySize {
		return out, ErrInvalidKey
	}
	var zero [KeySize]byte
	if bytes.Equal(b, zero[:]) {
		return out, ErrInvalidKey
	}
	copy(out[:], b)
	return out, nil
}
