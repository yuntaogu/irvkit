<?php $pageClass = 'ir-social'; require dirname(__DIR__, 3) . '/app/Views/_layout_header.php'; ?>
<link rel="stylesheet" href="/assets/css/social.css">
<header class="ir-page-heading"><div class="ir-kicker">THE IRVKIT COMMUNITY</div><h1>Good conversations<br>start here.</h1><p class="ir-lead">Share a thought, follow the discussion, and find your people.</p></header>
<form id="new-post-form" style="margin:12px 0;">
    <textarea id="post-content" rows="3" style="width:100%;" placeholder="Say something..."></textarea>
    <div class="btn-row">
        <button type="submit" class="btn primary">Post</button>
    </div>
    <p id="post-hint" class="muted" style="display:none;">Please sign in to post.</p>
</form>
<div id="signin-tip" class="signin-tip" style="display:none;">
    <div class="tip-card">
        <div class="tip-title">Welcome 👋</div>
        <div class="tip-text">
            Sign in to share your thoughts and join the discussion.<br>
            Don’t have an account yet? Create one now — it only takes a minute.
        </div>
        <div class="tip-actions">
            <a id="signin-link" class="btn primary" href="#">Sign in</a>
            <a id="signup-link" class="btn" href="/register">Sign up</a>
        </div>
    </div>
</div>
<ul id="feed" class="feed"></ul>
<button id="load-more" class="btn ghost" style="margin-top:12px;">Load more</button>



<div id="toast"></div>

<script>
    // 36色稳定色盘（A-Z + 0-9）
    const INITIAL_PALETTE = [
        '#2563EB', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6', '#EC4899',
        '#14B8A6', '#F97316', '#22C55E', '#3B82F6', '#F43F5E', '#06B6D4',
        '#84CC16', '#A855F7', '#EAB308', '#FB7185',
        '#34D399', '#60A5FA', '#F87171', '#C084FC', '#FBBF24', '#2DD4BF',
        '#4ADE80', '#93C5FD', '#FCA5A5', '#D8B4FE', '#FDE047', '#67E8F9',
        '#A7F3D0', '#C7D2FE', '#FBCFE8', '#F9A8D4', '#FED7AA', '#99F6E4',
        '#BBF7D0', '#DDD6FE'
    ];

    // 取显示名：优先 author.display_name，其次 @author.handle，最后 user{user_id/author.id}
    function displayName(p) {
        const a = p.author || {};
        if (a.display_name && String(a.display_name).trim() !== '') return a.display_name;
        if (a.handle && String(a.handle).trim() !== '') return '@' + a.handle;
        if (p.user_handle && String(p.user_handle).trim() !== '') return '@' + p.user_handle; // 兼容旧字段
        const uid = (p.user_id ?? a.id ?? '');
        return uid ? `user${uid}` : 'user';
    }

    // 取首字母（A-Z / 0-9），默认 'U'
    function firstChar(name) {
        if (!name) return 'U';
        const m = name.trim().replace(/^@/, '').match(/[A-Za-z0-9]/);
        return m ? m[0].toUpperCase() : 'U';
    }

    // 把 A-Z/0-9 映射到 0..35
    function initialIndex(ch) {
        if (ch >= 'A' && ch <= 'Z') return ch.charCodeAt(0) - 65; // 0..25
        if (ch >= '0' && ch <= '9') return 26 + (ch.charCodeAt(0) - 48); // 26..35
        return 0;
    }

    // 按首字母取颜色
    function colorForInitial(ch) {
        return INITIAL_PALETTE[initialIndex(ch)] || INITIAL_PALETTE[0];
    }

    // 生成首字母圆形 SVG 的 data URI
    function initialAvatar(name, size = 40) {
        const ch = firstChar(name);
        const fill = colorForInitial(ch);
        const font = Math.round(size * 0.5); // 字体大小
        const svg =
            `<svg xmlns='http://www.w3.org/2000/svg' width='${size}' height='${size}'>
       <circle cx='${size/2}' cy='${size/2}' r='${(size/2)-1}' fill='${fill}' />
       <text x='50%' y='50%' dy='0.35em' text-anchor='middle'
             font-family='-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,Helvetica,Arial'
             font-size='${font}' fill='#fff'>${ch}</text>
     </svg>`;
        return 'data:image/svg+xml;utf8,' + encodeURIComponent(svg);
    }

    const DEFAULT_AVATAR = '/assets/avatar_default.png'; // 放一张默认头像（见下文第3步）

    function showToast(msg, type = 'info', ms = 1600) {
        const el = document.getElementById('toast');
        if (!el) return;

        el.textContent = msg;
        // 让它同时带上类型 class，方便变更颜色
        el.className = type + ' show';

        setTimeout(() => {
            el.className = '';
        }, ms);
    }

    async function api(path, opt = {}) {
        const res = await fetch(path, Object.assign({
            headers: {
                'Content-Type': 'application/json'
            },
            cache: 'no-store'
        }, opt));
        const txt = await res.text();
        let data;
        try {
            data = JSON.parse(txt);
        } catch (e) {
            data = {
                raw: txt
            };
        }
        if (!res.ok) {
            const msg = (data && (data.error || data.message)) || ('HTTP ' + res.status);
            throw Object.assign(new Error(msg), {
                status: res.status,
                data
            });
        }
        return data;
    }

    function timeAgo(iso) {
        if (!iso) return '';
        const t = new Date(iso).getTime();
        if (!Number.isFinite(t)) return '';
        let diff = Math.floor((Date.now() - t) / 1000);
        if (diff < 0) diff = 0; // ← 未来时间或时钟偏差，按“刚刚”
        if (diff < 5) return 'just now';
        if (diff < 60) return `${diff}s ago`;
        const m = Math.floor(diff / 60);
        if (m < 60) return `${m}m ago`;
        const h = Math.floor(m / 60);
        if (h < 24) return `${h}h ago`;
        const d = Math.floor(h / 24);
        if (d < 30) return `${d}d ago`;
        const mo = Math.floor(d / 30);
        if (mo < 12) return `${mo}mo ago`;
        const y = Math.floor(mo / 12);
        return `${y}y ago`;
    }

    let allPosts = [];
    let canPost = false;

    // This function is used to check the status of current user.
    function mustLogin() {
        if (!canPost) {
            window.location.href = loginUrl;
            return;
        }
    }

    // 登录 / 注册跳转地址（whoami 里会赋值）
    let loginUrl = '/login';
    let signupUrl = '/register';

    // 分页：当前页 + 下一页 + 加载中标记
    let currentPage = 1;
    let nextPage = null;
    let isLoading = false;

    async function whoami() {
        const form = document.getElementById('new-post-form');
        const tip = document.getElementById('signin-tip');
        const signInA = document.getElementById('signin-link');

        // 生成登录跳转地址：登录后回到当前页面
        const next = encodeURIComponent(location.pathname + location.search);
        const loginUrl = `/login?next=${next}`;
        const signupUrl = `/register?next=${next}`;
        if (signInA) signInA.href = loginUrl;
        const signUpA = document.getElementById('signup-link');
        if (signUpA) signUpA.href = signupUrl;

        try {
            // 以 me.php 为准：如果 401/未登录，就抛错
            const me = await api('/bff/auth/me.php');
            const uid = Number(me?.data?.id ?? me?.id ?? 0);
            canPost = uid > 0;
        } catch (_) {
            canPost = false;
        }

        // 根据登录态切换 UI
        if (canPost) {
            if (form) form.style.display = 'block';
            if (tip) tip.style.display = 'none';
            // 保险起见，不让按钮被错误禁用
            const btn = document.querySelector('#new-post-form .btn.primary');
            if (btn) btn.disabled = false;
        } else {
            if (form) form.style.display = 'none';
            if (tip) tip.style.display = 'block';
        }
    }

    async function loadFeed(append = false) {
        if (isLoading) return;
        isLoading = true;

        try {
            // 如果是追加加载，用 nextPage；否则从第 1 页重新来
            let page;
            if (append) {
                if (!nextPage) {
                    isLoading = false;
                    return; // 没有下一页了
                }
                page = nextPage;
            } else {
                page = 1;
            }

            // 默认每页显示10条
            const numPerPage = 10;

            const url = `/bff/social/posts.php?page=${page}&limit=` + numPerPage;
            const resp = await api(url);

            // BFF 现在返回 {items: [...], next_page: 2, page: 1}
            const items = Array.isArray(resp) ? resp : (resp.items ?? resp.data ?? []);
            nextPage = resp.next_page ?? null;
            currentPage = resp.page ?? page;

            if (append) {
                allPosts = allPosts.concat(items || []);
            } else {
                allPosts = items || [];
            }

            render();

            // 控制 “Load more” 按钮显隐
            const loadMoreBtn = document.getElementById('load-more');
            if (loadMoreBtn) {
                loadMoreBtn.style.display = nextPage ? 'block' : 'none';
            }
        } finally {
            isLoading = false;
        }
    }

    function profileUrl(p) {
        const handle = p.user_handle || `user${p.user_id ?? ''}`;
        return `/u/${encodeURIComponent(handle)}`;
    }

    function avatarUrl(p) {
        const id = p.user_id ?? 0;
        // 已有 BFF: /bff/user/avatar_by_id.php?id=
        return id ? `/bff/user/avatar_by_id.php?id=${id}` : DEFAULT_AVATAR;
    }

    function escapeHtml(s) {
        const t = document.createElement('textarea');
        t.textContent = s ?? '';
        return t.innerHTML;
    }

    async function loadReplies(postId) {
        try {
            const r = await api(`/bff/social/comments.php?post_id=${postId}`);
            // 后端可能返回 {count, items:[]} 或直接 []
            if (Array.isArray(r)) return r;
            if (Array.isArray(r.items)) return r.items;
            if (Array.isArray(r.data)) return r.data;
            return [];
        } catch {
            return [];
        }
    }

    function progressiveLoadAvatars() {
        // 找出所有带 data-real 的头像，异步尝试加载
        document.querySelectorAll('img.avatar[data-real]').forEach(img => {
            const real = img.getAttribute('data-real');
            if (!real) return;
            const probe = new Image();
            probe.onload = () => {
                img.src = real;
                img.removeAttribute('data-real');
            };
            probe.onerror = () => {
                /* 保持首字母，不做处理 */
            };
            probe.src = real;
        });
    }

    function render() {
        const ul = document.getElementById('feed');
        ul.innerHTML = '';
        allPosts.forEach(p => {
            const li = document.createElement('li');
            li.dataset.id = p.id;

            const uname = displayName(p);
            const fallback = initialAvatar(uname, 40); // 先用首字母
            const realAvatar = p.avatar_url || (p.user_id ? `/bff/user/avatar_by_id.php?id=${p.user_id}` : '');

            const when = timeAgo(p.created_at);

            li.innerHTML = `
                <div class="post-head">
                    <!-- 先渲染首字母，真实头像放 data-real，稍后异步替换 -->
                    <img class="avatar" src="${fallback}" data-real="${realAvatar}" alt="${escapeHtml(uname)}"/>
                    
                    <div class="meta">
                    <div class="uname">
                        ${escapeHtml(uname)}
                    </div>
                    <div class="muted">${when}</div>
                    </div>
                </div>

                ${p.repost_of ? `
                    <div class="content">${escapeHtml(p.content ?? '')}</div>
                    <div class="reply-item">
                    <div class="muted">Repost of #${p.repost_of.id} by @user${p.repost_of.user_id}</div>
                    <div class="content">${escapeHtml(p.repost_of.content ?? '')}</div>
                    </div>
                ` : `<a class="content link" href="/social/post.php?id=${p.id}">${escapeHtml(p.content ?? '')}</a>`}

                    <div class="actions">
                    <button class="btn action" data-like="${p.id}" aria-label="Like">
                        <span class="ico">👍</span><span>Like</span><span class="counts like-count">${p.likes ?? 0}</span>
                    </button>
                    <button class="btn action" data-repost-toggle="${p.id}" aria-label="Repost">
                        <span class="ico">🔁</span><span>Repost</span><span class="counts repost-count">${p.reposts ?? 0}</span>
                    </button>
                    <button class="btn action" data-reply-toggle="${p.id}" aria-label="Reply">
                        <span class="ico">💬</span><span>Reply</span>
                        <span class="counts reply-count">${(p.replies_count ?? p.replies ?? 0)}</span>
                    </button>
                    </div>

                <div class="repost-box" data-repost-box="${p.id}">
                    <textarea placeholder="Add a comment (optional)"></textarea>
                    <div class="repost-actions">
                    <button class="btn primary" data-repost-submit="${p.id}">Submit</button>
                    <button class="btn" data-repost-cancel="${p.id}">Cancel</button>
                    </div>
                </div>

                <div class="reply-toggle" data-reply-wrap="${p.id}" style="display:none;"></div>
                <div class="reply-box" data-reply-box="${p.id}">
                    <div class="row">
                    <img class="avatar" src="${initialAvatar('Me',32)}" alt="me" style="width:32px;height:32px"/>
                    <textarea class="grow" placeholder="Write a reply..."></textarea>
                    </div>
                    <div class="row" style="margin-top:6px;">
                    <button class="btn primary" data-reply-submit="${p.id}">Reply</button>
                    <button class="btn" data-reply-cancel="${p.id}">Cancel</button>
                    </div>
                    <div class="reply-list" data-reply-list="${p.id}"></div>
                </div>
                `;
            ul.appendChild(li);
        });

        // ✅ 渲染完成后再尝试替换成真实头像
        progressiveLoadAvatars();
    }

    /* New post */
    document.getElementById('new-post-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        const btn = document.querySelector('#new-post-form .btn.primary');
        if (!canPost) {
            // showToast('Please sign in first.', 'error');
            window.location.href = loginUrl;
            return;
        }
        const content = document.getElementById('post-content').value.trim();
        if (!content) return;

        btn.disabled = true;
        try {
            await api('/bff/social/posts.php', {
                method: 'POST',
                body: JSON.stringify({
                    content
                })
            });
            document.getElementById('post-content').value = '';
            await loadFeed();
            showToast('Posted', 'success');
        } catch (err) {
            showToast(err.message || 'Post failed', 'error');
        } finally {
            btn.disabled = !canPost;
        }
    });

    /* Delegated list actions */
    document.getElementById('feed').addEventListener('click', async (e) => {
        // LIKE
        const likeBtn = e.target.closest('button[data-like]');
        if (likeBtn) {
            mustLogin();
            const id = parseInt(likeBtn.dataset.like, 10);
            likeBtn.disabled = true;
            try {
                await api('/bff/social/like.php', {
                    method: 'POST',
                    body: JSON.stringify({
                        id
                    })
                });
                const cntEl = likeBtn.querySelector('.like-count');
                if (cntEl) cntEl.textContent = String((parseInt(cntEl.textContent, 10) || 0) + 1);
                showToast('Liked', 'success');
            } catch (err) {
                showToast(err.message || 'Like failed', 'error');
            } finally {
                likeBtn.disabled = false;
            }
            return;
        }

        // REPOST toggle
        const rtBtn = e.target.closest('button[data-repost-toggle]');
        if (rtBtn) {
            mustLogin();
            const id = rtBtn.dataset.repostToggle;
            const box = document.querySelector(`.repost-box[data-repost-box="${id}"]`);
            if (box) box.style.display = (box.style.display === 'none' || !box.style.display) ? 'block' : 'none';
            return;
        }

        // REPOST submit
        const rsBtn = e.target.closest('button[data-repost-submit]');
        if (rsBtn) {
            mustLogin();
            const id = rsBtn.dataset.repostSubmit;
            const box = document.querySelector(`.repost-box[data-repost-box="${id}"]`);
            const ta = box ? box.querySelector('textarea') : null;
            const comment = ta ? ta.value.trim() : '';
            rsBtn.disabled = true;
            try {
                await api('/bff/social/repost.php', {
                    method: 'POST',
                    body: JSON.stringify({
                        id: Number(id),
                        comment
                    })
                });
                showToast('Reposted', 'success');
                if (box) {
                    box.style.display = 'none';
                    if (ta) ta.value = '';
                }
                await loadFeed();
            } catch (err) {
                showToast(err.message || 'Repost failed', 'error');
            } finally {
                rsBtn.disabled = false;
            }
            return;
        }

        // REPOST cancel
        const rcBtn = e.target.closest('button[data-repost-cancel]');
        if (rcBtn) {
            const id = rcBtn.dataset.repostCancel;
            const box = document.querySelector(`.repost-box[data-repost-box="${id}"]`);
            if (box) {
                const ta = box.querySelector('textarea');
                if (ta) ta.value = '';
                box.style.display = 'none';
            }
            return;
        }

        // REPLY toggle
        const rpBtn = e.target.closest('button[data-reply-toggle]');
        if (rpBtn) {
            mustLogin();
            const id = rpBtn.dataset.replyToggle;
            const box = document.querySelector(`.reply-box[data-reply-box="${id}"]`);
            const list = document.querySelector(`.reply-list[data-reply-list="${id}"]`);
            if (box) {
                const show = (box.style.display === 'none' || !box.style.display);
                box.style.display = show ? 'block' : 'none';
                if (show && list) {
                    list.innerHTML = '<div class="muted">Loading replies...</div>';
                    loadReplies(id).then(items => {
                        list.innerHTML = items.map(c => (
                            `<div class="reply-item">
                                <div class="row" style="gap:10px;">
                                    <img class="avatar" src="${avatarUrl(c)}" onerror="this.onerror=null;this.src='${DEFAULT_AVATAR}'" alt="av"/>
                                    <div class="grow">
                                    <div class="muted"><span class="ir-unavailable ir-profile-unavailable" role="link" aria-disabled="true" title="Coming soon">${escapeHtml(c.user_display || c.user_handle || 'user'+(c.user_id||''))} <small class="ir-unavailable-badge">Coming soon</small></span> · ${timeAgo(c.created_at)}</div>
                                    <div class="content">${escapeHtml(c.content||'')}</div>
                                    </div>
                                </div>
                            </div>`
                        )).join('');
                        if (!items || !items.length) list.innerHTML = '<div class="muted">No replies yet.</div>';
                    }).catch(() => {
                        list.innerHTML = '<div class="muted">Load failed.</div>';
                    });
                }
            }
            return;
        }

        // REPLY submit
        const rpsBtn = e.target.closest('button[data-reply-submit]');
        if (rpsBtn) {
            mustLogin();
            const id = rpsBtn.dataset.replySubmit;
            const box = document.querySelector(`.reply-box[data-reply-box="${id}"]`);
            const ta = box ? box.querySelector('textarea') : null;
            const content = ta ? ta.value.trim() : '';
            if (!content) return;
            rpsBtn.disabled = true;
            try {
                await api('/bff/social/comment.php', {
                    method: 'POST',
                    body: JSON.stringify({
                        post_id: Number(id),
                        content
                    })
                });
                showToast('Replied', 'success');
                if (ta) ta.value = '';
                // 重新拉取该贴的回复
                const list = document.querySelector(`.reply-list[data-reply-list="${id}"]`);
                if (list) {
                    list.innerHTML = '<div class="muted">Loading replies...</div>';
                    const items = await loadReplies(id);
                    list.innerHTML = items.map(c => (
                        `<div class="reply-item">
                            <div class="row" style="gap:10px;">
                            <img class="avatar" src="${avatarUrl(c)}" onerror="this.onerror=null;this.src='${DEFAULT_AVATAR}'" alt="av"/>
                            <div class="grow">
                                <div class="muted"><span class="ir-unavailable ir-profile-unavailable" role="link" aria-disabled="true" title="Coming soon">${escapeHtml(c.user_display || c.user_handle || 'user'+(c.user_id||''))} <small class="ir-unavailable-badge">Coming soon</small></span> · ${timeAgo(c.created_at)}</div>
                                <div class="content">${escapeHtml(c.content||'')}</div>
                            </div>
                            </div>
                        </div>`
                    )).join('');
                }
                await loadFeed(); // 刷新计数
            } catch (err) {
                showToast(err.message || 'Reply failed', 'error');
            } finally {
                rpsBtn.disabled = false;
            }
            return;
        }

        // REPLY cancel
        const rpcBtn = e.target.closest('button[data-reply-cancel]');
        if (rpcBtn) {
            const id = rpcBtn.dataset.replyCancel;
            const box = document.querySelector(`.reply-box[data-reply-box="${id}"]`);
            if (box) {
                const ta = box.querySelector('textarea');
                if (ta) ta.value = '';
                box.style.display = 'none';
            }
            return;
        }
    });

    // document.getElementById('load-more').addEventListener('click', loadFeed);
    document.getElementById('load-more').addEventListener('click', () => {
        if (!nextPage) return; // 没有下一页就不再请求
        loadFeed(true); // append = true，追加模式
    });

    /* Bootstrap */
    (async function bootstrap() {
        await whoami();
        await loadFeed();
    })();
</script>
<?php require dirname(__DIR__, 3) . '/app/Views/_layout_footer.php'; ?>