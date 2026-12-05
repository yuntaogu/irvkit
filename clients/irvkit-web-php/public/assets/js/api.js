// /assets/js/api.js
// Small fetch helpers for BFF endpoints (JSON & upload)
// All requests include credentials, JSON parsing, and CSRF header.

function getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    if (meta?.content) return meta.content;
    const hid = document.querySelector('input[type="hidden"][name="_csrf"], #_csrf');
    return hid?.value || '';
}

async function parse(res) {
    let json = null;
    try { json = await res.json(); } catch { }
    return { ok: res.ok, status: res.status, json };
}

function withCsrf(headers = {}) {
    const t = getCsrfToken();
    return t ? { ...headers, 'X-CSRF-Token': t } : headers;
}

/** JSON GET */
export async function apiGet(url) {
    const res = await fetch(url, {
        method: 'GET',
        headers: withCsrf({ 'Accept': 'application/json' }),
        credentials: 'same-origin',
    });
    return parse(res);
}

/** JSON POST（可用 opts.method 覆盖为 PUT/DELETE 等） */
export async function apiPost(url, data = {}, opts = {}) {
    const method = (opts.method || 'POST').toUpperCase();
    const res = await fetch(url, {
        method,
        headers: withCsrf({
            'Accept': 'application/json',
            'Content-Type': 'application/json',
        }),
        body: data == null ? null : JSON.stringify(data),
        credentials: 'same-origin',
    });
    return parse(res);
}

/** Multipart 上传（用于头像等），data 必须是 FormData */
export async function apiUpload(url, formData) {
    if (!(formData instanceof FormData)) {
        throw new Error('apiUpload expects a FormData instance');
    }
    const res = await fetch(url, {
        method: 'POST',
        headers: withCsrf(), // 不要手动写 Content-Type，让浏览器带 boundary
        body: formData,
        credentials: 'same-origin',
    });
    return parse(res);
}
