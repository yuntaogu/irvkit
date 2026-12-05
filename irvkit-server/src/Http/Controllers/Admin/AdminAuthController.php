<?php
declare(strict_types=1);

namespace Nova\Http\Controllers\Admin;

use Nova\Service\AuthService;
use Nova\Util\HttpJson;

final class AdminAuthController
{
    private AuthService $auth;

    // Receives an array of service containers, consistent with the Router.
    public function __construct(array $services)
    {
        // Common convention: $services['auth'] contains AuthService
        $this->auth = $services['auth'] ?? null;
        if (!$this->auth instanceof AuthService) {
            HttpJson::error(500, 'SERVICE_NOT_FOUND', 'AuthService not provided');
        }
    }

    // Note: When calling Router->dispatch(), only pass $m (the array of routing parameters).
    public function login(array $args): void
    {
        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        $email = trim((string)($body['email'] ?? ''));
        $password = (string)($body['password'] ?? '');

        if ($email === '' || $password === '') {
            HttpJson::error(400, 'invalid_input', 'Email and password are required');
        }

        // Reuse the authenticate/issueTokens extracted from AuthService
        $user = $this->auth->authenticate($email, $password);
        if (!$user || empty($user['is_admin'])) {
            HttpJson::error(403, 'admin_privileges_required', 'Admin privileges required');
        }

        $tokens = $this->auth->issueTokens((int)$user['id']);
        HttpJson::ok(['user' => $user] + $tokens);
    }
}