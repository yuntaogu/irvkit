<?php

declare(strict_types=1);

namespace Nova\Http\Controllers;

use Nova\Util\HttpJson;

final class PostController
{
    public function __construct(private array $svc) {}
    public function create()
    {
        $uid = (int)($_SERVER['auth_user_id'] ?? 0);
        $in = json_decode(file_get_contents('php://input'), true) ?? [];
        try {
            $id = $this->svc['posts']->create($uid, $in['body'] ?? '', $in['visibility'] ?? 'public', $in['reply_to_post_id'] ?? null);
            HttpJson::ok(['id' => $id]);
        } catch (\Throwable $e) {
            HttpJson::error(400, 'VALIDATION_ERROR', $e->getMessage());
        }
    }
    public function get($m)
    {
        $p = $this->svc['posts']->get((int)$m['id']);
        if (!$p) HttpJson::error(404, 'NOT_FOUND', 'post');
        HttpJson::ok($p);
    }
    public function delete($m)
    {
        $uid = (int)($_SERVER['auth_user_id'] ?? 0);
        $ok = $this->svc['posts']->delete((int)$m['id'], $uid);
        if (!$ok) HttpJson::error(403, 'FORBIDDEN', 'not owner');
        HttpJson::ok();
    }
    public function home()
    {
        $uid = (int)($_SERVER['auth_user_id'] ?? 0);
        $followed = $this->svc['follows']->followedIds($uid);
        $limit = (int)($_GET['limit'] ?? 20);
        $cursor = (int)($_GET['cursor'] ?? 0);
        HttpJson::ok(['items' => $this->svc['posts']->home($followed, $limit, $cursor)]);
    }
    public function userFeed($m)
    {
        $limit = (int)($_GET['limit'] ?? 20);
        $cursor = (int)($_GET['cursor'] ?? 0);
        HttpJson::ok(['items' => $this->svc['posts']->userFeed((int)$m['id'], $limit, $cursor)]);
    }
    public function thread($m)
    {
        HttpJson::ok($this->svc['posts']->thread((int)$m['id']));
    }
}
