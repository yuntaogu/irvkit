// 社交插件的轻 JS：Like / Repost（乐观） + Share（Web Share / 复制）
export function initSocial(opts) {
  const feed = document.querySelector('#feed');
  if (!feed) return;

  // Like / Repost：乐观更新 → 调 BFF → 失败回滚
  feed.addEventListener('click', async (e) => {
    const btn = e.target.closest('.iconbtn');
    if (!btn) return;
    const post = btn.closest('[data-post-id]');
    const id = post?.dataset.postId;
    if (!id) return;

    // Like
    if (btn.classList.contains('like')) {
      const countEl = btn.querySelector('[data-like-count]');
      const pressed = btn.getAttribute('aria-pressed') === 'true';
      // 乐观
      btn.setAttribute('aria-pressed', (!pressed).toString());
      countEl.textContent = String((+countEl.textContent || 0) + (pressed ? -1 : +1));
      try {
        await fetch(opts.likeUrl + '?id=' + encodeURIComponent(id) + '&like=' + (!pressed), { method:'POST' });
      } catch {
        // 回滚
        btn.setAttribute('aria-pressed', pressed.toString());
        countEl.textContent = String((+countEl.textContent || 0) + (pressed ? +1 : -1));
      }
      return;
    }

    // Repost
    if (btn.classList.contains('repost')) {
      const countEl = btn.querySelector('[data-repost-count]');
      const old = +countEl.textContent || 0;
      countEl.textContent = String(old + 1);
      try {
        await fetch(opts.repostUrl + '?id=' + encodeURIComponent(id), { method:'POST' });
      } catch {
        countEl.textContent = String(old); // 回滚
      }
      return;
    }

    // Share：优先 Web Share，其次复制链接
    if (btn.classList.contains('share')) {
      const url = btn.getAttribute('data-share-url') || location.href;
      try {
        if (navigator.share) {
          await navigator.share({ title: document.title, url });
        } else if (navigator.clipboard) {
          await navigator.clipboard.writeText(url);
          btn.classList.add('ok'); setTimeout(()=>btn.classList.remove('ok'), 800);
        } else {
          prompt('Copy this link:', url);
        }
      } catch {/* 用户取消 */}
      return;
    }
  });

  // 加载更多（模拟返回 HTML 片段）
  const loadMore = document.querySelector('#load-more');
  if (loadMore) {
    loadMore.addEventListener('click', async () => {
      loadMore.disabled = true;
      const r = await fetch(opts.feedUrl + '?cursor=' + Date.now(), { headers: { 'X-Partial':'items' } });
      if (r.ok) {
        const html = await r.text();
        feed.insertAdjacentHTML('beforeend', html);
      }
      loadMore.disabled = false;
    });
  }
}


// /assets/js/social-common.js
(function (global) {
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

    const DEFAULT_AVATAR = '/assets/avatar_default.png';

    // 取首字母
    function firstChar(name) {
        if (!name) return 'U';
        const m = String(name).trim().replace(/^@/, '').match(/[A-Za-z0-9]/);
        return m ? m[0].toUpperCase() : 'U';
    }

    // A-Z / 0-9 映射到 0..35
    function initialIndex(ch) {
        if (ch >= 'A' && ch <= 'Z') return ch.charCodeAt(0) - 65;
        if (ch >= '0' && ch <= '9') return 26 + (ch.charCodeAt(0) - 48);
        return 0;
    }

    function colorForInitial(ch) {
        return INITIAL_PALETTE[initialIndex(ch)] || INITIAL_PALETTE[0];
    }

    // 首字母圆形 SVG
    function initialAvatar(name, size = 40) {
        const ch = firstChar(name);
        const fill = colorForInitial(ch);
        const font = Math.round(size * 0.5);
        const svg =
            `<svg xmlns='http://www.w3.org/2000/svg' width='${size}' height='${size}'>
               <circle cx='${size/2}' cy='${size/2}' r='${(size/2)-1}' fill='${fill}' />
               <text x='50%' y='50%' dy='0.35em' text-anchor='middle'
                     font-family='-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,Helvetica,Arial'
                     font-size='${font}' fill='#fff'>${ch}</text>
             </svg>`;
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
        let diff = Math.floor((Date.now() - t) / 1000);
        if (diff < 0) diff = 0;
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

    // 底部 snackbar 风格 toast
    function showToast(msg, type = 'info', duration = 2200) {
        const el = document.getElementById('toast');
        if (!el) return;

        el.textContent = msg;
        el.className = type + ' show';

        clearTimeout(el._timer);
        el._timer = setTimeout(() => {
            el.className = '';
        }, duration);
    }

    // 通用 API 封装（保持原逻辑）
    async function api(path, opt = {}) {
        const res = await fetch(path, Object.assign({
            headers: { 'Content-Type': 'application/json' },
            cache: 'no-store'
        }, opt));

        const txt = await res.text();
        let data;
        try {
            data = JSON.parse(txt);
        } catch {
            data = { raw: txt };
        }

        if (!res.ok) {
            const msg = (data && (data.error || data.message)) || ('HTTP ' + res.status);
            throw Object.assign(new Error(msg), { status: res.status, data });
        }
        return data;
    }

    // whoami：只负责拿用户信息，不直接动页面
    async function whoami() {
        const me = {
            loggedIn: false,
            id: 0,
            handle: null,
            display: null,
            raw: null
        };

        try {
            const data = await api('/bff/auth/me.php');
            const uid = Number(data?.data?.id ?? data?.id ?? 0);
            if (uid > 0) {
                me.loggedIn = true;
                me.id       = uid;
                me.handle   = data.data?.handle ?? data.handle ?? null;
                me.display  = data.data?.display_name ?? data.display_name ?? null;
                me.raw      = data;
            }
        } catch {
            me.loggedIn = false;
        }

        return me;
    }

    // 给 Sign in / Sign up 链接加上 next 参数（通用）
    function applyAuthLinks() {
        const next = encodeURIComponent(location.pathname + location.search);
        const loginUrl  = `/login?next=${next}`;
        const signupUrl = `/register?next=${next}`;

        const signInA = document.getElementById('signin-link');
        const signUpA = document.getElementById('signup-link');

        if (signInA) signInA.href = loginUrl;
        if (signUpA) signUpA.href = signupUrl;

        return { loginUrl, signupUrl };
    }

    global.SOCIAL = {
        INITIAL_PALETTE,
        DEFAULT_AVATAR,
        firstChar,
        initialIndex,
        colorForInitial,
        initialAvatar,
        escapeHtml,
        timeAgo,
        showToast,
        api,
        whoami,
        applyAuthLinks
    };
})(window);