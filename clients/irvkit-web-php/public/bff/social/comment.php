<?php
declare(strict_types=1);
require __DIR__ . '/../_bff.php';

bff_expect_method('POST');

$me  = nk_require_user();               // 保证登录
$uid = (int)($me['id'] ?? 0);

$in = bff_input();
$postId  = (int)($in['post_id'] ?? 0);
$content = trim((string)($in['content'] ?? ''));

if ($postId <= 0 || $content === '') {
    bff_fail('Invalid payload', 400);
}

/**
 * 关键：第3参传 array（符合 ?array），不要传 json 字符串。
 *      第4参显式加 JSON 头，确保后端读到 JSON。
 */
$r = nk_api_with_refresh(
    'POST',
    "/social/posts/{$postId}/comments",
    // ['user_id' => $uid, 'content' => $content],
    ['content' => $content],
    ['Content-Type: application/json']
);

$status = (int)($r['status'] ?? 500);
$body   = json_decode($r['body'] ?? '', true);

if ($status >= 400) {
    $msg = 'Server error';
    if (is_array($body)) {
        $msg = $body['error'] ?? $body['message'] ?? $msg;
        if (!empty($body['detail'])) {
            $msg .= ' · ' . $body['detail'];
        }
    }
    bff_fail($msg, $status);
}

if (!is_array($body)) $body = ['ok' => true];
bff_ok($body, $status);