// delete_account.js (example)
const token = document.querySelector('meta[name="csrf-token"]')?.content || '';

const res = await fetch('/bff/user/delete_account.php', {
  method: 'DELETE',
  credentials: 'same-origin',
  headers: {
    'Accept': 'application/json',
    'X-CSRF-Token': token
  }
});
const j = await res.json();
if (res.ok && j.ok) {
  location.href = '/';
} else {
  alert(j.error || 'Failed to delete account.');
}