<?php
require __DIR__ . '/_boot.php';
require_admin_login();
require __DIR__ . '/_partials.php';

// ---- query inputs ----
$page  = max(1, (int)($_GET['page'] ?? 1));
$limit = max(1, min(100, (int)($_GET['limit'] ?? 10)));
$qraw  = trim((string)($_GET['q'] ?? ''));
$status = (string)($_GET['status'] ?? ''); // '', active, banned, deleted, pending, suspended
$sort  = (string)($_GET['sort'] ?? 'created_at'); // created_at | id | handle | email
$order = strtolower((string)($_GET['order'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';

// 仅 handle 搜索（以 @ 开头）
$handleOnly = false;
$q = $qraw;
if ($q !== '' && $q[0] === '@') {
    $handleOnly = true;
    $q = substr($q, 1);
}

// ---- call API: 不要手拼 query，传数组让 api_json 自己 encode ----
$params = [
    'page'  => $page,
    'limit' => $limit,
    'sort'  => $sort,
    'order' => $order,
];
if ($q !== '')       $params['q'] = ($handleOnly ? '@' . $q : $q); // 仍把 @ 传回，后端识别
if ($status !== '')  $params['status'] = $status;

// $resp = api_json('GET', '/api/v1/admin/users', $params); // <— 关键改动
$resp = api_json('GET', API::adminUsersIndex(), $params);
$users = $dictLabels = $dictColors = [];
$total = 0;
$errMsg = null;

// 友好解析错误：即便非 JSON 也显示原始文本
if (is_array($resp) && isset($resp['body'])) {
    $body = $resp['body'];
    if (($body['ok'] ?? false) === true) {
        $data = $body['data'] ?? [];
        $users = $data['items'] ?? [];
        $total = (int)($data['total'] ?? count($users));
        $dictLabels = $data['dict']['user_status_labels'] ?? [];
        $dictColors = $data['dict']['user_status_colors'] ?? [];
    } else {
        $errMsg = $body['error']['message'] ?? 'Failed to load users.';
    }
} else {
    $errMsg = 'Failed to load users (response not JSON).';
}

// ---- pagination calc ----
$totalPages = max(1, (int)ceil($total / $limit));

// ---- helpers ----
function status_badge(string $code, array $labels, array $colors): string
{
    $label = $labels[$code] ?? 'Unknown';
    $color = $colors[$code] ?? '#6b7280';
    $label = htmlspecialchars($label, ENT_QUOTES, 'UTF-8');
    $color = htmlspecialchars($color, ENT_QUOTES, 'UTF-8');
    return "<span style='display:inline-block;padding:2px 8px;border-radius:6px;font-weight:500;color:#fff;background:{$color}'>{$label}</span>";
}

render_header('Users');

// 保留其他查询参数
$base = $_GET;
unset($base['page']);
$qs = function ($p) use ($base) {
    $tmp = $base;
    $tmp['page'] = $p;
    return '?' . http_build_query($tmp);
};

?>

<h1>Users</h1>

<?php if ($errMsg): ?>
    <div class="alert err"><?= htmlspecialchars($errMsg, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<form method="get" class="card" style="display:flex;gap:20px;align-items:flex-end;flex-wrap:wrap">
    <div style="flex:1;min-width:260px">
        <label>Search (handle / email)</label>
        <input type="text" name="q" value="<?= htmlspecialchars($qraw) ?>" placeholder="@alice or alice@example.com">
    </div>

    <div>
        <label>Status</label>
        <select name="status">
            <?php
            $opts = [
                '' => 'Any',
                'active' => 'Active',
                'banned' => 'Banned',
                'deleted' => 'Deleted',
                'pending' => 'Pending',
                'suspended' => 'Suspended'
            ];
            foreach ($opts as $v => $t) {
                $sel = ($status === $v) ? 'selected' : '';
                echo "<option value='" . htmlspecialchars($v, ENT_QUOTES) . "' {$sel}>" . htmlspecialchars($t) . "</option>";
            }
            ?>
        </select>
    </div>

    <div>
        <label>Sort by</label>
        <select name="sort">
            <?php
            $sorts = ['created_at' => 'Created', 'id' => 'ID', 'handle' => 'Handle', 'email' => 'Email'];
            foreach ($sorts as $v => $t) {
                $sel = ($sort === $v) ? 'selected' : '';
                echo "<option value='" . htmlspecialchars($v, ENT_QUOTES) . "' {$sel}>" . htmlspecialchars($t) . "</option>";
            }
            ?>
        </select>
    </div>

    <div>
        <label>&nbsp;</label>
        <select name="order">
            <option value="desc" <?= $order === 'desc' ? 'selected' : '' ?>>DESC</option>
            <option value="asc" <?= $order === 'asc' ? 'selected' : '' ?>>ASC</option>
        </select>
    </div>

    <div>
        <label>Per page</label>
        <select name="limit" onchange="this.form.submit()">
            <?php foreach ([10, 20, 50, 100] as $opt): ?>
                <option value="<?= $opt ?>" <?= $opt == $limit ? 'selected' : '' ?>><?= $opt ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div style="margin-left:auto">
        <button class="btn" type="submit">Apply</button>
    </div>
</form>

<div class="pagination-top" style="
  display: flex;
  justify-content: space-between;
  align-items: center;
  width: 100%;
  margin: 12px 0;
">
    <div class="page-info" style="white-space: nowrap;">
        Showing <strong><?= $total ?></strong> · Page <?= $page ?> · Per page <?= $limit ?>
    </div>

    <div class="pagination-bar" style="display:flex;gap:10px;">
        <a class="btn" href="<?= $qs(max(1, $page - 1)) ?>" <?= $page <= 1 ? 'style="pointer-events:none;opacity:.5"' : '' ?>>&laquo; Prev</a>
        <a class="btn" href="<?= $qs($page + 1) ?>" <?= ($page * $limit >= $total) ? 'style="pointer-events:none;opacity:.5"' : '' ?>>Next &raquo;</a>
    </div>
</div>

<div class="card" style="overflow-x:auto;">
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Handle</th>
                <th>Display Name</th>
                <th>Email</th>
                <th>Status</th>
                <th>Admin</th>
                <th>Created</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($users)): ?>
                <tr>
                    <td colspan="8" style="text-align:center;color:#888;">No users found.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td><?= (int)($u['id'] ?? 0) ?></td>
                        <td><?= htmlspecialchars($u['handle'] ?? '') ?></td>
                        <td><?= htmlspecialchars($u['display_name'] ?? '') ?></td>
                        <td><?= htmlspecialchars($u['email'] ?? '') ?></td>
                        <td><?= status_badge((string)($u['status'] ?? ''), $dictLabels, $dictColors) ?></td>
                        <td><?= !empty($u['is_admin']) ? '✅' : '' ?></td>
                        <td><?= htmlspecialchars(substr($u['created_at'] ?? '', 0, 19)) ?></td>
                        <td><a href="/user_edit.php?id=<?= (int)($u['id'] ?? 0) ?>">Edit</a></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- pagination -->
<div class="pagination-top" style="
  display: flex;
  justify-content: space-between;
  align-items: center;
  width: 100%;
  margin: 12px 0;
">
    <div class="page-info" style="white-space: nowrap;">
        Showing <strong><?= $total ?></strong> · Page <?= $page ?> · Per page <?= $limit ?>
    </div>

    <div class="pagination-bar" style="display:flex;gap:10px;">
        <a class="btn" href="<?= $qs(max(1, $page - 1)) ?>" <?= $page <= 1 ? 'style="pointer-events:none;opacity:.5"' : '' ?>>&laquo; Prev</a>
        <a class="btn" href="<?= $qs($page + 1) ?>" <?= ($page * $limit >= $total) ? 'style="pointer-events:none;opacity:.5"' : '' ?>>Next &raquo;</a>
    </div>
</div>

<?php render_footer(); ?>