<?php

declare(strict_types=1);
if (!defined('NK_BOOTSTRAPPED')) {
    define('NK_BOOTSTRAPPED', true);

    require_once __DIR__ . '/app/AppConfig.php';          // 安全Token函数
    if (function_exists('nk_bootstrap_user')) nk_bootstrap_user(); // 初始化用户态
    require_once __DIR__ . '/app/Support/helpers.php';    // ← 公共小函数
}

// 可选：有 composer 再打开
// require __DIR__ . '/vendor/autoload.php';

// require_once __DIR__ . '/app/AppConfig.php';

function h($s)
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

/** 站点当前的 URL 前缀（例如 /novakit_web_php/public 或空字符串） */
function base_url(): string
{
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    $dir = rtrim($dir, '/');
    return $dir === '/' ? '' : $dir;
}

/** 生成站内 URL（用于路由/导航） */
function route(string $path): string
{
    $b = base_url();
    return ($b ?: '') . (str_starts_with($path, '/') ? $path : '/' . ltrim($path, '/'));
}

/** 生成静态资源 URL（CSS/JS/图标） */
function asset(string $path): string
{
    return route($path);
}

/** 站点绝对 URL（含协议域名） */
function abs_url(string $path): string
{
    $scheme = $_SERVER['REQUEST_SCHEME'] ?? (($_SERVER['HTTPS'] ?? '') === 'on' ? 'https' : 'http');
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $scheme . '://' . $host . route($path);
}
