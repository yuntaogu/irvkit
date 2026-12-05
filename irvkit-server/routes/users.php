<?php
declare(strict_types=1);

use Nova\Http\Controllers\UserController;
use Nova\Http\Controllers\AuthController;


return function (\Nova\Http\Router $r) {
    $r->group('/api/v1', function($r) {
        // Users
        $r->get('/users/{id:\d+}',                   [UserController::class, 'getById']);
        $r->get('/users/@{handle:[A-Za-z0-9_.]+}',   [UserController::class, 'getByHandle']);

        $r->get('/me',                               [UserController::class, 'me'],        ['auth' => true]);
        $r->put('/me',                               [UserController::class, 'updateMe'],  ['auth' => true]);
        $r->post('/me/avatar',                       [UserController::class, 'avatar'],    ['auth' => true]);
        $r->put('/me/change-password',               [AuthController::class, 'changePassword'], ['auth' => true]);

        // Avatars（anonymous + HEAD）
        $r->get( '/users/{id:\d+}/avatar',           [UserController::class, 'avatarById']);
        $r->head('/users/{id:\d+}/avatar',           [UserController::class, 'avatarById']);
        $r->get( '/users/@{handle}/avatar',          [UserController::class, 'avatarByHandle']);
        $r->head('/users/@{handle}/avatar',          [UserController::class, 'avatarByHandle']);
    });
};