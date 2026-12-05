<?php
declare(strict_types=1);

require __DIR__ . '/../_bff.php';

bff_expect_method('POST');

// ✅ 与发帖同样严格：必须登录，从 /api/v1/me 获取 uid
$me  = nk_require_user();               // 未登录会直接 401
$uid = (int)$me['id'];

// 解析输入：兼容 {id} 或 {post_id}，comment 可选
$in      = bff_input();
$postId  = (int)($in['id'] ?? $in['post_id'] ?? 0);
$comment = isset($in['comment']) ? trim((string)$in['comment']) : null;

if ($postId <= 0) {
    bff_fail('Invalid input', 400);
}

// ✅ 与发帖相同：调用 nk_api_with_refresh，并带上 user_id
$payload = ['user_id' => $uid];
if ($comment !== null) $payload['comment'] = $comment;

$r = nk_api_with_refresh('POST', "/social/posts/{$postId}/repost", $payload);

// 统一响应
$data = json_decode($r['body'] ?? '', true);
if (!is_array($data)) $data = ['ok' => $r['status'] >= 200 && $r['status'] < 300];
bff_ok($data, $r['status']);