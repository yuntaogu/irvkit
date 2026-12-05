<?php
require __DIR__ . '/_boot.php';
require __DIR__ . '/_partials.php';

/**
 * 如果已经登录且不是 POST（比如直接打开 /login.php），就跳到仪表盘
 * 这样避免已登录情况下再看到登录页
 */
if (admin_token() && ($_SERVER['REQUEST_METHOD'] !== 'POST')) {
    header('Location: /index.php');
    exit;
}

$ok  = null;
$err = null;

/** 退出登录 */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'logout') {
    csrf_require();
    clear_admin_session();
    session_regenerate_id(true);
    $ok = 'Signed out.';
}

/** 提交登录 */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') !== 'logout') {
    csrf_require();

    // 暴力破解保护：IP 级限速 + 人工延迟
    $ip   = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $rate = limiter_check_and_inc('admin_login_' . $ip, 900, 5); // 15min 窗口 / 5 次
    slow_down(); // 800ms

    if ($rate['blocked']) {
        $err = 'Too many attempts. Please try again later.';
    } else {
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $pwd   = (string)($_POST['password'] ?? '');

        if ($email === '' || $pwd === '') {
            $err = 'Email and password are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $err = 'Invalid email format.';
        } else {
            // 调用管理后台登录 API（不带 Bearer）
            $resp = api_json('POST', API::adminLogin(), [
                'email'    => $email,
                'password' => $pwd
            ], false);

            $body = $resp['body'] ?? [];
            $okFlag = ($body['ok'] ?? false) === true;

            if ($okFlag) {
                // 会话安全：登录成功后旋转 Session ID
                session_regenerate_id(true);

                // 记录 token 与过期时间，方便后续做“即将过期则刷新”
                $data  = $body['data'] ?? [];
                $now   = time();
                if (isset($data['access_expires_in'])) {
                    $data['access_expires_at'] = $now + (int)$data['access_expires_in'];
                }
                if (isset($data['refresh_expires_in'])) {
                    $data['refresh_expires_at'] = $now + (int)$data['refresh_expires_in'];
                }

                set_admin_session($data);
                header('Location: /index.php');
                exit;
            } else {
                // 用后端返回的 message（若有），否则给出通用文案
                $errMsg = $body['error']['message'] ?? null;
                // 避免账号枚举：只在服务端明确发送了 message 时显示，否则通用提示
                $err = $errMsg ?: 'Invalid credentials or insufficient privileges.';
            }
        }
    }
}

render_header('Sign in');
?>
<div class="login-wrap">
    <h1>Admin · Sign in</h1>
    <?php flash_ok($ok);
    flash_err($err); ?>
    <div class="login-card">
        <form method="post" novalidate>
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
            <label>Email</label>
            <input type="email" name="email" required autofocus autocomplete="username" value="admin@example.com">
            <label>Password</label>
            <input type="password" name="password" required autocomplete="current-password" value="qqqqqqqq">
            <div style="margin-top:12px">
                <button class="btn" type="submit">Sign in</button>
            </div>
        </form>
    </div>
</div>
<?php render_footer(); ?>