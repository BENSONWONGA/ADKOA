<?php
declare(strict_types=1);

/** 后台控制器 */
final class AdminController
{
    private function guard(): void
    {
        Auth::requireLogin();
    }

    /** 后台页面统一使用独立布局 */
    private function view(string $template, array $data = []): void
    {
        View::render($template, $data, 'admin/layout');
    }

    public function loginForm(): void
    {
        if (Auth::check()) {
            redirect('/admin');
        }
        View::render('admin/login', ['title' => 'Sign in'], null);
    }

    public function login(): void
    {
        if (!csrf_check()) {
            flash('error', 'Session expired, try again.');
            redirect('/admin/login');
        }
        $email = (string) ($_POST['email'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        if (!Auth::attempt($email, $password)) {
            flash('error', 'Wrong email or password.');
            redirect('/admin/login');
        }
        flash('success', 'Welcome back, ' . (Auth::user()['name'] ?? '') . '.');
        redirect('/admin');
    }

    public function logout(): void
    {
        Auth::logout();
        flash('success', 'Signed out.');
        redirect('/admin/login');
    }

    public function dashboard(): void
    {
        $this->guard();
        $statusCounts = [];
        foreach (Db::all('SELECT status, COUNT(*) AS c FROM inquiries GROUP BY status') as $row) {
            $statusCounts[$row['status']] = (int) $row['c'];
        }

        $totalInquiries = (int) Db::value('SELECT COUNT(*) FROM inquiries');
        $newInquiries = $statusCounts['new'] ?? 0;
        $won = $statusCounts['won'] ?? 0;

        $last30 = (int) Db::value("SELECT COUNT(*) FROM inquiries WHERE created_at >= datetime('now', '-30 days')");
        $prev30 = (int) Db::value("SELECT COUNT(*) FROM inquiries WHERE created_at >= datetime('now', '-60 days') AND created_at < datetime('now', '-30 days')");
        $growth = $prev30 > 0 ? round(($last30 - $prev30) / $prev30 * 100) : ($last30 > 0 ? 100 : 0);

        $countries = Db::all(
            "SELECT COALESCE(NULLIF(country, ''), ip_country, 'Unknown') AS name, COUNT(*) AS total
             FROM inquiries GROUP BY name ORDER BY total DESC LIMIT 6"
        );

        $latest = Db::all(
            'SELECT i.*, p.name AS product_name FROM inquiries i
             LEFT JOIN products p ON p.id = i.product_id
             ORDER BY i.created_at DESC LIMIT 6'
        );

        $trend = [];
        for ($i = 13; $i >= 0; $i--) {
            $day = date('Y-m-d', strtotime("-{$i} days"));
            $count = (int) Db::value('SELECT COUNT(*) FROM inquiries WHERE substr(created_at, 1, 10) = ?', [$day]);
            $trend[] = ['day' => $day, 'count' => $count];
        }

        $productCounts = Db::all(
            "SELECT p.name, COUNT(i.id) AS total FROM products p
             LEFT JOIN inquiries i ON i.product_id = p.id
             GROUP BY p.id ORDER BY total DESC, p.id ASC LIMIT 5"
        );

        $audit = seo_audit();

        $this->view('admin/dashboard', [
            'title'         => 'Dashboard',
            'totalInquiries'=> $totalInquiries,
            'newInquiries'  => $newInquiries,
            'won'           => $won,
            'last30'        => $last30,
            'growth'        => $growth,
            'statusCounts'  => $statusCounts,
            'countries'     => $countries,
            'latest'        => $latest,
            'trend'         => $trend,
            'productCounts' => $productCounts,
            'audit'         => $audit,
            'productTotal'  => (int) Db::value('SELECT COUNT(*) FROM products'),
            'postTotal'     => (int) Db::value('SELECT COUNT(*) FROM posts'),
            'regionTotal'   => (int) Db::value('SELECT COUNT(*) FROM regions'),
        ]);
    }

    // ------------------------------------------------------------------ 产品

    public function products(): void
    {
        $this->guard();
        $q = trim((string) ($_GET['q'] ?? ''));
        $rows = $q === ''
            ? Db::all('SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id ORDER BY p.id DESC')
            : Db::all(
                'SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id
                 WHERE p.name LIKE ? OR p.sku LIKE ? ORDER BY p.id DESC',
                ['%' . $q . '%', '%' . $q . '%']
            );

        $this->view('admin/products', ['title' => 'Products', 'rows' => $rows, 'q' => $q]);
    }

    public function productForm(?int $id = null): void
    {
        $this->guard();
        $product = $id ? Db::first('SELECT * FROM products WHERE id = ?', [$id]) : null;
        if ($id && !$product) {
            flash('error', 'Product not found.');
            redirect('/admin/products');
        }
        $categories = Db::all('SELECT * FROM categories ORDER BY sort');
        $specs = $product ? (json_decode((string) $product['specs'], true) ?: []) : [];
        $specLines = [];
        foreach ($specs as $key => $value) {
            $specLines[] = $key . ': ' . $value;
        }

        $this->view('admin/product-form', [
            'title'      => $product ? 'Edit product' : 'New product',
            'product'    => $product,
            'categories' => $categories,
            'specLines'  => implode("\n", $specLines),
        ]);
    }

    public function productSave(): void
    {
        $this->guard();
        if (!csrf_check()) {
            flash('error', 'Session expired.');
            redirect('/admin/products');
        }

        $id = (int) ($_POST['id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        if ($name === '') {
            flash('error', 'Product name is required.');
            redirect($id ? '/admin/products/' . $id . '/edit' : '/admin/products/new');
        }

        $slug = trim((string) ($_POST['slug'] ?? '')) ?: str_slug($name);
        $specs = [];
        foreach (preg_split('/\r\n|\r|\n/', (string) ($_POST['specs'] ?? '')) as $line) {
            if (str_contains($line, ':')) {
                [$key, $value] = explode(':', $line, 2);
                $key = trim($key);
                if ($key !== '') {
                    $specs[$key] = trim($value);
                }
            }
        }

        $data = [
            'slug'        => $slug,
            'sku'         => (string) ($_POST['sku'] ?? ''),
            'category_id' => (int) ($_POST['category_id'] ?? 0) ?: null,
            'name'        => $name,
            'tagline'     => (string) ($_POST['tagline'] ?? ''),
            'summary'     => (string) ($_POST['summary'] ?? ''),
            'description' => (string) ($_POST['description'] ?? ''),
            'specs'       => json_encode($specs, JSON_UNESCAPED_UNICODE),
            'price_min'   => (float) ($_POST['price_min'] ?? 0),
            'price_max'   => (float) ($_POST['price_max'] ?? 0),
            'moq'         => (int) ($_POST['moq'] ?? 300),
            'lead_time'   => (string) ($_POST['lead_time'] ?? ''),
            'image'       => (string) ($_POST['image'] ?? ''),
            'featured'    => isset($_POST['featured']) ? 1 : 0,
            'status'      => ($_POST['status'] ?? 'published') === 'draft' ? 'draft' : 'published',
            'seo_title'   => (string) ($_POST['seo_title'] ?? ''),
            'seo_desc'    => (string) ($_POST['seo_desc'] ?? ''),
            'updated_at'  => gmdate('Y-m-d H:i:s'),
        ];

        try {
            if ($id) {
                Db::update('products', $data, 'id = ?', [$id]);
                flash('success', 'Product updated.');
            } else {
                $data['created_at'] = gmdate('Y-m-d H:i:s');
                Db::insert('products', $data);
                flash('success', 'Product created.');
            }
        } catch (PDOException $e) {
            flash('error', 'Save failed: the URL slug must be unique.');
            redirect($id ? '/admin/products/' . $id . '/edit' : '/admin/products/new');
        }

        redirect('/admin/products');
    }

    public function productDelete(int $id): void
    {
        $this->guard();
        if (csrf_check()) {
            Db::exec('DELETE FROM products WHERE id = ?', [$id]);
            flash('success', 'Product deleted.');
        }
        redirect('/admin/products');
    }

    public function productToggle(int $id): void
    {
        $this->guard();
        if (csrf_check()) {
            Db::exec("UPDATE products SET status = CASE WHEN status = 'published' THEN 'draft' ELSE 'published' END WHERE id = ?", [$id]);
            flash('success', 'Product status updated.');
        }
        redirect('/admin/products');
    }

    // ------------------------------------------------------------------ 分类

    public function categories(): void
    {
        $this->guard();
        $rows = Db::all('SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS product_count
                         FROM categories c ORDER BY c.sort');
        $this->view('admin/categories', ['title' => 'Categories', 'rows' => $rows]);
    }

    public function categorySave(): void
    {
        $this->guard();
        if (!csrf_check()) {
            redirect('/admin/categories');
        }
        $id = (int) ($_POST['id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        if ($name === '') {
            flash('error', 'Category name is required.');
            redirect('/admin/categories');
        }
        $data = [
            'name'        => $name,
            'slug'        => trim((string) ($_POST['slug'] ?? '')) ?: str_slug($name),
            'tagline'     => (string) ($_POST['tagline'] ?? ''),
            'description' => (string) ($_POST['description'] ?? ''),
            'image'       => (string) ($_POST['image'] ?? ''),
            'sort'        => (int) ($_POST['sort'] ?? 0),
        ];
        if ($id) {
            Db::update('categories', $data, 'id = ?', [$id]);
            flash('success', 'Category updated.');
        } else {
            Db::insert('categories', $data);
            flash('success', 'Category created.');
        }
        redirect('/admin/categories');
    }

    public function categoryDelete(int $id): void
    {
        $this->guard();
        if (csrf_check()) {
            Db::exec('DELETE FROM categories WHERE id = ?', [$id]);
            flash('success', 'Category deleted.');
        }
        redirect('/admin/categories');
    }

    // ------------------------------------------------------------------ 文章

    public function posts(): void
    {
        $this->guard();
        $rows = Db::all('SELECT * FROM posts ORDER BY published_at DESC');
        $this->view('admin/posts', ['title' => 'Insights', 'rows' => $rows]);
    }

    public function postForm(?int $id = null): void
    {
        $this->guard();
        $post = $id ? Db::first('SELECT * FROM posts WHERE id = ?', [$id]) : null;
        if ($id && !$post) {
            flash('error', 'Article not found.');
            redirect('/admin/posts');
        }
        $this->view('admin/post-form', ['title' => $post ? 'Edit article' : 'New article', 'post' => $post]);
    }

    public function postSave(): void
    {
        $this->guard();
        if (!csrf_check()) {
            redirect('/admin/posts');
        }
        $id = (int) ($_POST['id'] ?? 0);
        $title = trim((string) ($_POST['title'] ?? ''));
        if ($title === '') {
            flash('error', 'Title is required.');
            redirect($id ? '/admin/posts/' . $id . '/edit' : '/admin/posts/new');
        }
        $publishedAt = (string) ($_POST['published_at'] ?? '');
        $data = [
            'slug'         => trim((string) ($_POST['slug'] ?? '')) ?: str_slug($title),
            'title'        => $title,
            'excerpt'      => (string) ($_POST['excerpt'] ?? ''),
            'content'      => (string) ($_POST['content'] ?? ''),
            'cover'        => (string) ($_POST['cover'] ?? ''),
            'category'     => (string) ($_POST['category'] ?? 'Insight'),
            'author'       => (string) ($_POST['author'] ?? 'BENSON Editorial'),
            'read_minutes' => (int) ($_POST['read_minutes'] ?? 5),
            'status'       => ($_POST['status'] ?? 'published') === 'draft' ? 'draft' : 'published',
            'published_at' => $publishedAt !== '' ? str_replace('T', ' ', $publishedAt) : gmdate('Y-m-d H:i:s'),
            'seo_title'    => (string) ($_POST['seo_title'] ?? ''),
            'seo_desc'     => (string) ($_POST['seo_desc'] ?? ''),
        ];

        try {
            if ($id) {
                Db::update('posts', $data, 'id = ?', [$id]);
                flash('success', 'Article updated.');
            } else {
                Db::insert('posts', $data);
                flash('success', 'Article created.');
            }
        } catch (PDOException $e) {
            flash('error', 'Save failed: slug must be unique.');
            redirect($id ? '/admin/posts/' . $id . '/edit' : '/admin/posts/new');
        }
        redirect('/admin/posts');
    }

    public function postDelete(int $id): void
    {
        $this->guard();
        if (csrf_check()) {
            Db::exec('DELETE FROM posts WHERE id = ?', [$id]);
            flash('success', 'Article deleted.');
        }
        redirect('/admin/posts');
    }

    // ------------------------------------------------------------------ 询盘

    public function inquiries(): void
    {
        $this->guard();
        $status = (string) ($_GET['status'] ?? '');
        $q = trim((string) ($_GET['q'] ?? ''));

        $where = ['1 = 1'];
        $params = [];
        if (in_array($status, ['new', 'contacted', 'quoted', 'won', 'lost'], true)) {
            $where[] = 'i.status = ?';
            $params[] = $status;
        }
        if ($q !== '') {
            $where[] = '(i.name LIKE ? OR i.email LIKE ? OR i.company LIKE ? OR i.message LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like, $like);
        }

        $rows = Db::all(
            'SELECT i.*, p.name AS product_name FROM inquiries i LEFT JOIN products p ON p.id = i.product_id
             WHERE ' . implode(' AND ', $where) . ' ORDER BY i.created_at DESC',
            $params
        );
        $counts = [];
        foreach (Db::all('SELECT status, COUNT(*) AS c FROM inquiries GROUP BY status') as $row) {
            $counts[$row['status']] = (int) $row['c'];
        }

        $this->view('admin/inquiries', [
            'title'  => 'Inquiries',
            'rows'   => $rows,
            'status' => $status,
            'q'      => $q,
            'counts' => $counts,
        ]);
    }

    public function inquiry(int $id): void
    {
        $this->guard();
        $row = Db::first(
            'SELECT i.*, p.name AS product_name, p.slug AS product_slug FROM inquiries i
             LEFT JOIN products p ON p.id = i.product_id WHERE i.id = ?',
            [$id]
        );
        if (!$row) {
            flash('error', 'Inquiry not found.');
            redirect('/admin/inquiries');
        }
        $this->view('admin/inquiry', ['title' => 'Inquiry #' . $id, 'row' => $row]);
    }

    public function inquiryUpdate(int $id): void
    {
        $this->guard();
        if (!csrf_check()) {
            redirect('/admin/inquiries/' . $id);
        }
        $status = (string) ($_POST['status'] ?? 'new');
        if (!in_array($status, ['new', 'contacted', 'quoted', 'won', 'lost'], true)) {
            $status = 'new';
        }
        Db::update('inquiries', [
            'status' => $status,
            'note'   => (string) ($_POST['note'] ?? ''),
        ], 'id = ?', [$id]);
        flash('success', 'Inquiry updated.');
        redirect('/admin/inquiries/' . $id);
    }

    public function inquiriesExport(): void
    {
        $this->guard();
        $rows = Db::all(
            'SELECT i.*, p.name AS product_name FROM inquiries i LEFT JOIN products p ON p.id = i.product_id ORDER BY i.created_at DESC'
        );
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="benson-inquiries-' . date('Ymd') . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['ID', 'Date', 'Name', 'Email', 'Company', 'Country', 'Phone', 'Product', 'Quantity', 'Message', 'Source', 'UTM', 'Page', 'IP country', 'Language', 'Currency', 'Status', 'Note']);
        foreach ($rows as $row) {
            fputcsv($out, [
                $row['id'], $row['created_at'], $row['name'], $row['email'], $row['company'], $row['country'],
                $row['phone'], $row['product_name'], $row['quantity'], $row['message'], $row['source'], $row['utm'],
                $row['page'], $row['ip_country'], $row['lang'], $row['currency'], $row['status'], $row['note'],
            ]);
        }
        fclose($out);
    }

    // ------------------------------------------------------------------ SEO

    public function seo(): void
    {
        $this->guard();

        $products = Db::all("SELECT id, name, slug, seo_title, seo_desc, status FROM products ORDER BY id");
        $posts = Db::all("SELECT id, title, slug, seo_title, seo_desc, status FROM posts ORDER BY id");
        $audit = seo_audit();
        $sample = Db::first("SELECT * FROM products WHERE status = 'published' ORDER BY featured DESC LIMIT 1");

        $this->view('admin/seo', [
            'title'    => 'SEO center',
            'audit'    => $audit,
            'products' => $products,
            'posts'    => $posts,
            'sample'   => $sample,
        ]);
    }

    public function seoSave(): void
    {
        $this->guard();
        if (!csrf_check()) {
            redirect('/admin/seo');
        }
        $keys = ['default_title', 'default_description', 'default_keywords', 'og_image', 'site_url', 'locales'];
        foreach ($keys as $key) {
            if (isset($_POST[$key])) {
                setting_set($key, trim((string) $_POST[$key]));
            }
        }
        foreach (['schema_enabled', 'sitemap_enabled', 'llms_enabled'] as $toggle) {
            setting_set($toggle, isset($_POST[$toggle]) ? '1' : '0');
        }
        flash('success', 'SEO settings saved. Canonical, sitemap and metadata regenerate on next request.');
        redirect('/admin/seo');
    }

    // ------------------------------------------------------------------ GEO

    public function geo(): void
    {
        $this->guard();
        $regions = Db::all('SELECT * FROM regions ORDER BY is_default DESC, id ASC');
        $countryStats = Db::all(
            "SELECT COALESCE(NULLIF(country, ''), ip_country, 'Unknown') AS name, COUNT(*) AS total
             FROM inquiries GROUP BY name ORDER BY total DESC LIMIT 8"
        );
        $langStats = Db::all("SELECT lang, COUNT(*) AS total FROM inquiries GROUP BY lang ORDER BY total DESC");
        $currencyStats = Db::all("SELECT currency, COUNT(*) AS total FROM inquiries GROUP BY currency ORDER BY total DESC");
        $simCountry = $_SESSION['sim_country'] ?? '';

        $this->view('admin/geo', [
            'title'         => 'GEO center',
            'regions'       => $regions,
            'countryStats'  => $countryStats,
            'langStats'     => $langStats,
            'currencyStats' => $currencyStats,
            'simCountry'    => $simCountry,
        ]);
    }

    public function geoSave(): void
    {
        $this->guard();
        if (!csrf_check()) {
            redirect('/admin/geo');
        }
        foreach (['ai_crawlers_allowed'] as $toggle) {
            setting_set($toggle, isset($_POST[$toggle]) ? '1' : '0');
        }
        flash('success', 'GEO settings saved.');
        redirect('/admin/geo');
    }

    public function geoSimulate(): void
    {
        $this->guard();
        $country = strtoupper(substr((string) ($_POST['country'] ?? ''), 0, 2));
        if ($country !== '') {
            $_SESSION['sim_country'] = $country;
            unset($_SESSION['region']);
            flash('success', 'Visitor country simulated as ' . $country . '. Frontend region targeting updated.');
        } else {
            unset($_SESSION['sim_country'], $_SESSION['region']);
            flash('success', 'Simulation cleared. Geo detection returns to automatic.');
        }
        redirect('/admin/geo');
    }

    public function regionSave(): void
    {
        $this->guard();
        if (!csrf_check()) {
            redirect('/admin/geo');
        }
        $id = (int) ($_POST['id'] ?? 0);
        $code = strtoupper(trim((string) ($_POST['code'] ?? '')));
        $name = trim((string) ($_POST['name'] ?? ''));
        if ($code === '' || $name === '') {
            flash('error', 'Region code and name are required.');
            redirect('/admin/geo');
        }
        $isDefault = isset($_POST['is_default']) ? 1 : 0;
        if ($isDefault) {
            Db::exec('UPDATE regions SET is_default = 0');
        }
        $data = [
            'code'         => $code,
            'country_code' => strtoupper(trim((string) ($_POST['country_code'] ?? $code))),
            'name'         => $name,
            'currency'     => strtoupper(trim((string) ($_POST['currency'] ?? 'USD'))),
            'rate'         => (float) ($_POST['rate'] ?? 1),
            'language'     => (string) ($_POST['language'] ?? 'en'),
            'lead_time'    => (string) ($_POST['lead_time'] ?? ''),
            'incoterm'     => (string) ($_POST['incoterm'] ?? 'DDP'),
            'tax_note'     => (string) ($_POST['tax_note'] ?? ''),
            'office'       => (string) ($_POST['office'] ?? ''),
            'is_default'   => $isDefault,
        ];
        try {
            if ($id) {
                Db::update('regions', $data, 'id = ?', [$id]);
            } else {
                Db::insert('regions', $data);
            }
            flash('success', 'Market region saved.');
        } catch (PDOException $e) {
            flash('error', 'Region code must be unique.');
        }
        redirect('/admin/geo');
    }

    public function regionDelete(int $id): void
    {
        $this->guard();
        if (csrf_check()) {
            Db::exec('DELETE FROM regions WHERE id = ? AND is_default = 0', [$id]);
            flash('success', 'Region removed.');
        }
        redirect('/admin/geo');
    }

    // ------------------------------------------------------------------ 设置

    public function settings(): void
    {
        $this->guard();
        $keys = [
            'company_name', 'company_short', 'tagline', 'company_intro', 'email', 'phone', 'whatsapp',
            'address', 'city', 'province', 'founded', 'employees', 'capacity', 'moq', 'sample_time',
            'production_time', 'certifications', 'markets', 'linkedin', 'instagram', 'youtube',
            'analytics_id', 'turnstile_key',
        ];
        $values = [];
        foreach ($keys as $key) {
            $values[$key] = (string) setting($key, '');
        }
        $this->view('admin/settings', ['title' => 'Settings', 'values' => $values]);
    }

    public function settingsSave(): void
    {
        $this->guard();
        if (!csrf_check()) {
            redirect('/admin/settings');
        }
        $keys = [
            'company_name', 'company_short', 'tagline', 'company_intro', 'email', 'phone', 'whatsapp',
            'address', 'city', 'province', 'founded', 'employees', 'capacity', 'moq', 'sample_time',
            'production_time', 'certifications', 'markets', 'linkedin', 'instagram', 'youtube',
            'analytics_id', 'turnstile_key',
        ];
        foreach ($keys as $key) {
            if (isset($_POST[$key])) {
                setting_set($key, trim((string) $_POST[$key]));
            }
        }
        flash('success', 'Settings saved.');
        redirect('/admin/settings');
    }
}
