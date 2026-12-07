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

// Shrink chosen cover images in the browser (max 1280px, JPEG) before upload.
document.querySelectorAll('input[data-cover]').forEach((input) => {
    input.addEventListener('change', () => {
        const file = input.files && input.files[0];
        if (!file || !window.DataTransfer || !file.type.startsWith('image/')) return;
        const img = new Image();
        img.onload = () => {
            const scale = Math.min(1, 1280 / img.width);
            const c = document.createElement('canvas');
            c.width = Math.round(img.width * scale);
            c.height = Math.round(img.height * scale);
            c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
            c.toBlob((blob) => {
                if (!blob) return;
                const dt = new DataTransfer();
                dt.items.add(new File([blob], 'cover.jpg', { type: 'image/jpeg' }));
                input.files = dt.files;
            }, 'image/jpeg', 0.82);
            URL.revokeObjectURL(img.src);
        };
        img.src = URL.createObjectURL(file);
    });
});

// Password show/hide + strength meter.
document.querySelectorAll('[data-pw]').forEach((b) => b.addEventListener('click', () => {
    const i = b.parentElement.querySelector('input');
    i.type = i.type === 'password' ? 'text' : 'password';
}));
document.querySelectorAll('[data-meter]').forEach((m) => {
    const i = m.parentElement.querySelector('input[type=password], input[type=text]');
    i.addEventListener('input', () => {
        const v = i.value;
        let s = 0;
        if (v.length >= 8) s++;
        if (/[a-z]/.test(v) && /[A-Z]/.test(v)) s++;
        if (/\d/.test(v)) s++;
        if (/[^A-Za-z0-9]/.test(v) || v.length >= 12) s++;
        m.dataset.s = v ? s || 1 : 0;
    });
});

// Drag & drop file fields with preview.
document.querySelectorAll('[data-dz]').forEach((dz) => {
    const input = dz.querySelector('input[type=file]');
    const empty = dz.querySelector('.dz-empty');
    const box = dz.querySelector('.dz-file');
    const show = () => {
        const f = input.files && input.files[0];
        dz.classList.toggle('has-file', !!f);
        empty.hidden = !!f;
        box.hidden = !f;
        if (!f) return;
        dz.querySelector('.dz-name').textContent = f.name;
        dz.querySelector('.dz-size').textContent = f.size > 1048576 ? (f.size / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(f.size / 1024)) + ' KB';
        const t = dz.querySelector('.dz-thumb');
        if (!t) return;
        if (t.dataset.u) URL.revokeObjectURL(t.dataset.u);
        t.dataset.u = t.src = URL.createObjectURL(f);
    };
    input.addEventListener('change', show);
    ['dragenter', 'dragover'].forEach((e) => dz.addEventListener(e, () => dz.classList.add('is-over')));
    ['dragleave', 'drop'].forEach((e) => dz.addEventListener(e, () => dz.classList.remove('is-over')));
    dz.querySelector('.dz-clear').addEventListener('click', () => { input.value = ''; show(); });
});
