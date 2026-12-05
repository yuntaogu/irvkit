<?php
$title = "Edit profile · " . AppInfo::siteName();
$pageClass = 'ir-profile';
include __DIR__ . '/_layout_header.php';
?>
<div class="ir-kicker">MAKE IT YOURS</div>
<h1 class="nk-h1">Edit profile</h1>
<p class="ir-lead">Update how you appear across the Irvkit community.</p>

<!-- 顶部 Skeleton -->
<div id="profile-skeleton" class="nk-skeleton" aria-hidden="true">Loading…</div>

<!-- 头像 -->
<div class="nk-card" style="margin-top:16px">
    <h2 class="nk-h2">Avatar</h2>
    <div class="nk-avatar-row">
        <img id="avatarImg" class="nk-avatar" alt="Avatar" width="96" height="96">
        <div class="nk-avatar-actions">
            <input id="avatarFile" type="file" accept="image/*">
            <button id="btnUploadAvatar" class="nk-btn" type="button">Upload new avatar</button>
            <div id="avatarMsg" class="nk-msg" aria-live="polite"></div>
        </div>
    </div>
</div>

<!-- 资料 -->
<div class="nk-card" style="margin-top:16px">
    <h2 class="nk-h2">Profile</h2>
    <form id="profileForm" class="nk-form">
        <label class="nk-label">Display name
            <input id="displayName" class="nk-input" name="display_name" placeholder="Your name" maxlength="50">
        </label>
        <label class="nk-label">Bio
            <textarea id="bio" class="nk-input" name="bio" rows="4" placeholder="A short bio" maxlength="240"></textarea>
        </label>
        <button id="btnSaveProfile" class="nk-btn nk-btn--primary" type="submit">Save changes</button>
        <div id="profileMsg" class="nk-msg" aria-live="polite"></div>
    </form>
</div>

<style>
    .nk-avatar-row {
        display: flex;
        gap: 16px;
        align-items: center;
        flex-wrap: wrap
    }

    .nk-avatar {
        display: block;
        width: 96px;
        height: 96px;
        border-radius: 999px;
        object-fit: cover;
        border: 1px solid var(--nk-border, #e5e7eb);
        background: #fff
    }

    .nk-avatar-actions {
        display: flex;
        gap: 12px;
        align-items: center;
        flex-wrap: wrap
    }
</style>

<script type="module">
    import {
        apiGet,
        apiPost,
        apiUpload,
    } from '/assets/js/api.js';

    const skeleton = document.getElementById('profile-skeleton');
    const avatarImg = document.getElementById('avatarImg');
    const avatarFile = document.getElementById('avatarFile');
    const btnUpload = document.getElementById('btnUploadAvatar');
    const avatarMsg = document.getElementById('avatarMsg');

    const form = document.getElementById('profileForm');
    const nameInput = document.getElementById('displayName');
    const bioInput = document.getElementById('bio');
    const saveBtn = document.getElementById('btnSaveProfile');
    const profileMsg = document.getElementById('profileMsg');

    const FALLBACK = '/assets/icons/avatar-default.svg';

    /** 构造可匿名访问的头像地址（建议通过 BFF 转发，避免跨域 & 权限） */
    function buildAvatarUrl(u) {
        if (!u || !u.id) return FALLBACK;
        return `/bff/user/avatar_by_id.php?id=${encodeURIComponent(u.id)}&t=${Date.now()}`; // 防缓存
    }

    function showMsg(el, text, ok = false) {
        if (!el) return;
        el.textContent = text || '';
        el.style.color = ok ? '#16a34a' : '#dc2626';
    }

    /** 安全设置头像（防止 onerror 死循环） */
    function safeSetAvatar(url) {
        let once = false;
        avatarImg.onerror = () => {
            if (once) return;
            once = true;
            avatarImg.src = FALLBACK;
        };
        avatarImg.src = url || FALLBACK;
    }

    /** 1) 加载当前用户资料 */
    (async function init() {
        const r = await apiGet('/bff/auth/me.php');
        skeleton?.remove();

        if (!r.ok) {
            showMsg(profileMsg, r.json?.error || 'Not signed in. Please sign in first.');
            // 没登录也给个默认头像
            safeSetAvatar(FALLBACK);
            return;
        }

        const u = r.json?.data || {};
        nameInput.value = u.display_name ?? '';
        bioInput.value = u.bio ?? '';

        safeSetAvatar(buildAvatarUrl(u));
    })();

    /** 2) 选择图片后本地预览 */
    avatarFile?.addEventListener('change', () => {
        showMsg(avatarMsg, '');
        const f = avatarFile.files?.[0];
        if (!f) return;
        if (f.size > 2 * 1024 * 1024) { // 2MB 示例
            showMsg(avatarMsg, 'Image is too large (max 2MB).');
            avatarFile.value = '';
            return;
        }
        const url = URL.createObjectURL(f);
        // 预览
        safeSetAvatar(url);
    });

    /** 3) 上传头像 */
    btnUpload?.addEventListener('click', async () => {
        const f = avatarFile.files?.[0];
        if (!f) {
            showMsg(avatarMsg, 'Please choose an image to upload.');
            return;
        }

        btnUpload.disabled = true;
        showMsg(avatarMsg, '');

        try {
            const fd = new FormData();
            fd.append('file', f); // BFF: $_FILES['avatar']

            const r = await apiUpload('/bff/user/me_avatar.php', fd);
            if (!r.ok) throw new Error(r.json?.error || 'Upload failed');

            // 刷新正式头像地址（带时间戳去缓存）
            const me = await apiGet('/bff/auth/me.php');
            const u = me.json?.data || {};
            safeSetAvatar(buildAvatarUrl(u));

            showMsg(avatarMsg, 'Avatar updated.', true);
            avatarFile.value = '';
        } catch (e) {
            showMsg(avatarMsg, e.message || 'Upload failed');
        } finally {
            btnUpload.disabled = false;
        }
    });

    /** 4) 保存资料（昵称 / Bio） */
    form?.addEventListener('submit', async (e) => {
        e.preventDefault();
        showMsg(profileMsg, '');
        saveBtn.disabled = true;

        try {
            const payload = {
                display_name: nameInput.value.trim(),
                bio: bioInput.value.trim()
            };
            const r = await apiPost('/bff/auth/me.php', payload, {
                method: 'PUT'
            });
            if (!r.ok) throw new Error(r.json?.error || 'Save failed');

            showMsg(profileMsg, 'Profile saved.', true);
        } catch (e) {
            showMsg(profileMsg, e.message || 'Save failed');
        } finally {
            saveBtn.disabled = false;
        }
    });
</script>

<?php include __DIR__ . '/_layout_footer.php'; ?>