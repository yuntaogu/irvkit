<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/Support/error_handler.php';

/**
 * ===== 配置 =====
 */

/**
 * 返回后端 API 的基址。
 * 优先从环境变量 `API_BASE_URL` 读取，未设置时回退到本地默认值。
 */
function nk_api_base(): string
{
    return getenv('API_BASE_URL') ?: 'http://127.0.0.1:8085/api/v1';
}

/**
 * 返回写入 Cookie 时使用的域名（可为空字符串）。
 * 通过环境变量 `COOKIE_DOMAIN` 控制，便于跨子域共享会话。
 */
function nk_cookie_domain(): string
{
    return getenv('COOKIE_DOMAIN') ?: '';
}

/**
 * 返回是否在 Cookie 上启用 `Secure` 属性。
 * 通过环境变量 `COOKIE_SECURE` 控制（1/0），生产环境 HTTPS 必须开启。
 */
function nk_cookie_secure(): bool
{
    return (bool)(getenv('COOKIE_SECURE') ?: 0);
}

// 访问令牌/刷新令牌/CSRF 的 Cookie/Session 键名常量
const NK_ACCESS = 'nk_access';
const NK_REFRESH = 'nk_refresh';
const NK_CSRF   = 'nk_csrf';

/**
 * ===== Session & CSRF =====
 */

/**
 * 确保 Session 已启动，并设置安全的 Cookie 参数。
 * - lifetime: 0（随浏览器生命周期）
 * - httponly + samesite=Lax，减少 XSS/CSRF 风险
 */
function nk_start_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => nk_cookie_domain(),
            'secure' => nk_cookie_secure(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

/**
 * 返回（并懒初始化）本会话的 CSRF Token。
 * Token 存在于 $_SESSION 中；首次访问时随机生成。
 */
function nk_csrf_token(): string
{
    nk_start_session();
    if (empty($_SESSION[NK_CSRF])) {
        $_SESSION[NK_CSRF] = bin2hex(random_bytes(16));
    }
    return $_SESSION[NK_CSRF];
}

/**
 * 校验表单提交中的 `_csrf` 与会话内的 Token 是否一致。
 * 校验失败时返回 419 并终止执行。
 * 可按需扩展：仅对非幂等请求校验、校验 Origin/Referer 等。
 */
function nk_csrf_check(): void
{
    if (($_POST['_csrf'] ?? '') !== nk_csrf_token()) {
        http_response_code(419);
        exit('CSRF failed');
    }
}

/**
 * ===== Token（HttpOnly + SameSite=Lax） =====
 */

/**
 * 返回设置 Cookie 时统一使用的参数数组（含过期时间）。
 */
function nk_cookie_opts(int $exp): array
{
    return [
        'expires'  => $exp,
        'path'     => '/',
        'domain'   => nk_cookie_domain(),
        'secure'   => nk_cookie_secure(),
        'httponly' => true,
        'samesite' => 'Lax',
    ];
}

/**
 * 写入 Access/Refresh Token 到 Cookie。
 * 可自定义各自 TTL（默认 15 分钟 / 7 天）。
 */
function nk_set_tokens(?string $access, ?string $refresh, int $accessTtl = 900, int $refreshTtl = 604800): void
{
    if ($access  !== null) setcookie(NK_ACCESS,  $access,  nk_cookie_opts(time() + $accessTtl));
    if ($refresh !== null) setcookie(NK_REFRESH, $refresh, nk_cookie_opts(time() + $refreshTtl));
}

/**
 * 立即清除当前用户的 Access/Refresh Token Cookie。
 */
function nk_clear_tokens(): void
{
    setcookie(NK_ACCESS,  '', nk_cookie_opts(time() - 3600));
    setcookie(NK_REFRESH, '', nk_cookie_opts(time() - 3600));
}

/**
 * 从 Cookie 读取 Access Token；不存在返回 null。
 */
function nk_access(): ?string
{
    return $_COOKIE[NK_ACCESS]  ?? null;
}

/**
 * 从 Cookie 读取 Refresh Token；不存在返回 null。
 */
function nk_refresh(): ?string
{
    return $_COOKIE[NK_REFRESH] ?? null;
}

/**
 * ===== HTTP & API =====
 */

/**
 * 以 JSON 形式输出响应并终止执行。
 * @param int   $status HTTP 状态码
 * @param array $data   将被 json_encode 的数组
 */
function nk_json(int $status, array $data): void
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * 发送一个底层 cURL 请求（不自动刷新），返回状态码与原始响应体。
 * @param string     $method  HTTP 方法（GET/POST/…）
 * @param string     $url     完整 URL
 * @param array|null $json    若非空将作为 JSON Body 发送
 * @param string[]   $headers 额外 Header（形如 ["Authorization: Bearer ..."]）
 * @return array{status:int, body:string, error?:string}
 */
function nk_curl(string $method, string $url, ?array $json = null, array $headers = []): array
{
    $ch = curl_init($url);

    // —— 自动检测是否为 multipart（数组里存在 CURLFile 即视为 multipart）——
    $isMultipart = false;
    if (is_array($json)) {
        foreach ($json as $v) {
            if ($v instanceof CURLFile) {
                $isMultipart = true;
                break;
            }
        }
    }

    // multipart 不能手工设置 Content-Type（让 cURL 自己带 boundary）
    $base = ['Accept: application/json'];
    if (!$isMultipart) $base[] = 'Content-Type: application/json';

    $h = array_merge($base, $headers);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_HTTPHEADER     => $h,
        CURLOPT_TIMEOUT        => 20,
    ]);

    if ($json !== null) {
        curl_setopt(
            $ch,
            CURLOPT_POSTFIELDS,
            $isMultipart ? $json : json_encode($json, JSON_UNESCAPED_UNICODE)
        );
    }

    $body   = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $errStr = curl_error($ch);
    curl_close($ch);

    $resp = ['status' => $status ?: 0, 'body' => $body ?: ''];
    if ($errStr !== '') $resp['error'] = $errStr;
    return $resp;
}

/**
 * 发送一个 API 请求（自动附带 Authorization 头但不刷新）。
 * 路径 `$path` 将拼到 `nk_api_base()` 之后。
 * @param string     $method
 * @param string     $path           如 "/auth/login"
 * @param array|null $json
 * @param string[]   $extraHeaders
 * @return array{status:int, body:string, error?:string}
 */
function nk_api(string $method, string $path, ?array $json = null, array $extraHeaders = []): array
{
    $url = rtrim(nk_api_base(), '/') . $path;

    $hasAuth = false;
    $noAuth  = false;
    foreach ($extraHeaders as $k => $h) {
        if (!is_string($h)) {
            unset($extraHeaders[$k]);
            continue;
        }
        if (stripos($h, 'authorization:') === 0) {
            $hasAuth = true;
            if (trim(substr($h, 14)) === '') { // "Authorization:" 空值 → 禁止自动注入
                $noAuth = true;
                unset($extraHeaders[$k]);
            }
        }
    }
    $extraHeaders = array_values($extraHeaders);

    $headers = $extraHeaders;
    if (!$hasAuth && !$noAuth && ($t = nk_access())) {
        $headers[] = 'Authorization: Bearer ' . $t;
    }

    return nk_curl($method, $url, $json, $headers);
}

/**
 * Core: call API with auto Bearer + auto refresh
 * - Adds Authorization: Bearer <access>
 * - If 401 and refresh available, refresh and retry once
 */
function nk_api_with_refresh(string $method, string $path, ?array $json = null, array $extraHeaders = []): array
{
    $r = nk_api($method, $path, $json, $extraHeaders);
    $st = (int)($r['status'] ?? 0);
    if ($st !== 401 || !nk_refresh()) return $r;

    // 如果返回401， 就说明accessToken已经过期。尝试 refresh 一次（显式禁用旧 Authorization 注入）
    $rf = nk_api('POST', '/auth/refresh', ['refresh_token' => nk_refresh()], ['Authorization:']);
    $jj = json_decode((string)($rf['body'] ?? ''), true) ?: [];

    if (($rf['status'] ?? 0) === 200 && !empty($jj['ok'])) {
        $at = $jj['data']['access_token']  ?? $jj['data']['accessToken']  ?? null;
        $rt = $jj['data']['refresh_token'] ?? $jj['data']['refreshToken'] ?? null;
        if ($at && $rt) {
            nk_set_tokens($at, $rt);
            // 用新 access 头重试原请求
            $hs = array_values(array_filter($extraHeaders, fn($h) => stripos($h, 'Authorization:') !== 0));
            $hs[] = 'Authorization: Bearer ' . $at;
            return nk_api($method, $path, $json, $hs);
        }
    }
    // 刷新失败，返回原始 401（不清 Cookie）
    return $r;
}

// 当前登录用户（存在则为数组，不存在返回 null）
function nk_user(): ?array
{
    nk_start_session();
    return $_SESSION['nk_user'] ?? null;
}
// 设置 / 清空
function nk_set_user(?array $u): void
{
    nk_start_session();
    if ($u === null) unset($_SESSION['nk_user']);
    else $_SESSION['nk_user'] = $u;
}

// 是否已登录
function nk_signed_in(): bool
{
    return nk_user() !== null;
}

/**
 * 在每个请求开始时调用：
 * 若有 access token 但 Session 中还没有用户，则调用后端 /me 获取一次并缓存到 Session。
 * 同时支持自动刷新一次 token。
 */
function nk_bootstrap_user(): void
{
    nk_start_session();
    if (nk_user() !== null) return;             // 已有缓存
    if (!nk_access()) return;                   // 没有登录
    $r = nk_api_with_refresh('GET', '/me');     // 带一次 refresh
    $j = json_decode($r['body'] ?? '', true);
    if (($r['status'] ?? 0) === 200 && !empty($j['ok']) && !empty($j['data'])) {
        nk_set_user($j['data']);                // 缓存用户
    } elseif (($r['status'] ?? 0) === 401) {
        // token 失效，清理登录态
        nk_clear_tokens();
        nk_set_user(null);
    }
}

// 读取 config/errors.en.php（只加载一次）
function nk_error_map(): array
{
    static $map = null;
    if ($map !== null) return $map;
    $file = dirname(__DIR__) . '/../config/errors.en.php'; // public/bff/../config
    $map  = is_file($file) ? require $file : ['codes' => [], 'http' => []];
    return $map;
}

/** 用 code 优先，其次 http 状态码，最后 fallback */
function nk_error_humanize(int $status, ?string $code, ?string $fallback = null): string
{
    $m = nk_error_map();
    if ($code && isset($m['codes'][$code])) return $m['codes'][$code];
    if (isset($m['http'][$status]))         return $m['http'][$status];
    return $fallback ?: 'Something went wrong. Please try again.';
}
