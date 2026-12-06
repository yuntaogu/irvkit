<?php
/** Public site origin. Set SITE_URL=https://your-domain.example in production. */
function seo_origin(): string
{
    $configured = rtrim((string) getenv('SITE_URL'), '/');
    if ($configured !== '') {
        $parts = parse_url($configured);
        if (!$parts || !in_array($parts['scheme'] ?? '', ['http', 'https'], true) || empty($parts['host']) || isset($parts['query']) || isset($parts['fragment']) || isset($parts['user'])) {
            throw new RuntimeException('SITE_URL must be an absolute HTTP(S) site URL.');
        }
        return $configured;
    }
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    if (!preg_match('/^(?:[a-z0-9.-]+|\[[a-f0-9:]+\])(?::[0-9]+)?$/iD', $host)) $host = 'localhost';
    return ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http') . '://' . $host;
}
function seo_public_paths(): array
{
    return ['/', '/download', '/services', '/contact'];
}
function seo_path(): string
{
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $path = rtrim($path, '/');
    return in_array($path, ['', '/index.php', '/public'], true) ? '/' : $path;
}
function seo_local(): bool
{
    $host = strtolower((string) parse_url(seo_origin(), PHP_URL_HOST));
    return in_array($host, ['localhost', '127.0.0.1', '[::1]', '::1'], true) || str_ends_with($host, '.localhost');
}
