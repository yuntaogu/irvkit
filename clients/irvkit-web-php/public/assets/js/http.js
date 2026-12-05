import { showLoading, hideLoading, withButtonLoading } from './loading.js';

/** 从 <meta name="csrf-token"> 读取 CSRF（在 PHP 模板里输出，见下方） */
function getCsrf() {
  return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

/** 基础 fetch，带超时、全屏loading、按钮loading、自动JSON解析与错误抛出 */
export async function request(url, {
  method = 'GET',
  headers = {},
  body = undefined,
  expect = 'json',           // 'json' | 'text' | 'blob'
  showGlobalLoading = true,  // 全屏 Loading
  loadingButton = null,      // 传入一个按钮元素则显示按钮级 loading
  timeoutMs = 15000,         // 超时
  retries = 0,               // 重试次数（网络/超时触发）
  retryBaseDelay = 400,      // 初始退避
} = {}) {

  const controller = new AbortController();
  const timer = setTimeout(() => controller.abort(new Error('Request timeout')), timeoutMs);

  const doOnce = async () => {
    try {
      showGlobalLoading && showLoading();
      withButtonLoading(loadingButton, true);

      const res = await fetch(url, {
        method,
        headers: {
          'X-CSRF-Token': getCsrf(),      // PHP 服务端校验
          ...headers,
        },
        body,
        credentials: 'include',           // 如需携带 Cookie
        signal: controller.signal,
      });

      if (res.status === 401) {
        // 统一处理未登录（可跳转登录页或弹窗）
        throw new Error('Unauthorized (401)');
      }
      if (!res.ok) {
        const text = await res.text().catch(()=>'');
        const msg = text || `HTTP ${res.status}`;
        throw new Error(msg);
      }

      if (expect === 'json') return await res.json();
      if (expect === 'blob') return await res.blob();
      return await res.text();

    } finally {
      clearTimeout(timer);
      showGlobalLoading && hideLoading();
      withButtonLoading(loadingButton, false);
    }
  };

  // 重试包装（仅对网络错误/超时）
  for (let i = 0; ; i++) {
    try {
      return await doOnce();
    } catch (err) {
      const retriable = (err?.name === 'AbortError') || /NetworkError|Failed to fetch/i.test(String(err));
      if (i < retries && retriable) {
        const delay = retryBaseDelay * Math.pow(2, i);
        await new Promise(r => setTimeout(r, delay));
        continue;
      }
      throw err;
    }
  }
}

/** 便捷：JSON 请求 */
export function jsonRequest(url, { method = 'POST', data = {}, ...rest } = {}) {
  return request(url, {
    method,
    headers: { 'Content-Type': 'application/json', ...(rest.headers||{}) },
    body: JSON.stringify(data),
    ...rest,
  });
}

/** 便捷：URL Encoded 表单（适合传统 PHP 接口） */
export function formRequest(url, { method = 'POST', data = {}, ...rest } = {}) {
  const params = new URLSearchParams();
  Object.entries(data).forEach(([k,v]) => params.append(k, v ?? ''));
  return request(url, {
    method,
    headers: { 'Content-Type': 'application/x-www-form-urlencoded', ...(rest.headers||{}) },
    body: params.toString(),
    ...rest,
  });
}

/** 便捷：文件上传（multipart/form-data）
 * 注意：fetch 不提供上传进度。若需要**实时进度条**，见下方 XHR 版本。
 */
export function uploadRequest(url, { data = {}, files = {}, ...rest } = {}) {
  const form = new FormData();
  Object.entries(data).forEach(([k,v]) => form.append(k, v ?? ''));
  Object.entries(files).forEach(([k,file]) => file && form.append(k, file));
  return request(url, { method: 'POST', body: form, ...rest });
}

/** 如果需要“上传进度条”，用 XHR（保留同样的 CSRF/按钮Loading 体验） */
export function uploadWithProgress(url, { data = {}, files = {}, onProgress = () => {}, loadingButton = null } = {}) {
  return new Promise((resolve, reject) => {
    const xhr = new XMLHttpRequest();
    const form = new FormData();
    Object.entries(data).forEach(([k,v]) => form.append(k, v ?? ''));
    Object.entries(files).forEach(([k,file]) => file && form.append(k, file));

    withButtonLoading(loadingButton, true);
    showLoading();

    xhr.open('POST', url, true);
    xhr.setRequestHeader('X-CSRF-Token', getCsrf());
    xhr.upload.onprogress = (e) => {
      if (e.lengthComputable) onProgress(Math.round((e.loaded/e.total)*100));
    };
    xhr.onload = () => {
      withButtonLoading(loadingButton, false); hideLoading();
      if (xhr.status >= 200 && xhr.status < 300) {
        try { resolve(JSON.parse(xhr.responseText)); }
        catch { resolve(xhr.responseText); }
      } else {
        reject(new Error(xhr.responseText || `HTTP ${xhr.status}`));
      }
    };
    xhr.onerror = () => { withButtonLoading(loadingButton, false); hideLoading(); reject(new Error('Network error')); };
    xhr.send(form);
  });
}

export async function postJSON(url, data, csrfToken) {
  const res = await fetch(url, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      ...(csrfToken ? { 'X-CSRF-Token': csrfToken } : {}),
    },
    body: JSON.stringify(data),
    credentials: 'same-origin',
  });
  let json = null;
  try { json = await res.json(); } catch {}
  return { res, json };
}