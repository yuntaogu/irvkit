<?php

declare(strict_types=1);

namespace Nova\Http\Controllers;

use Nova\Util\HttpJson;

final class SearchController
{
    public function __construct(private array $svc) {}
    public function search()
    {
        HttpJson::ok(['items' => []]);
    }
}
