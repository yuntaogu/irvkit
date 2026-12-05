<?php

declare(strict_types=1);

namespace Nova\Service;

final class LikeService
{
    public function __construct(private $likes, private $posts, private $comments) {}
}
