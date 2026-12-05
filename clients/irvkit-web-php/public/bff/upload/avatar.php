<?php
// public/bff/upload_avatar.php
declare(strict_types=1);

require __DIR__ . '/_common.php';
nk_start_session();

header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}
$csrfHeader  = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
$csrfSession = $_SESSION[NK_CSRF] ?? '';
if (!$csrfHeader || !$csrfSession || !hash_equals($csrfSession, $csrfHeader)) {
    http_response_code(419);
    echo json_encode(['ok' => false, 'code' => 'CSRF_BAD', 'error' => nk_error_humanize(419, 'CSRF_BAD', null)]);
    exit;
}

/* file checks */
if (empty($_FILES['avatar']) || ($_FILES['avatar']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'code' => 'FILE_REQUIRED', 'error' => 'Please choose an image']);
    exit;
}
$f = $_FILES['avatar'];
if ($f['size'] > 2 * 1024 * 1024) { // 2MB
    http_response_code(422);
    echo json_encode(['ok' => false, 'code' => 'FILE_TOO_LARGE', 'error' => 'File is too large (max 2MB)']);
    exit;
}

/* forward as multipart to API */
$ch = curl_init(rtrim(nk_api_base(), '/') . '/me/avatar');
$headers = [];
if ($t = nk_access()) $headers[] = 'Authorization: Bearer ' . $t;
$post = ['avatar' => new CURLFile($f['tmp_name'], $f['type'] ?: 'application/octet-stream', $f['name'])];
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => $headers,
    CURLOPT_POSTFIELDS => $post,
    CURLOPT_TIMEOUT => 30,
]);
$body = curl_exec($ch);
$st   = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
$jr = json_decode($body ?: '[]', true);

if ($st === 200 && is_array($jr) && !empty($jr['ok'])) {
    echo json_encode(['ok' => true, 'message' => $jr['message'] ?? 'Avatar updated']);
    exit;
}
$code = is_array($jr) ? ($jr['code'] ?? null) : null;
$msg  = is_array($jr) ? ($jr['error'] ?? $jr['message'] ?? null) : null;
http_response_code(in_array($st, [400, 401, 403, 422, 429], true) ? $st : 500);
echo json_encode(['ok' => false, 'code' => $code, 'error' => nk_error_humanize($st, $code, $msg ?: 'Upload failed'), 'detail' => $body ?: null]);
