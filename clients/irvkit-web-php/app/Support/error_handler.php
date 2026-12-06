<?php
declare(strict_types=1);

// Register before application bootstrap, and keep partial pages out of error responses.
if (defined('IRVKIT_ERROR_HANDLER')) return;
define('IRVKIT_ERROR_HANDLER', true);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
$irErrorBufferLevel = ob_get_level();
ob_start();

function irvkit_render_failure(): void
{
    global $irErrorBufferLevel;
    while (ob_get_level() > $irErrorBufferLevel) ob_end_clean();
    if (!headers_sent()) {
        header_remove('Location');
        header_remove('Content-Length');
        http_response_code(500);
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex');
    }
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    if (str_starts_with($path, '/bff/')) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => ['code' => 'INTERNAL_ERROR', 'message' => 'Something went wrong. Please try again later.']]);
        return;
    }
    header('Content-Type: text/html; charset=utf-8');
    echo <<<'HTML'
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Temporarily unavailable · Irvkit</title>
<style>body{margin:0;background:#f5f8fc;color:#203651;font:16px/1.8 -apple-system,BlinkMacSystemFont,'Segoe UI',Arial,sans-serif}main{max-width:520px;margin:15vh auto;padding:32px 24px}.brand{color:#496b8a;font-size:22px;font-weight:650;text-decoration:none}h1{font-size:32px;line-height:1.25;letter-spacing:-.7px;margin:38px 0 18px}p{color:#6b7e96}nav{display:flex;flex-wrap:wrap;gap:12px;margin-top:28px}nav a{padding:10px 18px;border-radius:6px;background:#496b8a;color:#fff;text-decoration:none;font-size:14px}nav a+ a{background:#e5edf5;color:#344f69}a:focus-visible{outline:3px solid #9bb4c9;outline-offset:4px}</style></head>
<body><main><a class="brand" href="/">Irvkit</a><h1>This page is temporarily unavailable.</h1><p>We couldn’t load the page. Please try again in a moment.</p><nav aria-label="Help"><a href="/">Back to home</a><a href="mailto:irvkit.com@gmail.com">Contact support</a></nav></main></body></html>
HTML;
}

set_error_handler(function ($severity, $message, $file, $line) {
    if (!(error_reporting() & $severity)) return false;
    throw new ErrorException($message, 0, $severity, $file, $line);
});
set_exception_handler(function (Throwable $error) {
    error_log('[Irvkit] ' . (string) $error);
    irvkit_render_failure();
});
register_shutdown_function(function () {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        error_log('[Irvkit fatal] ' . $error['message'] . ' in ' . $error['file'] . ':' . $error['line']);
        irvkit_render_failure();
    }
});
