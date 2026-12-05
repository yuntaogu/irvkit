<?php
$title = "Delete Account · " . AppInfo::siteName();
$pageClass = 'ir-delete';
include __DIR__ . '/_layout_header.php';
?>
<div class="ir-kicker">ACCOUNT MANAGEMENT</div>
<h1 class="nk-h1">Delete your account</h1>
<p class="ir-lead">Review what happens before permanently removing your account.</p>

<div class="nk-card nk-danger-zone">
  <p>
    Deleting your account is <strong>permanent</strong> and cannot be undone. Once you confirm:
  </p>
  <ul>
    <li>Your profile, avatar, and bio will be permanently removed.</li>
    <li>All posts, likes, and comments will be deleted.</li>
    <li>You will lose access to any premium or saved content.</li>
    <li>You can register again later, but previous data cannot be recovered.</li>
  </ul>
  <p class="nk-muted">
    If you just want a break, consider signing out instead.
  </p>
</div>

<div class="nk-card nk-danger-zone">
  <form id="deleteForm" class="nk-form nk-form--stack">
    <label>
      Type <strong>DELETE</strong> to confirm:
      <input id="confirmInput" class="nk-input" type="text" required placeholder="DELETE" autocomplete="off">
    </label>

    <label style="display:flex;gap:.5rem;align-items:center;margin:.75rem 0">
      <input id="ackCheckbox" type="checkbox" required>
      <span>I understand this action cannot be undone.</span>
    </label>

    <fieldset disabled class="ir-unavailable-control" aria-label="Coming soon"><button id="btnDelete" type="submit" class="nk-btn nk-btn--danger" disabled aria-disabled="true" title="Coming soon">Permanently delete my account <small class="ir-unavailable-badge">Coming soon</small></button></fieldset>
    <div id="deleteMsg" class="nk-msg" role="status" aria-live="polite"></div>
  </form>
</div>

<style>
  .nk-danger-zone{border:1px solid #fecaca;background:#fff;padding:1.5rem;border-radius:8px;margin-top:1rem}
  .nk-btn--danger{background:#ef4444;color:#fff;border-color:#ef4444}
  .nk-btn--danger:hover{filter:brightness(.9)}
  .nk-muted{color:#6b7280}
</style>

<script type="module">
  const form   = document.getElementById('deleteForm');
  const msg    = document.getElementById('deleteMsg');
  const btn    = document.getElementById('btnDelete');
  const input  = document.getElementById('confirmInput');
  const ack    = document.getElementById('ackCheckbox');

  function csrf() {
    return document.querySelector('meta[name="csrf-token"]')?.content || '';
  }
  function show(t, ok=false){
    msg.textContent = t || '';
    msg.style.color = ok ? '#16a34a' : '#dc2626';
  }

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    show('');

    if (input.value.trim() !== 'DELETE') {
      show('Please type DELETE to confirm.');
      input.focus();
      return;
    }
    if (!ack.checked) {
      show('Please acknowledge this action cannot be undone.');
      ack.focus();
      return;
    }

    btn.disabled = true;

    try {
      // If your BFF accepts DELETE (recommended):
      const res = await fetch('/bff/delete_account.php', {
        method: 'DELETE',
        credentials: 'same-origin',
        headers: {
          'Accept': 'application/json',
          'X-CSRF-Token': csrf(),
        }
      });

      let data = {};
      try { data = await res.json(); } catch {}

      if (res.status === 401) {
        show('You need to sign in first.');
        setTimeout(() => location.href = '/login', 900);
        return;
      }

      if (res.ok && data.ok) {
        show('Your account has been deleted. Redirecting…', true);
        setTimeout(() => (location.href = '/'), 1200);
      } else {
        show(data.error || 'Failed to delete account.');
      }
    } catch (_) {
      show('Network error. Please try again.');
    } finally {
      btn.disabled = false;
    }
  });
</script>

<?php include __DIR__ . '/_layout_footer.php'; ?>