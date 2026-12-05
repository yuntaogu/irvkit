<?php
declare(strict_types=1);

namespace Nova\Kernel;

final class ModuleRegistry
{
    /** @var Module[] */
    private array $modules = [];

    public function __construct(string $modulesRoot)
    {
        if (!is_dir($modulesRoot)) {
            return;
        }

        // 可选：支持服务器侧模块开关（modules.php）
        $enabled = $this->loadEnabledMap($modulesRoot);

        // 用 glob 找到所有 Module.php
        $files = glob(rtrim($modulesRoot, DIRECTORY_SEPARATOR) . '/*/Module.php') ?: [];
        natsort($files); // 稳定加载顺序

        foreach ($files as $file) {
            $class = $this->guessClassFromFile($file); // \Modules\<Name>\Module

            // 未启用则跳过
            $slug = $this->basename2slug($file); // Social -> social
            if ($enabled !== null && isset($enabled[$slug]) && $enabled[$slug] === false) {
                continue;
            }

            // 触发PSR-4自动加载
            if (!class_exists($class, true)) {
                // 可选调试日志：error_log("Module class not found: {$class}");
                continue;
            }

            $obj = new $class();
            if ($obj instanceof Module) {
                $this->modules[] = $obj;
            }
        }
    }

    /** @return Module[] */
    public function all(): array
    {
        return $this->modules;
    }

    private function guessClassFromFile(string $file): string
    {
        // modules/Social/Module.php -> \Modules\Social\Module
        $dir   = dirname($file);
        $name  = basename($dir);
        return "\\Modules\\{$name}\\Module";
    }

    /** 将目录名转 slug（Social -> social），用来比对开关表 */
    private function basename2slug(string $file): string
    {
        return strtolower(basename(dirname($file)));
    }

    /**
     * 从 modulesRoot 同级的 config/modules.php 读取开关（可选）
     * 返回 null 表示没有开关文件；否则返回 ['social'=>true, 'xxx'=>false, ...]
     */
    private function loadEnabledMap(string $modulesRoot): ?array
    {
        $configFile = dirname($modulesRoot) . '/config/modules.php';
        if (is_file($configFile)) {
            $map = require $configFile;
            if (is_array($map)) {
                return $map;
            }
        }
        return null;
    }
}