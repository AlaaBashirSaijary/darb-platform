// Mobile nav toggle
document.querySelectorAll('[data-nav-toggle]').forEach((btn) => {
  btn.addEventListener('click', () => {
    const open = document.getElementById(btn.getAttribute('aria-controls')).classList.toggle('open');
    btn.setAttribute('aria-expanded', String(open));
  });
});

// PWA: register service worker
if ('serviceWorker' in navigator) {
  window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
}

// PWA: install prompt (Android/Chrome/Edge). iOS: use Share > Add to Home Screen.
let deferredPrompt = null;
const installButtons = document.querySelectorAll('[data-install]');
window.addEventListener('beforeinstallprompt', (e) => {
  e.preventDefault();
  deferredPrompt = e;
  installButtons.forEach((b) => (b.hidden = false));
});
installButtons.forEach((b) =>
  b.addEventListener('click', async () => {
    if (!deferredPrompt) return;
    deferredPrompt.prompt();
    await deferredPrompt.userChoice;
    deferredPrompt = null;
    installButtons.forEach((x) => (x.hidden = true));
  })
);
window.addEventListener('appinstalled', () => installButtons.forEach((x) => (x.hidden = true)));

// Theme toggle: explicit choice is remembered; otherwise the system preference applies.
document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
  btn.addEventListener('click', () => {
    const root = document.documentElement;
    const current = root.getAttribute('data-theme') || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
    const next = current === 'dark' ? 'light' : 'dark';
    root.setAttribute('data-theme', next);
    try { localStorage.setItem('darb-theme', next); } catch (e) {}
  });
});

// Dropdown menus (language): close on outside click or Escape.
document.addEventListener('click', (e) => {
  document.querySelectorAll('details[data-menu][open]').forEach((d) => { if (!d.contains(e.target)) d.removeAttribute('open'); });
});
document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape') document.querySelectorAll('details[data-menu][open]').forEach((d) => d.removeAttribute('open'));
});
