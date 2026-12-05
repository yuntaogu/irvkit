<?php

declare(strict_types=1);

namespace Nova\Infra\Repository;

use PDO;

final class MySqlCommentRepository
{
    public function __construct(private PDO $pdo) {}

    public function create(int $postId, int $userId, string $body, ?int $parentId): int
    {
        $st = $this->pdo->prepare('INSERT INTO comments(post_id,user_id,body,parent_comment_id) VALUES(?,?,?,?)');
        $st->execute([$postId, $userId, $body, $parentId]);
        return (int)$this->pdo->lastInsertId();
    }

    public function delete(int $id, int $ownerId): bool
    {
        $st = $this->pdo->prepare('DELETE FROM comments WHERE id=? AND user_id=?');
        $st->execute([$id, $ownerId]);
        return $st->rowCount() > 0;
    }

    public function listByPost(int $postId, int $limit, int $cursorId = 0): array
    {
        if ($cursorId > 0) {
            $st = $this->pdo->prepare('SELECT * FROM comments WHERE post_id=? AND id<? ORDER BY id DESC LIMIT ?');
            $st->execute([$postId, $cursorId, $limit]);
        } else {
            $st = $this->pdo->prepare('SELECT * FROM comments WHERE post_id=? ORDER BY id DESC LIMIT ?');
            $st->execute([$postId, $limit]);
        }
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }
}
