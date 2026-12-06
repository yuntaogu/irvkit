<?php
// app/Views/routes.php
require_once __DIR__ . '/../bootstrap.php';


/** Get the true request path (not includes query) */
$reqPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';

/** 计算应用 URL 前缀：对 php -S（router.php）/Apache/Nginx 都更稳妥 */
$prefix = dirname($_SERVER['PHP_SELF'] ?? '') ?: '';
$prefix = str_replace('\\', '/', $prefix);
$prefix = rtrim($prefix, '/');
if ($prefix === '/') $prefix = ''; // 根目录时置空

/** 去掉前缀（如果存在） */
if ($prefix && str_starts_with($reqPath, $prefix)) {
    $reqPath = substr($reqPath, strlen($prefix));
}

/** 规范化首页：/、/index.php、空字符串、/public 这类都归一到 / */
$reqPath = rtrim($reqPath, '/');
if ($reqPath === '' || $reqPath === '/index.php' || $reqPath === '/public') {
    $reqPath = '/';
}

/** 路由表（核心页） */
$ROUTES = [
    '/robots.txt' => fn() => require __DIR__ . '/../public/seo/robots.php',
    '/sitemap.xml' => fn() => require __DIR__ . '/../public/seo/sitemap.xml.php',
    '/'         => fn() => require __DIR__ . '/Views/home.php',
    '/login'    => fn() => require __DIR__ . '/Views/login.php',
    '/register' => fn() => require __DIR__ . '/Views/register.php',
    '/me'       => fn() => require __DIR__ . '/Views/me.php',
    '/download' => fn() => require __DIR__ . '/Views/download.php',
    '/services' => fn() => require __DIR__ . '/Views/services.php',
    '/contact'     => fn() => require __DIR__ . '/Views/contact.php',
    '/edit_profile' => fn() => require __DIR__ . '/Views/edit_profile.php',
    '/change_password' => fn() => require __DIR__ . '/Views/change_password.php',
    '/delete-account' => fn() => require __DIR__ . '/Views/delete_account.php',
];

/** 自动加载模块路由（如 modules/social/routes.php） */
foreach (glob(__DIR__ . '/../modules/*/routes.php') as $file) {
    require $file; // 模块文件里只往 $ROUTES[] 里追加，不要再 require bootstrap
}

/** 分发 */
if (isset($ROUTES[$reqPath])) {
    $ROUTES[$reqPath]();
    exit;
}

http_response_code(404);
echo "<!doctype html><meta charset='utf-8'><div style='padding:24px;font-family:system-ui'>404 Not Found"
    . "<br><small>path: " . h($reqPath) . "</small></div>";
