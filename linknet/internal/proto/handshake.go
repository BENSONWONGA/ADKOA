// Package proto 实现 linknet 的点对点加密协议：
// 基于 X25519 静态/临时密钥交换、HKDF-SHA256 密钥派生与 AES-256-GCM 认证加密。
//
// 报文格式（小端无关，网络字节序）：
//
//	握手请求  [1B 类型=1][32B 发起方临时公钥][32B 发起方静态公钥][12B nonce][24B 密文+tag]
//	握手响应  [1B 类型=2][32B 响应方静态公钥][32B 响应方临时公钥][12B nonce][16B tag]
//	数据报文  [1B 类型=3][8B 会话 ID][8B 计数器][密文+tag]
package proto

import (
	"bytes"
	"crypto/aes"
	"crypto/cipher"
	"crypto/ecdh"
	"crypto/rand"
	"crypto/sha256"
	"encoding/binary"
	"errors"
	"fmt"
	"time"
)

const (
	// MsgInit 是握手请求报文类型。
	MsgInit byte = 1
	// MsgResp 是握手响应报文类型。
	MsgResp byte = 2
	// MsgData 是数据报文类型。
	MsgData byte = 3

	// SidSize 是会话 ID 的字节长度。
	SidSize = 8
	// TagSize 是 AES-GCM 认证标签的字节长度。
	TagSize = 16
	// NonceSize 是 AES-GCM nonce 的字节长度。
	NonceSize = 12

	// InitMsgLen 是握手请求的固定长度。
	InitMsgLen = 1 + 2*KeySize + NonceSize + 8 + TagSize
	// RespMsgLen 是握手响应的固定长度。
	RespMsgLen = 1 + 2*KeySize + NonceSize + TagSize

	// HandshakeTolerance 是握手时间戳允许的时钟偏差。
	HandshakeTolerance = 120 * time.Second

	dataHeaderLen = 1 + SidSize + 8
)

// 协议错误。
var (
	ErrShortPacket    = errors.New("linknet: 报文长度不足")
	ErrAuth           = errors.New("linknet: 认证失败")
	ErrStaleHandshake = errors.New("linknet: 握手过期或重放")
	ErrReplayPacket   = errors.New("linknet: 疑似重放的数据报文")
	ErrWrongSession   = errors.New("linknet: 会话不匹配")
)

func newAEAD(key []byte) (cipher.AEAD, error) {
	block, err := aes.NewCipher(key)
	if err != nil {
		return nil, err
	}
	return cipher.NewGCM(block)
}

func makeNonce(counter uint64) []byte {
	nonce := make([]byte, NonceSize)
	binary.BigEndian.PutUint64(nonce[4:], counter)
	return nonce
}

// InitHandshake 保存发起方一次握手的临时状态。
type InitHandshake struct {
	msg      []byte
	ephPriv  [KeySize]byte
	staticSS []byte
	peerPub  [KeySize]byte
	myPub    [KeySize]byte
	ts       int64
}

// NewInitHandshake 构造握手请求报文并返回发起方状态。
// psk 全零表示未启用预共享密钥。
func NewInitHandshake(priv, peerPub, psk [KeySize]byte) (*InitHandshake, error) {
	curve := ecdh.X25519()
	myPriv, err := curve.NewPrivateKey(priv[:])
	if err != nil {
		return nil, fmt.Errorf("linknet: 私钥无效: %w", err)
	}
	peerKey, err := curve.NewPublicKey(peerPub[:])
	if err != nil {
		return nil, fmt.Errorf("linknet: 对端公钥无效: %w", err)
	}
	ss, err := myPriv.ECDH(peerKey)
	if err != nil {
		return nil, fmt.Errorf("linknet: 静态密钥协商失败: %w", err)
	}

	eph, err := curve.GenerateKey(rand.Reader)
	if err != nil {
		return nil, err
	}
	nonce := make([]byte, NonceSize)
	if _, err := rand.Read(nonce); err != nil {
		return nil, err
	}

	tsValue := time.Now().UnixNano()
	ts := make([]byte, 8)
	binary.BigEndian.PutUint64(ts, uint64(tsValue))

	aead, err := newAEAD(hkdfExpand(hkdfExtract(psk[:], ss), "linknet v1 init", KeySize))
	if err != nil {
		return nil, err
	}

	myPub := myPriv.PublicKey().Bytes()
	ephPub := eph.PublicKey().Bytes()

	msg := make([]byte, InitMsgLen)
	msg[0] = MsgInit
	copy(msg[1:1+KeySize], ephPub)
	copy(msg[1+KeySize:1+2*KeySize], myPub)
	copy(msg[1+2*KeySize:1+2*KeySize+NonceSize], nonce)

	// AAD 绑定临时公钥与发起方静态公钥，防止握手字段被替换。
	aad := concat(ephPub, myPub)
	copy(msg[1+2*KeySize+NonceSize:], aead.Seal(nil, nonce, ts, aad))

	var ephPriv [KeySize]byte
	copy(ephPriv[:], eph.Bytes())
	var myPubArr [KeySize]byte
	copy(myPubArr[:], myPub)
	return &InitHandshake{
		msg:      msg,
		ephPriv:  ephPriv,
		staticSS: ss,
		peerPub:  peerPub,
		myPub:    myPubArr,
		ts:       tsValue,
	}, nil
}

// Message 返回握手请求报文。
func (h *InitHandshake) Message() []byte {
	return h.msg
}

// CompleteInit 处理响应方返回的握手响应，验证通过后建立会话。
func (h *InitHandshake) CompleteInit(resp []byte) (*Session, error) {
	if len(resp) != RespMsgLen || resp[0] != MsgResp {
		return nil, ErrShortPacket
	}
	respPub := resp[1 : 1+KeySize]
	if !bytes.Equal(respPub, h.peerPub[:]) {
		return nil, ErrAuth
	}
	ephResp := resp[1+KeySize : 1+2*KeySize]
	nonce := resp[1+2*KeySize : 1+2*KeySize+NonceSize]
	tag := resp[1+2*KeySize+NonceSize:]

	curve := ecdh.X25519()
	myEph, err := curve.NewPrivateKey(h.ephPriv[:])
	if err != nil {
		return nil, err
	}
	respEph, err := curve.NewPublicKey(ephResp)
	if err != nil {
		return nil, ErrAuth
	}
	ee, err := myEph.ECDH(respEph)
	if err != nil {
		return nil, ErrAuth
	}

	prk := hkdfExtract(h.staticSS, ee)
	aead, err := newAEAD(hkdfExpand(prk, "linknet v1 resp", KeySize))
	if err != nil {
		return nil, err
	}
	h1 := sha256.Sum256(h.msg)
	aad := concat(h1[:], respPub, ephResp)
	if _, err := aead.Open(nil, nonce, tag, aad); err != nil {
		return nil, ErrAuth
	}
	return newSession(prk, false, time.Now(), h.ts, h.myPub[:])
}

// ProcessInit 处理收到的握手请求，返回会话、响应报文与本次请求的时间戳。
// lastTimestamp 是该对端上一次成功握手的时间戳，用于防止重放。
func ProcessInit(msg []byte, priv, peerPub, psk [KeySize]byte, lastTimestamp int64, now time.Time) (*Session, []byte, int64, error) {
	if len(msg) != InitMsgLen || msg[0] != MsgInit {
		return nil, nil, lastTimestamp, ErrShortPacket
	}
	ephInit := msg[1 : 1+KeySize]
	staticInit := msg[1+KeySize : 1+2*KeySize]
	if !bytes.Equal(staticInit, peerPub[:]) {
		return nil, nil, lastTimestamp, ErrAuth
	}
	nonce := msg[1+2*KeySize : 1+2*KeySize+NonceSize]
	sealed := msg[1+2*KeySize+NonceSize:]

	curve := ecdh.X25519()
	myPriv, err := curve.NewPrivateKey(priv[:])
	if err != nil {
		return nil, nil, lastTimestamp, fmt.Errorf("linknet: 私钥无效: %w", err)
	}
	initPub, err := curve.NewPublicKey(staticInit)
	if err != nil {
		return nil, nil, lastTimestamp, ErrAuth
	}
	ss, err := myPriv.ECDH(initPub)
	if err != nil {
		return nil, nil, lastTimestamp, ErrAuth
	}

	aead, err := newAEAD(hkdfExpand(hkdfExtract(psk[:], ss), "linknet v1 init", KeySize))
	if err != nil {
		return nil, nil, lastTimestamp, err
	}
	plain, err := aead.Open(nil, nonce, sealed, concat(ephInit, staticInit))
	if err != nil || len(plain) != 8 {
		return nil, nil, lastTimestamp, ErrAuth
	}
	ts := int64(binary.BigEndian.Uint64(plain))
	skew := now.UnixNano() - ts
	if skew < 0 {
		skew = -skew
	}
	if skew > int64(HandshakeTolerance) {
		return nil, nil, lastTimestamp, ErrStaleHandshake
	}
	if ts <= lastTimestamp {
		return nil, nil, lastTimestamp, ErrStaleHandshake
	}

	ephResp, err := curve.GenerateKey(rand.Reader)
	if err != nil {
		return nil, nil, lastTimestamp, err
	}
	initEph, err := curve.NewPublicKey(ephInit)
	if err != nil {
		return nil, nil, lastTimestamp, ErrAuth
	}
	ee, err := ephResp.ECDH(initEph)
	if err != nil {
		return nil, nil, lastTimestamp, ErrAuth
	}

	prk := hkdfExtract(ss, ee)
	sess, err := newSession(prk, true, now, ts, staticInit)
	if err != nil {
		return nil, nil, lastTimestamp, err
	}

	respNonce := make([]byte, NonceSize)
	if _, err := rand.Read(respNonce); err != nil {
		return nil, nil, lastTimestamp, err
	}
	aeadResp, err := newAEAD(hkdfExpand(prk, "linknet v1 resp", KeySize))
	if err != nil {
		return nil, nil, lastTimestamp, err
	}
	myPub := myPriv.PublicKey().Bytes()
	ephRespPub := ephResp.PublicKey().Bytes()
	h1 := sha256.Sum256(msg)
	tag := aeadResp.Seal(nil, respNonce, nil, concat(h1[:], myPub, ephRespPub))

	resp := make([]byte, RespMsgLen)
	resp[0] = MsgResp
	copy(resp[1:1+KeySize], myPub)
	copy(resp[1+KeySize:1+2*KeySize], ephRespPub)
	copy(resp[1+2*KeySize:1+2*KeySize+NonceSize], respNonce)
	copy(resp[1+2*KeySize+NonceSize:], tag)
	return sess, resp, ts, nil
}

func concat(parts ...[]byte) []byte {
	n := 0
	for _, p := range parts {
		n += len(p)
	}
	out := make([]byte, 0, n)
	for _, p := range parts {
		out = append(out, p...)
	}
	return out
}
