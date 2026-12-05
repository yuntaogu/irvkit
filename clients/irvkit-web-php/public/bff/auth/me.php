<?php
// public/bff/me.php
declare(strict_types=1);

// require __DIR__ . '/_common.php';
require __DIR__ . '/../_bff.php';
nk_start_session();

header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    // 使用带刷新能力的请求（从 Cookie 取 token，如果过期会自动 refresh）
    try {
        $r  = nk_api_with_refresh('GET', '/me');
    } catch (Throwable $e) {
        bff_fail(nk_error_humanize(502, 'UPSTREAM_ERROR', 'Service unavailable'), 502, ['detail' => $e->getMessage()]);
    }
    $st = (int)($r['status'] ?? 0);
    $jr = json_decode((string)($r['body'] ?? ''), true) ?: [];
    if ($st === 200 && !empty($jr['ok'])) {
        bff_ok(['data' => $jr['data'] ?? null]);
    }

    bff_fail(nk_error_humanize($st, $jr['code'] ?? null, nk_to_string($jr['error'] ?? $jr['message']) ?? 'Failed to load profile'), $st ?: 500);
}

if ($method === 'PUT' || $method === 'PATCH') {
    // CSRF 检查
    $csrfHeader  = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $csrfSession = $_SESSION[NK_CSRF] ?? '';
    if (!$csrfHeader || !$csrfSession || !hash_equals($csrfSession, $csrfHeader)) {
        bff_fail(nk_error_humanize(419, 'CSRF_BAD', 'Security check failed'), 419, ['code' => 'CSRF_BAD']);
    }

    // 读取 JSON 输入
    $raw = file_get_contents('php://input');
    $in  = json_decode($raw, true) ?: [];

    // 允许的字段（display_name / bio）
    $payload = [
        'display_name' => trim((string)($in['display_name'] ?? '')),
        'bio'          => trim((string)($in['bio'] ?? '')),
    ];

    try {
        $r = nk_api_with_refresh('PUT', '/me', $payload);
    } catch (Throwable $e) {
        bff_fail(nk_error_humanize(502, 'UPSTREAM_ERROR', 'Service unavailable'), 502, ['detail' => $e->getMessage()]);
    }

    $st = (int)($r['status'] ?? 0);
    $jr = json_decode((string)($r['body'] ?? ''), true) ?: [];
    if ($st === 200 && !empty($jr['ok'])) {
        // 刷新一下会话里的用户（下次导航栏立即生效）
        try {
            $mr = nk_api_with_refresh('GET', '/me');
            $mj = json_decode((string)($mr['body'] ?? ''), true) ?: [];
            if (($mr['status'] ?? 0) === 200 && !empty($mj['ok'])) nk_set_user($mj['data'] ?? null);
        } catch (Throwable $e) {
        }
        bff_ok(['message' => $jr['message'] ?? 'Profile updated']);
    }

    $rawMsg = $jr['error'] ?? $jr['message'] ?? null;

    bff_fail(
        nk_error_humanize($st, $jr['code'] ?? null, nk_to_string($rawMsg) ?: 'Update failed'),
        $st ?: 500,
        ['code' => $jr['code'] ?? null, 'detail' => $r['body'] ?? null]
    );
}

bff_fail('Method not allowed', 405);
