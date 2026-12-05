<?php
declare(strict_types=1);

namespace Modules\Social\src\Domain\Repository;

interface PostRepository
{
    public function getFeed(): array;
    public function create(int $userId, string $content): array;
    public function like(int $id): array;

    public function exists(int $postId): bool;
    public function incReplies(int $postId, int $delta): bool; // +1 / -1
    public function find(int $id): ?array;

    public function updateStatus(int $id, int $status): bool;
    public function delete(int $id): bool;
}