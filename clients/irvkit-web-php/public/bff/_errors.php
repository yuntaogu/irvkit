<?php
declare(strict_types=1);

/** 成功响应 */
function nk_ok(array $data = [], int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => true, 'data' => $data], JSON_UNESCAPED_UNICODE);
    exit;
}

/** 失败响应（统一结构） */
function nk_fail(string $message, int $status = 400, array $meta = []): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'ok'    => false,
        'error' => $message,
        // 约定可选字段：机器可读 code、字段级错误、上游 detail 等
        'code'  => $meta['code']   ?? null,
        'fields'=> $meta['fields'] ?? null,
        'detail'=> $meta['detail'] ?? null,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

/** 将上游返回（status/body）规范化为统一错误 */
function nk_upstream_fail(array $r, string $fallback = 'Request failed'): void {
    $status = (int)($r['status'] ?? 0);
    $body   = (string)($r['body']   ?? '');
    $j      = json_decode($body, true);

    if ($status === 0) {
        nk_fail('Upstream not reachable', 502, ['detail' => $r['error'] ?? null]);
    }
    if (is_array($j) && isset($j['error'])) {
        nk_fail((string)$j['error'], $status, [
            'code'   => $j['code']   ?? null,
            'fields' => $j['fields'] ?? null,
            'detail' => $j['detail'] ?? null,
        ]);
    }
    nk_fail($fallback, $status ?: 500, ['detail' => $body ?: null]);
}