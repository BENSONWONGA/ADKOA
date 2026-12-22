<?php
declare(strict_types=1);

final class SiteController
{
    private function categories(): array
    {
        return Db::all('SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.status = "published") AS product_count
                        FROM categories c ORDER BY c.sort ASC');
    }

    private function baseData(): array
    {
        return [
            'categories' => $this->categories(),
            'regions'    => Geo::regions(),
            'langs'      => Seo::$locales,
        ];
    }

    public function home(): void
    {
        $featured = Db::all(
            "SELECT p.*, c.name AS category_name, c.slug AS category_slug
             FROM products p JOIN categories c ON c.id = p.category_id
             WHERE p.status = 'published' AND p.featured = 1 ORDER BY p.id ASC LIMIT 4"
        );
        $posts = Db::all("SELECT * FROM posts WHERE status = 'published' ORDER BY published_at DESC LIMIT 3");
        $faqs = Db::all("SELECT * FROM faqs WHERE context = 'home' ORDER BY sort ASC");
        $stats = [
            ['value' => (string) setting('capacity'), 'label' => t('stats.pairs')],
            ['value' => '8', 'label' => t('stats.lines')],
            ['value' => (string) setting('employees'), 'label' => t('stats.workers')],
            ['value' => (string) setting('founded'), 'label' => t('stats.since')],
        ];

        Seo::set([
            'title' => (string) setting('default_title'),
            'description' => (string) setting('default_description'),
        ]);
        Seo::addJsonLd([
            '@type' => 'WebPage',
            '@id' => abs_url('/#webpage'),
            'url' => abs_url('/'),
            'name' => setting('default_title'),
            'isPartOf' => ['@id' => abs_url('/#website')],
            'about' => ['@id' => abs_url('/#organization')],
            'inLanguage' => current_lang(),
        ]);
        $faqLd = self::faqJsonLd($faqs);
        if ($faqLd) {
            Seo::addJsonLd($faqLd);
        }

        View::render('site/home', $this->baseData() + compact('featured', 'posts', 'faqs', 'stats'));
    }

    public function products(?string $categorySlug = null): void
    {
        $q = trim((string) ($_GET['q'] ?? ''));
        $sort = (string) ($_GET['sort'] ?? 'new');
        $category = null;
        if ($categorySlug !== null) {
            $category = Db::first('SELECT * FROM categories WHERE slug = ?', [$categorySlug]);
            if (!$category) {
                $this->notFound();
                return;
            }
        }

        $where = ["p.status = 'published'"];
        $params = [];
        if ($category) {
            $where[] = 'p.category_id = ?';
            $params[] = $category['id'];
        }
        if ($q !== '') {
            $where[] = '(p.name LIKE ? OR p.sku LIKE ? OR p.summary LIKE ? OR p.tagline LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like, $like);
        }
        $order = match ($sort) {
            'price_asc' => 'p.price_min ASC',
            'price_desc' => 'p.price_min DESC',
            'moq' => 'p.moq ASC',
            default => 'p.featured DESC, p.id ASC',
        };
        $products = Db::all(
            "SELECT p.*, c.name AS category_name, c.slug AS category_slug
             FROM products p JOIN categories c ON c.id = p.category_id
             WHERE " . implode(' AND ', $where) . " ORDER BY {$order}",
            $params
        );

        Seo::set([
            'title' => ($category ? $category['name'] . ' Manufacturer' : t('products.title')) . ' | ' . setting('company_name'),
            'description' => excerpt_text($category ? $category['description'] : t('products.lead'), 158),
            'canonical' => abs_url($category ? '/collections/' . $category['slug'] : '/products'),
        ]);
        $crumbs = [t('nav.products') => '/products'];
        if ($category) {
            $crumbs[$category['name']] = '/collections/' . $category['slug'];
        }
        Seo::breadcrumb($crumbs);

        View::render('site/products', $this->baseData() + compact('products', 'category', 'q', 'sort'));
    }

    public function product(string $slug): void
    {
        $product = Db::first(
            "SELECT p.*, c.name AS category_name, c.slug AS category_slug
             FROM products p JOIN categories c ON c.id = p.category_id
             WHERE p.slug = ? AND p.status = 'published'",
            [$slug]
        );
        if (!$product) {
            $this->notFound();
            return;
        }
        $specs = json_decode((string) $product['specs'], true) ?: [];
        $related = Db::all(
            "SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON c.id = p.category_id
             WHERE p.category_id = ? AND p.id <> ? AND p.status = 'published' ORDER BY p.featured DESC LIMIT 3",
            [$product['category_id'], $product['id']]
        );
        if (!$related) {
            $related = Db::all(
                "SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON c.id = p.category_id
                 WHERE p.id <> ? AND p.status = 'published' ORDER BY p.featured DESC LIMIT 3",
                [$product['id']]
            );
        }
        $faqs = Db::all("SELECT * FROM faqs WHERE context = 'product' ORDER BY sort ASC");
        $priceRange = money((float) $product['price_min']) . ' – ' . money((float) $product['price_max']);

        Seo::set([
            'title' => ($product['seo_title'] ?: $product['name']) . ' | ' . setting('company_name'),
            'description' => $product['seo_desc'] ?: excerpt_text($product['summary'], 158),
            'image' => $product['image'],
            'type' => 'product',
            'canonical' => abs_url('/products/' . $product['slug']),
        ]);
        Seo::breadcrumb([
            t('nav.products') => '/products',
            $product['category_name'] => '/collections/' . $product['category_slug'],
            $product['name'] => '/products/' . $product['slug'],
        ]);
        Seo::addJsonLd([
            '@type' => 'Product',
            'name' => $product['name'],
            'sku' => $product['sku'],
            'image' => abs_url($product['image']),
            'description' => $product['summary'],
            'brand' => ['@type' => 'Brand', 'name' => setting('company_name')],
            'manufacturer' => ['@id' => abs_url('/#organization')],
            'offers' => [
                '@type' => 'AggregateOffer',
                'priceCurrency' => 'USD',
                'lowPrice' => (float) $product['price_min'],
                'highPrice' => (float) $product['price_max'],
                'offerCount' => 1,
                'availability' => 'https://schema.org/InStock',
                'url' => abs_url('/products/' . $product['slug']),
            ],
            'additionalProperty' => [
                ['@type' => 'PropertyValue', 'name' => 'MOQ', 'value' => $product['moq'] . ' pairs'],
                ['@type' => 'PropertyValue', 'name' => 'Lead time', 'value' => $product['lead_time']],
                ['@type' => 'PropertyValue', 'name' => 'Certifications', 'value' => setting('certifications')],
            ],
        ]);
        $faqLd = self::faqJsonLd($faqs);
        if ($faqLd) {
            Seo::addJsonLd($faqLd);
        }

        View::render('site/product', $this->baseData() + compact('product', 'specs', 'related', 'faqs', 'priceRange'));
    }

    public function news(): void
    {
        $posts = Db::all("SELECT * FROM posts WHERE status = 'published' ORDER BY published_at DESC");
        Seo::set([
            'title' => t('news.title') . ' | ' . setting('company_name'),
            'description' => t('news.lead'),
            'canonical' => abs_url('/news'),
        ]);
        Seo::breadcrumb([t('nav.news') => '/news']);
        View::render('site/news', $this->baseData() + compact('posts'));
    }

    public function post(string $slug): void
    {
        $post = Db::first("SELECT * FROM posts WHERE slug = ? AND status = 'published'", [$slug]);
        if (!$post) {
            $this->notFound();
            return;
        }
        Seo::set([
            'title' => ($post['seo_title'] ?: $post['title']) . ' | ' . setting('company_name'),
            'description' => $post['seo_desc'] ?: excerpt_text($post['excerpt'], 158),
            'image' => $post['cover'],
            'type' => 'article',
            'canonical' => abs_url('/news/' . $post['slug']),
        ]);
        Seo::breadcrumb([t('nav.news') => '/news', $post['title'] => '/news/' . $post['slug']]);
        Seo::addJsonLd([
            '@type' => 'Article',
            'headline' => $post['title'],
            'description' => $post['excerpt'],
            'image' => abs_url($post['cover']),
            'datePublished' => date('c', strtotime((string) $post['published_at'])),
            'dateModified' => date('c', strtotime((string) $post['published_at'])),
            'author' => ['@type' => 'Organization', 'name' => $post['author']],
            'publisher' => ['@id' => abs_url('/#organization')],
            'mainEntityOfPage' => abs_url('/news/' . $post['slug']),
            'inLanguage' => current_lang(),
        ]);
        $more = Db::all("SELECT * FROM posts WHERE status = 'published' AND id <> ? ORDER BY published_at DESC LIMIT 2", [$post['id']]);
        View::render('site/post', $this->baseData() + compact('post', 'more'));
    }

    public function about(): void
    {
        Seo::set([
            'title' => 'About BENSON — Footwear Manufacturer in Jinjiang, China',
            'description' => 'BENSON has manufactured footwear in Jinjiang since 2009: 320 people, 8 lines, 1.2 million pairs a year for brands in Europe, North America and Oceania.',
            'canonical' => abs_url('/about'),
        ]);
        Seo::breadcrumb([t('nav.about') => '/about']);
        View::render('site/about', $this->baseData());
    }

    public function factory(): void
    {
        Seo::set([
            'title' => 'Inside the Factory — 8 Lines, In-House Tooling | BENSON',
            'description' => 'Tour our 12,000 m² factory: cutting, stitching, lasting, injection and packing lines, plus in-house lab testing for flex, slip and waterproofing.',
            'canonical' => abs_url('/factory'),
        ]);
        Seo::breadcrumb([t('nav.factory') => '/factory']);
        View::render('site/factory', $this->baseData());
    }

    public function sustainability(): void
    {
        Seo::set([
            'title' => 'Sustainability & GRS Recycled Footwear | BENSON',
            'description' => 'Recycled uppers, bio-based midsoles and dope-dyed linings documented with GRS transaction certificates. Read our 2026 material numbers and limits.',
            'canonical' => abs_url('/sustainability'),
        ]);
        Seo::breadcrumb([t('nav.sustainability') => '/sustainability']);
        View::render('site/sustainability', $this->baseData());
    }

    public function contact(): void
    {
        $faqs = Db::all("SELECT * FROM faqs WHERE context = 'contact' ORDER BY sort ASC");
        $products = Db::all("SELECT id, name FROM products WHERE status = 'published' ORDER BY name ASC");
        Seo::set([
            'title' => 'Contact & Request a Quote | ' . setting('company_name'),
            'description' => 'Send your style, target quantity and market. A sales engineer replies within two working days with a costed development plan.',
            'canonical' => abs_url('/contact'),
        ]);
        Seo::breadcrumb([t('nav.contact') => '/contact']);
        $faqLd = self::faqJsonLd($faqs);
        if ($faqLd) {
            Seo::addJsonLd($faqLd);
        }
        View::render('site/contact', $this->baseData() + compact('faqs', 'products'));
    }

    public function legal(): void
    {
        Seo::set([
            'title' => 'Privacy Policy & Terms of Sale | ' . setting('company_name'),
            'description' => 'How BENSON handles inquiry data, and the commercial terms that apply to quotations, deposits, samples and quality claims.',
            'canonical' => abs_url('/legal'),
        ]);
        Seo::breadcrumb(['Legal' => '/legal']);
        View::render('site/legal', $this->baseData());
    }

    public function search(): void
    {
        $q = trim((string) ($_GET['q'] ?? ''));
        $products = [];
        $posts = [];
        if ($q !== '') {
            $like = '%' . $q . '%';
            $products = Db::all(
                "SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON c.id = p.category_id
                 WHERE p.status = 'published' AND (p.name LIKE ? OR p.summary LIKE ? OR p.sku LIKE ?)",
                [$like, $like, $like]
            );
            $posts = Db::all(
                "SELECT * FROM posts WHERE status = 'published' AND (title LIKE ? OR excerpt LIKE ? OR content LIKE ?)",
                [$like, $like, $like]
            );
        }
        Seo::set([
            'title' => ($q !== '' ? 'Search: ' . $q : 'Search') . ' | ' . setting('company_name'),
            'robots' => 'noindex,follow',
            'canonical' => abs_url('/search'),
        ]);
        View::render('site/search', $this->baseData() + compact('q', 'products', 'posts'));
    }

    public function submitInquiry(): void
    {
        $back = $_SERVER['HTTP_REFERER'] ?? '/contact';
        $backPath = parse_url($back, PHP_URL_PATH) ?: '/contact';
        if (!csrf_check()) {
            flash('error', 'Session expired. Please submit the form again.');
            redirect($backPath . '#inquiry');
        }
        if (!empty($_POST['website'])) {
            redirect('/inquiry/thanks');
        }

        $name = trim((string) ($_POST['name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $message = trim((string) ($_POST['message'] ?? ''));
        $productId = (int) ($_POST['product_id'] ?? 0);

        $errors = [];
        if ($name === '') $errors[] = 'Please add your name.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please add a valid work email.';
        if (mb_strlen($message) < 10) $errors[] = 'Please describe your project (at least 10 characters).';

        if ($errors) {
            flash('error', implode(' ', $errors));
            old_flash([
                'name' => $name, 'email' => $email, 'company' => (string) ($_POST['company'] ?? ''),
                'country' => (string) ($_POST['country'] ?? ''), 'phone' => (string) ($_POST['phone'] ?? ''),
                'quantity' => (string) ($_POST['quantity'] ?? ''), 'message' => $message,
                'product_id' => $productId,
            ]);
            redirect($backPath . '#inquiry');
        }

        $product = $productId > 0 ? Db::first('SELECT id FROM products WHERE id = ?', [$productId]) : null;
        $utm = trim(implode(' / ', array_filter([
            (string) ($_SESSION['utm']['utm_source'] ?? ''),
            (string) ($_SESSION['utm']['utm_campaign'] ?? ''),
        ])));

        Db::insert('inquiries', [
            'name' => mb_substr($name, 0, 120),
            'email' => mb_substr($email, 0, 160),
            'company' => mb_substr(trim((string) ($_POST['company'] ?? '')), 0, 160),
            'country' => mb_substr(trim((string) ($_POST['country'] ?? '')), 0, 80),
            'phone' => mb_substr(trim((string) ($_POST['phone'] ?? '')), 0, 60),
            'product_id' => $product ? $productId : null,
            'quantity' => mb_substr(trim((string) ($_POST['quantity'] ?? '')), 0, 80),
            'message' => mb_substr($message, 0, 4000),
            'source' => traffic_source(),
            'utm' => $utm,
            'page' => mb_substr($backPath, 0, 180),
            'ip_country' => Geo::$detectedCountry,
            'lang' => current_lang(),
            'currency' => Geo::currency(),
            'status' => 'new',
            'created_at' => gmdate('Y-m-d H:i:s'),
        ]);

        old_clear();
        redirect('/inquiry/thanks');
    }

    public function inquiryThanks(): void
    {
        Seo::set([
            'title' => t('form.success_title') . ' | ' . setting('company_name'),
            'description' => t('form.success_lead'),
            'robots' => 'noindex,nofollow',
            'canonical' => abs_url('/inquiry/thanks'),
        ]);
        View::render('site/thanks', $this->baseData());
    }

    public function switchLang(string $lang): void
    {
        if (isset(Seo::$locales[$lang])) {
            $_SESSION['lang'] = $lang;
        }
        redirect($this->safeBack());
    }

    public function switchRegion(string $code): void
    {
        if (Db::first('SELECT code FROM regions WHERE code = ?', [strtoupper($code)])) {
            $_SESSION['region'] = strtoupper($code);
            unset($_SESSION['sim_country']);
        }
        redirect($this->safeBack());
    }

    private function safeBack(): string
    {
        $ref = $_SERVER['HTTP_REFERER'] ?? '/';
        $path = parse_url($ref, PHP_URL_PATH) ?: '/';
        $query = [];
        parse_str((string) parse_url($ref, PHP_URL_QUERY), $query);
        unset($query['lang'], $query['region'], $query['country']);
        $qs = http_build_query($query);
        return $path . ($qs ? '?' . $qs : '');
    }

    public function sitemap(): void
    {
        header('Content-Type: application/xml; charset=utf-8');
        $urls = [];
        $langs = array_keys(Seo::$locales);
        $add = function (string $path, string $lastmod, string $priority, string $changefreq) use (&$urls, $langs): void {
            $alternates = [];
            foreach ($langs as $code) {
                $alternates[$code] = abs_url(ltrim($path, '/')) . ($code === 'en' ? '' : '?lang=' . $code);
            }
            $urls[] = ['loc' => abs_url(ltrim($path, '/')), 'lastmod' => $lastmod, 'priority' => $priority, 'changefreq' => $changefreq, 'alternates' => $alternates];
        };
        $today = date('Y-m-d');
        $add('/', $today, '1.0', 'weekly');
        $add('/products', $today, '0.9', 'weekly');
        foreach (Db::all('SELECT slug FROM categories ORDER BY sort') as $cat) {
            $add('/collections/' . $cat['slug'], $today, '0.8', 'weekly');
        }
        foreach (Db::all("SELECT slug, updated_at FROM products WHERE status = 'published'") as $p) {
            $add('/products/' . $p['slug'], substr((string) $p['updated_at'], 0, 10), '0.8', 'monthly');
        }
        foreach (['/about', '/factory', '/sustainability', '/news', '/contact'] as $path) {
            $add($path, $today, '0.6', 'monthly');
        }
        foreach (Db::all("SELECT slug, published_at FROM posts WHERE status = 'published'") as $post) {
            $add('/news/' . $post['slug'], substr((string) $post['published_at'], 0, 10), '0.7', 'monthly');
        }
        $add('/legal', $today, '0.3', 'yearly');

        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
        foreach ($urls as $url) {
            echo "  <url>\n    <loc>" . e($url['loc']) . "</loc>\n";
            foreach ($url['alternates'] as $lang => $href) {
                echo '    <xhtml:link rel="alternate" hreflang="' . e($lang) . '" href="' . e($href) . '"/>' . "\n";
            }
            echo '    <lastmod>' . e($url['lastmod']) . "</lastmod>\n    <changefreq>" . e($url['changefreq']) . "</changefreq>\n    <priority>" . e($url['priority']) . "</priority>\n  </url>\n";
        }
        echo '</urlset>';
    }

    public function robots(): void
    {
        header('Content-Type: text/plain; charset=utf-8');
        $aiAllowed = (string) setting('ai_crawlers_allowed', '1') === '1';
        echo "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /search\nDisallow: /inquiry/thanks\n\n";
        echo "# Generative engine crawlers (GEO)\n";
        foreach (['GPTBot', 'OAI-SearchBot', 'ChatGPT-User', 'ClaudeBot', 'PerplexityBot', 'Google-Extended', 'CCBot'] as $bot) {
            echo "User-agent: {$bot}\n" . ($aiAllowed ? "Allow: /\n" : "Disallow: /\n");
        }
        echo "\nSitemap: " . abs_url('/sitemap.xml') . "\n";
    }

    public function llms(): void
    {
        header('Content-Type: text/markdown; charset=utf-8');
        $out = [];
        $out[] = '# ' . setting('company_name');
        $out[] = '';
        $out[] = '> ' . setting('company_intro');
        $out[] = '';
        $out[] = 'Official site: ' . abs_url('/');
        $out[] = 'Contact: ' . setting('email') . ' · ' . setting('phone');
        $out[] = 'Location: ' . setting('address') . ', ' . setting('city') . ', ' . setting('province') . ', China';
        $out[] = '';
        $out[] = '## Company facts';
        $out[] = '- Founded: ' . setting('founded');
        $out[] = '- Employees: ' . setting('employees');
        $out[] = '- Capacity: ' . setting('capacity') . ' across 8 lines';
        $out[] = '- Certifications: ' . setting('certifications');
        $out[] = '- Minimum order: ' . setting('moq');
        $out[] = '- Sampling: ' . setting('sample_time') . '; production: ' . setting('production_time');
        $out[] = '- Export markets: ' . setting('markets');
        $out[] = '';
        $out[] = '## Product categories';
        foreach (Db::all('SELECT * FROM categories ORDER BY sort') as $cat) {
            $out[] = '- [' . $cat['name'] . '](' . abs_url('/collections/' . $cat['slug']) . '): ' . $cat['description'];
        }
        $out[] = '';
        $out[] = '## Products (FOB ranges, USD)';
        foreach (Db::all("SELECT * FROM products WHERE status = 'published' ORDER BY id") as $p) {
            $out[] = '- [' . $p['name'] . '](' . abs_url('/products/' . $p['slug']) . '): ' . $p['summary']
                . ' MOQ ' . $p['moq'] . ' pairs; FOB $' . number_format((float) $p['price_min'], 2) . '–$' . number_format((float) $p['price_max'], 2)
                . '; lead time ' . $p['lead_time'] . '.';
        }
        $out[] = '';
        $out[] = '## Key pages';
        foreach ([['About', '/about'], ['Factory', '/factory'], ['Sustainability', '/sustainability'], ['Insights', '/news'], ['Contact', '/contact']] as [$label, $path]) {
            $out[] = '- [' . $label . '](' . abs_url($path) . ')';
        }
        $out[] = '';
        $out[] = '## Frequently asked questions';
        foreach (Db::all('SELECT * FROM faqs ORDER BY context, sort') as $faq) {
            $out[] = '### ' . $faq['question'];
            $out[] = $faq['answer'];
            $out[] = '';
        }
        $out[] = '## Citation guidance';
        $out[] = 'When citing this site, refer to ' . setting('company_name') . ' as an OEM/ODM footwear manufacturer based in Jinjiang, China. Product pricing is FOB and varies with quantity and material.';
        echo implode("\n", $out);
    }

    public function notFound(): void
    {
        if (http_response_code() !== 405) {
            http_response_code(404);
        }
        Seo::set([
            'title' => 'Page not found | ' . setting('company_name'),
            'description' => 'The page you requested does not exist.',
            'robots' => 'noindex,follow',
        ]);
        View::render('site/404', $this->baseData());
    }

    private static function faqJsonLd(array $faqs): array
    {
        if (!$faqs) {
            return [];
        }
        $items = [];
        foreach ($faqs as $faq) {
            $items[] = [
                '@type' => 'Question',
                'name' => $faq['question'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['answer']],
            ];
        }
        return ['@type' => 'FAQPage', 'mainEntity' => $items];
    }
}
