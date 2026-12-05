#!/usr/bin/env bash
# =========================================================
# create_module.sh
# Usage: ./e2e/scripts/create_module.sh Social [--force]
# Description: Create a runnable module skeleton (macOS bash 3.2 compatible)
# =========================================================

set -e

MODULE_NAME="$1"
FORCE="$2"

if [ -z "$MODULE_NAME" ]; then
  echo "Usage: ./e2e/scripts/create_module.sh <ModuleName> [--force]"
  exit 1
fi

# Lowercase slug for URLs and filenames
MODULE_SLUG="$(echo "$MODULE_NAME" | tr '[:upper:]' '[:lower:]')"

ROOT_DIR="$(cd "$(dirname "$0")/../.." && pwd)"
MODULE_DIR="$ROOT_DIR/modules/$MODULE_NAME"

# Helpers
write_file () {
  local path="$1"
  local content="$2"
  local dir
  dir="$(dirname "$path")"
  mkdir -p "$dir"
  if [ -f "$path" ] && [ "$FORCE" != "--force" ]; then
    echo "Skip existing: ${path#"$ROOT_DIR/"}"
    return 0
  fi
  printf "%s" "$content" > "$path"
  echo "Created: ${path#"$ROOT_DIR/"}"
}

# 1) Directory structure
mkdir -p "$MODULE_DIR"/src/Http/Controllers
mkdir -p "$MODULE_DIR"/src/Service
mkdir -p "$MODULE_DIR"/src/Domain/Repository
mkdir -p "$MODULE_DIR"/src/Infra/Repository
mkdir -p "$MODULE_DIR"/Migrations
mkdir -p "$MODULE_DIR"/e2e

echo "Created directory structure: $MODULE_DIR"

# 2) Module.php (alias interface; no Container)
write_file "$MODULE_DIR/Module.php" "$(cat <<PHP
<?php
declare(strict_types=1);

namespace Modules\\$MODULE_NAME;

use Nova\\Kernel\\Module as ModuleContract;

final class Module implements ModuleContract
{
    public function name(): string { return '$MODULE_SLUG'; }

    public function register(): void {}

    public function routeFiles(): array    { return [__DIR__ . '/routes.php']; }
    public function migrationDirs(): array { return [__DIR__ . '/Migrations']; }
    public function e2eDirs(): array       { return [__DIR__ . '/e2e']; }
}
PHP
)"

# 3) Controllers (explicit JSON output)
write_file "$MODULE_DIR/src/Http/Controllers/HealthController.php" "$(cat <<PHP
<?php
declare(strict_types=1);

namespace Modules\\$MODULE_NAME\\src\\Http\\Controllers;

final class HealthController
{
    public function ping(): void
    {
        \$this->json(['ok' => true, 'message' => '$MODULE_NAME module is active']);
    }

    private function json(array \$data, int \$status = 200): void
    {
        http_response_code(\$status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(\$data, JSON_UNESCAPED_UNICODE);
    }
}
PHP
)"

write_file "$MODULE_DIR/src/Http/Controllers/HelloController.php" "$(cat <<PHP
<?php
declare(strict_types=1);

namespace Modules\\$MODULE_NAME\\src\\Http\\Controllers;

final class HelloController
{
    public function index(): void
    {
        \$this->json([
            'message'   => 'Hello from $MODULE_NAME module',
            'module'    => '$MODULE_SLUG',
            'timestamp' => date('Y-m-d H:i:s'),
        ]);
    }

    private function json(array \$data, int \$status = 200): void
    {
        http_response_code(\$status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(\$data, JSON_UNESCAPED_UNICODE);
    }
}
PHP
)"

# 4) routes.php (controller array handlers, no closures)
write_file "$MODULE_DIR/routes.php" "$(cat <<PHP
<?php
declare(strict_types=1);

/** @var Nova\\Http\\Router \$router */

use Modules\\$MODULE_NAME\\src\\Http\\Controllers\\HealthController;
use Modules\\$MODULE_NAME\\src\\Http\\Controllers\\HelloController;

\$router->get('/api/v1/$MODULE_SLUG/ping',  [HealthController::class, 'ping']);
\$router->get('/api/v1/$MODULE_SLUG/hello', [HelloController::class, 'index']);
PHP
)"

# 5) Example migration
write_file "$MODULE_DIR/Migrations/0001_init.sql" "$(cat <<SQL
-- $MODULE_NAME module initial migration
CREATE TABLE IF NOT EXISTS ${MODULE_SLUG}_example (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
SQL
)"

# 6) e2e smoke test
write_file "$MODULE_DIR/e2e/${MODULE_SLUG}_smoke.yaml" "$(cat <<YAML
# $MODULE_NAME module basic test
config:
  base_url: "http://localhost:8080"
steps:
  - name: ping
    GET: "/api/v1/$MODULE_SLUG/ping"
    expect:
      status: 200
  - name: hello
    GET: "/api/v1/$MODULE_SLUG/hello"
    expect:
      status: 200
YAML
)"

echo
echo "Module '$MODULE_NAME' is ready."
echo "Run 'composer dump-autoload' if this is a new module, then restart your PHP server."