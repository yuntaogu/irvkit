<?php
declare(strict_types=1);

function render_header(string $title = 'Admin'): void {
  // 当前页面（用于导航高亮）
  $cur = strtolower(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/');

  // 小工具：输出一个带高亮的导航链接
  $nav_link = function (string $href, string $label) use ($cur): string {
    $isActive = rtrim(strtolower($href), '/') === rtrim($cur, '/');
    $cls = $isActive ? ' class="active"' : '';
    $aria = $isActive ? ' aria-current="page"' : '';
    return "<a href=\"{$href}\"{$cls}{$aria}>".htmlspecialchars($label)."</a>";
  };
  ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title><?= htmlspecialchars($title) ?> · Irvkit Admin</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="/assets/admin.css?v=ik-1">
  <link rel="icon" href="/assets/favicon.svg?v=ik-1" type="image/svg+xml">
  <link rel="alternate icon" href="/assets/favicon.ico?v=ik-1" type="image/x-icon">
</head>
<body>
<header class="topbar">
  <div class="brand"><img class="ir-admin-logo" src="/assets/irvkit-logo.svg?v=ik-1" width="143" height="36" alt="Irvkit"><small>ADMIN</small></div>
  <nav class="nav">
    <?= $nav_link('/index.php', 'Dashboard') ?>
    <?= $nav_link('/users.php', 'Users') ?>
    <!-- 新增的社交后台入口 -->
    <span class="ir-unavailable ir-admin-unavailable" role="link" aria-disabled="true" title="Coming soon">Feeds <small class="ir-unavailable-badge">Coming soon</small></span>

    <form method="post" action="/login.php" class="logout" onsubmit="return confirm('Sign out?');">
      <input type="hidden" name="_csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
      <input type="hidden" name="action" value="logout">
      <button type="submit" title="Sign out">Sign out</button>
    </form>
  </nav>
</header>
<main class="container">
<?php }

function render_footer(): void { ?>
</main>
<footer class="footer">
  <small>&copy; <?= date('Y') ?> · Irvkit Admin Console</small>
</footer>
</body>
</html>
<?php }

function flash_ok(?string $msg): void { if ($msg) echo '<div class="alert ok">'.htmlspecialchars($msg).'</div>'; }
function flash_err(?string $msg): void { if ($msg) echo '<div class="alert err">'.htmlspecialchars($msg).'</div>'; }