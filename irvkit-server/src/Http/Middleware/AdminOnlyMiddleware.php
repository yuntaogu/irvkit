<?php
namespace App\Http\Middleware;

// use App\Util\HttpJson;
use Nova\Util\HttpJson;

class AdminOnlyMiddleware
{
    public function __invoke($request, $handler)
    {
        $user = $request->getAttribute('user'); // AuthMiddleware 
        if (!$user || empty($user['is_admin'])) {
            HttpJson::error(403, 'forbidden', 'Admin privileges required');
        }
        return $handler->handle($request);
    }
}