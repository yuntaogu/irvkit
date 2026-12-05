<?php
declare(strict_types=1);

/** @var Nova\Http\Router $router */

use Modules\Chat\src\Http\Controllers\HealthController;
use Modules\Chat\src\Http\Controllers\HelloController;

$router->get('/api/v1/chat/ping',  [HealthController::class, 'ping']);
$router->get('/api/v1/chat/hello', [HelloController::class, 'index']);