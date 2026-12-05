<?php

declare(strict_types=1);

namespace Nova\Config;

final class Config
{
    public function __construct(private array $app) {}
    public function env(string $key, $default = null)
    {
        return $_ENV[$key] ?? $default;
    }
    public function app(string $key, $default = null)
    {
        return $this->app[$key] ?? $default;
    }
}
