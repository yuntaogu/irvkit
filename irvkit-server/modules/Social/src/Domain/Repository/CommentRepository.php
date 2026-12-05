<?php
declare(strict_types=1);

namespace Modules\Social\src\Domain\Repository;

interface CommentRepository
{
    /** @return array<int, array<string, mixed>> */
    public function listByPost(int $postId, int $limit = 20, int $offset = 0): array;

    /** @return array<string, mixed>  */
    public function create(int $userId, int $postId, string $content): array;

    public function countByPost(int $postId): int;

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array;

    /** Soft deletion: status=2 */
    public function delete(int $id): bool;

    /** Update status: 0=hidden,1=visible,2=deleted */
    public function updateStatus(int $id, int $status): bool;
}