<?php

declare(strict_types=1);

if (!function_exists('h')) {
    function h($s)
    {
        return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('base_url')) {
    function base_url(): string
    {
        $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
        $dir = rtrim($dir, '/');
        return $dir === '/' ? '' : $dir;
    }
}
if (!function_exists('route')) {
    function route(string $path): string
    {
        $b = base_url();
        return ($b ?: '') . (str_starts_with($path, '/') ? $path : '/' . ltrim($path, '/'));
    }
}
if (!function_exists('asset')) {
    function asset(string $path): string
    {
        return route($path);
    }
}
if (!function_exists('abs_url')) {
    function abs_url(string $path): string
    {
        $scheme = $_SERVER['REQUEST_SCHEME'] ?? (($_SERVER['HTTPS'] ?? '') === 'on' ? 'https' : 'http');
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return $scheme . '://' . $host . route($path);
    }
}

/* 用户态简便门面（复用 AppConfig.php 里的实现） */
if (!function_exists('current_user')) {
    function current_user(): ?array
    {
        return function_exists('nk_user') ? nk_user() : null;
    }
}
if (!function_exists('signed_in')) {
    function signed_in(): bool
    {
        return function_exists('nk_signed_in') ? nk_signed_in() : (current_user() !== null);
    }
}
if (!function_exists('require_auth')) {
    function require_auth(string $login = '/login.php'): void
    {
        if (signed_in()) return;
        if (function_exists('nk_clear_tokens')) nk_clear_tokens();
        $next = $_SERVER['REQUEST_URI'] ?? '/';
        header('Location: ' . route($login) . '?next=' . urlencode($next));
        exit;
    }
}

if (!function_exists('nk_signed_in_strict')) {
    /** 
     * 同时要求：Session 有用户 + (有 access 或有 refresh) 才算“已登录”
     * 解决：nk_user 残留但 token 已失效的误判问题。
     */
    function nk_signed_in_strict(): bool
    {
        $user = function_exists('nk_user') ? nk_user() : null;
        if (!$user) return false;

        $hasAccess  = function_exists('nk_access')  ? (nk_access()  ? true : false) : false;
        $hasRefresh = function_exists('nk_refresh') ? (nk_refresh() ? true : false) : false;

        // 没有任意 token → 肯定不算登录
        if (!$hasAccess && !$hasRefresh) return false;

        // Access Token 失效但 Refresh Token 可用 → 可尝试刷新
        if ($hasRefresh && function_exists('nk_api_with_refresh')) {
            $r = nk_api_with_refresh('GET', '/me');
            $st = (int)($r['status'] ?? 0);
            $j  = json_decode((string)($r['body'] ?? ''), true) ?: [];
            if ($st === 200 && !empty($j['ok']) && !empty($j['data'])) {
                if (function_exists('nk_set_user')) nk_set_user($j['data']);
                return true;
            }
        }

        // 有 Access Token，就假设还有效（具体失效会在下一次 API 返回 401 时被清理）
        return $hasAccess;
    }
}

if (!function_exists('nk_require_login_or_redirect')) {
    /**
     * 推荐的强制登录守卫：
     * - 先用 nk_signed_in_strict() 判断；
     * - 若不满足则尝试 /me（带自动 refresh）；
     * - 最后仍失败则清理并重定向。
     */
    function nk_require_login_or_redirect(string $login = '/login'): void
    {
        if (function_exists('nk_start_session')) nk_start_session();
        if (function_exists('nk_bootstrap_user')) nk_bootstrap_user();

        if (nk_signed_in_strict()) return;

        // 显式拉一次 /me（nk_api_with_refresh 会尝试刷新）
        if (function_exists('nk_api_with_refresh')) {
            $r  = nk_api_with_refresh('GET', '/me');
            $st = (int)($r['status'] ?? 0);
            $j  = json_decode((string)($r['body'] ?? ''), true) ?: [];
            if ($st === 200 && !empty($j['ok']) && !empty($j['data']) && function_exists('nk_set_user')) {
                nk_set_user($j['data']);
                if (nk_signed_in_strict()) return; // 通过
            }
        }

        // 失败：清理残留并跳登录
        if (function_exists('nk_clear_tokens')) nk_clear_tokens();
        if (function_exists('nk_set_user')) nk_set_user(null);

        $next = $_SERVER['REQUEST_URI'] ?? '/';
        $to   = $login . '?next=' . urlencode($next);
        if (!headers_sent()) {
            header('Location: ' . $to, true, 302);
            exit;
        }
        // 兜底：如果 header 已发送（BOM/空格等），用 JS 跳
        echo '<script>location.replace(' . json_encode($to) . ');</script>';
        exit;
    }
}

function make_customed_links($text, $destUrl) { 
    
}