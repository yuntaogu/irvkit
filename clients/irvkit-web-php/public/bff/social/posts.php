<?php
// public/bff/social/posts.php
declare(strict_types=1);
require __DIR__ . '/../_bff.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    // 读取分页参数：默认 page=1, limit=10
    $page  = max(1, (int)($_GET['page'] ?? 1));
    $limit = max(1, min(100, (int)($_GET['limit'] ?? 10)));

    // 拼接查询字符串
    $qs = http_build_query([
        'page'  => $page,
        'limit' => $limit,
    ]);

    // 向后端 API 转发请求，带上分页参数
    $r    = nk_api_with_refresh('GET', '/social/posts?' . $qs);
    $body = json_decode($r['body'] ?? '', true);

    // 兜底兼容：
    // - 旧接口可能直接返回数组
    // - 新接口返回 {items:[], next_page:2} 或 {data:[]}
    if (is_array($body) && array_is_list($body)) {
        $items    = $body;
        $nextPage = null;
    } else {
        $items    = $body['items'] ?? ($body['data'] ?? []);
        $nextPage = $body['next_page'] ?? ($body['nextPage'] ?? null);
    }

    bff_ok([
        'items'     => $items,
        'next_page' => $nextPage,
        'page'      => $page,   // 可选：当前页，前端不用也没关系
    ], $r['status']);
    // ↑ 前端现在可以用 resp.items 和 resp.next_page 做懒加载
}

if ($method === 'POST') {
    $in = bff_input();
    // 前期没接 auth，就从前端传；接入后直接用 $_SESSION['uid']
    $payload = [
        //'user_id' => (int)($in['user_id'] ?? ($_SESSION['uid'] ?? 0)),
        'content' => (string)($in['content'] ?? ''),
    ];
    $r    = nk_api_with_refresh('POST', '/social/posts', $payload);
    $data = json_decode($r['body'] ?? '', true) ?: [];
    bff_ok($data, $r['status']);
}

bff_fail('Method not allowed', 405);