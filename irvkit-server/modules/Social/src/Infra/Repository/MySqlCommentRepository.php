<?php

declare(strict_types=1);

namespace Modules\Social\src\Infra\Repository;

use Modules\Social\src\Domain\Repository\CommentRepository;
use PDO;
use PDOException;

final class MySqlCommentRepository implements CommentRepository
{
    private PDO $pdo;
    private string $table;

    public function __construct(PDO $pdo, string $table = 'social_comments')
    {
        $this->pdo   = $pdo;
        $this->table = $table;
    }

    public function listByPost(int $postId, int $limit = 20, int $offset = 0): array
    {
        $limit  = max(1, min(100, (int)$limit));
        $offset = max(0, (int)$offset);

        $sql = "SELECT c.id,
               c.post_id,
               c.user_id,
               c.content,
               c.created_at,
               c.status,

               -- 用户字段
               u.handle        AS user_handle,
               u.display_name  AS display_name 

            FROM {$this->table} c
            LEFT JOIN users u ON c.user_id = u.id

            WHERE c.post_id = :pid AND c.status = 1
            ORDER BY c.id DESC
            LIMIT {$limit} OFFSET {$offset}";


        $st  = $this->pdo->prepare($sql);
        $st->bindValue(':pid', $postId, PDO::PARAM_INT);
        $st->execute();
        $items = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

        // 评论总数
        $total = $this->countByPost($postId);

        return [
            'post_id' => $postId,
            'total'   => $total,   // ← 更直观的名字，表示“这个帖子的总评论数”
            'limit'   => $limit,
            'offset'  => $offset,
            'items'   => $items,
        ];
    }

    public function create(int $userId, int $postId, string $content): array
    {
        try {
            $sql = "INSERT INTO {$this->table} (post_id, user_id, content, created_at, status)
                    VALUES (:post_id, :user_id, :content, NOW(), 1)";
            $st  = $this->pdo->prepare($sql);
            $st->execute([
                ':post_id' => $postId,
                ':user_id' => $userId,
                ':content' => $content,
            ]);
        } catch (PDOException $e) {
            $info = $e->errorInfo ?? [];
            $msg  = $e->getMessage() . (!empty($info[2]) ? (" | " . $info[2]) : "");
            throw new PDOException($msg, (int)$e->getCode(), $e);
        }

        $id  = (int)$this->pdo->lastInsertId();
        return [
            'id'         => $id,
            'post_id'    => $postId,
            'user_id'    => $userId,
            'content'    => $content,
            'created_at' => date('Y-m-d H:i:s'),
            'status'     => 1,
        ];
    }

    public function countByPost(int $postId): int
    {
        $st = $this->pdo->prepare("SELECT COUNT(1) FROM {$this->table} WHERE post_id = :pid AND status = 1");
        $st->execute([':pid' => $postId]);
        return (int)$st->fetchColumn();
    }

    public function find(int $id): ?array
    {
        $st = $this->pdo->prepare("SELECT id, post_id, user_id, content, created_at, status FROM {$this->table} WHERE id = :id LIMIT 1");
        $st->execute([':id' => $id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function delete(int $id): bool
    {
        // 软删除：置 status=2
        $st = $this->pdo->prepare("UPDATE {$this->table} SET status = 2 WHERE id = :id");
        return $st->execute([':id' => $id]);
    }

    public function updateStatus(int $id, int $status): bool
    {
        $st = $this->pdo->prepare("UPDATE {$this->table} SET status = :s WHERE id = :id");
        return $st->execute([':s' => $status, ':id' => $id]);
    }
}
