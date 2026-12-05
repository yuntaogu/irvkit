<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Nova\AppKernel;
use Nova\Http\Middleware\CorsMiddleware;

$kernel = new AppKernel();
$router = $kernel->router();          
$config = $kernel->config();

// CORS 预检
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    (new CorsMiddleware($config))->handlePreflight();
    exit;
}


$router->dispatch(
    $_SERVER['REQUEST_METHOD'] ?? 'GET',
    $_SERVER['REQUEST_URI'] ?? '/'
);