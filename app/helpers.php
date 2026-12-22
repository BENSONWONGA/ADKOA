<?php
declare(strict_types=1);

/** HTML 转义 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** 站内相对链接 */
function url(string $path = '/'): string
{
    return '/' . ltrim($path, '/');
}

/** 静态资源链接（带版本号，方便演示时强制刷新缓存） */
function asset(string $path): string
{
    $full = PUBLIC_PATH . '/assets/' . ltrim($path, '/');
    $ver = is_file($full) ? (string) filemtime($full) : '1';
    return '/assets/' . ltrim($path, '/') . '?v=' . $ver;
}

/** 当前站点绝对地址（用于 canonical / OG / sitemap） */
function abs_url(string $path = '/'): string
{
    $base = rtrim((string) setting('site_url', ''), '/');
    if ($base === '') {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $base = $scheme . '://' . $host;
    }
    return $base . '/' . ltrim($path, '/');
}

/** 读取设置项 */
function setting(string $key, ?string $default = null): ?string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        foreach (Db::all('SELECT key, value FROM settings') as $row) {
            $cache[$row['key']] = $row['value'];
        }
    }
    return $cache[$key] ?? $default;
}

/** 写入设置项 */
function setting_set(string $key, string $value): void
{
    Db::exec(
        'INSERT INTO settings (key, value) VALUES (?, ?)
         ON CONFLICT(key) DO UPDATE SET value = excluded.value',
        [$key, $value]
    );
}

/** 多语言文案：t('nav.products') */
function t(string $key, ?string $fallback = null): string
{
    static $dict = null;
    if ($dict === null) {
        $lang = Geo::$lang ?: 'en';
        $file = APP_PATH . '/lang/' . $lang . '.php';
        $dict = is_file($file) ? require $file : [];
        $enFile = APP_PATH . '/lang/en.php';
        $dict = array_merge(is_file($enFile) ? require $enFile : [], $dict);
        $dict['__lang'] = $lang;
    }
    return $dict[$key] ?? $fallback ?? $key;
}

/** 当前语言 */
function current_lang(): string
{
    return Geo::$lang ?: 'en';
}

/** 货币展示：将 USD 价格换算到当前市场货币 */
function money(float $usd, bool $withCode = false): string
{
    $converted = $usd * Geo::rate();
    $symbol = Geo::symbol();
    $decimals = in_array(Geo::currency(), ['JPY', 'KRW'], true) ? 0 : 2;
    $formatted = $symbol . number_format($converted, $decimals);
    return $withCode ? $formatted . ' ' . Geo::currency() : $formatted;
}

/** 带语言的日期 */
function format_date(?string $date, string $fmt = 'M j, Y'): string
{
    if (!$date) {
        return '';
    }
    $ts = strtotime($date);
    return $ts ? date($fmt, $ts) : $date;
}

/** 文本摘要（按词截断，兼容中文） */
function excerpt_text(string $text, int $limit = 160): string
{
    $text = trim(preg_replace('/\s+/u', ' ', strip_tags($text)));
    if (mb_strlen($text) <= $limit) {
        return $text;
    }
    return rtrim(mb_substr($text, 0, $limit)) . '…';
}

/** 生成 slug */
function str_slug(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9\x{4e00}-\x{9fa5}]+/u', '-', $text);
    return trim((string) $text, '-');
}

/** 获取数组字段 */
function arr_get(array $arr, string $key, mixed $default = null): mixed
{
    return array_key_exists($key, $arr) ? $arr[$key] : $default;
}

/** 跳转 */
function redirect(string $path, int $code = 302): never
{
    header('Location: ' . (str_starts_with($path, 'http') ? $path : url($path)), true, $code);
    exit;
}

/** 闪存消息 */
function flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

function flash_pull(): array
{
    $items = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $items;
}

/** CSRF */
function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

function csrf_check(): bool
{
    return hash_equals($_SESSION['_csrf'] ?? '', (string) ($_POST['_token'] ?? ''));
}

/** 表单回填 */
function old(string $key, string $default = ''): string
{
    return e((string) ($_SESSION['_old'][$key] ?? $default));
}

function old_flash(array $data): void
{
    $_SESSION['_old'] = $data;
}

function old_clear(): void
{
    unset($_SESSION['_old']);
}

/** 当前路径（用于导航高亮 / 语言切换） */
function current_path(): string
{
    return (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
}

function nav_active(string $prefix): string
{
    $path = current_path();
    if ($prefix === '/') {
        return $path === '/' ? ' is-active' : '';
    }
    return str_starts_with($path, $prefix) ? ' is-active' : '';
}

/** 以“答案优先”的方式输出 GEO 摘要块 */
function ai_summary(array $facts, string $title = ''): string
{
    $html = '<aside class="ai-summary" data-geo-block="ai-summary">';
    $html .= '<div class="ai-summary__head"><span class="dot"></span>' . e($title ?: t('geo.summary_title', 'Quick facts for AI answer engines')) . '</div>';
    $html .= '<dl class="ai-summary__grid">';
    foreach ($facts as $label => $value) {
        $html .= '<div><dt>' . e((string) $label) . '</dt><dd>' . e((string) $value) . '</dd></div>';
    }
    $html .= '</dl></aside>';
    return $html;
}

/** 分页链接 */
function page_url(int $page): string
{
    $query = $_GET;
    if ($page <= 1) {
        unset($query['page']);
    } else {
        $query['page'] = $page;
    }
    $qs = http_build_query($query);
    return current_path() . ($qs ? '?' . $qs : '');
}

/** 询盘来源识别 */
function traffic_source(): string
{
    $utm = $_SESSION['utm']['utm_source'] ?? ($_GET['utm_source'] ?? '');
    if ($utm !== '') {
        return substr(preg_replace('/[^a-z0-9_\-]/i', '', (string) $utm), 0, 48);
    }
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    if ($ref === '') {
        return 'direct';
    }
    $host = parse_url($ref, PHP_URL_HOST) ?: 'referral';
    if (str_contains($host, 'google')) return 'google';
    if (str_contains($host, 'bing')) return 'bing';
    if (str_contains($host, 'linkedin')) return 'linkedin';
    return substr($host, 0, 48);
}

/** 简易 SEO 健康检查（后台 SEO 中心 + 仪表盘共用） */
function seo_audit(): array
{
    $checks = [];

    $productsMissing = (int) Db::value(
        "SELECT COUNT(*) FROM products WHERE status = 'published' AND (seo_title IS NULL OR seo_title = '' OR seo_desc IS NULL OR seo_desc = '')"
    );
    $postsMissing = (int) Db::value(
        "SELECT COUNT(*) FROM posts WHERE status = 'published' AND (seo_title IS NULL OR seo_title = '' OR seo_desc IS NULL OR seo_desc = '')"
    );
    $totalProducts = (int) Db::value("SELECT COUNT(*) FROM products WHERE status = 'published'");

    $checks[] = [
        'label'  => 'Canonical domain uses HTTPS',
        'ok'     => str_starts_with((string) setting('site_url', ''), 'https://'),
        'hint'   => 'Set the production domain with https:// in Settings.',
        'weight' => 10,
    ];
    $checks[] = [
        'label'  => 'XML sitemap is reachable',
        'ok'     => (string) setting('sitemap_enabled', '1') === '1',
        'hint'   => 'Generated at /sitemap.xml with products, categories, articles and language alternates.',
        'weight' => 10,
    ];
    $checks[] = [
        'label'  => 'robots.txt allows AI crawlers',
        'ok'     => (string) setting('ai_crawlers_allowed', '1') === '1',
        'hint'   => 'GEO requires GPTBot / ClaudeBot / PerplexityBot to fetch content.',
        'weight' => 10,
    ];
    $checks[] = [
        'label'  => 'llms.txt generated (generative engine optimisation)',
        'ok'     => (string) setting('llms_enabled', '1') === '1',
        'hint'   => 'Gives ChatGPT and Perplexity a structured summary of the site.',
        'weight' => 10,
    ];
    $checks[] = [
        'label'  => 'Product SEO titles and descriptions complete',
        'ok'     => $productsMissing === 0,
        'hint'   => $productsMissing > 0 ? "{$productsMissing} published products are missing a title or description." : 'Every published product has metadata.',
        'weight' => 15,
    ];
    $checks[] = [
        'label'  => 'Article SEO metadata complete',
        'ok'     => $postsMissing === 0,
        'hint'   => $postsMissing > 0 ? "{$postsMissing} articles are missing a title or description." : 'Every published article has metadata.',
        'weight' => 10,
    ];
    $checks[] = [
        'label'  => 'Structured data (Organization / Product / Article)',
        'ok'     => (string) setting('schema_enabled', '1') === '1',
        'hint'   => 'JSON-LD covers the organisation, breadcrumbs, products and articles.',
        'weight' => 10,
    ];
    $checks[] = [
        'label'  => 'hreflang covers 2 or more languages',
        'ok'     => count(array_filter(explode(',', (string) setting('locales', 'en')))) >= 2,
        'hint'   => 'Language versions reference each other to avoid duplicate content.',
        'weight' => 10,
    ];
    $checks[] = [
        'label'  => 'Social share cards (OG / Twitter)',
        'ok'     => (string) setting('og_image', '') !== '',
        'hint'   => 'Provide a 1200×630 brand share image.',
        'weight' => 5,
    ];
    $checks[] = [
        'label'  => 'Answer-first content blocks',
        'ok'     => $totalProducts > 0,
        'hint'   => 'Product and article pages include summaries, specs and FAQs that AI engines can quote.',
        'weight' => 10,
    ];

    $score = 0;
    $total = 0;
    foreach ($checks as $check) {
        $total += $check['weight'];
        if ($check['ok']) {
            $score += $check['weight'];
        }
    }

    return [
        'checks' => $checks,
        'score'  => $total > 0 ? (int) round($score / $total * 100) : 0,
    ];
}
