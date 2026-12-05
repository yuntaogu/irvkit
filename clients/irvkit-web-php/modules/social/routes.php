<?php
$ROUTES['/social'] = function () {
    $title = "Social · " . AppInfo::siteName();
    $metaDesc = "A simple social feed demo plugin.";
    include __DIR__ . '/views/feed.php';
};

// 详情页（/social/post?id=123）
$ROUTES['/social/post'] = function () {
    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0) {
        http_response_code(400);
        echo "Bad request: missing id";
        return;
    }
    $title    = "Post #{$id} · " . AppInfo::siteName();
    $metaDesc = "Post detail and replies.";
    include __DIR__ . '/views/post.php';
};

// 兼容老链接：/social/post.php?id=123 -> 301 到 /social/post?id=123
$ROUTES['/social/post.php'] = function () {
    $qs = $_SERVER['QUERY_STRING'] ?? '';
    $to = '/social/post' . ($qs ? ('?' . $qs) : '');
    header('Location: ' . $to, true, 301);
    exit;
};

// （可选）支持漂亮URL：/social/post/123
// 仅当简易路由器支持“后置匹配”或有一个“动态路由”数组时使用
if (!isset($DYNAMIC_ROUTES)) $DYNAMIC_ROUTES = [];
$DYNAMIC_ROUTES[] = [
    '#^/social/post/(\d+)$#',
    function ($m) {
        $_GET['id'] = (int)$m[1];
        $title    = "Post #{$m[1]} · " . AppInfo::siteName();
        $metaDesc = "Post detail and replies.";
        include __DIR__ . '/views/post.php';
    }
];