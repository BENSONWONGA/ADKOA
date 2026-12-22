<?php
declare(strict_types=1);

/** GEO：地理市场定向 + 生成式引擎所需的市场上下文 */
final class Geo
{
    public static string $lang = 'en';
    public static array $region = [];
    public static string $detectedCountry = 'US';

    public static function boot(): void
    {
        if (PHP_SAPI === 'cli' || session_status() !== PHP_SESSION_ACTIVE) {
            self::$region = self::defaultRegion();
            return;
        }

        $configured = array_values(array_filter(array_map('trim', explode(',', (string) setting('locales', 'en,de,es')))));

        $lang = $_GET['lang'] ?? null;
        if (is_string($lang) && in_array($lang, $configured, true)) {
            $_SESSION['lang'] = $lang;
        }

        $regionCode = $_GET['region'] ?? null;
        if (is_string($regionCode) && $regionCode !== '' && Db::first('SELECT code FROM regions WHERE code = ?', [strtoupper($regionCode)])) {
            $_SESSION['region'] = strtoupper($regionCode);
        }

        if (!empty($_GET['country'])) {
            $_SESSION['sim_country'] = strtoupper(substr((string) $_GET['country'], 0, 2));
        }

        foreach (['utm_source', 'utm_campaign', 'utm_medium'] as $utmKey) {
            if (!empty($_GET[$utmKey]) && is_string($_GET[$utmKey])) {
                $_SESSION['utm'][$utmKey] = substr(preg_replace('/[^a-z0-9_\-\.]/i', '', $_GET[$utmKey]), 0, 48);
            }
        }

        self::$detectedCountry = self::detectCountry();

        $region = null;
        if (!empty($_SESSION['region'])) {
            $region = Db::first('SELECT * FROM regions WHERE code = ?', [$_SESSION['region']]);
        }
        if (!$region) {
            $region = Db::first('SELECT * FROM regions WHERE country_code = ?', [self::$detectedCountry]);
        }
        self::$region = $region ?: self::defaultRegion();

        $sessionLang = $_SESSION['lang'] ?? null;
        self::$lang = is_string($sessionLang) && in_array($sessionLang, $configured, true)
            ? $sessionLang
            : (string) (self::$region['language'] ?? 'en');
        if (!in_array(self::$lang, $configured, true)) {
            self::$lang = 'en';
        }
    }

    public static function defaultRegion(): array
    {
        return Db::first('SELECT * FROM regions WHERE is_default = 1')
            ?: Db::first('SELECT * FROM regions ORDER BY id LIMIT 1')
            ?: ['code' => 'US', 'name' => 'United States', 'currency' => 'USD', 'rate' => 1, 'language' => 'en', 'lead_time' => '25–35 days', 'incoterm' => 'DDP', 'tax_note' => ''];
    }

    public static function regions(): array
    {
        return Db::all('SELECT * FROM regions ORDER BY is_default DESC, id ASC');
    }

    public static function detectCountry(): string
    {
        if (PHP_SAPI !== 'cli' && !empty($_SESSION['sim_country'])) {
            return (string) $_SESSION['sim_country'];
        }
        foreach (['HTTP_CF_IPCOUNTRY', 'HTTP_X_VERCEL_IP_COUNTRY', 'HTTP_X_COUNTRY_CODE'] as $header) {
            $code = strtoupper((string) ($_SERVER[$header] ?? ''));
            if (strlen($code) === 2 && $code !== 'XX') {
                return $code;
            }
        }
        $accept = (string) ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '');
        if (preg_match('/[a-z]{2}-([A-Z]{2})/', $accept, $m)) {
            return $m[1];
        }
        if (str_starts_with($accept, 'de')) return 'DE';
        if (str_starts_with($accept, 'es')) return 'ES';
        if (str_starts_with($accept, 'en-gb')) return 'GB';
        return 'US';
    }

    public static function currency(): string
    {
        return (string) (self::$region['currency'] ?? 'USD');
    }

    public static function rate(): float
    {
        return (float) (self::$region['rate'] ?? 1);
    }

    public static function symbol(): string
    {
        return match (self::currency()) {
            'EUR' => '€',
            'GBP' => '£',
            'AUD' => 'A$',
            'CAD' => 'C$',
            default => '$',
        };
    }

    public static function regionName(): string
    {
        return (string) (self::$region['name'] ?? 'United States');
    }

    public static function incoterm(): string
    {
        return (string) (self::$region['incoterm'] ?? 'DDP');
    }

    public static function leadTime(): string
    {
        return (string) (self::$region['lead_time'] ?? '25–35 days');
    }

    public static function taxNote(): string
    {
        return (string) (self::$region['tax_note'] ?? '');
    }
}
