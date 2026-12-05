export function showLoading() {
  document.getElementById('nkLoading')?.classList.add('is-active');
}
export function hideLoading() {
  document.getElementById('nkLoading')?.classList.remove('is-active');
}

/** 给某个按钮加/去除loading态 */
export function withButtonLoading(btn, on) {
  if (!btn) return;
  if (on) { btn.classList.add('btn-loading'); btn.disabled = true; }
  else    { btn.classList.remove('btn-loading'); btn.disabled = false; }
}