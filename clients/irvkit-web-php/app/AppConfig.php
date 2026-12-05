<?php
final class AppConfig
{
    public static function apiBase(): string
    {
        $base = getenv('API_BASE')
            ?: ($_ENV['API_BASE'] ?? 'http://127.0.0.1:8085');

        return rtrim($base, '/');
    }
}

final class API
{
    const PREFIX = '/api/v1';
    public static function adminStats(): string
    {
        return self::PREFIX . '/admin/stats';
    }
    public static function adminLogin(): string
    {
        return self::PREFIX . '/admin/login';
    }
    public static function adminUsersIndex(): string
    {
        return self::PREFIX . '/admin/users';
    }
    public static function adminUserById(int $id): string
    {
        return self::PREFIX . "/admin/users/{$id}";
    }
    public static function adminUserByHandle(string $h): string
    {
        return self::PREFIX . "/admin/users/by-handle/{$h}";
    }

    // Feeds（帖子）后台管理
    public static function adminFeedsIndex(): string
    {
        // 直连后端 API
        return self::PREFIX . '/admin/social/posts';
    }

    public static function adminFeedById(int $id): string
    {
        return self::PREFIX . "/admin/social/posts/{$id}";
    }

    // 下面两个是“评论”的页面设计占位，等后端开放接口再指向相应 API
    public static function adminFeedComments(int $feedId): string
    {
        return self::PREFIX . "/admin/social/posts/{$feedId}/comments"; // 未来实现时再对齐
    }

    public static function adminCommentById(int $commentId): string
    {
        return self::PREFIX . "/admin/social/comments/{$commentId}"; // 未来实现时再对齐
    }
}

final class AppInfo
{
    public static function siteName(): string
    {
        return 'NovaKit';
    }

    public static function siteDesc(): string
    {
        return 'NovaKit is a cross-platform starter kit for apps and websites—API, auth, database, and ready-made iOS/Android/Web clients';
    }

    public static function siteAuthor(): string
    {
        return 'NovaKit Team';
    }

    public static function siteVersion(): string
    {
        return '1.0.0';
    }
}


function nk_require_login_or_redirect(string $to = '/login.php'): void
{
    if (!nk_signed_in_strict()) {
        if (function_exists('nk_clear_tokens')) nk_clear_tokens();
        if (function_exists('nk_set_user')) nk_set_user(null);
        header('Location: /login?next=' . urlencode($_SERVER['REQUEST_URI'] ?? '/'));
        exit;
    }
}
