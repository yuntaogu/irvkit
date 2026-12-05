// nav.js —— mobile drawer + focus management
export function initNav() {
  const btn = document.querySelector('.nk-hamburger');
  const drawer = document.querySelector('#nk-mobile-menu');
  if (!btn || !drawer) return;

  const panel = drawer.querySelector('.nk-drawer__panel');
  const closeBtn = drawer.querySelector('.nk-drawer__close');
  const backdrop = drawer.querySelector('.nk-drawer__backdrop');

  const open = () => {
    drawer.hidden = false;
    btn.setAttribute('aria-expanded', 'true');
    closeBtn.focus();
    document.body.style.overflow = 'hidden';
  };
  const close = () => {
    drawer.hidden = true;
    btn.setAttribute('aria-expanded', 'false');
    document.body.style.overflow = '';
    btn.focus();
  };

  btn.addEventListener('click', open);
  closeBtn.addEventListener('click', close);
  // Close the drawer after choosing a destination, including an in-page anchor.
  drawer.querySelectorAll('a').forEach(link => link.addEventListener('click', close));
  backdrop.addEventListener('click', close);
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !drawer.hidden) close(); });

  // trap focus minimal
  drawer.addEventListener('keydown', (e) => {
    if (e.key !== 'Tab') return;
    const focusables = panel.querySelectorAll('a,button,input,select,textarea,[tabindex]:not([tabindex="-1"])');
    const first = focusables[0], last = focusables[focusables.length - 1];
    if (e.shiftKey && document.activeElement === first) { last.focus(); e.preventDefault(); }
    else if (!e.shiftKey && document.activeElement === last) { first.focus(); e.preventDefault(); }
  });
}