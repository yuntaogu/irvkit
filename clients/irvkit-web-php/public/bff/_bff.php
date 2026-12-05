<?php
/**
 * ================================================================
 *  _bff.php — Common utilities for the Web BFF (Backend-for-Frontend)
 * ================================================================
 *
 *  This file serves as the shared foundation for all BFF endpoints
 *  under /public/bff/*.php. It provides a thin, consistent bridge
 *  between the browser (frontend JavaScript) and the real API server
 *  (e.g., /api/v1/*), handling authentication, CSRF protection,
 *  error normalization, and response formatting.
 *
 *  ────────────────────────────────────────────────────────────────
 *  Purpose
 *  ────────────────────────────────────────────────────────────────
 *  • To isolate browser-facing logic (sessions, cookies, CSRF)
 *    from the core API layer.
 *  • To expose lightweight helper functions such as:
 *        - bff_ok()    → unified success JSON response
 *        - bff_fail()  → unified error JSON response
 *        - nk_api_with_refresh() → API request with auto token refresh
 *  • To ensure all BFF scripts follow the same error and response
 *    conventions, making the front-end simpler and more predictable.
 *
 *  ────────────────────────────────────────────────────────────────
 *  Responsibilities
 *  ────────────────────────────────────────────────────────────────
 *  1.  Require and initialize global helpers from _common.php
 *  2.  Start PHP session and prepare CSRF tokens
 *  3.  Provide standard JSON output helpers (bff_ok / bff_fail)
 *  4.  Handle upstream API calls through nk_api_with_refresh()
 *  5.  Never perform business logic here — each endpoint (e.g.
 *      login.php, me.php, change_password.php) should remain thin
 *      and focused on routing and I/O.
 *
 *  ────────────────────────────────────────────────────────────────
 *  Example Usage
 *  ────────────────────────────────────────────────────────────────
 *      <?php
 *      require __DIR__ . '/_bff.php';
 *
 *      if ($_SERVER['REQUEST_METHOD'] === 'GET') {
 *          $r = nk_api_with_refresh('GET', '/me');
 *          if ($r['status'] === 200) {
 *              bff_ok(['data' => json_decode($r['body'], true)['data']]);
 *          }
 *          bff_fail('Failed to load profile', $r['status']);
 *      }
 *
 *  ────────────────────────────────────────────────────────────────
 *  Notes
 *  ────────────────────────────────────────────────────────────────
 *  •  Do NOT duplicate logic between BFF and API layers.
 *  •  All BFF files should `require_once _bff.php` at the top.
 *  •  Keep BFF endpoints stateless except for session and CSRF.
 *
 *  © NovaKit Project — Shared infrastructure for the web layer.
 */

// public/bff/_bff.php
declare(strict_types=1);

require_once __DIR__ . '/_common.php';

nk_start_session();


/** Read tokens from cookies/session */
function nk_bff_get_tokens(): array {
    return [
        'access'  => $_COOKIE['nk_access']  ?? ($_SESSION['nk_access']  ?? ''),
        'refresh' => $_COOKIE['nk_refresh'] ?? ($_SESSION['nk_refresh'] ?? ''),
    ];
}


/** ========= 帮助函数 ========= */
if (!function_exists('nk_to_string')) {
    function nk_to_string(mixed $v): ?string {
        if ($v === null) return null;
        if (is_string($v)) return $v;
        if (is_scalar($v)) return (string)$v;
        $j = json_encode($v, JSON_UNESCAPED_UNICODE);
        return $j === false ? null : trim($j);
    }
}

/** 期望指定方法 */
function bff_expect_method(string $method = 'POST'): void {
    $m = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if (strcasecmp($m, $method) !== 0) {
        bff_fail(nk_error_humanize(405, 'METHOD_NOT_ALLOWED', 'Method not allowed'), 405, ['code' => 'METHOD_NOT_ALLOWED']);
    }
}

/** CSRF 统一校验：头名 X-CSRF-Token vs Session */
function bff_csrf_check(): void {
    $csrfHeader  = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $csrfSession = $_SESSION[NK_CSRF] ?? '';
    if (!$csrfHeader || !$csrfSession || !hash_equals($csrfSession, $csrfHeader)) {
        bff_fail(nk_error_humanize(419, 'CSRF_BAD', 'Page expired. Please refresh and try again.'), 419, ['code' => 'CSRF_BAD']);
    }
}

/** 解析输入（JSON 或 Form） */
function bff_input(): array {
    $ctype = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($ctype, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        $j   = json_decode($raw, true);
        return is_array($j) ? $j : [];
    }
    return $_POST ?? [];
}

/** 禁止自动注入旧 Bearer（用于 /auth/login、/auth/register 等） */
function bff_no_bearer(): array {
    return ['Authorization:']; // 在 nk_api() 中阻断默认注入
}

/** ========= 字段清洗与校验 ========= */
function nk_clean_email(string $email): string {
    return strtolower(trim($email));
}

// 仅去空白，不改大小写
function nk_clean_identifier(string $s): string { return trim($s); }
function nk_is_email(string $email): bool { return (bool)filter_var($email, FILTER_VALIDATE_EMAIL); }
// 简单的 handle 规则：字母数字下划线点，3~30
function nk_is_handle(string $s): bool { return (bool)preg_match('/^[A-Za-z0-9_.]{3,30}$/', $s); }
function nk_pw_length_ok(string $pwd, int $min = 8, int $max = 256): bool {
    $len = strlen($pwd); return $len >= $min && $len <= $max;
}

/**
 * 登录字段校验：允许“邮箱 或 用户名”任一；前端沿用 name="email" 的input
 * 返回: ['ok'=>bool, 'fields'=>['email'=>?, 'password'=>?], 'identifier'=>string, 'password'=>string]
 */
function nk_validate_login(array $in): array {
    $raw = nk_clean_identifier((string)($in['email'] ?? '')); // 表单仍叫 email
    $pwd = (string)($in['password'] ?? '');

    $fields = ['email'=>null, 'password'=>null];

    if ($raw === '') {
        $fields['email'] = 'Email or username is required.';
    } elseif (!nk_is_email($raw) && !nk_is_handle($raw)) {
        $fields['email'] = 'Please enter a valid email or username.';
    }

    if ($pwd === '') {
        $fields['password'] = 'Password is required.';
    } elseif (!nk_pw_length_ok($pwd)) {
        $fields['password'] = 'Password must be at least 8 characters.';
    }

    $ok = !$fields['email'] && !$fields['password'];
    return ['ok'=>$ok, 'fields'=>$fields, 'identifier'=>$raw, 'password'=>$pwd];
}

function bff_ok(array $data = [], int $status = 200): never
{
    http_response_code($status);
    echo json_encode(['ok' => true] + $data, JSON_UNESCAPED_UNICODE);
    exit;
}
function bff_fail(string $msg, int $status = 400, array $meta = []): never
{
    http_response_code($status);
    echo json_encode(['ok' => false, 'error' => $msg] + $meta, JSON_UNESCAPED_UNICODE);
    exit;
}

// 返回当前用户（通过 access token 调 /me）
function nk_current_user(): ?array {
    $r = nk_api_with_refresh('GET', '/me');
    if ($r['status'] !== 200) return null;
    $j = json_decode($r['body'], true);
    if (!is_array($j)) return null;
    // 兼容 {data:{...}} 或直接 {...}
    return isset($j['data']) && is_array($j['data']) ? $j['data'] : $j;
}

// 需要登录；没登录直接 401
function nk_require_user(): array {
    $u = nk_current_user();
    if (!$u || empty($u['id'])) {
        bff_fail('Please sign in first', 401, ['code' => 'AUTH_REQUIRED']);
    }
    return $u;
}