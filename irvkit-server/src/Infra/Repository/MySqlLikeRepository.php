<?php

declare(strict_types=1);

namespace Nova\Infra\Repository;

final class MySqlLikeRepository
{
    public function __construct(private \PDO $pdo) {}
}
