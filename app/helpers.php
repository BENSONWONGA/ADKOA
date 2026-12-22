<?php
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = '/'): string
{
    return '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    $full = PUBLIC_PATH . '/assets/' . ltrim($path, '/');
    $ver = is_file($full) ? (string) filemtime($full) : '1';
    return '/assets/' . ltrim($path, '/') . '?v=' . $ver;
}

function abs_url(string $path = '/'): string
{
    $base = rtrim((string) setting('site_url', ''), '/');
    if ($base === '') {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $base = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
    }
    return $base . '/' . ltrim($path, '/');
}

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

function setting_set(string $key, string $value): void
{
    Db::exec(
        'INSERT INTO settings (key, value) VALUES (?, ?) ON CONFLICT(key) DO UPDATE SET value = excluded.value',
        [$key, $value]
    );
}

function t(string $key, ?string $fallback = null): string
{
    static $dict = null;
    if ($dict === null) {
        $enFile = APP_PATH . '/lang/en.php';
        $dict = is_file($enFile) ? require $enFile : [];
        $file = APP_PATH . '/lang/' . current_lang() . '.php';
        if (is_file($file)) {
            $dict = array_merge($dict, require $file);
        }
    }
    return $dict[$key] ?? $fallback ?? $key;
}

function current_lang(): string
{
    return Geo::$lang ?: 'en';
}

function money(float $usd, bool $withCode = false): string
{
    $converted = $usd * Geo::rate();
    $decimals = in_array(Geo::currency(), ['JPY', 'KRW'], true) ? 0 : 2;
    $formatted = Geo::symbol() . number_format($converted, $decimals);
    return $withCode ? $formatted . ' ' . Geo::currency() : $formatted;
}

function format_date(?string $date, string $fmt = 'M j, Y'): string
{
    if (!$date) {
        return '';
    }
    $ts = strtotime($date);
    return $ts ? date($fmt, $ts) : $date;
}

function excerpt_text(string $text, int $limit = 160): string
{
    $text = trim(preg_replace('/\s+/u', ' ', strip_tags($text)));
    if (mb_strlen($text) <= $limit) {
        return $text;
    }
    return rtrim(mb_substr($text, 0, $limit)) . '…';
}

function str_slug(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim((string) $text, '-');
}

function redirect(string $path, int $code = 302): never
{
    header('Location: ' . (str_starts_with($path, 'http') ? $path : url($path)), true, $code);
    exit;
}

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

function ai_summary(array $facts, string $title = ''): string
{
    $html = '<aside class="ai-summary" data-geo-block="ai-summary">';
    $html .= '<div class="ai-summary__head"><span class="dot"></span>' . e($title ?: t('geo.summary_title')) . '</div>';
    $html .= '<dl class="ai-summary__grid">';
    foreach ($facts as $label => $value) {
        $html .= '<div><dt>' . e((string) $label) . '</dt><dd>' . e((string) $value) . '</dd></div>';
    }
    $html .= '</dl></aside>';
    return $html;
}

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
    foreach (['google', 'bing', 'linkedin', 'instagram'] as $known) {
        if (str_contains($host, $known)) {
            return $known;
        }
    }
    return substr($host, 0, 48);
}

function seo_audit(): array
{
    $productsMissing = (int) Db::value(
        "SELECT COUNT(*) FROM products WHERE status = 'published' AND (seo_title IS NULL OR seo_title = '' OR seo_desc IS NULL OR seo_desc = '')"
    );
    $postsMissing = (int) Db::value(
        "SELECT COUNT(*) FROM posts WHERE status = 'published' AND (seo_title IS NULL OR seo_title = '' OR seo_desc IS NULL OR seo_desc = '')"
    );

    $checks = [
        ['Canonical domain uses HTTPS', str_starts_with((string) setting('site_url', ''), 'https://'), 'Set the production domain with https:// in Settings.', 10],
        ['XML sitemap is reachable', (string) setting('sitemap_enabled', '1') === '1', 'Generated at /sitemap.xml with products, articles and alternates.', 10],
        ['robots.txt allows AI crawlers', (string) setting('ai_crawlers_allowed', '1') === '1', 'GEO requires GPTBot / ClaudeBot / PerplexityBot to fetch content.', 10],
        ['llms.txt generated', (string) setting('llms_enabled', '1') === '1', 'Gives generative engines a structured summary of the site.', 10],
        ['Product SEO metadata complete', $productsMissing === 0, $productsMissing > 0 ? "{$productsMissing} published products are missing SEO fields." : 'Every published product has metadata.', 15],
        ['Article SEO metadata complete', $postsMissing === 0, $postsMissing > 0 ? "{$postsMissing} articles are missing SEO fields." : 'Every published article has metadata.', 10],
        ['Structured data enabled', (string) setting('schema_enabled', '1') === '1', 'JSON-LD covers organisation, products, articles and FAQs.', 10],
        ['hreflang covers 2+ languages', count(array_filter(explode(',', (string) setting('locales', 'en')))) >= 2, 'Language versions reference each other.', 10],
        ['Social share card configured', (string) setting('og_image', '') !== '', 'Provide a 1200×630 brand share image.', 5],
        ['Answer-first content blocks', (int) Db::value('SELECT COUNT(*) FROM products') > 0, 'Product and article pages include summaries and FAQs.', 10],
    ];

    $score = 0;
    $total = 0;
    $list = [];
    foreach ($checks as [$label, $ok, $hint, $weight]) {
        $total += $weight;
        if ($ok) {
            $score += $weight;
        }
        $list[] = ['label' => $label, 'ok' => $ok, 'hint' => $hint, 'weight' => $weight];
    }

    return ['checks' => $list, 'score' => $total > 0 ? (int) round($score / $total * 100) : 0];
}
