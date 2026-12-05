<?php
declare(strict_types=1);

use Nova\Http\Controllers\AuthController;

return function (\Nova\Http\Router $r) {
    $r->group('/api/v1/auth', function($r) {
        $r->post('/register',         [AuthController::class, 'register']);
        $r->post('/login',            [AuthController::class, 'login']);
        $r->post('/refresh',          [AuthController::class, 'refresh']);
        $r->post('/logout',           [AuthController::class, 'logout'],        ['auth' => true]);
        $r->delete('/delete-account', [AuthController::class, 'deleteAccount'], ['auth' => true]);
    });
};