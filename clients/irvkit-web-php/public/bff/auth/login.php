<?php
// public/bff/auth_login.php
declare(strict_types=1);

require __DIR__ . '/../_bff.php';

bff_expect_method('POST');
bff_csrf_check();

/** ---- 读取与校验输入 ---- */
$in  = bff_input();
$val = nk_validate_login($in);
if (!$val['ok']) {
    bff_fail(nk_error_humanize(422, 'VALIDATION', 'There are errors in your submission.'), 422, [
        'code'   => 'VALIDATION',
        'fields' => [
            'email_or_handle'    => $val['fields']['email'],
            'password' => $val['fields']['password'],
        ],
    ]);
}

$identifier = $val['identifier']; // 允许邮箱或用户名
$password   = $val['password'];

/** ---- 请求后端登录（禁止旧 Bearer 注入） ---- */
try {
    $r = nk_api('POST', '/auth/login', [
        'email_or_handle' => $identifier, // ★ 改这里
        'password'        => $password,
    ], ['Authorization:']);
} catch (Throwable $e) {
    bff_fail(nk_error_humanize(502, 'UPSTREAM_ERROR', 'Upstream error'), 502, ['detail' => $e->getMessage()]);
}

$status = (int)($r['status'] ?? 0);
$body   = (string)($r['body']   ?? '');
$jr     = json_decode($body, true);

/** ---- 网络异常 ---- */
if ($status === 0) {
    bff_fail(nk_error_humanize(502, 'UPSTREAM_ERROR', 'Service is temporarily unavailable.'), 502, [
        'detail' => $r['error'] ?? 'curl failed'
    ]);
}

/** ---- 成功：必须拿到 token 且新 token 能访问 /me ---- */
if ($status === 200 && is_array($jr) && !empty($jr['ok'])) {
    // 兼容 snake_case 和 camelCase
    $data = is_array($jr['data'] ?? null) ? $jr['data'] : [];
    $at = $data['accessToken']  ?? $data['access_token']  ?? null;
    $rt = $data['refreshToken'] ?? $data['refresh_token'] ?? null;

    if (!$at || !$rt) {
        // 没拿到 token 一律视为失败（防脏状态）
        bff_fail(nk_error_humanize(422, 'INVALID_CREDENTIALS', 'Incorrect email or password.'), 422, [
            'code' => 'INVALID_CREDENTIALS',
            'detail' => 'Missing tokens in login response'
        ]);
    }

    // 用“新 access”直接请求 /me 校验
    $mr = nk_api('GET', '/me', null, ['Authorization: Bearer ' . $at]);
    $mj = json_decode((string)($mr['body'] ?? ''), true) ?: [];

    if (($mr['status'] ?? 0) !== 200 || empty($mj['ok']) || empty($mj['data'])) {
        bff_fail(nk_error_humanize(422, 'INVALID_CREDENTIALS', 'Incorrect email or password.'), 422, [
            'code'   => 'INVALID_CREDENTIALS',
            'detail' => $mr['body'] ?? null
        ]);
    }

    // 校验通过再落 Cookie & Session
    nk_set_tokens($at, $rt);
    nk_set_user($mj['data']);

    bff_ok([
        'message'  => $jr['message'] ?? 'Login successful',
        'redirect' => '/'
    ]);
}

/** ---- 失败：统一人性化映射 ---- */
$upCode = is_array($jr) ? ($jr['code'] ?? null)                    : null;
$upMsg  = is_array($jr) ? ($jr['error'] ?? $jr['message'] ?? null) : null;
$upMsg  = nk_to_string($upMsg);
if ($status === 401 && ($upCode === 'INVALID_CREDENTIALS' || ($upMsg && stripos($upMsg, 'password') !== false))) {
    $status = 422;
}
$human = nk_error_humanize($status, $upCode, $upMsg ?: 'Login failed');
if (in_array($status, [400,401,403,422,429], true)) {
    bff_fail($human, $status, ['code' => $upCode, 'detail' => $body ?: null]);
} else {
    bff_fail($human, 500,      ['code' => $upCode, 'detail' => $body ?: null]);
}