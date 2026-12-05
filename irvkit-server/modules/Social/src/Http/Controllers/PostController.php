<?php

declare(strict_types=1);

namespace Modules\Social\src\Http\Controllers;

use Modules\Social\src\Service\PostService;

final class PostController
{
    private PostService $service;

    /**
     * Router 会把 $services 数组作为第一个参数传入。
     * 我们从中取出全局 PDO；若不存在则兜底创建（极少走到兜底）。
     */
    public function __construct(array $services = [])
    {
        $pdo = $services['pdo'] ?? null;

        if (!$pdo instanceof \PDO) {
            // 兜底（理论上不应走到这里）：自己构造 PDO
            $config = new \Nova\Config\Config(require dirname(__DIR__, 5) . '/config/app.php');
            $pdo = (new \Nova\Infra\DB\PdoFactory($config))->make();
        }

        $this->service = new PostService($pdo);
    }

    public function create(): void
    {
        $data = json_decode(file_get_contents('php://input'), true) ?? [];
        $content = trim((string)($data['content'] ?? ''));
        // $userId  = (int)($data['user_id'] ?? 0);
        $userId = $_SERVER['auth_user_id'];

        if ($content === '') {
            $this->json(['error' => 'Content is required'], 400);
            return;
        }

        $this->json($this->service->create($userId, $content), 201);
    }

    public function like($idOrParams): void
    {
        // 兼容 Router 可能传入的 ['id' => '1'] 或直接 '1'
        if (is_array($idOrParams)) {
            $id = (int)($idOrParams['id'] ?? 0);
        } else {
            $id = (int)$idOrParams;
        }

        if ($id <= 0) {
            $this->json(['error' => 'Invalid post id'], 400);
            return;
        }

        $this->json($this->service->like($id));
    }

    private function json(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
    }

    public function index(): void
    {
            // 1) 读取 page & perPage（默认 10）
        $page    = max(1, (int)($_GET['page'] ?? 1));
        $perPage = max(1, min(100, (int)($_GET['limit'] ?? 10))); // 默认 10，可选 limit 覆盖

        $offset = ($page - 1) * $perPage;

        // 2) 多取一条，用来判断是否还有下一页
        $rows = $this->service->getAll($perPage + 1, $offset);

        // 3) 判断是否有下一页
        $hasMore = count($rows) > $perPage;
        if ($hasMore) {
            $items = array_slice($rows, 0, $perPage);
            $nextPage = $page + 1;
        } else {
            $items = $rows;
            $nextPage = null;
        }

        // 这里不再需要再按 status 过滤，因为 SQL 里已经 WHERE p.status = 1 了
        $this->json([
            'items'     => $items,
            'next_page' => $nextPage,
        ]);
    }

    // 允许多种签名：post(array $params) / post(int $id) / post()
    public function post($arg = null): void
    {
        // 1) 先从数组参数取（FastRoute 常见）
        $postId = 0;
        if (is_array($arg) && isset($arg['id'])) {
            $postId = (int)$arg['id'];
        }
        // 2) 直接注入的数字参数（某些路由器）
        elseif (is_numeric($arg)) {
            $postId = (int)$arg;
        }
        // 3) 兜底：query ?id=123
        elseif (isset($_GET['id'])) {
            $postId = (int)$_GET['id'];
        }

        if ($postId <= 0) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Bad request: missing id']);
            return;
        }

        $limit  = isset($_GET['limit']) ? max(1, min(100, (int)$_GET['limit'])) : 20;
        $cursor = $_GET['cursor'] ?? null;

        $data = $this->service->post($postId, $limit, $cursor);

        if (!$data) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'error' => 'Post not found']);
            return;
        }

        echo json_encode(['ok' => true, 'data' => $data]);
    }
}
