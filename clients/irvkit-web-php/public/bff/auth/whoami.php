<?php
declare(strict_types=1);

require __DIR__ . '/../_bff.php';

// 调用后端 /api/v1/me，通过 JWT cookie 判断登录
$r = nk_api_with_refresh('GET', '/me');
$body = json_decode($r['body'] ?? '', true);

// 如果后端返回 200 且包含用户信息，则返回用户数据
if ($r['status'] === 200 && isset($body['data']) && is_array($body['data'])) {
    bff_ok(['uid' => $body['data']['id'] ?? 0, 'user' => $body['data']]);
}

// 否则视为未登录
bff_ok(['uid' => 0, 'user' => null]);