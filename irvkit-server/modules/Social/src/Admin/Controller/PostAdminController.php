<?php
declare(strict_types=1);

namespace Modules\Social\src\Admin\Controller;

use Modules\Social\src\Service\PostService;

final class PostAdminController
{
    private PostService $service;

    /** Router 会把 $services 数组作为第一个参数传进来 */
    public function __construct(array $services = [])
    {
        $pdo = $services['pdo'] ?? null;

        if (!$pdo instanceof \PDO) {
            // 兜底（极少会走到这里）
            $config = new \Nova\Config\Config(require dirname(__DIR__, 6) . '/config/app.php');
            $pdo    = (new \Nova\Infra\DB\PdoFactory($config))->make();
        }

        $this->service = new PostService($pdo);
    }

    /** 管理端：查看全量帖子（含各状态） */
    public function list(): void
    {
        $this->json($this->service->getAll());
    }

    /** 管理端：详情 */
    public function detail($idOrParams): void
    {
        $id  = is_array($idOrParams) ? (int)($idOrParams['id'] ?? 0) : (int)$idOrParams;
        $all = $this->service->getAll();
        $hit = null;
        foreach ($all as $p) { if ((int)$p['id'] === $id) { $hit = $p; break; } }
        $this->json($hit ?? ['error' => 'not found'], $hit ? 200 : 404);
    }

    /** 管理端：改状态 0=draft,1=published,2=hidden,3=blocked */
    public function updateStatus($idOrParams): void
    {
        $id = is_array($idOrParams) ? (int)($idOrParams['id'] ?? 0) : (int)$idOrParams;
        $in = json_decode(file_get_contents('php://input'), true) ?? [];
        $status = (int)($in['status'] ?? -1);

        if ($id <= 0 || $status < 0 || $status > 3) {
            $this->json(['error' => 'bad request'], 400);
            return;
        }
        $ok = $this->service->updateStatus($id, $status);
        $this->json(['ok' => $ok]);
    }

    /** 管理端：删除 */
    public function delete($idOrParams): void
    {
        $id = is_array($idOrParams) ? (int)($idOrParams['id'] ?? 0) : (int)$idOrParams;
        $this->json(['ok' => $this->service->delete($id)]);
    }

    private function json(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
    }
}