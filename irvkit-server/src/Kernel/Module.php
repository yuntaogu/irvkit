<?php

declare(strict_types=1);

namespace Nova\Kernel;

interface Module
{
    public function name(): string;

    /** 当前项目暂未使用 DI 容器，注册方法先留空签名，后续接入容器再扩展 */
    public function register(): void;

    /** 返回模块内路由文件绝对路径数组 */
    public function routeFiles(): array;

    /** 返回模块迁移目录绝对路径数组 */
    public function migrationDirs(): array;

    /** 返回模块 e2e 目录绝对路径数组 */
    public function e2eDirs(): array;
}
