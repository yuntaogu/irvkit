<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/Support/error_handler.php';
require __DIR__ . '/bff/_common.php';
nk_bootstrap_user();

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// 如果是静态资源（js/css/icons），直接交给服务器处理，不走 PHP 路由
if (preg_match('#^/(assets|js|css|icons|images)/#', $uri)) {
    return false;
}
require __DIR__ . '/../bootstrap.php';
require __DIR__ . '/../app/routes.php';
