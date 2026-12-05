<?php
declare(strict_types=1);

$uri  = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = __DIR__ . $uri;

// 拒绝目录穿越
if (strpos($uri, '..') !== false) {
    http_response_code(400);
    exit('Bad Request');
}

// ✅ 若是存在的静态文件，则直接交给内置服务器返回
if ($uri !== '/' && is_file($path)) {
    return false;
}

// ✅ 其他请求交给前端控制器
require __DIR__ . '/index.php';