/**
 * errors.js — 统一错误提示渲染模块
 * ---------------------------------
 * 用法：
 *   import { renderError, clearError } from '/assets/js/errors.js';
 *   renderError('#formError', { error: 'Invalid email' });
 */

export function renderError(target, err, opts = {}) {
  // 允许传入选择器或元素
  const el = typeof target === 'string'
    ? document.querySelector(target)
    : target;

  // 若目标不存在，自动创建一个容器
  let box = el;
  if (!box) {
    box = document.createElement('div');
    box.id = 'formError';
    box.className = 'nk-error';
    document.querySelector('form')?.appendChild(box);
  }

  // 解析错误信息
  let message = normalizeError(err);
  if (!message) message = 'Something went wrong. Please try again.';

  // 应用样式
  box.textContent = message;
  box.className = 'nk-error' + (opts.inline ? ' nk-error--inline' : '');

  // 支持自动消失（可选）
  if (opts.autoHide) {
    setTimeout(() => clearError(box), opts.autoHide);
  }
}

export function clearError(target) {
  const el = typeof target === 'string'
    ? document.querySelector(target)
    : target;
  if (el) {
    el.textContent = '';
    el.className = 'nk-error';
  }
}

/**
 * 将任意错误对象/响应转换为友好文本
 */
function normalizeError(err) {
  if (!err) return '';

  // 如果是字符串
  if (typeof err === 'string') return err;

  // 如果是标准 JSON 响应
  if (err.error) return String(err.error);
  if (err.message) return String(err.message);
  if (err.status && err.statusText) return `HTTP ${err.status}: ${err.statusText}`;
  if (err.status) return `HTTP ${err.status}`;
  if (err.code) return `Error ${err.code}`;

  try {
    return JSON.stringify(err);
  } catch (_) {
    return String(err);
  }
}