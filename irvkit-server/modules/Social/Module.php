<?php

declare(strict_types=1);

namespace Modules\Social;

use Nova\Kernel\Module as ModuleContract;

final class Module implements ModuleContract
{
    public function name(): string
    {
        return 'social';
    }

    public function register(): void {}

    public function migrationDirs(): array
    {
        return [__DIR__ . '/Migrations'];
    }
    public function e2eDirs(): array
    {
        return [__DIR__ . '/e2e'];
    }

    public function routeFiles(): array
    {
        return [__DIR__ . '/routes.php', __DIR__ . '/routes_admin.php'];
    }
}
