<?php

declare(strict_types=1);

/**
 * Admin 端公共引导（改进版）
 * - 安全的 Session 设置
 * - 管理员登录守卫
 * - CSRF 工具
 * - 管理端会话读写
 * - 简单文件限流
 * - 更健壮的 HTTP JSON 客户端（api_json）
 */

ini_set('display_errors', '0');
error_reporting(E_ALL);

require_once __DIR__ . '/../app/AppConfig.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    // 更安全的会话 Cookie
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => !empty($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Lax', // 后台可考虑 'Strict'
    ]);
    session_start();
}

/* ========= 登录守卫 ========= */
function require_admin_login(): void
{
    $token = $_SESSION['ADMIN_ACCESS_TOKEN'] ?? null;

    $uri = $_SERVER['REQUEST_URI'] ?? '';
    $isLoginPage = str_contains($uri, '/login.php');

    if (empty($token) && !$isLoginPage) {
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        $wantsJson = stripos($accept, 'application/json') !== false;

        if ($wantsJson) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'error' => 'UNAUTHENTICATED'], JSON_UNESCAPED_UNICODE);
        } else {
            header('Location: /login.php', true, 302);
        }
        exit;
    }
}

/* ========= CSRF ========= */
if (empty($_SESSION['ADMIN_CSRF'])) {
    $_SESSION['ADMIN_CSRF'] = bin2hex(random_bytes(16));
}

function csrf_token(): string
{
    return $_SESSION['ADMIN_CSRF'];
}

function csrf_field(): string
{
    $t = $_SESSION['ADMIN_CSRF'] ?? '';
    return '<input type="hidden" name="_csrf" value="' . htmlspecialchars($t, ENT_QUOTES, 'UTF-8') . '">';
}

function csrf_require(): void
{
    $sess = $_SESSION['ADMIN_CSRF'] ?? '';
    // AJAX 兼容：支持 X-CSRF-Token 头
    $in   = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');

    $ok = ($sess !== '' && $in !== '' && hash_equals($sess, $in));
    if (!$ok) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'CSRF token invalid.';
        exit;
    }
}

/* ========= Admin Session ========= */
function admin_token(): ?string
{
    return $_SESSION['ADMIN_ACCESS_TOKEN'] ?? null;
}
function admin_user(): ?array
{
    return $_SESSION['ADMIN_USER'] ?? null;
}
function set_admin_session(array $data): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        @session_regenerate_id(true);
    }

    $_SESSION['ADMIN_ACCESS_TOKEN']  = $data['access_token'] ?? ($data['tokens']['accessToken'] ?? null);
    $_SESSION['ADMIN_REFRESH_TOKEN'] = $data['refresh_token'] ?? ($data['tokens']['refreshToken'] ?? null);
    $_SESSION['ADMIN_USER']          = $data['user'] ?? null;
}
function clear_admin_session(): void
{
    unset($_SESSION['ADMIN_ACCESS_TOKEN'], $_SESSION['ADMIN_REFRESH_TOKEN'], $_SESSION['ADMIN_USER']);
}

/* ========= Rate Limit ========= */
function limiter_file(string $key): string
{
    $dir = sys_get_temp_dir() . '/admin_limiter';
    if (!is_dir($dir)) @mkdir($dir, 0700, true);
    return $dir . '/' . sha1($key) . '.json';
}

function limiter_check_and_inc(string $bucket, int $windowSec = 900, int $maxAttempts = 5): array
{
    $f = limiter_file($bucket);
    $now = time();
    $data = ['from' => $now, 'count' => 0];

    if (is_file($f)) {
        $tmp = json_decode((string)file_get_contents($f), true);
        if (is_array($tmp)) $data = $tmp;
        if ($now - (int)($data['from'] ?? 0) > $windowSec) {
            $data = ['from' => $now, 'count' => 0];
        }
    }

    $blocked = ((int)($data['count'] ?? 0)) >= $maxAttempts;
    $data['count'] = ((int)($data['count'] ?? 0)) + 1;

    file_put_contents(
        $f,
        json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        LOCK_EX
    );

    return ['blocked' => $blocked, 'reset_in' => max(0, $windowSec - ($now - (int)$data['from']))];
}

function slow_down(): void
{
    usleep(800_000);
}

/* ========= HTTP JSON CLIENT ========= */
/**
 * 更健壮的 API 调用：
 * - 自动拼接 API_BASE
 * - 自动注入 Bearer（优先 SESSION，其次 NK_ACCESS Cookie 兜底）
 * - 开启解压、采集响应头；仅 HTTPS 时校验证书
 * - 解析前剥离 BOM，失败时回传片段便于排错
 * - 302/401 统一跳登录页
 *
 * @return array{status:int,body:array|null,raw:string,headers:string,error:?string}
 */
function api_json(string $method, string $path, $payload = null, $extra = [])
{
    $showGlobalError = true;
    $extraHeaders = [];
    if (is_bool($extra)) $showGlobalError = $extra;
    elseif (is_array($extra)) $extraHeaders = $extra;

    $base = rtrim(AppConfig::apiBase(), '/');       // e.g. http://127.0.0.1:8000
    $url  = $base . $path;

    $headers = ['Accept: application/json'];
    $methodU = strtoupper($method);
    $hasBody = !in_array($methodU, ['GET', 'HEAD'], true);
    if ($hasBody) $headers[] = 'Content-Type: application/json';

    // 不再把站点自身的 PHP 会话 Cookie 透传给 API，避免被重定向到登录页
    // 注入 Bearer
    $bearer = $_SESSION['ADMIN_ACCESS_TOKEN'] ?? null;
    if (!$bearer && !empty($_COOKIE['NK_ACCESS'])) {
        $bearer = $_COOKIE['NK_ACCESS']; // 兜底
    }
    if (!empty($bearer)) {
        $headers[] = 'Authorization: Bearer ' . $bearer;
    }

    // GET 参数拼装
    if (!$hasBody && is_array($payload) && !empty($payload)) {
        $qs  = http_build_query($payload);
        $url .= (str_contains($url, '?') ? '&' : '?') . $qs;
        $payload = null;
    }

    $isHttps = (stripos($base, 'https://') === 0);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST  => $methodU,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => array_merge($headers, $extraHeaders),
        CURLOPT_HEADER         => true,          // 收集响应头
        CURLOPT_FOLLOWLOCATION => false,         // 不跟随重定向，便于判断 302
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_ENCODING       => '',           // 自动解压 gzip/deflate/br
        CURLOPT_USERAGENT      => 'NovaKit-Admin/1.0',
        CURLOPT_SSL_VERIFYPEER => $isHttps,     // 仅 HTTPS 校验证书
        CURLOPT_SSL_VERIFYHOST => $isHttps ? 2 : 0,
    ]);

    if ($hasBody && $payload !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload, JSON_UNESCAPED_UNICODE));
    }

    $resp = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $err    = curl_error($ch) ?: null;
    $hs     = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);

    $rawHeaders = substr((string)$resp, 0, $hs);
    $respBody   = substr((string)$resp, $hs);

    // 去除 UTF-8 BOM 与多余前导空白
    $trimmed = ltrim((string)$respBody, "\xEF\xBB\xBF \t\r\n");
    $data    = ($trimmed !== '') ? json_decode($trimmed, true) : [];

    if ($showGlobalError && ($status >= 400 || $data === null)) {
        $snip = substr($trimmed, 0, 200);
        error_log("[api_json] {$methodU} {$url} -> status {$status}, err=" . ($err ?? '') .
            ", body_snippet=" . str_replace(["\r", "\n"], ' ', $snip));
    }

    // 登录失效/未授权/被重定向：统一清理并跳登录页
    if ($status === 302 || $status === 401) {
        clear_admin_session();
        header('Location: /login.php');
        exit;
    }

    // 后端明确提示 token 无效：同样处理
    if (is_array($data) && isset($data['error']['message'])) {
        $msg = strtolower((string)$data['error']['message']);
        if (str_contains($msg, 'invalid') && str_contains($msg, 'token')) {
            clear_admin_session();
            header('Location: /login.php');
            exit;
        }
    }

    // data 解析失败时，保持与老逻辑兼容：body 设为 null，raw 保留原文
    if ($data === null) {
        $body = null;
    } else {
        $body = $data;
    }

    return [
        'status'  => $status,
        'body'    => $body,
        'raw'     => is_string($respBody) ? $respBody : '',
        'headers' => $rawHeaders,
        'error'   => $err,
    ];
}
