<?php

declare(strict_types=1);

namespace Nova\Http\Controllers;

use Nova\Util\HttpJson;

final class FollowController
{
    public function __construct(private array $svc) {}
    public function follow($m)
    {
        HttpJson::ok(['followed' => (int)$m['uid']]);
    }
    public function unfollow($m)
    {
        HttpJson::ok();
    }
    public function followers($m)
    {
        HttpJson::ok(['user' => (int)$m['id'], 'items' => []]);
    }
    public function following($m)
    {
        HttpJson::ok(['user' => (int)$m['id'], 'items' => []]);
    }
}
