<?php

declare(strict_types=1);

// 生产环境关闭直接输出错误
ini_set('display_errors', '1');
ini_set('log_errors', '1');

require __DIR__ . '/../public/bff/_common.php'; 
nk_bootstrap_user();

// 把 Warning/Notice 转为异常（可控处理）
set_error_handler(function ($severity, $message, $file, $line) {
    // 对 @ 过的表达式不处理
    if (!(error_reporting() & $severity)) return;
    throw new ErrorException($message, 0, $severity, $file, $line);
});

// 兜底：捕获 FATAL（例如 require 失败）
register_shutdown_function(function () {
    $err = error_get_last();
    if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        error_log("[FATAL] {$err['message']} in {$err['file']}:{$err['line']}");
        http_response_code(500);
        // 这里输出一个友好的错误页（或 JSON），而不是 PHP 抛堆栈
        echo 'Something went wrong. Please try again later.';
    }
});

// 未捕获异常统一处理
// set_exception_handler(function (Throwable $e) {
//     error_log("[EXCEPTION] {$e->getMessage()} in {$e->getFile()}:{$e->getLine()}");
//     http_response_code(500);
//     echo 'Something went wrong. Please try again later.';
// });


$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// 如果是静态资源（js/css/icons），直接交给服务器处理，不走 PHP 路由
if (preg_match('#^/(assets|js|css|icons|images)/#', $uri)) {
    return false;
}
require __DIR__ . '/../bootstrap.php';
require __DIR__ . '/../app/routes.php';
