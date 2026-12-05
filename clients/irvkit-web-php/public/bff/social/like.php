<?php
declare(strict_types=1);

require __DIR__ . '/../_bff.php';

bff_expect_method('POST');

$in = bff_input();
$postId = (int)($in['id'] ?? $in['post_id'] ?? 0);
if ($postId <= 0) {
    bff_fail('Invalid input', 400);
}

// ✅ 不强制登录：尝试读取当前用户，有则带上，没有也照样点赞
$me  = nk_current_user();                 // 成功时返回 ['id'=>...]
$uid = is_array($me ?? null) ? ($me['id'] ?? null) : null;

$payload = [];
if ($uid) {
    $payload['user_id'] = (int)$uid;     // 仅在已登录时传给后端
}

// 调用后端：/api/v1/social/posts/{id}/like
$r = nk_api_with_refresh('POST', "/social/posts/{$postId}/like", $payload);

// 统一响应
$data = json_decode($r['body'] ?? '', true);
if (!is_array($data)) {
    $data = ['ok' => $r['status'] >= 200 && $r['status'] < 300];
}

bff_ok($data, $r['status']);