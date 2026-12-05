<?php
// Infra/DB/PdoFactory.php

declare(strict_types=1);

namespace Nova\Infra\DB;

use PDO;
use Nova\Config\Config;

final class PdoFactory
{
    public function __construct(private Config $cfg) {}
    public function make(): PDO
    {
        $dsn = $this->cfg->env('DB_DSN');
        $user = $this->cfg->env('DB_USER');
        $pass = $this->cfg->env('DB_PASS');
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $pdo->exec("SET time_zone = '+00:00'");
        return $pdo;
    }
}
