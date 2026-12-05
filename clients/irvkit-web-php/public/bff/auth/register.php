<?php
// auth_register.php (BFF JSON endpoint for registration)
declare(strict_types=1);

require __DIR__ . '/../_common.php';
require __DIR__ . '/../_bff.php';
nk_start_session(); // 统一的会话与 Cookie 参数

header('Content-Type: application/json; charset=utf-8');

$csrfHeader  = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
$csrfSession = $_SESSION[NK_CSRF] ?? '';
if (!$csrfHeader || !$csrfSession || !hash_equals($csrfSession, $csrfHeader)) {
    http_response_code(419);
    echo json_encode([
        'ok'    => false,
        'code'  => 'CSRF_BAD',
        'error' => nk_error_humanize(419, 'CSRF_BAD', null),
    ]);
    exit;
}

/** ---- 方法限制 ---- */
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method !== 'POST') bff_fail('Method not allowed', 405);

/** ---- 解析请求体（JSON 或 Form） ---- */
$ctype   = $_SERVER['CONTENT_TYPE'] ?? '';
$payload = [];
if (stripos($ctype, 'application/json') !== false) {
    $raw = file_get_contents('php://input');
    $j   = json_decode($raw, true);
    if (!is_array($j)) $j = [];
    $payload['email']    = trim((string)($j['email']    ?? ''));
    $payload['password'] = (string)($j['password'] ?? '');
} else {
    $payload['email']    = trim((string)($_POST['email']    ?? ''));
    $payload['password'] = (string)($_POST['password'] ?? '');
}

/** ---- 基础校验 ---- */
$fieldsErr = [
    'email'    => $payload['email'] === ''    ? 'Email is required'    : null,
    'password' => $payload['password'] === '' ? 'Password is required' : null,
];
if ($fieldsErr['email'] || $fieldsErr['password']) {
    bff_fail('Email and password are required', 400, ['code' => 'VALIDATION', 'fields' => $fieldsErr]);
}

/** ---- 生成 handle（DB: NOT NULL & UNIQUE ≤30） ---- */
function nk_generate_handle(string $email): string {
    $local = strtolower((string)strtok($email, '@'));
    $base  = preg_replace('/[^a-z0-9_]/', '_', $local);
    $base  = trim($base, '_');
    if ($base === '') $base = 'user';
    $base  = substr($base, 0, 20); // 预留 9 个字符给后缀
    $rand  = substr(bin2hex(random_bytes(4)), 0, 8);
    return $base . '_' . $rand;    // 总长 ≤ 29
}

$handle = nk_generate_handle($payload['email']);

/** ---- 调后端注册接口 ----
 * 约定后端 /auth/register 支持 {email, password, handle}
 * 成功返回 { ok, data:{accessToken, refreshToken}, message? }
 */
$regBody = [
    'email'    => $payload['email'],
    'password' => $payload['password'],
    'handle'   => $handle,
];

try {
    // 统一用 nk_api，会自动拼接 nk_api_base()
    $r  = nk_api('POST', '/auth/register', $regBody);
} catch (Throwable $e) {
    bff_fail('Upstream error', 502, ['detail' => $e->getMessage()]);
}

$status = (int)($r['status'] ?? 0);
$body   = (string)($r['body'] ?? '');
$jr     = json_decode($body, true);

/** ---- 网络/上游失败兜底 ---- */
if ($status === 0) {
    bff_fail('Upstream not reachable', 502, ['detail' => $r['error'] ?? 'curl failed']);
}

/** ---- 注册成功处理 ---- */
if ($status === 200 && is_array($jr) && !empty($jr['ok'])) {
    // 若注册就返回了 token，直接写入
    $at = $jr['data']['accessToken']  ?? null;
    $rt = $jr['data']['refreshToken'] ?? null;

    // 未返回 token：自动登录一次以获得 token（常见做法）
    if (!$at || !$rt) {
        try {
            $lr = nk_api('POST', '/auth/login', [
                'email'    => $payload['email'],
                'password' => $payload['password'],
            ]);
            $lj = json_decode((string)($lr['body'] ?? ''), true) ?: [];
            if (($lr['status'] ?? 0) === 200 && !empty($lj['ok'])) {
                $at = $lj['data']['accessToken']  ?? null;
                $rt = $lj['data']['refreshToken'] ?? null;
            }
        } catch (Throwable $e) {
            // 自动登录失败不致命，忽略
        }
    }

    if ($at && $rt) nk_set_tokens($at, $rt); // BFF 写 Cookie

    bff_ok([
        'message'  => $jr['message'] ?? 'Account created',
        'redirect' => '/login',
    ]);
}

/** ---- 失败：映射状态码并透传消息（带 code/fields/detail 以便前端友好展示） ---- */
$errMsg = 'Registration failed';
$meta   = [];

// 若上游就是标准结构，尽量透传
if (is_array($jr)) {
    $errField = $jr['error'] ?? $jr['message'] ?? $errMsg;

    if (is_array($errField)) {
        // 如果 error 是数组（标准结构：{ code, message }）
        $errMsg = (string)($errField['message'] ?? json_encode($errField));
    } else {
        $errMsg = (string)$errField;
    }

    $meta['code']   = $jr['code']   ?? ($errField['code'] ?? null);
    $meta['fields'] = $jr['fields'] ?? null;
    $meta['detail'] = $jr['detail'] ?? (is_string($body) ? $body : null);
} else {
    $meta['detail'] = $body ?: null;
}

$human = nk_error_humanize($status, $meta['code'] ?? null, $errMsg);

// 状态码归一（优先使用上游）
if ($status === 409) {
    bff_fail($human, 409, $meta);
} elseif (in_array($status, [400, 401, 403, 419, 422, 429], true)) {
    bff_fail($human, $status, $meta);
} else {
    bff_fail($human, 500, $meta);
}