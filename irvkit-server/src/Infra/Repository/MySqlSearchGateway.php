<?php

declare(strict_types=1);

namespace Nova\Infra\Repository;

final class MySqlSearchGateway
{
    public function __construct(private \PDO $pdo) {}
}
