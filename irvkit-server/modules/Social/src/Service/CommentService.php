<?php
declare(strict_types=1);

namespace Modules\Social\src\Service;

use Modules\Social\src\Domain\Repository\CommentRepository;
use Modules\Social\src\Domain\Repository\PostRepository;
use PDO;

final class CommentService
{
    public function __construct(
        private PDO $pdo,                        // 仅用于事务控制
        private CommentRepository $comments,     // 评论仓储
        private PostRepository $posts            // 帖子仓储（用于 exists / incReplies）
    ) {}

    /** Get the total number of posts */
    public function listByPost(int $postId, int $limit = 20, int $offset = 0): array
    {
        $items = $this->comments->listByPost($postId, $limit, $offset);
        $count = $this->comments->countByPost($postId);
        return ['items' => $items, 'count' => $count];
    }

    /** Create comments */
    public function create(int $userId, int $postId, string $content): array
    {
        $content = trim($content);
        if ($userId <= 0)               throw new \InvalidArgumentException('bad user');
        if ($postId <= 0)               throw new \InvalidArgumentException('bad post');
        if ($content === '')            throw new \InvalidArgumentException('content empty');
        if (mb_strlen($content) > 2000) throw new \InvalidArgumentException('content too long');

        
        if (!$this->posts->exists($postId)) {
            throw new \RuntimeException('post not found');
        }

        // New comments and count + 1
        $this->pdo->beginTransaction();
        try {
            $created = $this->comments->create($userId, $postId, $content);
            $this->posts->incReplies($postId, +1);
            $this->pdo->commit();
            return $created;
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /** Delete comment and comment number - 1 */
    public function delete(int $commentId): bool
    {
        if ($commentId <= 0) return false;

        $c = $this->comments->find($commentId);
        if (!$c) return false;

        $this->pdo->beginTransaction();
        try {
            $ok = $this->comments->delete($commentId); // 或 updateStatus(...)
            if ($ok) {
                $this->posts->incReplies((int)$c['post_id'], -1);
            }
            $this->pdo->commit();
            return $ok;
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /** Hide comment */
    public function hide(int $commentId): bool
    {
        return $this->comments->updateStatus($commentId, 0);
    }

    /** Get the comment number of a post */
    public function countByPost(int $postId): int
    {
        return $this->comments->countByPost($postId);
    }
}