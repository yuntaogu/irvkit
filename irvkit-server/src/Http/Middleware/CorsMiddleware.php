<?php

declare(strict_types=1);

namespace Nova\Http\Middleware;

use Nova\Config\Config;

final class CorsMiddleware
{
    public function __construct(private Config $cfg) {}
    public function apply(): void
    {
        header('Access-Control-Allow-Credentials: false');
        header('Access-Control-Allow-Headers: ' . $this->cfg->env('CORS_ALLOWED_HEADERS'));
        header('Access-Control-Allow-Methods: ' . $this->cfg->env('CORS_ALLOWED_METHODS'));
        $origins = explode(',', (string)$this->cfg->env('CORS_ALLOWED_ORIGINS', '*'));
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '*';
        if ($origin === '*' || in_array($origin, $origins, true)) header('Access-Control-Allow-Origin: ' . $origin);
    }
    public function handlePreflight(): void
    {
        $this->apply();
        http_response_code(204);
    }
}
