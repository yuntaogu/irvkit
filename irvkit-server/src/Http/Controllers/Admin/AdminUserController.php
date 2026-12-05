<?php

declare(strict_types=1);

namespace Nova\Http\Controllers\Admin;

use Nova\Domain\UserStatus;
use Nova\Service\UserService;
use Nova\Util\HttpJson;

final class AdminUserController
{
    private UserService $users;

    // Container of array.
    public function __construct(array $services)
    {
        $this->users = $services['users'] ?? null;
        if (!$this->users instanceof UserService) {
            HttpJson::error(500, 'SERVICE_NOT_FOUND', 'UserService not provided');
        }
    }

    // List：GET /api/v1/admin/users?page=&limit=
    public function index(array $args = []): void
    {
        $page   = max(1, (int)($_GET['page']  ?? 1));
        $limit  = min(100, max(1, (int)($_GET['limit'] ?? 10)));
        $offset = ($page - 1) * $limit;

        $q      = trim((string)($_GET['q']      ?? ''));
        $status = (string)($_GET['status'] ?? ''); // '', 'active','banned','deleted','pending','suspended'
        $sort   = (string)($_GET['sort']   ?? 'created_at');
        $order  = strtolower((string)($_GET['order'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';

        if ($q !== '' && $q[0] === '@') {
            $q = substr($q, 1);
        }

        // Order fields list
        $allowedSorts = ['created_at', 'id', 'handle', 'email'];
        if (!in_array($sort, $allowedSorts, true)) $sort = 'created_at';

        try {
            $total = $this->users->countFiltered($q, $status);
            $items = $this->users->getFiltered($q, $status, $offset, $limit, $sort, $order);

            \Nova\Util\HttpJson::ok([
                'items' => $items,
                'page'  => $page,
                'limit' => $limit,
                'total' => $total,
                'dict'  => [
                    'user_status_labels' => UserStatus::labels(),
                    'user_status_colors' => UserStatus::colors(), // Optional
                ],
            ]);
        } catch (\Throwable $e) {
            \Nova\Util\HttpJson::error(400, 'BAD_QUERY', $e->getMessage());
        }
    }

    // Detail：GET /api/v1/admin/users/{id}
    public function show(array $args): void
    {
        $id = (int)($args['id'] ?? 0);
        $u = $this->users->findById($id);
        if (!$u) HttpJson::error(404, 'USER_NOT_FOUND', 'User not found');
        HttpJson::ok($u);
    }

    // Detail：GET /api/v1/admin/users/@{handle}
    public function showByHandle(array $args): void
    {
        $handle = (string)($args['handle'] ?? '');
        $u = $this->users->findByHandle($handle);
        if (!$u) HttpJson::error(404, 'USER_NOT_FOUND', 'User not found');
        HttpJson::ok($u);
    }

    // Update：PUT /api/v1/admin/users/{id}
    public function update(array $args): void
    {
        $id   = (int)($args['id'] ?? 0);
        $body = json_decode(file_get_contents('php://input'), true) ?? [];

        $fields = [];
        foreach (['display_name', 'status', 'is_admin', 'email'] as $k) {
            if (array_key_exists($k, $body)) $fields[$k] = $body[$k];
        }

        try {
            $this->users->updateFields($id, $fields);
            HttpJson::ok(['updated' => true]);
        } catch (\Throwable $e) {
            HttpJson::error(400, 'UPDATE_FAILED', $e->getMessage());
        }
    }

    // Delete：DELETE /api/v1/admin/users/{id}
    public function delete(array $args): void
    {
        $id = (int)($args['id'] ?? 0);
        $this->users->deleteAccount($id);
        HttpJson::ok(['deleted' => true]);
    }
}
