<?php
require __DIR__ . '/_boot.php';
require_admin_login();
require __DIR__ . '/_partials.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: /users.php');
    exit;
}

$okMsg = $errMsg = null;

// load details
$r = api_json('GET', API::adminUserById($id));

$user = ($r['body']['ok'] ?? false) ? ($r['body']['data'] ?? null) : null;
$dict = $r['body']['dict']['user_status_labels'] ?? [
    1 => 'Active',
    0 => 'Banned',
    2 => 'Deleted',
    3 => 'Pending',
    4 => 'Suspended'
];
if (!$user) $errMsg = $r['body']['error']['message'] ?? 'Load failed';

// update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['_method'] ?? '') === 'PUT') {
    csrf_require();
    $payload = [
        'display_name' => $_POST['display_name'] ?? null,
        'status'       => $_POST['status'] ?? null,
        'is_admin'     => isset($_POST['is_admin']) ? 1 : 0,
    ];

    $u = api_json('PUT', API::adminUserById($id), $payload);
    if (($u['body']['ok'] ?? false) === true) {
        $okMsg = 'Updated successfully.';
        // reload
        $r2 = api_json('GET', API::adminUserById($id));
        $user = ($r2['body']['ok'] ?? false) ? ($r2['body']['data'] ?? $user) : $user;
    } else {
        $errMsg = $u['body']['error']['message'] ?? 'Update failed';
    }
}

// delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['_method'] ?? '') === 'DELETE') {
    csrf_require();
    $d = api_json('DELETE', API::adminUserById($id));
    if (($d['body']['ok'] ?? false) === true) {
        header('Location: /users.php');
        exit;
    } else {
        $errMsg = $d['body']['error']['message'] ?? 'Delete failed';
    }
}

render_header("Edit #{$id}");
?>
<h1>Edit User #<?= $id ?></h1>
<?php flash_ok($okMsg);
flash_err($errMsg); ?>

<?php if ($user): ?>
    <div class="card" style="max-width:560px;">
        <form method="post">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
            <input type="hidden" name="_method" value="PUT">

            <label>Handle</label>
            <input value="<?= htmlspecialchars($user['handle'] ?? '') ?>" disabled>

            <label>Display name</label>
            <input name="display_name" value="<?= htmlspecialchars($user['display_name'] ?? '') ?>">

            <label>Status</label>
            <label>Status</label>
            <select name="status">
                <?php
                $s = (int)($user['status'] ?? 1);
                foreach ($dict as $value => $label) {
                    $sel = ($s === (int)$value) ? 'selected' : '';
                    echo "<option value=\"{$value}\" {$sel}>" . htmlspecialchars($label) . "</option>";
                }
                ?>
            </select>

            <label class="row" style="align-items:center;">
                <input type="checkbox" name="is_admin" <?= (int)($user['is_admin'] ?? 0) ? 'checked' : '' ?>>
                <span>Admin</span>
            </label>

            <div class="row">
                <button class="btn" type="submit">Save</button>
                <form></form>
            </div>
        </form>
    </div>
<?php endif; ?>

<?php render_footer(); ?>