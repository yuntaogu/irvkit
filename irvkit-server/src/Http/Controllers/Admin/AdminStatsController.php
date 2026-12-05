<?php

declare(strict_types=1);

namespace Nova\Http\Controllers\Admin;

use Nova\Service\UserService;
use Nova\Util\HttpJson;
use Nova\Infra\DB;
use PDO;

final class AdminStatsController
{
    private UserService $users;
    private ?PDO $pdo = null;
    private array $config;

    public function __construct(array $services)
    {
        $this->users  = $services['users'] ?? null;
        $this->pdo    = $services['pdo']   ?? null;
        $this->config = $services['config'] ?? [];

        if (!$this->pdo && class_exists(Database::class)) {
            $this->pdo = Database::instance()->pdo();
        }

        if (!$this->users instanceof \Nova\Service\UserService) {
            HttpJson::error(500, 'SERVICE_NOT_FOUND', 'UserService not provided');
        }
    }

    public function stats(array $args = []): void
    {
        // ---- Users  ----
        $total   = $this->users->countAll();
        $active  = $this->users->countByStatus(1);    // active
        $banned  = $this->users->countByStatus(0);    // banned
        $deleted = $this->users->countByStatus(2);    // deleted
        $pending = $this->users->countByStatus(3);    // pending
        $suspend = $this->users->countByStatus(4);    // suspended
        $admins  = $this->users->countAdmins();
        $latest  = $this->users->latestUsers(10);     // 最近10个用户

        // ---- DB Status ----
        $db = [
            'driver'  => $this->pdo?->getAttribute(PDO::ATTR_DRIVER_NAME) ?? 'unknown',
            'version' => null,
            'uptime'  => null,
            'threads' => null,
        ];
        if ($this->pdo) {
            try {
                $db['version'] = $this->pdo->query("SELECT VERSION()")->fetchColumn() ?: null;
                $statusRows = $this->pdo->query("SHOW GLOBAL STATUS LIKE 'Uptime'")->fetchAll(PDO::FETCH_ASSOC);
                if (!empty($statusRows[0]['Value'])) $db['uptime'] = (int)$statusRows[0]['Value'];
                $threadsRows = $this->pdo->query("SHOW GLOBAL STATUS LIKE 'Threads_connected'")->fetchAll(PDO::FETCH_ASSOC);
                if (!empty($threadsRows[0]['Value'])) $db['threads'] = (int)$threadsRows[0]['Value'];
            } catch (\Throwable $e) {
                // Ignore database status errors
            }
        }

        HttpJson::ok([
            'users' => [
                'total'   => $total,
                'active'  => $active,
                'banned'  => $banned,
                'deleted' => $deleted,
                'pending' => $pending,
                'suspend' => $suspend,
                'admins'  => $admins,
                'latest'  => $latest,
            ],
            'db' => $db,
        ]);
    }
}
