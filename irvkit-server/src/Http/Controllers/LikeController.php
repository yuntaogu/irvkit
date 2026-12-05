<?php

declare(strict_types=1);

namespace Nova\Http\Controllers;

use Nova\Util\HttpJson;

final class LikeController
{
    public function __construct(private array $svc) {}
    public function like()
    {
        HttpJson::ok();
    }
    public function unlike()
    {
        HttpJson::ok();
    }
}
