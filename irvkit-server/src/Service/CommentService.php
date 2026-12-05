<?php

declare(strict_types=1);

namespace Nova\Service;

final class CommentService
{
    public function __construct(private $comments, private $posts) {}
    public function create(int $postId, int $userId, string $body, ?int $parentId): int
    {
        $body = trim($body);
        if ($body === '' || mb_strlen($body) > 3000) throw new \InvalidArgumentException('Invalid comment');
        $id = $this->comments->create($postId, $userId, $body, $parentId);
        $this->posts->incComment($postId, +1);
        return $id;
    }
    public function delete(int $commentId, int $ownerId, int $postId): bool
    {
        $ok = $this->comments->delete($commentId, $ownerId);
        if ($ok) $this->posts->incComment($postId, -1);
        return $ok;
    }
    public function list(int $postId, int $limit = 20, int $cursor = 0): array
    {
        return $this->comments->listByPost($postId, $limit, $cursor);
    }
}
