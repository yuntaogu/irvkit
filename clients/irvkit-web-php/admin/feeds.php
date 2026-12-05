<?php
require __DIR__ . '/_boot.php';
require_admin_login();
require __DIR__ . '/_partials.php';

/* ---------------- URL 查询参数（已移除 status） ---------------- */
$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = max(1, min(100, (int)($_GET['limit'] ?? 20)));
$qraw   = trim((string)($_GET['q'] ?? ''));         // 关键字：content / #tag / id:123 / user:45
$userId = (int)($_GET['user_id'] ?? 0);             // 指定用户
$sort   = (string)($_GET['sort'] ?? 'created_at');  // created_at|id|likes|comments
$order  = strtolower((string)($_GET['order'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';

/* ---------------- 排序字段映射（页面→数据字段） ---------------- */
$sortMap = [
    'created_at' => 'created_at',
    'id'         => 'id',
    'likes'      => 'likes',
    'comments'   => 'replies_count',
];

/* ---------------- 组装后端参数（不再传 status） ---------------- */
$params = [
    'page'     => $page,
    'per_page' => $limit,
    'order'    => $order,
    'sort'     => $sortMap[$sort] ?? 'created_at',
    'include'  => 'all', // 明确让后端返回所有状态
];
if ($qraw !== '')   $params['q'] = $qraw;
if ($userId > 0)    $params['user_id'] = $userId;

/* ---------------- 请求 API ---------------- */
$resp = api_json('GET', API::adminFeedsIndex(), $params);

/* ---------------- 解析响应（3种结构） ---------------- */
$allItems = [];           // 服务端未分页时的整包
$feeds    = [];           // 当前页
$total    = 0;            // 总数
$serverPaginated = false; // 是否为服务端分页
$errMsg = null;

if (is_array($resp)) {
    $code = (int)($resp['status'] ?? 0);
    $body = $resp['body'] ?? null;

    if (is_array($body) && array_is_list($body)) {
        // #1 服务端未分页：整包数组
        $allItems = $body;
    } elseif (is_array($body) && isset($body['data']) && isset($body['meta'])) {
        // #2 data + meta（服务端已分页）
        $feeds  = is_array($body['data']) ? $body['data'] : [];
        $total  = (int)($body['meta']['total'] ?? count($feeds));
        $serverPaginated = true;
    } elseif (is_array($body) && ($body['ok'] ?? false) === true) {
        // #3 ok + data.items（服务端已分页）
        $data   = $body['data'] ?? [];
        $feeds  = $data['items'] ?? [];
        $total  = (int)($data['total'] ?? count($feeds));
        $serverPaginated = true;
    } elseif (is_array($body)) {
        $errMsg = $body['error']['message'] ?? $body['error'] ?? "Unexpected response (HTTP {$code}).";
    } else {
        $snippet = substr((string)($resp['raw'] ?? ''), 0, 200);
        $looksHtml = str_contains(strtolower($snippet), '<html');
        $hint = $looksHtml ? 'Maybe unauthorized/redirect (HTML).' : 'Not JSON.';
        $errMsg = "Failed to load feeds ({$hint} HTTP {$code}). Snippet: " . htmlspecialchars($snippet, ENT_QUOTES, 'UTF-8');
    }
} else {
    $errMsg = 'Failed to load feeds (no response).';
}

/* ---------------- 工具函数 ---------------- */
function norm(string $s): string { return mb_strtolower(trim($s)); }
function short_text(string $s, int $len = 80): string {
    $s = trim($s); return mb_strlen($s) > $len ? (mb_substr($s, 0, $len) . '…') : $s;
}
/** 显示英文状态徽章：1=Normal, 2=Hidden, 3=Blocked */
function status_badge($s): string {
    if ($s === '' || $s === null) return '';
    $labels = [1 => 'Normal', 2 => 'Hidden', 3 => 'Blocked'];
    $colors = [1 => '#16a34a', 2 => '#f59e0b', 3 => '#ef4444'];
    $key    = (int)$s;
    $label  = $labels[$key] ?? (string)$s;
    $color  = $colors[$key] ?? '#6b7280';
    return "<span title='{$label}' style='display:inline-block;padding:2px 8px;border-radius:6px;font-weight:500;color:#fff;background:{$color}'>"
         . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . "</span>";
}

/* ---------------- 统一前端重排/分页（不再按状态过滤） ---------------- */
$src = $serverPaginated ? $feeds : ($allItems ?: []);
if (!empty($src)) {
    $filtered = $src;

    // user_id 过滤
    if ($userId > 0) {
        $filtered = array_values(array_filter($filtered, fn($row) => (int)($row['user_id'] ?? 0) === $userId));
    }

    // 关键字过滤：普通词 / #tag / id:123 / user:45
    if ($qraw !== '') {
        $q = norm($qraw);
        $parts = preg_split('/\s+/', $q) ?: [];
        $filtered = array_values(array_filter($filtered, function ($row) use ($parts) {
            $content = norm((string)($row['content'] ?? ($row['body'] ?? '')));
            $id      = (string)($row['id'] ?? '');
            $uid     = (string)($row['user_id'] ?? '');
            foreach ($parts as $p) {
                if ($p === '') continue;
                if (str_starts_with($p,'id:'))   { if (substr($p,3) !== $id) return false; continue; }
                if (str_starts_with($p,'user:')) { if (substr($p,5) !== $uid) return false; continue; }
                if (str_starts_with($p,'#'))     { if (!str_contains($content,$p)) return false; continue; }
                if (!str_contains($content,$p))  return false;
            }
            return true;
        }));
    }

    // 排序
    $sortKey = $sortMap[$sort] ?? 'created_at';
    usort($filtered, function ($a, $b) use ($sortKey, $order) {
        $va = $a[$sortKey] ?? null; $vb = $b[$sortKey] ?? null;
        if ($sortKey === 'created_at') { $va = strtotime((string)$va) ?: 0; $vb = strtotime((string)$vb) ?: 0; }
        else                           { $va = (int)$va; $vb = (int)$vb; }
        if ($va === $vb) return 0;
        return ($order === 'asc') ? ($va <=> $vb) : ($vb <=> $va);
    });

    // 分页
    $total  = count($filtered);
    $offset = ($page - 1) * $limit;
    $feeds  = array_slice($filtered, $offset, $limit);
}

/* ---------------- 分页条 ---------------- */
$totalPages = max(1, (int)ceil(max(1, $total) / $limit));
$base = $_GET; unset($base['page']);
$qs = function ($p) use ($base) { $tmp = $base; $tmp['page'] = $p; return '?' . http_build_query($tmp); };

render_header('Feeds');
?>

<h1>Feeds <small class="ir-unavailable-badge">Coming soon</small></h1>

<?php if ($errMsg): ?>
  <div class="alert err"><?= htmlspecialchars($errMsg, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<form method="get" class="card" style="display:flex;gap:20px;align-items:flex-end;flex-wrap:wrap"><fieldset disabled class="ir-unavailable-control">
  <div style="flex:1;min-width:260px">
    <input type="text" name="q" value="<?= htmlspecialchars($qraw) ?>" placeholder="keyword, #tag, id:123, user:45">
  </div>

  <div>
    <label>User ID</label>
    <input type="number" name="user_id" value="<?= $userId ?: '' ?>" min="0" style="width:120px">
  </div>

  <div>
    <label>Sort by</label>
    <select name="sort">
      <?php
      $sorts = ['created_at'=>'Created','id'=>'ID','likes'=>'Likes','comments'=>'Comments'];
      foreach ($sorts as $v=>$t) {
        $sel = ($sort === $v) ? 'selected' : '';
        echo "<option value='".htmlspecialchars($v,ENT_QUOTES)."' {$sel}>".htmlspecialchars($t)."</option>";
      }
      ?>
    </select>
  </div>

  <div>
    <label>&nbsp;</label>
    <select name="order">
      <option value="desc" <?= $order==='desc'?'selected':'' ?>>DESC</option>
      <option value="asc"  <?= $order==='asc'?'selected':''  ?>>ASC</option>
    </select>
  </div>

  <div>
    <label>Per page</label>
    <select name="limit" onchange="this.form.submit()">
      <?php foreach ([5,10,20,50,100] as $opt): ?>
        <option value="<?= $opt ?>" <?= $opt==$limit?'selected':'' ?>><?= $opt ?></option>
      <?php endforeach; ?>
    </select>
  </div>

  <div style="margin-left:auto">
    <button class="btn" type="submit" disabled aria-disabled="true" title="Coming soon">Apply <small class="ir-unavailable-badge">Coming soon</small></button>
  </div>
</fieldset></form>

<div class="pagination-top" style="display:flex;justify-content:space-between;align-items:center;margin:12px 0;">
  <div class="page-info">
    <?= $serverPaginated ? 'Server' : 'Client' ?> pagination ·
    <strong><?= (int)$total ?></strong> items · Page <?= (int)$page ?> / <?= (int)$totalPages ?> · Per page <?= (int)$limit ?>
  </div>
  <div class="pagination-bar" style="display:flex;gap:10px;">
    <span class="ir-unavailable btn" role="link" aria-disabled="true" title="Coming soon">Prev <small class="ir-unavailable-badge">Coming soon</small></span>
    <span class="ir-unavailable btn" role="link" aria-disabled="true" title="Coming soon">Next <small class="ir-unavailable-badge">Coming soon</small></span>
  </div>
</div>

<div class="card" style="overflow-x:auto;">
  <table class="table">
    <thead>
      <tr>
        <th style="width:72px;">ID</th>
        <th style="width:88px;">User ID</th>
        <th>Content</th>
        <th style="width:80px;">Likes</th>
        <th style="width:90px;">Reposts</th>
        <th style="width:110px;">Replies</th>
        <th style="width:140px;">Status</th>
        <th style="width:170px;">Created</th>
        <th style="width:90px;">Actions</th>
      </tr>
    </thead>
    <tbody>
    <?php if (empty($feeds)): ?>
      <tr><td colspan="9" style="text-align:center;color:#888;">No feeds found.</td></tr>
    <?php else: foreach ($feeds as $f):
      $id      = (int)($f['id'] ?? 0);
      $uid     = (int)($f['user_id'] ?? 0);
      $content = (string)($f['content'] ?? ($f['body'] ?? ''));
      $likes   = (int)($f['likes'] ?? 0);
      $reposts = (int)($f['reposts'] ?? 0);
      $replies = (int)($f['replies_count'] ?? ($f['comments'] ?? 0));
      $created = (string)($f['created_at'] ?? '');
      $stVal   = (int)($f['status'] ?? 0); // 仅展示，不参与筛选
    ?>
      <tr>
        <td><?= $id ?></td>
        <td><?= $uid ?></td>
        <td title="<?= htmlspecialchars($content, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(short_text($content), ENT_QUOTES, 'UTF-8') ?></td>
        <td><?= $likes ?></td>
        <td><?= $reposts ?></td>
        <td><?= $replies ?></td>
        <td><?= status_badge($stVal) ?></td>
        <td><?= htmlspecialchars(substr($created, 0, 19)) ?></td>
        <td><span class="ir-unavailable " role="link" aria-disabled="true" title="Coming soon">Edit <small class="ir-unavailable-badge">Coming soon</small></span></td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<div class="pagination-top" style="display:flex;justify-content:space-between;align-items:center;margin:12px 0;">
  <div class="page-info">
    <?= $serverPaginated ? 'Server' : 'Client' ?> pagination ·
    <strong><?= (int)$total ?></strong> items · Page <?= (int)$page ?> / <?= (int)$totalPages ?> · Per page <?= (int)$limit ?>
  </div>
  <div class="pagination-bar" style="display:flex;gap:10px;">
    <span class="ir-unavailable btn" role="link" aria-disabled="true" title="Coming soon">Prev <small class="ir-unavailable-badge">Coming soon</small></span>
    <span class="ir-unavailable btn" role="link" aria-disabled="true" title="Coming soon">Next <small class="ir-unavailable-badge">Coming soon</small></span>
  </div>
</div>

<?php render_footer(); ?>