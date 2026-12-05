<?php
declare(strict_types=1);

namespace Nova\Http;

use Nova\Http\Middleware\{CorsMiddleware, AuthMiddleware};
use Nova\Util\HttpJson;

final class Router
{
    private array $routes = [];
    private array $groupStack = []; // prefix/auth/middleware 继承栈
    private $config;
    private $services;
    private CorsMiddleware $cors;

    public static function fromConfig($config, $services): self
    {
        $r = new self($config, $services);
        // 路由不再硬编码在这里，由入口 import 进来
        return $r;
    }

    public function __construct($config, $services)
    {
        $this->config   = $config;
        $this->services = $services;
        $this->cors     = new CorsMiddleware($config);
    }

    /** 导入单个路由文件（文件需 return fn(Router $r){...}） */
    public function import(string $file): void
    {
        $callable = require $file;
        if (is_callable($callable)) {
            $callable($this);
        }
    }

    /** 导入目录下所有 *.php 路由文件 */
    public function importDir(string $dir): void
    {
        foreach (glob(rtrim($dir, '/').'/*.php') as $file) {
            $this->import($file);
        }
    }

    /** 分组：支持前缀/鉴权/中间件继承 */
    public function group(string $prefix, callable $cb, array $opts = []): void
    {
        $parent = end($this->groupStack) ?: ['prefix'=>'', 'auth'=>false, 'mw'=>[]];
        $current = [
            'prefix' => rtrim(($parent['prefix'] ?? '').$prefix, '/'),
            'auth'   => ($parent['auth'] ?? false) || ($opts['auth'] ?? false),
            'mw'     => array_merge($parent['mw'] ?? [], $opts['middleware'] ?? []),
        ];
        $this->groupStack[] = $current;
        try { $cb($this); } finally { array_pop($this->groupStack); }
    }

    // HTTP 助手
    public function get(string $path, $handler, array $opts = [])    { $this->map('GET',    $path, $handler, $opts); }
    public function head(string $path, $handler, array $opts = [])   { $this->map('HEAD',   $path, $handler, $opts); }
    public function post(string $path, $handler, array $opts = [])   { $this->map('POST',   $path, $handler, $opts); }
    public function put(string $path, $handler, array $opts = [])    { $this->map('PUT',    $path, $handler, $opts); }
    public function delete(string $path, $handler, array $opts = []) { $this->map('DELETE', $path, $handler, $opts); }

    private function map(string $m, string $path, $h, array $opts = []): void
    {
        $grp = end($this->groupStack) ?: ['prefix'=>'', 'auth'=>false, 'mw'=>[]];

        $path = '/'.ltrim($path, '/');
        $full = ($grp['prefix'] ?: '').$path;
        if ($full === '') $full = '/';

        $this->routes[] = [
            'm'    => $m,
            'path' => $full,
            'h'    => $h,
            'auth' => ($opts['auth'] ?? false) || ($grp['auth'] ?? false),
            'mw'   => array_merge($grp['mw'] ?? [], $opts['middleware'] ?? []),
        ];
    }

    public function dispatch($method, $uri)
    {
        $this->cors->apply();
        $path = parse_url($uri, PHP_URL_PATH);

        foreach ($this->routes as $r) {
            if ($method !== $r['m']) continue;

            // 支持 {id:\d+} / {slug} / @{handle}
            $regex = '#^' . preg_replace(
                '#\{([a-zA-Z_@]+)(?::([^}]+))?\}#',
                '(?P<\1>\2)',
                $r['path']
            ) . '$#';
            $regex = str_replace('@{handle}', '@(?P<handle>[A-Za-z0-9_\.]+)', $regex);
            // 未写正则时默认 [^/]+
            $regex = preg_replace('#\(\?P<([^)]+)>\)#', '(?P<$1>[^/]+)', $regex);

            if (preg_match($regex, $path, $m)) {
                [$class, $func] = $r['h'];
                $ctrl = new $class($this->services);

                if ($r['auth']) {
                    (new AuthMiddleware())->requireBearer();
                }
                // 如需串行执行自定义中间件：遍历 $r['mw'] 在此处理

                return $ctrl->$func($m);
            }
        }
        HttpJson::error(404, 'NOT_FOUND', 'Route not found');
    }
}