// Package status 提供只读的状态 HTTP 接口与内嵌面板。
package status

import (
	"context"
	"encoding/json"
	"errors"
	"fmt"
	"net/http"
	"time"

	"linknet/internal/engine"
)

// Serve 在 addr 上提供 /api/status 与内嵌状态面板，直到 ctx 取消。
func Serve(ctx context.Context, addr string, eng *engine.Engine) error {
	mux := http.NewServeMux()
	mux.HandleFunc("/api/status", func(w http.ResponseWriter, r *http.Request) {
		w.Header().Set("Content-Type", "application/json; charset=utf-8")
		w.Header().Set("Cache-Control", "no-store")
		enc := json.NewEncoder(w)
		enc.SetIndent("", "  ")
		_ = enc.Encode(eng.Status())
	})
	mux.HandleFunc("/", func(w http.ResponseWriter, r *http.Request) {
		if r.URL.Path != "/" {
			http.NotFound(w, r)
			return
		}
		w.Header().Set("Content-Type", "text/html; charset=utf-8")
		_, _ = w.Write([]byte(page))
	})

	srv := &http.Server{
		Addr:              addr,
		Handler:           mux,
		ReadHeaderTimeout: 5 * time.Second,
	}
	errCh := make(chan error, 1)
	go func() { errCh <- srv.ListenAndServe() }()

	select {
	case <-ctx.Done():
		shutCtx, cancel := context.WithTimeout(context.Background(), 3*time.Second)
		defer cancel()
		_ = srv.Shutdown(shutCtx)
		return nil
	case err := <-errCh:
		if errors.Is(err, http.ErrServerClosed) {
			return nil
		}
		return fmt.Errorf("linknet: 状态服务异常: %w", err)
	}
}

const page = `<!doctype html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>linknet 状态</title>
<style>
  :root{color-scheme:dark}
  *{box-sizing:border-box}
  body{margin:0;background:#0b1020;color:#e7eaf3;
    font:14px/1.6 ui-monospace,SFMono-Regular,Menlo,Consolas,monospace}
  main{max-width:1020px;margin:0 auto;padding:36px 20px 56px}
  h1{font-size:22px;margin:0;letter-spacing:.5px}
  h1 span{color:#5ee1b5}
  #sub{margin:6px 0 26px;color:#8b93ab}
  .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;margin-bottom:24px}
  .card{background:#121a30;border:1px solid #1e2a48;border-radius:10px;padding:14px 16px}
  .card .k{color:#8790a8;font-size:12px;letter-spacing:.4px}
  .card .v{font-size:16px;margin-top:4px;word-break:break-all}
  table{width:100%;border-collapse:collapse;background:#121a30;border:1px solid #1e2a48;border-radius:10px;overflow:hidden}
  th,td{padding:10px 12px;text-align:left;border-bottom:1px solid #1b243d;white-space:nowrap}
  th{color:#8790a8;font-weight:500;font-size:12px;letter-spacing:.4px}
  tr:last-child td{border-bottom:none}
  .ok{color:#5ee1b5}.bad{color:#ff7a8a}
  .dot{display:inline-block;width:8px;height:8px;border-radius:50%;margin-right:6px;background:#ff7a8a}
  .dot.on{background:#5ee1b5}
  .muted{color:#6d7690}
  footer{margin-top:22px;color:#5d6680;font-size:12px}
  @media (max-width:720px){td,th{padding:8px 8px;font-size:12px}}
</style>
</head>
<body>
<main>
  <h1>link<span>net</span></h1>
  <p id="sub">正在加载…</p>
  <section class="grid" id="meta"></section>
  <table>
    <thead><tr>
      <th>对端</th><th>端点</th><th>状态</th><th>最近握手</th>
      <th>接收</th><th>发送</th><th>错误 / 丢弃</th><th>允许网段</th>
    </tr></thead>
    <tbody id="peers"><tr><td colspan="8" class="muted">加载中…</td></tr></tbody>
  </table>
  <footer>数据每 2 秒自动刷新 · <span id="ts">—</span></footer>
</main>
<script>
const $ = id => document.getElementById(id);
const fmtBytes = n => {
  const u = ['B','KB','MB','GB','TB']; let i = 0; n = Number(n)||0;
  while (n >= 1024 && i < u.length-1) { n /= 1024; i++; }
  return (i ? n.toFixed(1) : n.toFixed(0)) + ' ' + u[i];
};
const fmtUptime = s => {
  s = Number(s)||0;
  const d = Math.floor(s/86400), h = Math.floor(s%86400/3600),
        m = Math.floor(s%3600/60), sec = Math.floor(s%60);
  if (d) return d+' 天 '+h+' 小时';
  if (h) return h+' 小时 '+m+' 分';
  if (m) return m+' 分 '+sec+' 秒';
  return sec+' 秒';
};
const fmtAge = s => s == null ? '—' : (s < 60 ? s+' 秒前' : Math.floor(s/60)+' 分钟前');

function card(k, v) {
  const div = document.createElement('div');
  div.className = 'card';
  const a = document.createElement('div'); a.className = 'k'; a.textContent = k;
  const b = document.createElement('div'); b.className = 'v'; b.textContent = v;
  div.append(a, b);
  return div;
}

function render(st) {
  $('sub').textContent = (st.node || 'node') + ' · 已运行 ' + fmtUptime(st.uptime_seconds);
  const meta = $('meta');
  meta.replaceChildren(
    card('虚拟接口', (st.interface || '—') + '  ' + (st.address || '')),
    card('UDP 监听', st.listen || '—'),
    card('MTU', String(st.mtu || '—')),
    card('对端数量', String((st.peers || []).length))
  );

  const body = $('peers');
  body.replaceChildren();
  const peers = st.peers || [];
  if (!peers.length) {
    const tr = document.createElement('tr');
    const td = document.createElement('td');
    td.colSpan = 8; td.className = 'muted'; td.textContent = '尚未配置对端';
    tr.append(td); body.append(tr);
    return;
  }
  for (const p of peers) {
    const tr = document.createElement('tr');

    const tdName = document.createElement('td'); tdName.textContent = p.name;
    const tdEp = document.createElement('td'); tdEp.textContent = p.endpoint;
    const tdState = document.createElement('td');
    const dot = document.createElement('span');
    dot.className = 'dot' + (p.connected ? ' on' : '');
    const stateText = document.createElement('span');
    stateText.className = p.connected ? 'ok' : 'bad';
    stateText.textContent = p.connected ? '已连接' : '等待握手';
    tdState.append(dot, stateText);
    const tdHs = document.createElement('td'); tdHs.textContent = fmtAge(p.handshake_age_seconds);
    const tdRx = document.createElement('td'); tdRx.textContent = fmtBytes(p.rx_bytes) + ' / ' + (p.rx_packets||0) + ' 包';
    const tdTx = document.createElement('td'); tdTx.textContent = fmtBytes(p.tx_bytes) + ' / ' + (p.tx_packets||0) + ' 包';
    const tdErr = document.createElement('td');
    tdErr.textContent = (p.rx_errors||0) + ' / ' + (p.tx_dropped||0);
    if ((p.rx_errors||0) || (p.tx_dropped||0)) tdErr.className = 'bad';
    const tdIps = document.createElement('td'); tdIps.textContent = (p.allowed_ips||[]).join(', ');

    tr.append(tdName, tdEp, tdState, tdHs, tdRx, tdTx, tdErr, tdIps);
    body.append(tr);
  }
  $('ts').textContent = '最后刷新 ' + new Date().toLocaleTimeString();
}

async function tick() {
  try {
    const resp = await fetch('/api/status', {cache: 'no-store'});
    if (!resp.ok) throw new Error('HTTP ' + resp.status);
    render(await resp.json());
  } catch (e) {
    $('sub').textContent = '状态获取失败：' + e.message;
  }
}
tick();
setInterval(tick, 2000);
</script>
</body>
</html>
`
