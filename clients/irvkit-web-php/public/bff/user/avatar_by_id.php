<?php
// public/bff/avatar_by_id.php
declare(strict_types=1);

require __DIR__ . '/../_common.php';
nk_start_session();

// id 可以匿名访问
$id = (string)($_GET['id'] ?? '');
if (!ctype_digit($id)) {
    http_response_code(400);
    echo 'bad id';
    exit;
}

try {
    // 直接透传给后端匿名头像接口
    $r = nk_curl('GET', rtrim(nk_api_base(), '/') . "/users/{$id}/avatar");
} catch (Throwable $e) {
    http_response_code(502);
    echo 'upstream error';
    exit;
}

$status = (int)($r['status'] ?? 0);
$body   = (string)($r['body'] ?? '');
foreach (['Content-Type', 'Last-Modified', 'Cache-Control', 'ETag'] as $h) {
    $v = $r['headers'][$h] ?? $r['headers'][strtolower($h)] ?? null;
    if ($v) header("$h: $v");
}
http_response_code($status ?: 200);
echo $body;
