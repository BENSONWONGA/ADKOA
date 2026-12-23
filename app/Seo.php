<?php
declare(strict_types=1);

/** SEO 输出层：meta、canonical、hreflang、OG、JSON-LD */
final class Seo
{
    public static array $meta = [
        'title'       => '',
        'description' => '',
        'keywords'    => '',
        'image'       => '',
        'type'        => 'website',
        'robots'      => 'index,follow,max-image-preview:large,max-snippet:-1',
        'canonical'   => '',
    ];

    public static array $jsonld = [];
    public static array $locales = ['en' => 'English', 'de' => 'Deutsch', 'es' => 'Español'];

    public static function boot(): void
    {
        $map = ['en' => 'English', 'de' => 'Deutsch', 'es' => 'Español', 'fr' => 'Français', 'it' => 'Italiano'];
        self::$locales = [];
        foreach (array_filter(explode(',', (string) setting('locales', 'en,de,es'))) as $code) {
            $code = trim($code);
            if ($code !== '') {
                self::$locales[$code] = $map[$code] ?? strtoupper($code);
            }
        }

        self::$meta['image'] = (string) setting('og_image', '/assets/img/og-cover.jpg');
        self::$meta['keywords'] = (string) setting('default_keywords', '');

        if ((string) setting('schema_enabled', '1') === '1') {
            self::addJsonLd([
                '@type'        => 'Organization',
                '@id'          => abs_url('/#organization'),
                'name'         => setting('company_name'),
                'url'          => abs_url('/'),
                'logo'         => abs_url((string) setting('logo', '/assets/img/logo.svg')),
                'description'  => setting('company_intro'),
                'foundingDate' => setting('founded'),
                'address'      => [
                    '@type'           => 'PostalAddress',
                    'streetAddress'   => setting('address'),
                    'addressLocality' => setting('city'),
                    'addressRegion'   => setting('province'),
                    'addressCountry'  => 'CN',
                ],
                'contactPoint' => [[
                    '@type'             => 'ContactPoint',
                    'contactType'       => 'sales',
                    'email'             => setting('email'),
                    'telephone'         => setting('phone'),
                    'availableLanguage' => array_values(self::$locales),
                ]],
                'sameAs' => array_values(array_filter([
                    setting('linkedin', ''), setting('instagram', ''), setting('youtube', ''),
                ])),
            ]);
            self::addJsonLd([
                '@type'      => 'WebSite',
                '@id'        => abs_url('/#website'),
                'url'        => abs_url('/'),
                'name'       => setting('company_name'),
                'publisher'  => ['@id' => abs_url('/#organization')],
                'inLanguage' => current_lang(),
                'potentialAction' => [
                    '@type'       => 'SearchAction',
                    'target'      => abs_url('/search') . '?q={search_term_string}',
                    'query-input' => 'required name=search_term_string',
                ],
            ]);
        }
    }

    public static function set(array $meta): void
    {
        self::$meta = array_merge(self::$meta, $meta);
    }

    public static function addJsonLd(array $data): void
    {
        self::$jsonld[] = $data;
    }

    public static function breadcrumb(array $items): array
    {
        $list = [];
        $position = 1;
        foreach ($items as $label => $href) {
            $list[] = [
                '@type'    => 'ListItem',
                'position' => $position++,
                'name'     => $label,
                'item'     => abs_url($href),
            ];
        }
        self::addJsonLd(['@type' => 'BreadcrumbList', 'itemListElement' => $list]);
        return $items;
    }

    public static function head(): string
    {
        $title = self::$meta['title'] ?: (string) setting('default_title');
        $description = self::$meta['description'] ?: (string) setting('default_description');
        $image = self::$meta['image'] ?: '/assets/img/og-cover.jpg';
        if (!str_starts_with($image, 'http')) {
            $image = abs_url($image);
        }
        $canonical = self::$meta['canonical'] ?: self::currentUrl();

        $out = [
            '<title>' . e($title) . '</title>',
            '<meta name="description" content="' . e($description) . '">',
        ];
        if (self::$meta['keywords'] !== '') {
            $out[] = '<meta name="keywords" content="' . e(self::$meta['keywords']) . '">';
        }
        $out[] = '<meta name="robots" content="' . e(self::$meta['robots']) . '">';
        $out[] = '<link rel="canonical" href="' . e($canonical) . '">';
        foreach (self::$locales as $code => $label) {
            $out[] = '<link rel="alternate" hreflang="' . e($code) . '" href="' . e(self::urlForLang($code)) . '">';
        }
        $out[] = '<link rel="alternate" hreflang="x-default" href="' . e(self::urlForLang('en')) . '">';
        $out[] = '<meta property="og:type" content="' . e(self::$meta['type']) . '">';
        $out[] = '<meta property="og:site_name" content="' . e((string) setting('company_name')) . '">';
        $out[] = '<meta property="og:title" content="' . e($title) . '">';
        $out[] = '<meta property="og:description" content="' . e($description) . '">';
        $out[] = '<meta property="og:url" content="' . e($canonical) . '">';
        $out[] = '<meta property="og:image" content="' . e($image) . '">';
        $out[] = '<meta property="og:locale" content="' . e(self::ogLocale()) . '">';
        $out[] = '<meta name="twitter:card" content="summary_large_image">';
        $out[] = '<meta name="twitter:title" content="' . e($title) . '">';
        $out[] = '<meta name="twitter:description" content="' . e($description) . '">';
        $out[] = '<meta name="twitter:image" content="' . e($image) . '">';

        if (self::$jsonld) {
            $out[] = '<script type="application/ld+json">'
                . json_encode(['@context' => 'https://schema.org', '@graph' => self::$jsonld], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
                . '</script>';
        }

        return implode("\n    ", $out);
    }

    public static function currentUrl(): string
    {
        return abs_url(ltrim(current_path(), '/'));
    }

    public static function urlForLang(string $lang, ?string $path = null): string
    {
        $query = $_GET;
        unset($query['lang'], $query['region'], $query['country']);
        if ($lang !== 'en') {
            $query['lang'] = $lang;
        }
        $qs = http_build_query($query);
        return abs_url(ltrim($path ?? current_path(), '/')) . ($qs ? '?' . $qs : '');
    }

    private static function ogLocale(): string
    {
        return match (current_lang()) {
            'de' => 'de_DE',
            'es' => 'es_ES',
            default => 'en_US',
        };
    }
}
