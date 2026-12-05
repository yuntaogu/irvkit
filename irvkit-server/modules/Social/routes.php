<?php
declare(strict_types=1);

/** @var Nova\Http\Router $router */

use Modules\Social\src\Http\Controllers\HealthController;
use Modules\Social\src\Http\Controllers\HelloController;

use Modules\Social\src\Http\Controllers\PostController;

$api_path = '/api/v1/social/';

$router->get ($api_path . 'posts',           [PostController::class, 'index']);
$router->post($api_path . 'posts',           [PostController::class, 'create'], ['auth' => true]);
$router->post($api_path . 'posts/{id}/like', [PostController::class, 'like'], ['auth' => true]);
$router->get($api_path . 'post/{id}',             [PostController::class, 'post']);

$router->get($api_path . 'ping',  [HealthController::class, 'ping'], ['auth' => true]);
$router->get($api_path . 'hello', [HelloController::class, 'index'], ['auth' => true]);

use Modules\Social\src\Http\Controllers\RepostController;

$router->post($api_path . 'posts/{id}/repost',  [RepostController::class, 'repost'], ['auth' => true]);
$router->get ($api_path . 'posts/{id}/reposts', [RepostController::class, 'list'], ['auth' => true]);

use Modules\Social\src\Http\Controllers\CommentController;

$router->get ($api_path . 'posts/{id:\d+}/comments', [CommentController::class, 'index']);
$router->post($api_path . 'posts/{id:\d+}/comments', [CommentController::class, 'create'], ['auth' => true]);