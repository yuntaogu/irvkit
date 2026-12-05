<?php

declare(strict_types=1);

namespace Nova;

use Dotenv\Dotenv;
use Nova\Config\Config;
use Nova\Http\Router;
use Nova\Infra\DB\PdoFactory;
use Nova\Infra\Repository\{
    MySqlUserRepository,
    MySqlNotificationRepository
};
use Nova\Service\{
    AuthService,
    UserService,
    NotificationService
};
use Nova\Kernel\ModuleRegistry;

final class AppKernel
{
    private Config $config;
    /** 供迁移器/测试器读取（可选） */
    private array $moduleMigrationDirs = [];
    private array $moduleE2EDirs = [];

    public function __construct()
    {
        $root = dirname(__DIR__);
        if (file_exists($root . '/.env')) {
            Dotenv::createImmutable($root)->load();
        }
        $this->config = new Config(require $root . '/config/app.php');
    }

    public function config(): Config
    {
        return $this->config;
    }

    public function router(): Router
    {
        $pdo = (new PdoFactory($this->config))->make();

        // 仅保留核心仓储（用户、通用通知等）；业务模块的仓储由各模块在 register()/内部自行管理
        $repos = [
            'users'   => new MySqlUserRepository($pdo),
            'notifs'  => new MySqlNotificationRepository($pdo),
        ];

        // 仅保留核心服务；业务模块的服务不在核心注册
        $services = [
            'pdo'           => $pdo,
            'auth'          => new AuthService($repos['users'], $this->config),
            'users'         => new UserService($repos['users']),
            'notifications' => new NotificationService($repos['notifs']),
        ];

        // 先实例化，再 importDir，再返回
        $router = Router::fromConfig($this->config, $services);

        // 加载核心 routes（顶层 routes 目录）
        $router->importDir(dirname(__DIR__) . '/routes');

        // 自动发现并加载模块（新增/删除模块无需改核心）
        $modulesRoot = dirname(__DIR__) . '/modules';
        if (is_dir($modulesRoot)) {
            $registry = new ModuleRegistry($modulesRoot);

            // 如后续引入容器，可在这里调用 $m->register()
            foreach ($registry->all() as $m) {
                $m->register();
            }

            // 加载模块路由（支持两种写法：直接 require 使用 $router；或 return 一个闭包）
            foreach ($registry->all() as $m) {
                foreach ($m->routeFiles() as $rf) {
                    if (!is_string($rf) || !is_file($rf)) continue;

                    $ret = (static function (Router $router, string $rf) {
                        return require $rf; // 若路由文件返回闭包，这里拿到它
                    })($router, $rf);

                    if (is_callable($ret)) {
                        $ret($router);
                    }
                }
            }

            // 收集迁移与 e2e 目录
            $this->moduleMigrationDirs = [];
            $this->moduleE2EDirs = [];
            foreach ($registry->all() as $m) {
                foreach ($m->migrationDirs() as $dir) {
                    if (is_string($dir) && is_dir($dir)) {
                        $this->moduleMigrationDirs[] = $dir;
                    }
                }
                foreach ($m->e2eDirs() as $dir) {
                    if (is_string($dir) && is_dir($dir)) {
                        $this->moduleE2EDirs[] = $dir;
                    }
                }
            }
        }

        return $router;
    }
}