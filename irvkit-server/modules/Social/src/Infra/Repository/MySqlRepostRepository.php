<?php
declare(strict_types=1);

namespace Modules\Social\src\Infra\Repository;

use PDO;
use Modules\Social\src\Domain\Repository\RepostRepository;

final class MySqlRepostRepository implements RepostRepository
{
    public function __construct(private PDO $pdo) {}

    public function postExists(int $postId): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM social_posts WHERE id = ?');
        $stmt->execute([$postId]);
        return (bool)$stmt->fetchColumn();
    }

    public function create(int $userId, int $postId, ?string $comment): array
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO social_reposts (user_id, post_id, comment) VALUES (?,?,?)'
            );
            $stmt->execute([$userId, $postId, $comment]);

            $this->pdo->prepare('UPDATE social_posts SET reposts = reposts + 1 WHERE id = ?')
                      ->execute([$postId]);

            $id = (int)$this->pdo->lastInsertId();
            $this->pdo->commit();

            return [
                'id'       => $id,
                'post_id'  => $postId,
                'user_id'  => $userId,
                'comment'  => $comment,
            ];
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            return ['error' => 'DB error: '.$e->getMessage()];
        }
    }

    public function listByPost(int $postId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, user_id, post_id, comment, created_at
               FROM social_reposts
              WHERE post_id = ?
              ORDER BY id DESC'
        );
        $stmt->execute([$postId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}