<?php
declare(strict_types=1);
require __DIR__ . '/../_common.php';
nk_start_session();

// 告知后端注销（可选，失败也无所谓）
if (nk_access()) {
    @nk_api_with_refresh('POST', '/auth/logout');
}

nk_clear_tokens();
nk_set_user(null);

// 支持前端 XHR 和普通跳转
$accept = $_SERVER['HTTP_ACCEPT'] ?? '';
if (strpos($accept, 'application/json') !== false) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => true, 'redirect' => '/']);
} else {
    header('Location: /');
}
exit;