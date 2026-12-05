<?php
declare(strict_types=1);

namespace Modules\Chat;

use Nova\Kernel\Module as ModuleContract;

final class Module implements ModuleContract
{
    public function name(): string { return 'chat'; }

    public function register(): void {}

    public function routeFiles(): array    { return [__DIR__ . '/routes.php']; }
    public function migrationDirs(): array { return [__DIR__ . '/Migrations']; }
    public function e2eDirs(): array       { return [__DIR__ . '/e2e']; }
}