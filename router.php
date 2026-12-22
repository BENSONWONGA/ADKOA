<?php
declare(strict_types=1);

/**
 * PHP 内置服务器路由脚本：
 *   php -S 127.0.0.1:8123 router.php
 * 静态文件从 public/ 目录输出，其余请求交给前端控制器。
 */
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$publicDir = realpath(__DIR__ . '/public') ?: __DIR__ . '/public';
$file = realpath($publicDir . $path);

if ($path !== '/' && $file !== false && str_starts_with($file, $publicDir) && is_file($file)) {
    $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    $types = [
        'css'   => 'text/css; charset=utf-8',
        'js'    => 'application/javascript; charset=utf-8',
        'svg'   => 'image/svg+xml',
        'png'   => 'image/png',
        'jpg'   => 'image/jpeg',
        'jpeg'  => 'image/jpeg',
        'webp'  => 'image/webp',
        'ico'   => 'image/x-icon',
        'woff2' => 'font/woff2',
        'txt'   => 'text/plain; charset=utf-8',
        'xml'   => 'application/xml; charset=utf-8',
    ];

    if (isset($types[$extension])) {
        header('Content-Type: ' . $types[$extension]);
        header('Content-Length: ' . filesize($file));
        header('Cache-Control: public, max-age=86400');
        readfile($file);
        return;
    }
}

require $publicDir . '/index.php';
