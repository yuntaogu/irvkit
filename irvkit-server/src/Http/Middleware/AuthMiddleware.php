<?php

declare(strict_types=1);

namespace Nova\Http\Middleware;

use Nova\Infra\Security\Jwt;
use Nova\Util\HttpJson;

final class AuthMiddleware
{
    /**
     * 必须携带 Bearer 才能继续
     * 调用时机：在进入 Controller 之前
     */
    public function requireBearer(): void
    {
        // 1) 预检请求直接放行（避免 401 影响 CORS）
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
            return;
        }

        // 2) 从多种来源获取 Authorization（不同服务器的变量名会不同）
        $hdr = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        if (!$hdr && isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
            $hdr = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
        }
        // （可选）Apache 某些环境下用这个：
        if (!$hdr && function_exists('apache_request_headers')) {
            $h = apache_request_headers();
            if (isset($h['Authorization'])) $hdr = $h['Authorization'];
        }

        // 3) 解析 Bearer token
        if (!preg_match('/^\s*Bearer\s+(.+)\s*$/i', $hdr, $m)) {
            HttpJson::error(401, 'UNAUTHORIZED', 'Missing bearer token');
            return; // 安全起见
        }

        $token = trim($m[1]);

        // 4) 校验 JWT
        try {
            $payload = Jwt::verifyAccess($token); // 应返回 payload 数组或抛异常
        } catch (\Throwable $e) {
            HttpJson::error(401, 'UNAUTHORIZED', 'Invalid or expired token');
            return;
        }

        if (!$payload || !isset($payload['sub'])) {
            HttpJson::error(401, 'UNAUTHORIZED', 'Invalid or expired token');
            return;
        }

        // 5) 注入当前用户 ID（给 Controller 用）
        $_SERVER['auth_user_id'] = (int)$payload['sub'];
    }
}
