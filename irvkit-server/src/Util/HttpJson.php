<?php

declare(strict_types=1);

namespace Nova\Util;

final class HttpJson
{
    public static function ok($data = [], int $status = 200): void
    {
        self::send($status, ['ok' => true, 'data' => $data]);
    }
    public static function error(int $status, string $code, string $msg): void
    {
        self::send($status, ['ok' => false, 'error' => ['code' => $code, 'message' => $msg]]);
    }
    private static function send(int $status, array $body): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($body, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
