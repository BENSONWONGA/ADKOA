<?php
declare(strict_types=1);

/** BENSON FOOTWEAR — 应用引导 */
define('BASE_PATH', dirname(__DIR__));
define('APP_PATH', BASE_PATH . '/app');
define('VIEW_PATH', BASE_PATH . '/views');
define('STORAGE_PATH', BASE_PATH . '/storage');
define('PUBLIC_PATH', BASE_PATH . '/public');

mb_internal_encoding('UTF-8');
date_default_timezone_set('UTC');

require APP_PATH . '/helpers.php';
require APP_PATH . '/Db.php';
require APP_PATH . '/Router.php';
require APP_PATH . '/View.php';
require APP_PATH . '/Seo.php';
require APP_PATH . '/Geo.php';
require APP_PATH . '/Auth.php';
require APP_PATH . '/Install.php';
require APP_PATH . '/SiteController.php';
require APP_PATH . '/AdminController.php';

if (PHP_SAPI !== 'cli' && session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'path' => '/']);
    session_start();
    // 动态页面不缓存，避免登录页/表单拿到过期的 CSRF token
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
}

Db::boot();
Geo::boot();
Seo::boot();
