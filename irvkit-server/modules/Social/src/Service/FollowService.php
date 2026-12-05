<?php

declare(strict_types=1);

namespace Nova\Service;

final class FollowService
{
    public function __construct(private $repo) {}

    public function follow(int $follower, int $followed): void
    {
        $this->repo->add($follower, $followed);
    }

    public function unfollow(int $follower, int $followed): void
    {
        $this->repo->remove($follower, $followed);
    }

    public function followers(int $uid): array
    {
        return $this->repo->followers($uid);
    }

    public function following(int $uid): array
    {
        return $this->repo->following($uid);
    }

    public function followedIds(int $uid): array
    {
        return $this->repo->followedIds($uid);
    }
}
