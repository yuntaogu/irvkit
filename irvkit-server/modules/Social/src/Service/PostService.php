<?php

declare(strict_types=1);

namespace Modules\Social\src\Service;

use PDO;
use Modules\Social\src\Infra\Repository\MySqlPostRepository;

final class PostService
{
    private MySqlPostRepository $repo;

    public function __construct(PDO $pdo)
    {
        $this->repo = new MySqlPostRepository($pdo);
    }

    // public function getAll(): array
    // {
    //     return $this->repo->getFeed();
    // }
    public function getAll(int $limit = 20, int $offset = 0): array
    {
        return $this->repo->getFeed($limit, $offset);
    }

    public function create(int $userId, string $content): array
    {
        return $this->repo->create($userId, $content);
    }

    public function like(int $id): array
    {
        return $this->repo->like($id);
    }

    public function updateStatus(int $id, int $status): bool
    {
        return $this->repo->updateStatus($id, $status);
    }
    
    public function delete(int $id): bool
    {
        return $this->repo->delete($id);
    }

    public function post(int $postId, int $limit = 20, ?string $cursor = null): array 
    {
        return $this->repo->getPostDetail($postId, $limit, $cursor);
    }
}
