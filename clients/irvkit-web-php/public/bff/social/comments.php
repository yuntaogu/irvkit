<?php
// public/bff/social/comments.php

declare(strict_types=1);
require __DIR__ . '/../_bff.php';

$pid = (int)($_GET['post_id'] ?? 0);
if ($pid <= 0) {
    bff_fail('Invalid post_id', 400);
}

// 前端会传 ?limit=3&offset=0 之类的，这里透传给后端
$limit  = isset($_GET['limit'])  ? max(1, min(100, (int)$_GET['limit'])) : 20;
$offset = isset($_GET['offset']) ? max(0, (int)$_GET['offset'])        : 0;

$query = http_build_query([
    'limit'  => $limit,
    'offset' => $offset,
]);

// 服务器端约定：GET /api/v1/social/posts/{id}/comments?limit=&offset=
$r = nk_api_with_refresh('GET', "/social/posts/{$pid}/comments?{$query}");

$body  = json_decode($r['body'] ?? '', true);

// 兼容：数组 / {items:...} / {data:...}
$items = (is_array($body) && array_is_list($body))
    ? $body
    : ($body['items'] ?? ($body['data'] ?? []));

// 保持原来的包裹结构不变，前端现有解析逻辑可以继续用
bff_ok(['items' => $items], $r['status']);