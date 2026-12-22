<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

$router = new Router();
$site = new SiteController();
$admin = new AdminController();

// ---------------------------------------------------------------- 前台
$router->get('/', [$site, 'home']);
$router->get('/products', fn() => $site->products());
$router->get('/collections/{slug}', fn(string $slug) => $site->products($slug));
$router->get('/products/{slug}', [$site, 'product']);
$router->get('/news', [$site, 'news']);
$router->get('/news/{slug}', [$site, 'post']);
$router->get('/about', [$site, 'about']);
$router->get('/factory', [$site, 'factory']);
$router->get('/sustainability', [$site, 'sustainability']);
$router->get('/contact', [$site, 'contact']);
$router->get('/legal', [$site, 'legal']);
$router->get('/search', [$site, 'search']);
$router->post('/inquiry', [$site, 'submitInquiry']);
$router->get('/inquiry/thanks', [$site, 'inquiryThanks']);
$router->get('/lang/{code}', [$site, 'switchLang']);
$router->get('/region/{code}', [$site, 'switchRegion']);

// SEO / GEO 端点
$router->get('/sitemap.xml', [$site, 'sitemap']);
$router->get('/robots.txt', [$site, 'robots']);
$router->get('/llms.txt', [$site, 'llms']);

// ---------------------------------------------------------------- 后台
$router->get('/admin/login', [$admin, 'loginForm']);
$router->post('/admin/login', [$admin, 'login']);
$router->post('/admin/logout', [$admin, 'logout']);

$router->get('/admin', [$admin, 'dashboard']);

$router->get('/admin/products', [$admin, 'products']);
$router->get('/admin/products/new', fn() => $admin->productForm());
$router->get('/admin/products/{id}/edit', fn(string $id) => $admin->productForm((int) $id));
$router->post('/admin/products/save', [$admin, 'productSave']);
$router->post('/admin/products/{id}/delete', fn(string $id) => $admin->productDelete((int) $id));
$router->post('/admin/products/{id}/toggle', fn(string $id) => $admin->productToggle((int) $id));

$router->get('/admin/categories', [$admin, 'categories']);
$router->post('/admin/categories/save', [$admin, 'categorySave']);
$router->post('/admin/categories/{id}/delete', fn(string $id) => $admin->categoryDelete((int) $id));

$router->get('/admin/posts', [$admin, 'posts']);
$router->get('/admin/posts/new', fn() => $admin->postForm());
$router->get('/admin/posts/{id}/edit', fn(string $id) => $admin->postForm((int) $id));
$router->post('/admin/posts/save', [$admin, 'postSave']);
$router->post('/admin/posts/{id}/delete', fn(string $id) => $admin->postDelete((int) $id));

$router->get('/admin/inquiries', [$admin, 'inquiries']);
$router->get('/admin/inquiries/export', [$admin, 'inquiriesExport']);
$router->get('/admin/inquiries/{id}', fn(string $id) => $admin->inquiry((int) $id));
$router->post('/admin/inquiries/{id}/update', fn(string $id) => $admin->inquiryUpdate((int) $id));

$router->get('/admin/seo', [$admin, 'seo']);
$router->post('/admin/seo/save', [$admin, 'seoSave']);

$router->get('/admin/geo', [$admin, 'geo']);
$router->post('/admin/geo/save', [$admin, 'geoSave']);
$router->post('/admin/geo/simulate', [$admin, 'geoSimulate']);
$router->post('/admin/geo/region/save', [$admin, 'regionSave']);
$router->post('/admin/geo/region/{id}/delete', fn(string $id) => $admin->regionDelete((int) $id));

$router->get('/admin/settings', [$admin, 'settings']);
$router->post('/admin/settings/save', [$admin, 'settingsSave']);

$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
