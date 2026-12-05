<?php
require __DIR__.'/_boot.php';
require_admin_login();
require __DIR__.'/_partials.php';

// $r = api_json('GET', '/api/v1/admin/stats');
$r = api_json('GET', API::adminStats());

$body = $r['body'] ?? [];
$ok   = ($body['ok'] ?? false) === true;
$stats = $ok ? ($body['data'] ?? []) : [];

$users = $stats['users'] ?? [];
$db    = $stats['db']    ?? [];
$logs  = $stats['logs']['tail'] ?? [];
$logPath = $stats['logs']['path'] ?? '(unknown)';

function h($v){ return htmlspecialchars((string)$v); }
function statusText(int $s): string {
  return match($s){1=>'Active',0=>'Banned',2=>'Deleted',3=>'Pending',4=>'Suspended',default=>'Unknown'};
}

render_header('Dashboard');
?>
<h1>Dashboard</h1>

<?php if(!$ok): ?>
  <div class="alert err"><?= h($body['error']['message'] ?? 'Failed to load stats.') ?></div>
<?php endif; ?>

<!-- KPI cards -->
<div class="grid cols-2" style="margin-top:12px">
  <div class="card">
    <h2>Users</h2>
    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:12px">
      <div><div class="muted">Total</div><div style="font-size:24px;font-weight:700"><?= (int)($users['total'] ?? 0) ?></div></div>
      <div><div class="muted">Admins</div><div style="font-size:24px;font-weight:700"><?= (int)($users['admins'] ?? 0) ?></div></div>
      <div><div class="muted">Active</div><div style="font-size:24px;font-weight:700"><?= (int)($users['active'] ?? 0) ?></div></div>
      <div><div class="muted">Banned</div><div style="font-size:24px;font-weight:700"><?= (int)($users['banned'] ?? 0) ?></div></div>
      <div><div class="muted">Deleted</div><div style="font-size:24px;font-weight:700"><?= (int)($users['deleted'] ?? 0) ?></div></div>
      <div><div class="muted">Pending</div><div style="font-size:24px;font-weight:700"><?= (int)($users['pending'] ?? 0) ?></div></div>
    </div>
    <div style="margin-top:12px"><a class="btn" href="/users.php">Manage Users</a></div>
  </div>

  <div class="card">
    <h2>Database</h2>
    <div class="muted">Driver</div><div><?= h($db['driver'] ?? 'unknown') ?></div>
    <div class="muted" style="margin-top:6px">Version</div><div><?= h($db['version'] ?? 'n/a') ?></div>
    <div class="muted" style="margin-top:6px">Uptime</div>
    <div><?= isset($db['uptime']) ? (int)$db['uptime'].' s' : 'n/a' ?></div>
    <div class="muted" style="margin-top:6px">Threads</div><div><?= isset($db['threads']) ? (int)$db['threads'] : 'n/a' ?></div>
  </div>
</div>

<!-- Latest users -->
<div class="card">
  <h2>Latest signups</h2>
  <div style="overflow-x:auto">
    <table class="table">
      <thead><tr>
        <th>ID</th><th>Handle</th><th>Email</th><th>Display</th><th>Status</th><th>Admin</th><th>Created</th><th></th>
      </tr></thead>
      <tbody>
        <?php foreach(($users['latest'] ?? []) as $u): ?>
          <tr>
            <td><?= (int)$u['id'] ?></td>
            <td><?= h($u['handle'] ?? '') ?></td>
            <td><?= h($u['email'] ?? '') ?></td>
            <td><?= h($u['display_name'] ?? '') ?></td>
            <td><?= statusText((int)($u['status'] ?? 0)) ?></td>
            <td><?= !empty($u['is_admin']) ? '✅' : '' ?></td>
            <td><?= h(substr($u['created_at'] ?? '',0,19)) ?></td>
            <td><a href="/user_edit.php?id=<?= (int)$u['id'] ?>">Edit</a></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($users['latest'])): ?>
          <tr><td colspan="8" style="text-align:center;color:#888;">No recent users.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php render_footer(); ?>