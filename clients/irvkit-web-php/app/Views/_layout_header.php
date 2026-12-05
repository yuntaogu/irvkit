<?php
require_once __DIR__ . '/../../bootstrap.php';
require_once __DIR__ . '/../../public/bff/_common.php';
$modules = require __DIR__ . '/../../config/modules.php';

nk_start_session();
// 可选：若存在 accessToken 但 Session 里还没有用户，自动拉取 /me 并缓存。
// _common.php 里若已有这个函数就会生效；没有也不会报错。
if (function_exists('nk_bootstrap_user')) nk_bootstrap_user();

if (defined('NK_REQUIRE_AUTH') && NK_REQUIRE_AUTH) {
    if (!nk_user()) {
        if (function_exists('nk_clear_tokens')) nk_clear_tokens();
        $next = $_SERVER['REQUEST_URI'] ?? '/';
        header('Location: ' . route('/login') . '?next=' . urlencode($next));
        exit; // 非常重要：防止后续输出
    }
}

$me        = nk_user();            // null 或用户数组
$signedIn  = $me !== null;         // 或用 nk_signed_in()
$csrfToken = nk_csrf_token();      // 统一通过 helper 生成
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <?php
    $siteName  = 'Irvkit';
    $pageTitle = str_ireplace('NovaKit', 'Irvkit', $title ?? $siteName);
    $metaDesc  = str_ireplace('NovaKit', 'Irvkit', $metaDesc ?? AppInfo::siteDesc());
    $canonical = (base_url() . ($_SERVER['REQUEST_URI'] ?? '/'));
    ?>
    <title><?= h($pageTitle) ?></title>
    <meta name="description" content="<?= h($metaDesc) ?>">
    <link rel="canonical" href="<?= h($canonical) ?>">
    <meta property="og:title" content="<?= h($pageTitle) ?>">
    <meta property="og:description" content="<?= h($metaDesc) ?>">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?= h($canonical) ?>">
    <!-- 统一：CSRF meta 来自 nk_csrf_token() -->
    <meta name="csrf-token" content="<?= htmlspecialchars($csrfToken, ENT_QUOTES) ?>">
    <link rel="icon" href="/assets/favicon.svg?v=ik-1" type="image/svg+xml" sizes="any">
    <link rel="alternate icon" href="/favicon.ico?v=ik-1" type="image/x-icon">
    <link rel="apple-touch-icon" href="/assets/apple-touch-icon.png?v=ik-1">
    <link rel="stylesheet" href="/assets/css/base.css">
    <link rel="stylesheet" href="/assets/css/loading.css">
    <link rel="stylesheet" href="/assets/css/irvkit-ui.css?v=20261205-contact-width">
    <?php if (!empty($landingPage)): ?><link rel="stylesheet" href="/assets/css/landing.css?v=20261205-shared-grid"><?php endif; ?>
</head>

<body class="nk-body<?= !empty($landingPage) ? ' nv-landing' : ' ir-page' ?> <?= h($pageClass ?? '') ?>">
    <header class="nk-header">
        <div class="nk-container nk-header__inner">
            <a class="nk-brand" href="/" aria-label="Irvkit home"><img class="ir-brand-logo" src="/assets/design/images/irvkit-logo.svg?v=ik-1" width="159" height="40" alt="Irvkit"></a>
            <button class="nk-hamburger" aria-controls="nk-mobile-menu" aria-expanded="false" aria-label="Open menu">
                <span></span><span></span><span></span>
            </button>

            <nav class="nk-nav" aria-label="Primary">
                <ul class="nk-nav__list">
                    <li><a href="/">Home</a></li>

                    <?php if ($signedIn): ?>
                        <!-- 已登录：显示用户相关链接 -->
                        <li><a href="/me">Settings</a></li>
                        <li><a href="/bff/auth/logout.php">Sign out</a></li>
                        <li><span class="ir-unavailable danger" role="link" aria-disabled="true" title="Coming soon">Delete account <small class="ir-unavailable-badge">Coming soon</small></span></li>
                    <?php else: ?>
                        <!-- 未登录：显示注册/登录 -->
                        <li><a href="/register">Register</a></li>
                        <li><a href="/login">Sign in</a></li>
                    <?php endif; ?>
                    <?php if (!empty($modules['social'])): ?>
                        <li><a href="<?= route('/social') ?>">Social</a></li>
                    <?php endif; ?>
                    <li><a href="/contact">Contact</a></li>
                </ul>
            </nav>
        </div>

        <!-- Mobile drawer -->
        <div id="nk-mobile-menu" class="nk-drawer" hidden>
            <div class="nk-drawer__panel" role="dialog" aria-modal="true" aria-label="Menu">
                <button class="nk-drawer__close" aria-label="Close menu">×</button>
                <nav aria-label="Mobile">
                    <ul class="nk-drawer__list">
                        <li><a href="/">Home</a></li>

                        <?php if ($signedIn): ?>
                            <li><a href="/me">Settings</a></li>
                            <li><a href="/bff/auth/logout.php">Sign out</a></li>
                            <li><span class="ir-unavailable danger" role="link" aria-disabled="true" title="Coming soon">Delete account <small class="ir-unavailable-badge">Coming soon</small></span></li>
                        <?php else: ?>
                            <li><a href="/register">Register</a></li>
                            <li><a href="/login">Sign in</a></li>
                        <?php endif; ?>

                        <li><a href="<?= route('/social') ?>">Social</a></li>
                        <li><a href="/contact">Contact</a></li>
                    </ul>
                </nav>
            </div>
            <div class="nk-drawer__backdrop"></div>
        </div>
    </header>

    <main id="main" class="nk-container nk-main" tabindex="-1">