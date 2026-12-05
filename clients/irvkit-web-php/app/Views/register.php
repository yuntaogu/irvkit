<?php
// --- add: make nk_csrf_token() available & session on ---
require_once dirname(__DIR__) . '/../public/bff/_common.php';
nk_start_session();
$__csrf = nk_csrf_token();

$title = "Register · " . AppInfo::siteName();
$pageClass = 'ir-register';
include __DIR__ . '/_layout_header.php';
?>

<section class="nk-register">
    <!-- Left column: list -->
    <div class="nk-register__left">
        <div class="ir-kicker">MAKE YOURSELF AT HOME</div><h1 class="nk-h1">Create your account</h1><p class="ir-lead">Join Irvkit with your email and a password.</p>

        <form id="registerForm" class="nk-form nk-form--stack" novalidate>
            <div class="nk-field">
                <label class="nk-label" for="email">Email</label>
                <input id="email" class="nk-input" name="email" type="email" required maxlength="255" placeholder="you@example.com" autocomplete="email">
                <!-- Error information -->
                <small id="emailErr" class="nk-field-err" aria-live="polite"></small>
            </div>

            <div class="nk-field">
                <label class="nk-label" for="pwd">Password</label>
                <input id="pwd" class="nk-input" name="password" type="password" minlength="8" required
                    autocomplete="new-password" placeholder="At least 8 characters">
                <div id="pwdMeter" class="nk-strength" hidden aria-hidden="true" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
                    <div id="pwdBar" class="nk-strength__bar"></div>
                </div>
                <small class="nk-hint">Use letters, numbers and symbols. Longer is stronger.</small>
                <!-- Error information -->
                <small id="pwdErr" class="nk-field-err" aria-live="polite"></small>
            </div>

            <div class="nk-field">
                <label class="nk-label" for="pwd2">Confirm password</label>
                <input id="pwd2" class="nk-input" name="password_confirm" type="password" minlength="8" required
                    autocomplete="new-password" placeholder="Re-enter password">
                <div id="matchTip" class="nk-tip" aria-live="polite"></div>
            </div>

            <label class="nk-check">
                <input type="checkbox" id="agree" required>
                <span>I agree to the <span class="ir-unavailable " role="link" aria-disabled="true" title="Coming soon">Terms <small class="ir-unavailable-badge">Coming soon</small></span> and <span class="ir-unavailable " role="link" aria-disabled="true" title="Coming soon">Privacy Policy <small class="ir-unavailable-badge">Coming soon</small></span>.</span>
            </label>

            <button id="btnRegister" class="nk-btn nk-btn--primary" type="submit" disabled>Create account</button>
            <p class="nk-muted">Already have an account? <a href="/login">Sign in</a></p>
            <div id="regMsg" class="nk-msg" aria-live="polite"></div>
            <input type="hidden" name="_csrf" id="_csrf" value="<?= htmlspecialchars(nk_csrf_token(), ENT_QUOTES) ?>">
            <div id="formError" class="nk-error" aria-live="polite"></div>
        </form>

    </div>
    <aside class="ir-register-providers" aria-labelledby="providers-title">
        <div class="ir-kicker">OTHER SIGN-IN OPTIONS</div>
        <h2 id="providers-title">Use another account</h2>
        <div class="nk-social-auth nk-social-auth--below">
            <button class="nk-btn nk-btn--oauth nk-btn--google" data-oauth="google" type="button" disabled aria-disabled="true" aria-label="Google sign-in, coming soon" title="Coming soon">
                <img src="/assets/icons/google.svg" alt="" class="nk-logo"><span>Continue with Google</span><small class="ir-oauth-unavailable">Coming soon</small>
            </button>
            <button class="nk-btn nk-btn--oauth nk-btn--apple" data-oauth="apple" type="button" disabled aria-disabled="true" aria-label="Apple sign-in, coming soon" title="Coming soon">
                <img src="/assets/icons/apple.svg" alt="" class="nk-logo"><span>Continue with Apple</span><small class="ir-oauth-unavailable">Coming soon</small>
            </button>
            <button class="nk-btn nk-btn--oauth nk-btn--github" data-oauth="github" type="button" disabled aria-disabled="true" aria-label="GitHub sign-in, coming soon" title="Coming soon">
                <img src="/assets/icons/github.svg" alt="" class="nk-logo"><span>Continue with GitHub</span><small class="ir-oauth-unavailable">Coming soon</small>
            </button>
        </div>
    </aside>

</section>

<style>
    /* ===== Two columns layout: forms are at left, text at right. ===== */
    .nk-register {
        display: grid;
        grid-template-columns: minmax(420px, 560px) 1fr;
        gap: 3rem;
        align-items: start;
    }

    .nk-register__left {
        min-width: 0;
    }

    .nk-register__right {
        display: flex;
        align-items: center;
        justify-content: center;
        min-height: 360px;
    }

    /* Right vision */
    .nk-hero {
        max-width: 520px;
        padding: 2rem 2.5rem;
        border-radius: 16px;
        background: radial-gradient(1200px 500px at 20% -10%, rgba(59, 130, 246, .10), transparent 60%),
            radial-gradient(900px 400px at 120% 110%, rgba(16, 185, 129, .12), transparent 60%), #fff;
        box-shadow: 0 8px 30px rgba(0, 0, 0, .04);
    }

    .nk-hero__title {
        font-size: 2.2rem;
        line-height: 1.25;
        font-weight: 800;
        color: #111827;
        margin: 0 0 .75rem;
    }

    .nk-hero__desc {
        font-size: 1.05rem;
        line-height: 1.7;
        color: #374151;
        margin: 0;
    }

    :root {
        --space-4: 4px;
        --space-8: 8px;
        --space-12: 12px;
        --space-16: 16px;
        --space-24: 24px;
        --space-32: 32px;
    }

    .nk-form--stack .nk-field {
        margin-bottom: var(--space-16);
    }

    .nk-label {
        display: block;
        margin: 0 0 var(--space-8);
        font-weight: 600;
    }

    .nk-input {
        width: 100%;
    }

    .nk-check {
        display: flex;
        gap: var(--space-8);
        align-items: flex-start;
        margin: var(--space-16) 0 var(--space-8);
    }

    .nk-btn--primary {
        margin-top: var(--space-8);
    }

    .nk-muted {
        margin-top: var(--space-16);
    }

    .nk-field-err {
        color: #dc2626;
        display: block;
        margin-top: 6px;
        min-height: 1em
    }

    /* Strength bar */
    .nk-strength {
        position: relative;
        height: 6px;
        background: #e5e7eb;
        border-radius: 999px;
        overflow: hidden;
        margin: var(--space-8) 0;
    }

    .nk-strength__bar {
        position: absolute;
        left: 0;
        top: 0;
        height: 100%;
        width: 0%;
        background: #ef4444;
        transition: width .25s ease, background .25s ease;
        pointer-events: none;
    }

    /* Tips */
    .nk-tip {
        font-size: .875rem;
        margin-top: var(--space-8);
    }

    .nk-tip.ok {
        color: #16a34a
    }

    .nk-tip.err {
        color: #dc2626
    }

    /* Divider */
    .nk-divider {
        display: flex;
        align-items: center;
        gap: var(--space-12);
        margin: var(--space-24) 0;
    }

    .nk-divider::before,
    .nk-divider::after {
        content: "";
        flex: 1;
        height: 1px;
        background: var(--nk-border, #e5e7eb);
    }

    /* OAuth buttons */
    .nk-social-auth--below {
        display: flex;
        flex-wrap: wrap;
        gap: var(--space-16);
        justify-content: center;
    }

    .nk-btn--oauth {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: .75rem;
        height: 56px;
        min-width: 280px;
        padding: 0 1.5rem;
        border-radius: 12px;
        border: 1px solid #d1d5db;
        background: #fff;
        color: #111;
        font-size: 1rem;
        font-weight: 600;
        line-height: 1.2;
        cursor: pointer;
        transition: background .2s, box-shadow .2s;
    }

    .nk-btn--oauth:hover {
        background: #f9fafb;
        box-shadow: 0 1px 3px rgba(0, 0, 0, .06);
    }

    .nk-btn--oauth:active {
        background: #f3f4f6;
        box-shadow: inset 0 1px 2px rgba(0, 0, 0, .1);
    }

    .nk-btn--oauth:focus {
        outline: none;
    }

    .nk-btn--oauth:focus-visible {
        box-shadow: 0 0 0 4px rgba(59, 130, 246, .25);
        background: #fff;
    }

    .nk-btn--google .nk-logo {
        width: 24px;
        height: 24px;
    }

    .nk-btn--apple .nk-logo,
    .nk-btn--github .nk-logo {
        width: 22px;
        height: 22px;
    }

    /* Disabled submit look */
    .nk-btn--primary[disabled] {
        opacity: .6;
        cursor: not-allowed;
        box-shadow: none !important;
    }

    /* 响应式 */
    @media (max-width: 960px) {
        .nk-register {
            grid-template-columns: 1fr;
            gap: 2rem;
        }

        .nk-register__right {
            min-height: auto;
        }
    }
</style>

<script type="module">
import { postJSON } from '/assets/js/http.js';

/* ---------- Dom refs ---------- */
const form      = document.getElementById('registerForm');
const email     = document.getElementById('email');
const pwd       = document.getElementById('pwd');
const pwd2      = document.getElementById('pwd2');
const agree     = document.getElementById('agree');
const btn       = document.getElementById('btnRegister');
const msg       = document.getElementById('regMsg');
const matchTip  = document.getElementById('matchTip');
const pwdBar    = document.getElementById('pwdBar');
const pwdMeter  = document.getElementById('pwdMeter');
const emailErr  = document.getElementById('emailErr');
const pwdErr    = document.getElementById('pwdErr');
const formError = document.getElementById('formError');

let submitting = false; 

/* ---------- Helpers ---------- */
function getCsrf() {
  return document.getElementById('_csrf')?.value || '';
}

function setFieldError(el, box, text='') {
  if (box) box.textContent = text;
  if (el)  el.classList.toggle('nk-input--invalid', !!text);
}

function showFormError(text='') {
  if (!formError) return;
  formError.textContent = text || '';
}

/* ---------- Password strength ---------- */
function strengthScore(s){
  let n=0; if(s.length>=8)n++; if(/[A-Z]/.test(s))n++; if(/[a-z]/.test(s))n++; if(/\d/.test(s))n++; if(/[^A-Za-z0-9]/.test(s))n++;
  return Math.min(n,5);
}
function renderStrength(){
  const s = strengthScore(pwd.value);
  const pct = [0,20,40,60,80,100][s];
  const clr = ['#ef4444','#ef4444','#f59e0b','#f59e0b','#10b981','#16a34a'][s];
  pwdBar.style.width = pct + '%';
  pwdBar.style.backgroundColor = clr;
  pwdMeter.setAttribute('aria-valuenow', pct);
}

/* ---------- Confirm match ---------- */
function passwordsMatch(){
  if(!pwd.value || !pwd2.value){
    matchTip.textContent=''; matchTip.className='nk-tip';
    return false;
  }
  const ok = pwd.value === pwd2.value;
  matchTip.textContent = ok ? '' : 'Passwords do not match';
  matchTip.className = 'nk-tip ' + (ok ? 'ok' : 'err');
  return ok;
}

/* ---------- Submit availability ---------- */
function updateSubmitState(){
  const ok = agree.checked && form.checkValidity() && passwordsMatch();
  btn.disabled = !ok;
}

/* ---------- Events ---------- */
['input','change','keyup','paste','blur'].forEach(ev=>{
  pwd.addEventListener(ev, ()=>{ renderStrength(); updateSubmitState(); });
});
['input','change','keyup','paste','blur'].forEach(ev=>{
  pwd2.addEventListener(ev, updateSubmitState);
});
[email, agree].forEach(el=>{
  el.addEventListener('input', updateSubmitState);
  el.addEventListener('change', updateSubmitState);
});

/* ---------- Init ---------- */
renderStrength();
updateSubmitState();

/* ---------- Submit ---------- */
form.addEventListener('submit', async (e)=>{
  e.preventDefault();
  if (btn.disabled || submitting) return;
  submitting = true;

  // 清空提示
  showFormError('');
  msg.textContent = ''; msg.style.color = '';
  setFieldError(email, emailErr, '');
  setFieldError(pwd,   pwdErr,   '');

  const data = Object.fromEntries(new FormData(form).entries());
  delete data.password_confirm;

  btn.disabled = true;

  try {
    const { res, json } = await postJSON('/bff/auth/register.php', data, getCsrf());

    if (!res.ok || !json || json.ok === false) {
      const fields = json?.fields || null;
      if (fields) {
        if (fields.email) setFieldError(email, emailErr, fields.email);
        if (fields.password) setFieldError(pwd,   pwdErr,   fields.password);
      }

      const text = (json && (json.error || json.message))
        ? String(json.error || json.message)
        : `HTTP ${res.status}`;
      showFormError(text);
      return;
    }

    // 成功
    msg.textContent = json.message || 'Account created. Redirecting…';
    msg.style.color = '#16a34a';
    setTimeout(()=> location.href = json.redirect || json.data?.redirect || '/', 600);
  } catch (err) {
    showFormError(err?.message || 'Network error');
  } finally {
    // 只在勾选协议且表单仍有效时再开启按钮
    submitting = false;
    updateSubmitState();
  }
});

/* ---------- OAuth ---------- */
document.querySelectorAll('[data-oauth]').forEach(b=>{
  b.addEventListener('click', ()=>{
    const p = b.getAttribute('data-oauth');
    location.href = `/bff/oauth_begin.php?provider=${encodeURIComponent(p)}`;
  });
});
</script>

<?php include __DIR__ . '/_layout_footer.php'; ?>