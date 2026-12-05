<?php

declare(strict_types=1);

namespace Nova\Service;

final class PostService
{
    public function __construct(private $posts, private $likes, private $comments) {}
    public function create(int $userId, string $body, string $visibility = 'public', ?int $replyTo = null): int
    {
        $body = trim($body);
        if ($body === '' || mb_strlen($body) > 5000) throw new \InvalidArgumentException('Invalid body');
        if (!in_array($visibility, ['public', 'followers', 'private'], true)) $visibility = 'public';
        return $this->posts->create($userId, $body, $visibility, $replyTo);
    }
    public function get(int $id): ?array
    {
        return $this->posts->get($id);
    }
    public function delete(int $id, int $ownerId): bool
    {
        return $this->posts->delete($id, $ownerId);
    }
    public function userFeed(int $uid, int $limit = 20, int $cursor = 0): array
    {
        return $this->posts->listByUser($uid, $limit, $cursor);
    }
    public function home(array $followed, int $limit = 20, int $cursor = 0): array
    {
        return $this->posts->listHome($followed, $limit, $cursor);
    }
    public function thread(int $postId): array
    {
        return $this->posts->thread($postId);
    }
}
