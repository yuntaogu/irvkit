<?php

declare(strict_types=1);

namespace Nova\Http\Controllers;

use Nova\Util\HttpJson;

final class CommentController
{
    public function __construct(private array $svc) {}
    public function create($m)
    {
        $uid = (int)($_SERVER['auth_user_id'] ?? 0);
        $in = json_decode(file_get_contents('php://input'), true) ?? [];
        try {
            $id = $this->svc['comments']->create((int)$m['id'], $uid, $in['body'] ?? '', $in['parent_comment_id'] ?? null);
            HttpJson::ok(['post_id' => (int)$m['id'], 'comment_id' => $id]);
        } catch (\Throwable $e) {
            HttpJson::error(400, 'VALIDATION_ERROR', $e->getMessage());
        }
    }
    public function list($m)
    {
        $limit = (int)($_GET['limit'] ?? 20);
        $cursor = (int)($_GET['cursor'] ?? 0);
        HttpJson::ok(['post_id' => (int)$m['id'], 'items' => $this->svc['comments']->list((int)$m['id'], $limit, $cursor)]);
    }
    public function delete($m)
    {
        $uid = (int)($_SERVER['auth_user_id'] ?? 0);
        $postId = (int)($_GET['post_id'] ?? 0);
        $ok = $this->svc['comments']->delete((int)$m['id'], $uid, $postId);
        if (!$ok) HttpJson::error(403, 'FORBIDDEN', 'not owner');
        HttpJson::ok();
    }
}
