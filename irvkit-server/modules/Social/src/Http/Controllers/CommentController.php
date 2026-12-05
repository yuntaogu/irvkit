<?php

declare(strict_types=1);

namespace Modules\Social\src\Http\Controllers;

use Modules\Social\src\Infra\Repository\MySqlCommentRepository;
use Modules\Social\src\Infra\Repository\MySqlPostRepository;
use Modules\Social\src\Service\CommentService;
use PDO;

final class CommentController
{
    private CommentService $service;
    private PDO $pdo;

    public function __construct(array $services)
    {
        /** @var PDO $pdo */
        $pdo = $services['pdo'];
        $this->pdo = $pdo;

        $repo = new MySqlCommentRepository($pdo);
        $prepo = new MySqlPostRepository($pdo);
        $this->service = new CommentService($pdo, $repo, $prepo);

        header('Content-Type: application/json; charset=utf-8');
    }

    // GET /api/v1/social/posts/{id}/comments?limit=&offset=
    public function index(array $params): void
    {
        $postId = (int)($params['id'] ?? 0);
        if ($postId <= 0) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'bad post id']);
            return;
        }

        $limit  = isset($_GET['limit'])  ? max(1, min(100, (int)$_GET['limit'])) : 20;
        $offset = isset($_GET['offset']) ? max(0, (int)$_GET['offset']) : 0;

        $items = $this->service->listByPost($postId, $limit, $offset);
        echo json_encode(['ok' => true, 'items' => $items]);
    }

    // POST /api/v1/social/posts/{id}/comments  body: { user_id:int, content:string }
    public function create(array $params): void
    {
        header('Content-Type: application/json; charset=utf-8');

        // 1) Routes params
        $postId = (int)($params['id'] ?? 0);

        // 2) For JSON and form-urlencoded
        $raw = file_get_contents('php://input') ?: '';
        $in  = json_decode($raw, true);
        if (!is_array($in)) {
            // BFF 
            $in = $_POST ?? [];
        }

        // $userId  = (int)($in['user_id'] ?? 0);
        $userId = $_SERVER['auth_user_id'];
        $content = trim((string)($in['content'] ?? ''));

        // 3) Basic check
        if ($postId <= 0 || $userId <= 0 || $content === '') {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Invalid payload']);
            return;
        }

        try {
            
            $chk = $this->pdo->prepare('SELECT id FROM social_posts WHERE id = :id LIMIT 1');
            $chk->execute([':id' => $postId]);
            if (!$chk->fetch(\PDO::FETCH_ASSOC)) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'error' => 'post not found']);
                return;
            }

            // 5) 写入评论
            $c = $this->service->create($userId, $postId, $content);

            http_response_code(201);
            echo json_encode(['ok' => true, 'data' => $c]);
        } catch (\InvalidArgumentException $e) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
        } catch (\Throwable $e) {
            http_response_code(500);
            echo json_encode(['ok' => false, 'error' => 'server error']);
        }
    }
}
