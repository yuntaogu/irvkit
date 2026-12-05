<?php
// NovaKit-server/routes/admin.php
declare(strict_types=1);

use Nova\Http\Controllers\Admin\AdminAuthController;
use Nova\Http\Controllers\Admin\AdminUserController;
use Nova\Http\Controllers\Admin\AdminStatsController;

return function (\Nova\Http\Router $r) {
    $r->group('/api/v1/admin', function($r) {
        
        $r->post('/login',  [AdminAuthController::class, 'login']);

        
        $r->get('/stats',   [AdminStatsController::class,   'stats'],  ['auth' => true]);

        // User management
        $r->get(   '/users',           [AdminUserController::class, 'index'],  ['auth' => true]);
        $r->get(   '/users/{id:\d+}',  [AdminUserController::class, 'show'],   ['auth' => true]);
        $r->put(   '/users/{id:\d+}',  [AdminUserController::class, 'update'], ['auth' => true]);
        $r->delete('/users/{id:\d+}',  [AdminUserController::class, 'delete'], ['auth' => true]);

        // Show handler
        // $r->get('/users/by-handle/{handle:[A-Za-z0-9_.]+}', [AdminUserController::class, 'showByHandle'], ['auth' => true]);
    });
};