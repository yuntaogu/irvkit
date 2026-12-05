<?php

declare(strict_types=1);

namespace Nova\Infra\Repository;

use PDO;

final class MySqlPostRepository
{
    public function __construct(private PDO $pdo) {}

    public function create(int $userId, string $body, string $visibility, ?int $replyTo): int
    {
        $st = $this->pdo->prepare('INSERT INTO posts(user_id,body,visibility,reply_to_post_id) VALUES(?,?,?,?)');
        $st->execute([$userId, $body, $visibility, $replyTo]);
        return (int)$this->pdo->lastInsertId();
    }

    public function get(int $id): ?array
    {
        $st = $this->pdo->prepare('SELECT * FROM posts WHERE id=?');
        $st->execute([$id]);
        return $st->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function delete(int $id, int $ownerId): bool
    {
        $st = $this->pdo->prepare('DELETE FROM posts WHERE id=? AND user_id=?');
        $st->execute([$id, $ownerId]);
        return $st->rowCount() > 0;
    }

    public function incLike(int $postId, int $delta): void
    {
        $this->pdo->prepare('UPDATE posts SET like_count=GREATEST(0, like_count+?) WHERE id=?')->execute([$delta, $postId]);
    }
    public function incComment(int $postId, int $delta): void
    {
        $this->pdo->prepare('UPDATE posts SET comment_count=GREATEST(0, comment_count+?) WHERE id=?')->execute([$delta, $postId]);
    }
    public function incShare(int $postId, int $delta): void
    {
        $this->pdo->prepare('UPDATE posts SET share_count=GREATEST(0, share_count+?) WHERE id=?')->execute([$delta, $postId]);
    }

    public function listByUser(int $userId, int $limit, int $cursorId = 0): array
    {
        if ($cursorId > 0) {
            $st = $this->pdo->prepare('SELECT * FROM posts WHERE user_id=? AND id<? ORDER BY id DESC LIMIT ?');
            $st->execute([$userId, $cursorId, $limit]);
        } else {
            $st = $this->pdo->prepare('SELECT * FROM posts WHERE user_id=? ORDER BY id DESC LIMIT ?');
            $st->execute([$userId, $limit]);
        }
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    public function listHome(array $followedIds, int $limit, int $cursorId = 0): array
    {
        if (empty($followedIds)) return [];
        $ph = implode(',', array_fill(0, count($followedIds), '?'));
        if ($cursorId > 0) {
            $sql = "SELECT * FROM posts WHERE user_id IN ($ph) AND id<? ORDER BY id DESC LIMIT ?";
            $params = array_merge($followedIds, [$cursorId, $limit]);
        } else {
            $sql = "SELECT * FROM posts WHERE user_id IN ($ph) ORDER BY id DESC LIMIT ?";
            $params = array_merge($followedIds, [$limit]);
        }
        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    public function thread(int $postId): array
    {
        $post = $this->get($postId);
        if (!$post) return [];
        $st = $this->pdo->prepare('SELECT * FROM comments WHERE post_id=? ORDER BY id ASC');
        $st->execute([$postId]);
        return ['post' => $post, 'comments' => $st->fetchAll(PDO::FETCH_ASSOC)];
    }
}
