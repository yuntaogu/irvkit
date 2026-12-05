<?php
declare(strict_types=1);

namespace Modules\Social\src\Http\Controllers;

use Modules\Social\src\Service\RepostService;

final class RepostController
{
    private RepostService $service;

    public function __construct(array $services = [])
    {
        $pdo = $services['pdo'] ?? null;
        if (!$pdo instanceof \PDO) {
            // In theory the code below should not be called.
            $config = new \Nova\Config\Config(require dirname(__DIR__, 5) . '/config/app.php');
            $pdo = (new \Nova\Infra\DB\PdoFactory($config))->make();
        }
        $this->service = new RepostService($pdo);
    }

    // POST /api/v1/social/posts/{id}/repost
    public function repost($idOrParams): void
    {
        $postId = is_array($idOrParams) ? (int)($idOrParams['id'] ?? 0) : (int)$idOrParams;
        if ($postId <= 0) {
            $this->json(['error' => 'Invalid post id'], 400);
            return;
        }

        // Read JSON
        $data = json_decode(file_get_contents('php://input'), true) ?? [];
        $comment = isset($data['comment']) ? trim((string)$data['comment']) : null;
        if ($comment === '') $comment = null; 

        // Get user_id
        $userId = (int)($_SERVER['auth_user_id'] ?? 0);
        if ($userId <= 0) {
            $this->json(['error' => 'Unauthorized'], 401);
            return;
        }

        // Call the service
        $result = $this->service->repost($userId, $postId, $comment);

        if (isset($result['error'])) {
            $this->json($result, 400);
            return;
        }
        // Success
        $this->json($result, 201);
    }

    // GET /api/v1/social/posts/{id}/reposts
    public function list($idOrParams): void
    {
        $postId = is_array($idOrParams) ? (int)($idOrParams['id'] ?? 0) : (int)$idOrParams;
        if ($postId <= 0) {
            $this->json(['error' => 'Invalid post id'], 400);
            return;
        }
        $this->json($this->service->listByPost($postId));
    }

    private function json(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
    }
}