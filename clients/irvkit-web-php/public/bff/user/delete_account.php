<?php
declare(strict_types=1);
require __DIR__ . '/../_bff.php';
nk_start_session();
header('Content-Type: application/json; charset=utf-8');

// Allow real DELETE, or POST with override (_method=DELETE or X-HTTP-Method-Override)
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method === 'POST') {
    $override = $_POST['_method'] ?? $_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE'] ?? '';
    if (strcasecmp($override, 'DELETE') === 0) $method = 'DELETE';
}

if ($method !== 'DELETE') {
    bff_fail(nk_error_humanize(405, 'METHOD_NOT_ALLOWED', 'This method is not allowed for the requested resource.'), 405, [
        'code' => 'METHOD_NOT_ALLOWED'
    ]);
}

// CSRF
$csrfHeader  = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
$csrfSession = $_SESSION[NK_CSRF] ?? '';
if (!$csrfHeader || !$csrfSession || !hash_equals($csrfSession, $csrfHeader)) {
    bff_fail(nk_error_humanize(419, 'CSRF_BAD', 'Security check failed'), 419, ['code' => 'CSRF_BAD']);
}

// 后端 API 路径
const NK_DELETE_PATH = '/auth/delete-account';

try {
    // 传入 confirm 参数给服务器
    $r = nk_api_with_refresh('DELETE', NK_DELETE_PATH, ['confirm' => true]);
} catch (Throwable $e) {
    bff_fail(nk_error_humanize(502, 'UPSTREAM_ERROR', 'Service unavailable'), 502, [
        'code' => 'UPSTREAM_ERROR',
        'detail' => $e->getMessage()
    ]);
}

$st  = (int)($r['status'] ?? 0);
$jr  = json_decode((string)($r['body'] ?? ''), true) ?: [];
$ok  = ($st === 204) || ($st === 200 && !empty($jr['ok']));

if ($ok) {
    nk_clear_tokens();
    nk_set_user(null);
    bff_ok(['message' => ($jr['message'] ?? 'Account deleted')]);
}

$code   = $jr['code'] ?? null;
$raw    = $jr['error'] ?? $jr['message'] ?? null;
$human  = nk_error_humanize($st, $code, nk_to_string($raw) ?: 'Failed to delete account');

bff_fail($human, in_array($st, [400,401,403,404,409,422,429], true) ? $st : 500, [
    'code'   => $code,
    'detail' => $r['body'] ?? null
]);