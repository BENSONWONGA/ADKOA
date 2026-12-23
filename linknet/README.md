# linknet

面向「两端都有公网 IP」场景的轻量组网软件：在两台 Linux 服务器之间建立加密的三层虚拟网络，
让两端像插在同一台交换机上一样用虚拟 IP 互通，也可以把各自所在的内网网段打通。

- 单二进制，无运行期依赖（TUN 由内核提供，配置用 YAML）
- 自研加密协议：X25519 密钥交换 + HKDF-SHA256 派生 + AES-256-GCM 认证加密
- 握手认证、防重放、定时换钥、空闲保活，掉线自动重建
- 静态点对点配置，不依赖任何中心服务器；支持同时配置多个对端
- 自带只读状态面板（`/api/status` + Web 页面）与 `linknet status` 命令
- `linknet selftest` 可在无 root、无 TUN 的机器上自检完整加密链路

> 适用前提：两端都能被对方通过公网 IP + UDP 端口直接访问，因此不需要 NAT 穿透。
> 当前版本的真实 TUN 设备仅支持 Linux；Windows/macOS 仅保留编译入口（见「已知限制」）。

## 工作原理

```
应用流量
   │  按系统路由进入虚拟网卡
   ▼
linknet0 (TUN) ──► linknet 引擎 ──► AES-256-GCM 加密 ──► UDP :51820 ──► 公网
                                                                        │
对端应用 ◄── 对端 TUN ◄── 对端引擎 ◄── 解密/校验/防重放 ◄── UDP ◄────────┘
```

- 每个节点有一把静态 X25519 密钥；公钥即节点身份，配置对端公钥即完成互信。
- 任意方向都可发起握手；双方同时发起时，按「握手时间戳 + 发起方公钥」确定性选出同一会话。
- 数据报文带会话 ID、单调计数器与 128 位滑动窗口防重放；每 120 秒自动换钥。
- 空闲 25 秒发送加密保活报文，链路中断后 2 秒重试握手。

协议细节（可用于审计或二次开发）：

| 报文 | 布局 |
| --- | --- |
| 握手请求 | `1B 类型=1` + `32B 临时公钥` + `32B 静态公钥` + `12B nonce` + `24B 密文(时间戳)+tag` |
| 握手响应 | `1B 类型=2` + `32B 响应方静态公钥` + `32B 临时公钥` + `12B nonce` + `16B tag` |
| 数据报文 | `1B 类型=3` + `8B 会话 ID` + `8B 计数器` + `密文+tag` |

密钥派生：`PRK0 = HKDF-Extract(PSK, X25519(静态, 静态))`，
`PRK1 = HKDF-Extract(PRK0, X25519(临时, 临时))`，再分别展开出握手确认密钥、
双向会话密钥与会话 ID。握手请求用静态-静态共享密钥加密时间戳，既证明私钥持有，
又让重放的时间戳无法通过单调性检查。

## 快速开始（两台公网服务器）

以下命令在 **两台** 服务器上分别执行，示例地址：

| 节点 | 公网 IP | 虚拟 IP |
| --- | --- | --- |
| node-a | 203.0.113.10 | 10.8.0.1 |
| node-b | 203.0.113.20 | 10.8.0.2 |

### 1. 编译安装

```bash
git clone <本仓库> && cd linknet
make build
sudo install -m 755 bin/linknet /usr/local/bin/linknet
sudo mkdir -p /etc/linknet
```

或只在本机验证：`make test && ./bin/linknet selftest`。

### 2. 生成密钥

在两台机器上各执行一次：

```bash
linknet genkey
```

输出中的 `private_key` 留在本机配置里，`public_key` 交给对端。建议：
`chmod 600 /etc/linknet/config.yaml`。

### 3. 写配置

参考 [configs/node-a.yaml](configs/node-a.yaml) 与 [configs/node-b.yaml](configs/node-b.yaml)。
node-a 的关键内容：

```yaml
node:
  name: node-a
  private_key: "<node-a 的私钥>"
  listen: 0.0.0.0:51820
interface:
  name: linknet0
  address: 10.8.0.1/24
  mtu: 1420
peers:
  - name: node-b
    public_key: "<node-b 的公钥>"
    endpoint: 203.0.113.20:51820
    allowed_ips: ["10.8.0.2/32"]
status:
  listen: 127.0.0.1:51821
```

node-b 对称填写：`address: 10.8.0.2/24`，对端 endpoint 为 `203.0.113.10:51820`，
`allowed_ips: ["10.8.0.1/32"]`。

`allowed_ips` 的语义是「本机发往这些网段的流量交给该对端」，同时也是该对端允许使用的源地址范围，
两端需要互相对齐。

### 4. 放行防火墙

```bash
# ufw 示例
sudo ufw allow 51820/udp
# 云厂商安全组同样需要放行 UDP 51820
```

### 5. 启动与验证

```bash
sudo linknet check -c /etc/linknet/config.yaml   # 先校验并核对公钥
sudo linknet up -c /etc/linknet/config.yaml      # 前台运行
```

另开一个终端：

```bash
ping 10.8.0.2            # node-a 上
linknet status -c /etc/linknet/config.yaml
```

看到「已连接」且能互相 ping 通即成功。生产环境用 systemd 托管：

```bash
sudo cp deploy/linknet.service /etc/systemd/system/
sudo systemctl daemon-reload
sudo systemctl enable --now linknet
journalctl -u linknet -f
```

### 6. 查看状态面板

默认只监听 `127.0.0.1:51821`。从本机通过 SSH 端口转发查看：

```bash
ssh -L 51821:127.0.0.1:51821 root@203.0.113.10
# 浏览器打开 http://127.0.0.1:51821/
```

也可以直接取 JSON：`curl -s 127.0.0.1:51821/api/status | jq`。

## 打通对端内网（站点到站点）

假设 node-b 后面有一个 `192.168.2.0/24` 的内网，希望 node-a 直接访问：

1. node-a 的 `peers[].allowed_ips` 增加 `192.168.2.0/24`；
   node-b 的 `peers[].allowed_ips` 增加 node-a 侧需要回包的网段。
2. node-b 开启转发，并对来自虚拟网段的流量做源地址转换（内网主机无需加路由）：

```bash
# /etc/sysctl.d/99-linknet.conf
net.ipv4.ip_forward = 1
# sysctl --system

# nftables 示例
nft add table ip linknet
nft 'add chain ip linknet postrouting { type nat hook postrouting priority srcnat; }'
nft add rule ip linknet postrouting ip saddr 10.8.0.0/24 ip daddr 192.168.2.0/24 masquerade
```

如果内网路由器可以把 `10.8.0.0/24` 的下一跳指向 node-b，则不需要 MASQUERADE，
改为在内网路由器上加静态路由。

> 安全提醒：转发场景不要对公网网卡放开全部 FORWARD。建议把规则限定在
> `iifname "linknet0"` 与目标网段，并对 `allowed_ips` 之外的源地址做丢弃。

## 多节点

每个节点配置若干个 `peers` 即可组成星型或全互联：

```yaml
peers:
  - name: node-b
    public_key: "..."
    endpoint: 203.0.113.20:51820
    allowed_ips: ["10.8.0.2/32", "192.168.2.0/24"]
  - name: node-c
    public_key: "..."
    endpoint: 203.0.113.30:51820
    allowed_ips: ["10.8.0.3/32"]
```

注意：`allowed_ips` 必须按对端逐一列出其虚拟 IP（不要直接写本机所在的 `10.8.0.0/24`，
否则会和本地直连路由冲突）。若要做「以某节点为出口」的全流量转发，对端写 `0.0.0.0/0`，
此时 `auto_routes` 会跳过默认路由，需要你自行决定路由与出口策略。

## 命令行

| 命令 | 说明 |
| --- | --- |
| `linknet up -c <file> [-v]` | 创建 TUN、配置地址路由并启动数据面（需 root/CAP_NET_ADMIN） |
| `linknet status -c <file> [--json]` | 读取本地状态服务，打印连接状态与流量 |
| `linknet check -c <file>` | 校验配置、解析 endpoint，并打印本机公钥 |
| `linknet genkey` | 生成一对 X25519 密钥 |
| `linknet selftest` | 无需 root：用内存网卡跑通握手与双向加密转发 |
| `linknet version` | 显示版本 |

## 配置参考

| 字段 | 默认值 | 说明 |
| --- | --- | --- |
| `node.name` | 主机名 | 节点名，仅用于显示 |
| `node.private_key` | 必填 | base64 的 32 字节 X25519 私钥 |
| `node.listen` | 必填 | UDP 监听地址，如 `0.0.0.0:51820` |
| `interface.name` | `linknet0` | TUN 接口名（≤15 字节） |
| `interface.address` | 必填 | 本节点虚拟 IP/CIDR，如 `10.8.0.1/24` |
| `interface.mtu` | `1420` | 虚拟网卡 MTU；物理链路不是 1500 时相应下调 |
| `interface.auto_routes` | `true` | 启动时把对端 `allowed_ips` 添加为系统路由 |
| `peers[].name` | `peer-N` | 对端名称，仅用于显示 |
| `peers[].public_key` | 必填 | 对端公钥 |
| `peers[].endpoint` | 必填 | 对端公网 `IP:端口`（也可用域名，启动时解析一次） |
| `peers[].allowed_ips` | 必填 | 走该对端的目标网段列表；同时决定对端的源地址白名单 |
| `peers[].keepalive` | `25s` | 空闲保活间隔 |
| `peers[].preshared_key` | 空 | 可选 32 字节 PSK，两端一致才能握手 |
| `status.listen` | `127.0.0.1:51821` | 状态服务监听地址 |
| `status.enabled` | `true` | 是否启动状态服务 |
| `log_level` | `info` | `debug/info/warn/error`，`-v` 可覆盖为 debug |

配置解析使用严格模式：拼错的字段会直接报错，避免「改了没生效」。

## 安全设计

- 双向身份认证：握手请求用「发起方私钥 × 响应方公钥」派生密钥加密时间戳，响应方回包
  同样绑定双方静态密钥与临时密钥；任何一方密钥不对都无法完成握手。
- 前向保密：静态密钥泄露不会危及历史会话，因为会话密钥还混入了临时 X25519 共享密钥。
- 防重放：握手时间戳必须单调递增且在当前时间 ±120 秒内；数据报文使用会话内计数器
  与 128 位滑动窗口，且「先认证、后检查重放」，伪造报文无法挤掉合法计数器。
- 抗滥用：握手报文按来源 IP 做令牌桶限速；未知会话 ID 的数据报文直接丢弃。
- 可选 PSK：在公钥之外再加一层共享密钥，适合对密钥泄露风险更敏感的场景。

需要明确的边界：这是自研协议，尚未经过独立第三方安全审计。不要把它当作满足合规要求的
正式 VPN 产品；对外暴露时务必用防火墙把 UDP 端口限制在已知对端 IP，密钥文件权限设为 600。

## 故障排查

| 现象 | 排查方向 |
| --- | --- |
| `status` 显示「等待握手」 | 两端 `endpoint` 与 `listen` 是否匹配；云安全组/ufw 是否放行 UDP；两台机器 `linknet check` 输出公钥是否互相对齐 |
| 握手成功但 ping 不通 | 两端 `allowed_ips` 是否互相包含对端虚拟 IP；`ip route` 是否生成；`auto_routes` 是否为 true |
| 能 ping 通但大包卡住 | MTU 过大。PPPoE/隧道嵌套场景把 `interface.mtu` 调低（如 1360、1280） |
| 访问对端内网失败 | 对端 `ip_forward`、MASQUERADE/静态路由、目标主机防火墙 |
| 日志里反复「拒绝握手请求」 | 两端私钥/公钥填错、PSK 不一致、或系统时间偏差超过 120 秒（检查 NTP） |
| 启动报 TUN 权限错误 | 使用 root，或给二进制授予 `CAP_NET_ADMIN CAP_NET_RAW`（见 systemd 单元） |

调试时用 `linknet up -c ... -v` 或把 `log_level` 调成 `debug`。

## 已知限制

- 真实 TUN 设备目前只实现 Linux；Windows/macOS 可编译但 `up` 会提示不支持，
  需要接入 wintun/utun 后才能使用。
- 依赖两端公网可达，不做 NAT 穿透、不做节点自动发现与配置下发。
- 状态面板只读，没有动态增删 peer、吊销密钥等控制面功能。
- 单进程用一把全局会话表，规模适合几十个节点的点对点/星型组网。

## 目录结构

```
cmd/linknet/          CLI 入口（up/status/check/genkey/selftest）
internal/proto/       握手、会话、HKDF、防重放窗口
internal/engine/      UDP/TUN 数据面、路由、保活换钥、状态快照
internal/config/      YAML 配置解析与校验
internal/tun/         TUN 设备（Linux）与内存设备（自检/测试）
internal/ifconfig/    调用 iproute2 配置地址、MTU、路由
internal/status/      只读状态 HTTP 服务与内嵌页面
configs/              两端示例配置
deploy/               systemd 单元
```

## 开发与测试

```bash
make test        # 单元测试 + 双端回环集成测试
make race        # 数据竞争检测
make selftest    # 无需 root 的端到端自检
make cross       # 交叉编译 linux/amd64、linux/arm64、darwin/arm64、windows/amd64
```
