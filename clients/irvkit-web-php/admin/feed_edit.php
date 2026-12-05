<?php
// feed_edit.php  —— 适配返回：{id,user_id,content,likes,reposts,replies_count,created_at}
declare(strict_types=1);

require __DIR__ . '/_boot.php';
require_admin_login();
require __DIR__ . '/_partials.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { header('Location: /feeds.php'); exit; }

// 带回原列表查询参数
$backQuery = $_GET; unset($backQuery['id']);
$backUrl = '/feeds.php' . (empty($backQuery) ? '' : ('?' . http_build_query($backQuery)));

$okMsg = $errMsg = null;

// ---- 拉取详情（接口直接返回一条数组）----
$resp = api_json('GET', API::adminFeedById($id));
$body = $resp['body'] ?? null;

// 兼容三种可能：
// A) 直接返回对象 {id,...}
// B) { ok:true, data:{...} }
// C) { data:{...} }
if (is_array($body) && isset($body['id'])) {
    $feed = $body;
} elseif (is_array($body) && ($body['ok'] ?? false) === true && is_array($body['data'] ?? null)) {
    $feed = $body['data'];
} elseif (is_array($body) && is_array($body['data'] ?? null)) {
    $feed = $body['data'];
} else {
    $feed = null;
    $errMsg = $body['error']['message'] ?? $body['error'] ?? 'Load failed';
}

// 状态字典：与updateStatus 接口约定 (0=draft,1=published,2=hidden,3=blocked)
$STATUS_LABELS = [0=>'Draft', 1=>'Published', 2=>'Hidden', 3=>'Blocked'];

// ---- 改状态：仅发送 {status:int} ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['_method'] ?? '') === 'PUT') {
    csrf_require();
    $status = (int)($_POST['status'] ?? -1);
    if ($status < 0 || $status > 3) {
        $errMsg = 'Bad status value';
    } else {
        $u = api_json('PUT', API::adminFeedById($id), ['status' => $status]);
        if (($u['body']['ok'] ?? false) === true) {
            $okMsg = 'Updated successfully.';
            // 重新拉详情，刷新 UI
            $resp = api_json('GET', API::adminFeedById($id));
            $b2   = $resp['body'] ?? null;
            $feed = (is_array($b2) && isset($b2['id'])) ? $b2 : ((is_array($b2) && ($b2['ok'] ?? false) && is_array($b2['data'] ?? null)) ? $b2['data'] : $feed);
        } else {
            $errMsg = $u['body']['error']['message'] ?? 'Update failed';
        }
    }
}

// ---- 删除 ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['_method'] ?? '') === 'DELETE') {
    csrf_require();
    $d = api_json('DELETE', API::adminFeedById($id));
    if (($d['body']['ok'] ?? false) === true) {
        header('Location: ' . $backUrl);
        exit;
    } else {
        $errMsg = $d['body']['error']['message'] ?? 'Delete failed';
    }
}

render_header("Feed #{$id}");
?>
<h1>Feed #<?= $id ?></h1>

<p><a class="btn" href="<?= htmlspecialchars($backUrl) ?>">← Back</a></p>

<?php if ($okMsg): ?><div class="alert ok"><?= htmlspecialchars($okMsg) ?></div><?php endif; ?>
<?php if ($errMsg): ?><div class="alert err"><?= htmlspecialchars($errMsg) ?></div><?php endif; ?>

<?php if ($feed): ?>
  <div class="card" style="max-width:860px;display:grid;grid-template-columns:180px 1fr;gap:12px;align-items:start">
    <div style="color:#555">ID</div>          <div><?= (int)$feed['id'] ?></div>
    <div style="color:#555">User ID</div>     <div><?= (int)($feed['user_id'] ?? 0) ?></div>
    <div style="color:#555">Content</div>     <div style="white-space:pre-wrap"><?= htmlspecialchars((string)($feed['content'] ?? ''), ENT_QUOTES) ?></div>
    <div style="color:#555">Likes</div>       <div><?= (int)($feed['likes'] ?? 0) ?></div>
    <div style="color:#555">Reposts</div>     <div><?= (int)($feed['reposts'] ?? 0) ?></div>
    <div style="color:#555">Replies</div>     <div><?= (int)($feed['replies_count'] ?? 0) ?></div>
    <div style="color:#555">Created</div>     <div><?= htmlspecialchars(substr((string)($feed['created_at'] ?? ''), 0, 19)) ?></div>

    <div style="color:#555">Status</div>
    <div>
      <form method="post" style="display:flex;gap:8px;align-items:center">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
        <input type="hidden" name="_method" value="PUT">
        <?php
          // 详情里目前不返回 status，就按 1(Published) 作为默认值展示；
          // 如果后端以后返回了 status（int），这里会优先用返回值。
          $cur = (int)($feed['status'] ?? 1);
        ?>
        <select name="status">
          <?php foreach ($STATUS_LABELS as $sv => $stxt): ?>
            <option value="<?= $sv ?>" <?= $cur === $sv ? 'selected' : '' ?>><?= htmlspecialchars($stxt) ?></option>
          <?php endforeach; ?>
        </select>
        <button class="btn" type="submit" disabled aria-disabled="true" title="Coming soon">Save <small class="ir-unavailable-badge">Coming soon</small></button>
      </form>
    </div>
  </div>

  <form method="post" style="margin-top:16px"
        onsubmit="return confirm('Delete post #<?= (int)$feed['id'] ?> ? This cannot be undone.');">
    <input type="hidden" name="_csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
    <input type="hidden" name="_method" value="DELETE">
    <button class="btn danger" type="submit" disabled aria-disabled="true" title="Coming soon">Delete <small class="ir-unavailable-badge">Coming soon</small></button>
    <a class="btn" href="<?= htmlspecialchars($backUrl) ?>">Back</a>
  </form>
<?php endif; ?>

<?php render_footer(); ?>