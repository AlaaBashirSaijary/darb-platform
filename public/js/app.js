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
