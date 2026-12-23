package proto

import (
	"crypto/hmac"
	"crypto/sha256"
)

// hkdfExtract 实现 RFC 5869 的 HKDF-Extract（HMAC-SHA256）。
func hkdfExtract(salt, ikm []byte) []byte {
	if len(salt) == 0 {
		salt = make([]byte, sha256.Size)
	}
	mac := hmac.New(sha256.New, salt)
	mac.Write(ikm)
	return mac.Sum(nil)
}

// hkdfExpand 实现 RFC 5869 的 HKDF-Expand（HMAC-SHA256）。
func hkdfExpand(prk []byte, info string, length int) []byte {
	out := make([]byte, 0, length+sha256.Size)
	var block []byte
	for counter := byte(1); len(out) < length; counter++ {
		mac := hmac.New(sha256.New, prk)
		mac.Write(block)
		mac.Write([]byte(info))
		mac.Write([]byte{counter})
		block = mac.Sum(nil)
		out = append(out, block...)
	}
	return out[:length]
}
