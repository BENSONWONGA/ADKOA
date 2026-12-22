<?php
declare(strict_types=1);

/**
 * BENSON FOOTWEAR — 应用引导文件
 * 纯 PHP 8 实现，无 Composer 依赖；数据层使用 SQLite。
 */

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
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'path'     => '/',
    ]);
    session_start();
}

Db::boot();     // 连接 SQLite，首次访问自动建表 + 写入演示数据
Geo::boot();    // 解析访问者国家 / 语言 / 货币
Seo::boot();    // 载入站点级 SEO 默认值
