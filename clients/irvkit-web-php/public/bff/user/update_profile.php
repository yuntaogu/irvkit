<?php
// public/bff/update_profile.php
declare(strict_types=1);

require __DIR__ . '/../_bff.php';   // 已包含 _common.php 且会话就绪
header('Content-Type: application/json; charset=utf-8');

/** ---- Method & CSRF ---- */
bff_expect_method('POST');
bff_csrf_check();

/** ---- Read & validate input ---- */
$in      = json_decode(file_get_contents('php://input'), true) ?: [];
$display = trim((string)($in['display_name'] ?? ''));
$bio     = trim((string)($in['bio'] ?? ''));

$fields = [
    'display_name' => (strlen($display) > 50) ? 'Display name is too long' : null,
    'bio'          => (strlen($bio) > 280)    ? 'Bio is too long'          : null,
];
if ($fields['display_name'] || $fields['bio']) {
    bff_fail(
        nk_error_humanize(422, 'VALIDATION', 'There are errors in your submission.'),
        422,
        ['code' => 'VALIDATION', 'fields' => $fields]
    );
}

/** ---- Call upstream (Bearer auto added & refresh-on-401) ---- */
try {
    // 注意：使用后端实际字段名 `display_name`
    $r = nk_api_with_refresh('PUT', '/me', [
        'display_name' => $display,
        'bio'          => $bio,
    ]);
} catch (Throwable $e) {
    bff_fail(nk_error_humanize(502, 'UPSTREAM_ERROR', 'Service is temporarily unavailable.'), 502, [
        'detail' => $e->getMessage(),
    ]);
}

$st = (int)($r['status'] ?? 0);
$jr = json_decode((string)($r['body'] ?? ''), true) ?: [];

/** ---- Success ---- */
if ($st === 200 && !empty($jr['ok'])) {
    // 刷新会话里的用户，保证导航栏等即时生效
    try {
        $mr = nk_api_with_refresh('GET', '/me');
        $mj = json_decode((string)($mr['body'] ?? ''), true) ?: [];
        if (($mr['status'] ?? 0) === 200 && !empty($mj['ok'])) {
            nk_set_user($mj['data'] ?? null);
        }
    } catch (Throwable $e) {
        // 非致命：忽略
    }

    bff_ok(['message' => $jr['message'] ?? 'Profile updated']);
}

/** ---- Fail: humanize message ---- */
$code   = is_array($jr) ? ($jr['code'] ?? null)                    : null;
$rawMsg = is_array($jr) ? ($jr['error'] ?? $jr['message'] ?? null) : null;
$human  = nk_error_humanize($st, $code, nk_to_string($rawMsg) ?: 'Save failed');

bff_fail(
    $human,
    in_array($st, [400,401,403,422,429], true) ? $st : 500,
    ['code' => $code, 'detail' => $r['body'] ?? null]
);