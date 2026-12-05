<?php
$title = "Sign in · " . AppInfo::siteName();

// 提供 CSRF
require_once __DIR__ . '/../../public/bff/_common.php';
nk_start_session();
$__csrf = nk_csrf_token();

$pageClass = 'ir-login';
include __DIR__ . '/_layout_header.php';
?>
<section class="ir-auth-layout"><aside class="ir-auth-editorial" aria-label="About Irvkit"><div class="ir-editorial-copy"><h2>One backend.<br><em>Every screen.</em></h2><p class="ir-editorial-description">One foundation for iOS and web.</p></div><div class="ir-editorial-orbits" aria-hidden="true"><i></i><i></i><i></i></div></aside><div class="ir-auth-card">
<div class="ir-kicker">WELCOME BACK</div><h1 class="nk-h1">Sign in</h1><p class="ir-lead">Welcome back. Enter your account details to continue.</p>

<form id="loginForm" class="nk-form" novalidate>
    <label class="nk-field">
        <span class="nk-label">Email or username</span>
        <input class="nk-input" id="identifier" name="email" type="text"
            autocomplete="username" placeholder="you@example.com or yourname">
        <small id="idErr" class="nk-field-err" aria-live="polite"></small>
    </label>

    <label class="nk-field">
        <span class="nk-label">Password</span>
        <input class="nk-input" id="pwd" name="password" type="password"
            autocomplete="current-password" minlength="8" required>
        <small id="pwdErr" class="nk-field-err" aria-live="polite"></small>
    </label>

    <button id="btnLogin" class="nk-btn nk-btn--primary" type="submit">Continue</button>
    <p class="nk-muted">No account? <a href="/register">Register</a></p>
</form>

<div id="loginMsg" class="nk-msg" aria-live="polite"></div>
</div></section>

<script type="module">
    const form = document.getElementById('loginForm');
    const idInp = document.getElementById('identifier');
    const pwd = document.getElementById('pwd');
    const btn = document.getElementById('btnLogin');
    const msg = document.getElementById('loginMsg');
    const idErr = document.getElementById('idErr');
    const pwErr = document.getElementById('pwdErr');

    function isEmail(s) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(s);
    }

    function isHandle(s) {
        return /^[A-Za-z0-9_.]{3,30}$/.test(s);
    } // 和后端一致
    function validate() {
        let ok = true;
        idErr.textContent = '';
        pwErr.textContent = '';

        const v = idInp.value.trim();
        if (!v) {
            idErr.textContent = 'Email or username is required.';
            ok = false;
        } else if (!isEmail(v) && !isHandle(v)) {
            idErr.textContent = 'Please enter a valid email or username.';
            ok = false;
        }

        if (!pwd.value) {
            pwErr.textContent = 'Password is required.';
            ok = false;
        } else if (pwd.value.length < 8) {
            pwErr.textContent = 'Password must be at least 8 characters.';
            ok = false;
        }
        return ok;
    }

    async function postJSON(url, data) {
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
        const res = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                ...(csrf ? {
                    'X-CSRF-Token': csrf
                } : {})
            },
            credentials: 'same-origin',
            body: JSON.stringify(data)
        });
        let json = null;
        try {
            json = await res.json();
        } catch {}
        return {
            res,
            json
        };
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        msg.textContent = '';
        if (!validate()) return; // 给出红字提示，不再“没反应”

        btn.disabled = true;
        try {
            const payload = {
                email: idInp.value.trim(),
                password: pwd.value
            };
            const {
                res,
                json
            } = await postJSON('/bff/auth/login.php', payload);

            if (res.ok && json?.ok) {
                msg.textContent = json.message || 'Login successful';
                msg.style.color = '#16a34a';
                setTimeout(() => location.href = json.redirect || '/', 400);
            } else {
                // BFF 已做人性化；如果后端直返，也兜个默认
                msg.textContent = (json?.error || json?.message || `HTTP ${res.status}`);
                msg.style.color = '#dc2626';
            }
        } catch (err) {
            msg.textContent = err?.message || 'Network error';
            msg.style.color = '#dc2626';
        } finally {
            btn.disabled = false;
        }
    });

    // 输入时清除错误提示
    [idInp, pwd].forEach(el => el.addEventListener('input', () => {
        idErr.textContent = '';
        pwErr.textContent = '';
        msg.textContent = '';
    }));
</script>

<style>
    .nk-field-err {
        color: #dc2626;
        display: block;
        min-height: 1em;
        margin-top: 6px;
    }
</style>

<?php include __DIR__ . '/_layout_footer.php'; ?>