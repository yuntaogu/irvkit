<?php
$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(400);
    echo "Bad request: missing id";
    exit;
}
$pageClass = 'ir-social ir-post-detail';
require dirname(__DIR__, 3) . '/app/Views/_layout_header.php';
?>
<link rel="stylesheet" href="/assets/css/social.css">
<header class="ir-page-heading"><a class="ir-back-link" href="/social">← Back to the community</a><div class="ir-kicker">KEEP THE CONVERSATION GOING</div><h1>In the conversation.</h1></header>
<!-- 未登录提示，与 feed.php 一致 -->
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

<!-- 详情 + 评论 -->
<div id="post" class="feed" style="margin-top:12px;"></div>

<div id="detail-actions" style="margin-top:8px; display:none;">
    <button id="load-more-replies" class="btn ghost">Load more replies</button>
</div>


<div id="toast"></div>

<script>
    (function() {
        const POST_ID = <?php echo $id; ?>;
        const DEFAULT_AVATAR = '/assets/avatar_default.png';

        // ===== 基础小工具（与 feed.php 保持一致） =====
        const INITIAL_PALETTE = [
            '#2563EB', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6', '#EC4899',
            '#14B8A6', '#F97316', '#22C55E', '#3B82F6', '#F43F5E', '#06B6D4',
            '#84CC16', '#A855F7', '#EAB308', '#FB7185', '#34D399', '#60A5FA',
            '#F87171', '#C084FC', '#FBBF24', '#2DD4BF', '#4ADE80', '#93C5FD',
            '#FCA5A5', '#D8B4FE', '#FDE047', '#67E8F9', '#A7F3D0', '#C7D2FE',
            '#FBCFE8', '#F9A8D4', '#FED7AA', '#99F6E4', '#BBF7D0', '#DDD6FE'
        ];

        function firstChar(name) {
            if (!name) return 'U';
            const m = name.trim().replace(/^@/, '').match(/[A-Za-z0-9]/);
            return m ? m[0].toUpperCase() : 'U';
        }

        function initialIndex(ch) {
            if (ch >= 'A' && ch <= 'Z') return ch.charCodeAt(0) - 65;
            if (ch >= '0' && ch <= '9') return 26 + (ch.charCodeAt(0) - 48);
            return 0;
        }

        function initialAvatar(name, size = 40) {
            const ch = firstChar(name);
            const fill = INITIAL_PALETTE[initialIndex(ch)] || INITIAL_PALETTE[0];
            const font = Math.round(size * 0.5);
            const svg = `<svg xmlns='http://www.w3.org/2000/svg' width='${size}' height='${size}'><circle cx='${size/2}' cy='${size/2}' r='${(size/2)-1}' fill='${fill}'/><text x='50%' y='50%' dy='0.35em' text-anchor='middle' font-family='-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,Helvetica,Arial' font-size='${font}' fill='#fff'>${ch}</text></svg>`;
            return 'data:image/svg+xml;utf8,' + encodeURIComponent(svg);
        }

        function escapeHtml(s) {
            const t = document.createElement('textarea');
            t.textContent = s ?? '';
            return t.innerHTML;
        }

        function timeAgo(iso) {
            if (!iso) return '';
            const t = new Date(iso).getTime();
            if (!Number.isFinite(t)) return '';
            let d = Math.floor((Date.now() - t) / 1000);
            if (d < 0) d = 0;
            if (d < 5) return 'just now';
            if (d < 60) return `${d}s ago`;
            const m = Math.floor(d / 60);
            if (m < 60) return `${m}m ago`;
            const h = Math.floor(m / 60);
            if (h < 24) return `${h}h ago`;
            const da = Math.floor(h / 24);
            if (da < 30) return `${da}d ago`;
            const mo = Math.floor(da / 30);
            if (mo < 12) return `${mo}mo ago`;
            const y = Math.floor(mo / 12);
            return `${y}y ago`;
        }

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
            } catch {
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

        // ===== 登录态：未登录则隐藏回复框，显示提示卡 =====
        let canPost = false;
        async function whoami() {
            const tip = document.getElementById('signin-tip');
            const signInA = document.getElementById('signin-link');
            const signUpA = document.getElementById('signup-link');
            const next = encodeURIComponent(location.pathname + location.search);
            if (signInA) signInA.href = `/login?next=${next}`;
            if (signUpA) signUpA.href = `/register?next=${next}`;
            try {
                const me = await api('/bff/auth/me.php');
                const uid = Number(me?.data?.id ?? me?.id ?? 0);
                canPost = uid > 0;
            } catch {
                canPost = false;
            }
            if (tip) tip.style.display = canPost ? 'none' : 'block';
        }

        // ===== 详情加载（只发一次请求；懒加载评论用 cursor） =====
        const API_POST_DETAIL = '/bff/social/post.php'; // 已创建
        const API_COMMENTS = '/bff/social/comments.php'; // 现有
        const API_COMMENT_ADD = '/bff/social/comment.php'; // 现有

        let detail = null;

        // 评论懒加载状态
        let commentsOffset = 0;
        const COMMENTS_LIMIT = 20;
        let hasMore = false;
        let loading = false;
        // let nextCursor = null;
        // let hasMore = false;
        // let loading = false;

        function normalizePost(raw) {
            // 兼容 {post:{...}} 或直接 {...}
            const p = raw?.post ?? raw;
            const author = {
                id: p?.author?.id ?? p?.user_id ?? null,
                handle: p?.author?.handle ?? p?.user_handle ?? null,
                display: p?.author?.display_name ?? p?.user_display ?? p?.user_name ?? (p?.user_id ? `user${p.user_id}` : 'User'),
            };
            return {
                id: p?.id,
                content: p?.content ?? '',
                created_at: p?.created_at ?? p?.createdAt ?? null,
                author
            };
        }

        function pickComments(raw) {
            const arr = raw?.comments ?? raw?.items ?? raw?.data ?? [];
            return Array.isArray(arr) ? arr : [];
        }

        async function loadComments(append = false) {
            if (loading) return;
            loading = true;

            try {
                // 计算这次请求的 offset
                const offset = append ? commentsOffset : 0;

                const q = new URLSearchParams();
                q.set('post_id', String(POST_ID));
                q.set('limit', String(COMMENTS_LIMIT));
                q.set('offset', String(offset));

                const resp = await api(`${API_COMMENTS}?` + q.toString());

                // 兼容 {ok:true, items:[...]} / {items:[...]} / 直接数组
                let items = [];
                if (Array.isArray(resp)) {
                    items = resp;
                } else if (Array.isArray(resp.items)) {
                    items = resp.items;
                } else if (resp && resp.items && resp.items.items) {
                    // 现在 BFF 的结构：
                    // { ok:true, items: { count, items: { post_id, total, limit, offset, items:[...] } } }
                    const page = resp.items.items;
                    if (page && Array.isArray(page.items)) {
                        items = page.items;
                    }
                } else if (resp && Array.isArray(resp.data)) {
                    items = resp.data;
                } else if (resp && resp.data && Array.isArray(resp.data.items)) {
                    items = resp.data.items;
                } else if (resp && Array.isArray(resp.comments)) {
                    items = resp.comments;
                }

                if (!append) {
                    detail.comments = [];
                    commentsOffset = 0;
                }

                detail.comments = detail.comments.concat(items);
                commentsOffset += items.length;

                // 如果返回条数 < limit，说明没有更多了
                hasMore = items.length === COMMENTS_LIMIT;

                render();
            } catch (e) {
                document.getElementById('post').innerHTML =
                    `<div class="muted">Load failed: ${escapeHtml(e.message || 'Unknown error')}</div>`;
            } finally {
                loading = false;
            }
        }

        // async function loadDetail(initial = true) {
        //     if (loading) return;
        //     loading = true;

        //     const q = new URLSearchParams();
        //     q.set('id', String(POST_ID));
        //     q.set('limit', '20');
        //     if (!initial && nextCursor) q.set('cursor', String(nextCursor));

        //     try {
        //         const resp = await api(`${API_POST_DETAIL}?` + q.toString());
        //         const data = resp?.data ?? resp;

        //         if (initial) {
        //             detail = {
        //                 post: normalizePost(data),
        //                 comments: []
        //             };
        //         }
        //         // 合并评论
        //         const cmts = pickComments(data);
        //         detail.comments = detail.comments.concat(cmts);

        //         nextCursor = data?.next_cursor ?? null;
        //         hasMore = !!(data?.has_more || nextCursor);

        //         render();
        //     } catch (e) {
        //         document.getElementById('post').innerHTML =
        //             `<div class="muted">Load failed: ${escapeHtml(e.message || 'Unknown error')}</div>`;
        //     } finally {
        //         loading = false;
        //     }
        // }

        async function loadPostOnce() {
            // 只拉一次帖子数据
            const q = new URLSearchParams();
            q.set('id', String(POST_ID));

            const resp = await api(`${API_POST_DETAIL}?` + q.toString());
            const data = resp?.data ?? resp;
            detail = {
                post: normalizePost(data),
                comments: []
            };
        }

        async function submitReply() {
            const ta = document.getElementById('reply-ta');
            const content = (ta?.value || '').trim();
            if (!content) return;
            if (!canPost) {
                showToast('Please sign in first.', 'error');
                return;
            }
            const btn = document.getElementById('reply-submit');
            btn.disabled = true;
            try {
                await api(API_COMMENT_ADD, {
                    method: 'POST',
                    body: JSON.stringify({
                        post_id: POST_ID,
                        content
                    })
                });
                showToast('Replied', 'success');
                ta.value = '';
                // 重新拉取评论（从头）
                detail.comments = [];
                commentsOffset = 0;
                await loadComments(false);
                // nextCursor = null;
                // await loadDetail(true);
            } catch (e) {
                showToast(e.message || 'Reply failed', 'error');
            } finally {
                btn.disabled = false;
            }
        }

        function render() {
            if (!detail) return;
            const root = document.getElementById('post');
            root.innerHTML = '';

            const p = detail.post || {};
            const uname = p.author?.display || 'User';
            const fallback = initialAvatar(uname, 40);
            const realAvatar = p.author?.id ? `/bff/user/avatar_by_id.php?id=${p.author.id}` : '';

            const card = document.createElement('div');
            card.className = 'post-card';
            card.innerHTML = `
      <div class="post-head">
        <img class="avatar" src="${fallback}" data-real="${realAvatar}" alt="${escapeHtml(uname)}"/>
        <div class="meta">
          <div class="uname">
              ${escapeHtml(uname)}
          </div>
          <div class="muted">${timeAgo(p.created_at)}</div>
        </div>
      </div>
      <div class="content">${escapeHtml(p.content || '')}</div>

      ${canPost ? `
      <div class="reply-composer">
        <div class="row">
          <textarea id="reply-ta" class="grow" placeholder="Write a reply..." style="min-height:64px; border:1px solid #d0d7de; border-radius:10px; padding:8px; width:100%"></textarea>
        </div>
        <div class="row" style="margin-top:6px;">
          <button class="btn primary" id="reply-submit">Reply</button>
        </div>
      </div>` : ''}

      <div class="reply-list" id="reply-list"></div>
    `;
            root.appendChild(card);

            // 头像懒替换
            const img = card.querySelector('img.avatar[data-real]');
            if (img) {
                const real = img.getAttribute('data-real');
                if (real) {
                    const probe = new Image();
                    probe.onload = () => {
                        img.src = real;
                        img.removeAttribute('data-real');
                    };
                    probe.onerror = () => {};
                    probe.src = real;
                }
            }

            // 渲染评论
            const list = card.querySelector('#reply-list');
            const items = detail.comments || [];
            if (!items.length) {
                list.innerHTML = `<div class="muted">No replies yet.</div>`;
            } else {
                list.innerHTML = items.map(c => {
                    // 取用户 id
                    const userId = c.user?.id ?? c.user_id ?? 0;

                    // 显示的名字 = handle（优先用 user.handle / user_handle）
                    const handle = c.display_name;

                    const displayName = handle;  // 就直接用 handle 当显示名

                    const cavId = userId;
                    const cav   = cavId ? `/bff/user/avatar_by_id.php?id=${cavId}` : DEFAULT_AVATAR;
                    const ch    = c.created_at ?? c.createdAt;
                    return `
                        <div class="reply-item">
                            <div class="row" style="gap:10px;">
                            <img class="avatar" src="${cav}" onerror="this.onerror=null;this.src='${DEFAULT_AVATAR}'" alt="av" />
                            <div class="grow">
                                <div class="muted">
                                <span class="ir-unavailable ir-profile-unavailable" role="link" aria-disabled="true" title="Coming soon">${escapeHtml(displayName)} <small class="ir-unavailable-badge">Coming soon</small></span>
                                · ${timeAgo(ch)}
                                </div>
                                <div class="content">${escapeHtml(c.content || '')}</div>
                            </div>
                            </div>
                        </div>`;
                }).join('');
            }

            // “加载更多”
            const bar = document.getElementById('detail-actions');
            bar.style.display = hasMore ? 'block' : 'none';
        }

        // 事件
        document.addEventListener('click', async (e) => {
            if (e.target && e.target.id === 'load-more-replies') {
                e.target.disabled = true;
                try {
                    await loadComments(true);   // append = true，加载下一页
                } catch (err) {
                    showToast(err.message || 'Load failed', 'error');
                } finally {
                    e.target.disabled = false;
                }
            }
            // if (e.target && e.target.id === 'load-more-replies') {
            //     e.target.disabled = true;
            //     try {
            //         await loadDetail(false);
            //     } catch (err) {
            //         showToast(err.message || 'Load failed', 'error');
            //     } finally {
            //         e.target.disabled = false;
            //     }
            // }

            if (e.target && e.target.id === 'reply-submit') {
                await submitReply();
            }
        });

        // 启动
        (async function bootstrap() {
            await whoami();
            // await loadDetail(true);
            // 1) 拉帖子详情
            await loadPostOnce();

            // 2) 拉第一页评论
            await loadComments(false);

            if (hasMore) document.getElementById('detail-actions').style.display = 'block';
        })();
    })();
</script>

<?php require dirname(__DIR__, 3) . '/app/Views/_layout_footer.php'; ?>