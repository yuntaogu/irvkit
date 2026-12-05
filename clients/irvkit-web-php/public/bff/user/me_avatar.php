<?php
declare(strict_types=1);
// require __DIR__ . '/_common.php';
require __DIR__ . '/../_bff.php';
nk_start_session();
header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    bff_fail('Method not allowed', 405);
}

// CSRF
$csrfHeader  = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
$csrfSession = $_SESSION[NK_CSRF] ?? '';
if (!$csrfHeader || !$csrfSession || !hash_equals($csrfSession, $csrfHeader)) {
    bff_fail(nk_error_humanize(419, 'CSRF_BAD', 'Page expired. Please refresh.'), 419, ['code' => 'CSRF_BAD']);
}

// File
if (empty($_FILES['file']) || (int)($_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    bff_fail('Please choose an image.', 400);
}
$f = $_FILES['file'];
if ($f['size'] > 2 * 1024 * 1024) bff_fail('Image is too large (max 2MB).', 413);

$curlFile = new CURLFile(
    $f['tmp_name'],
    mime_content_type($f['tmp_name']) ?: 'application/octet-stream',
    $f['name'] ?? 'avatar'
);

// 注意：后端接口字段名是 "avatar"
$fields = ['file' => $curlFile];

try {
    // 四参；multipart 由 nk_curl 自动识别
    $r = nk_api_with_refresh('POST', '/me/avatar', $fields);
} catch (Throwable $e) {
    bff_fail(nk_error_humanize(502, 'UPSTREAM_ERROR', 'Service unavailable'), 502, ['detail' => $e->getMessage()]);
}

$st = (int)($r['status'] ?? 0);
$jr = json_decode((string)($r['body'] ?? ''), true) ?: [];
if ($st === 200 && !empty($jr['ok'])) {
    bff_ok(['message' => $jr['message'] ?? 'Avatar updated']);
}

bff_fail(
    nk_error_humanize($st, $jr['code'] ?? null, nk_to_string($jr['error'] ?? $jr['message']) ?? 'Upload failed'),
    $st ?: 500,
    ['code' => $jr['code'] ?? null, 'detail' => $r['body'] ?? null]
);