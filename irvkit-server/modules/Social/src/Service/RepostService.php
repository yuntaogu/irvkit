<?php
declare(strict_types=1);

namespace Modules\Social\src\Service;

use PDO;
use Modules\Social\src\Infra\Repository\MySqlRepostRepository;

final class RepostService
{
    public function __construct(private PDO $pdo) {}

    public function repost(int $userId, int $postId, ?string $comment): array
    {
        $repo = new MySqlRepostRepository($this->pdo);

        // Check the post is exist or not.
        if (!$repo->postExists($postId)) {
            return ['error' => 'Post not found'];
        }

        // Repost
        return $repo->create($userId, $postId, $comment);
    }

    public function listByPost(int $postId): array
    {
        $repo = new MySqlRepostRepository($this->pdo);
        return $repo->listByPost($postId);
    }
}