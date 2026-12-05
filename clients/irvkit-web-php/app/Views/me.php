<?php
define('NK_REQUIRE_AUTH', true);              // Login needed

// Redirect some requests to login
nk_require_login_or_redirect('/login');

$title = "Account Settings · " . AppInfo::siteName();

$pageClass = 'ir-account';
include __DIR__ . '/_layout_header.php';

?>
<div class="ir-kicker">YOUR SPACE</div>
<h1 class="nk-h1">Account Settings</h1>
<p class="ir-lead">Your profile, preferences, and account essentials in one place.</p>

<section class="nk-card nk-profile-card">
  <div id="profile-box" class="nk-profile nk-skeleton">
    Loading profile…
  </div>
</section>

<h2 class="nk-h2">Manage your account</h2>
<div class="nk-card nk-actions">
  <a href="/edit_profile" class="nk-action">
    <div class="nk-action__text">
      <strong>Edit profile</strong>
      <p>Change your avatar, display name, or bio</p>
    </div>
    <span class="nk-action__arrow">›</span>
  </a>

  <a href="/change_password" class="nk-action">
    <div class="nk-action__text">
      <strong>Change password</strong>
      <p>Update your login password securely</p>
    </div>
    <span class="nk-action__arrow">›</span>
  </a>

  <button id="btnLogout" class="nk-action nk-action--button">
    <div class="nk-action__text">
      <strong>Sign out</strong>
      <p>Log out of your current session</p>
    </div>
    <span class="nk-action__arrow">›</span>
  </button>

  <span class="nk-action nk-action--danger ir-unavailable" role="link" aria-disabled="true" title="Coming soon">
    <div class="nk-action__text">
      <strong>Delete account <small class="ir-unavailable-badge">Coming soon</small></strong>
      <p>Permanently remove your account and data</p>
    </div>
    <span class="nk-action__arrow">›</span>
  </span>
</div>

<style>
.nk-profile-card { padding: 1.5rem; display: flex; align-items: center; gap: 1rem; }
.nk-avatar { width: 96px; height: 96px; border-radius: 50%; object-fit: cover; background: #f3f4f6; border: 1px solid #e5e7eb; }
.nk-profile__info { flex: 1; }
.nk-profile__name { font-weight: 600; font-size: 1.25rem; }
.nk-profile__bio { color: #6b7280; margin-top: 4px; }

.nk-actions { display: flex; flex-direction: column; gap: 1px; border-radius: 8px; overflow: hidden; background: #e5e7eb30; }
.nk-action { display: flex; justify-content: space-between; align-items: center; padding: 1rem; background: #fff; border: none; text-align: left; cursor: pointer; text-decoration: none; color: inherit; transition: background 0.2s; }
.nk-action:hover { background: #f9fafb; }
.nk-action__text p { color: #6b7280; font-size: 0.875rem; margin: 2px 0 0; }
.nk-action__arrow { color: #9ca3af; font-size: 1.25rem; }
.nk-action--danger strong { color: #dc2626; }
.nk-action--button { width: 100%; text-align: left; }

.nk-skeleton { color: #9ca3af; }
</style>

<script type="module">
(async () => {
  const box = document.getElementById('profile-box');

 function pickAvatarSrc(u) {
  if (!u || !u.id) return '/assets/icons/user.svg';

  // 优先使用后端给的版本号（上传头像时递增），避免用时间戳导致频繁取消请求
  const v = (u.avatar_version ?? 0);
  const qs = v ? `&v=${encodeURIComponent(v)}` : '';

  // 统一走 BFF 转发，避免跨域/鉴权问题
  return `/bff/user/avatar_by_id.php?id=${encodeURIComponent(u.id)}${qs}`;
}

  // 渲染（避免内联 onerror；用一次性“保险丝”）
  function renderProfile(u) {
    const name  = u.display_name || u.name || u.handle || 'User';
    const email = u.email || '-';
    const bio   = (u.bio || '').trim() || 'No bio yet.';
    const src   = pickAvatarSrc(u);

    // 只创建一次结构，避免反复重建 <img> 导致重复请求
    box.classList.remove('nk-skeleton');
    box.innerHTML = `
      <img id="nkAvatar" class="nk-avatar" width="96" height="96" alt="Avatar" loading="lazy">
      <div class="nk-profile__info">
        <div class="nk-profile__name"></div>
        <div class="nk-profile__sub"></div>
        <div class="nk-profile__bio"></div>
      </div>
    `;

    const img   = document.getElementById('nkAvatar');
    const elN   = box.querySelector('.nk-profile__name');
    const elE   = box.querySelector('.nk-profile__sub');
    const elBio = box.querySelector('.nk-profile__bio');

    elN.textContent   = name;
    elE.textContent   = email;
    elBio.textContent = bio;

    // “保险丝”：最多只回退一次，避免循环
    let failedOnce = false;
    img.addEventListener('error', () => {
      if (failedOnce) return;
      failedOnce = true;
      img.src = '/assets/icons/user.svg';
    });

    img.src = src;
  }

  try {
    // absolute path
    const res = await fetch('/bff/auth/me.php', { credentials: 'same-origin' });
    const j   = await res.json().catch(() => ({}));

    if (!j.ok) {
      box.innerHTML = `Not signed in. <a href="/login">Sign in</a>`;
      return;
    }
    renderProfile(j.data);
  } catch {
    box.innerHTML = 'Failed to load profile.';
  }
})();

/* logout */
document.getElementById('btnLogout').addEventListener('click', async () => {
  try {
    await fetch('/bff/auth/logout.php', { method: 'POST', credentials: 'same-origin' });
  } finally {
    location.href = '/';
  }
});
</script>
<?php include __DIR__ . '/_layout_footer.php'; ?>