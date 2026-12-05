<?php
declare(strict_types=1);
require __DIR__ . '/../_bff.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $id = (int)($_GET['id'] ?? 0);
    $r    = nk_api_with_refresh('GET', '/social/post/' . $id);
    $body = json_decode($r['body'] ?? '', true) ?: [];

    // 上游可能是 {ok, data:{...}} 或直接 {...}
    $payload = $body['data'] ?? $body;

    // 统一输出为 {post, comments, next_cursor, has_more}
    if (isset($payload['post'])) {
        $out = [
            'post'        => $payload['post'],
            'comments'    => $payload['comments']    ?? [],
            'next_cursor' => $payload['next_cursor'] ?? null,
            'has_more'    => $payload['has_more']    ?? false,
        ];
    } else {
        // 如果上游直接给的是单个 post 对象
        $out = [
            'post'        => $payload,
            'comments'    => [],
            'next_cursor' => null,
            'has_more'    => false,
        ];
    }

    bff_ok($out, $r['status']); // ✅ 不再返回 items
}

bff_fail('Method not allowed', 405);