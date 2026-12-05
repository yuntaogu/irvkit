<?php
declare(strict_types=1);

namespace Modules\Social\src\Domain\Repository;

interface RepostRepository
{
    public function create(int $userId, int $postId, ?string $comment): array;
    public function listByPost(int $postId): array;
    public function postExists(int $postId): bool;
}