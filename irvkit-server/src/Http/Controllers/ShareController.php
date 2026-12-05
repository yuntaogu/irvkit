<?php

declare(strict_types=1);

namespace Nova\Http\Controllers;

use Nova\Util\HttpJson;

final class ShareController
{
    public function __construct(private array $svc) {}
    public function share()
    {
        HttpJson::ok();
    }
}
