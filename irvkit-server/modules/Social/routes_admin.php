<?php
// Novakit-server/routes/admin.php
declare(strict_types=1);

use Modules\Social\src\Admin\Controller\PostAdminController;

return function (\Nova\Http\Router $r) {
    $r->group('/api/v1/admin/social', function ($r) {
        $r->get('/posts',              [PostAdminController::class, 'list'],   ['auth' => true]);
        // Detail
        $r->get('/posts/{id:\d+}',     [PostAdminController::class, 'detail'], ['auth' => true]);
        // Update status
        $r->put('/posts/{id:\d+}',     [PostAdminController::class, 'updateStatus'], ['auth' => true]);
        // Delete
        $r->delete('/posts/{id:\d+}',  [PostAdminController::class, 'delete'], ['auth' => true]);
    });
};