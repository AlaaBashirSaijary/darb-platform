# درب (Darb)

منصة لتنظيم تدريبات أونلاين تفاعلية. المدرّب ينشئ تدريباً ويلصق رابط **Zoom** أو **Google Meet** الجاهز، والمتدرّب يحجز مقعده ثم ينضم بضغطة واحدة. متجاوبة مع كل الشاشات وقابلة للتثبيت على الجوال (PWA).

**التقنية:** Laravel 12 · PHP 8.3 · SQLite (افتراضياً) · Blade · CSS بلا خطوات بناء.

## التشغيل محلياً

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

حسابات تجريبية بعد الـ seed (كلمة المرور `password`):
`trainer@darb.test` (مدرّب) و `trainee@darb.test` (متدرّب).

## الاختبارات

```bash
php artisan test
```

يعمل نفس الأمر تلقائياً على GitHub Actions عند كل push (`.github/workflows/ci.yml`).

## تثبيت التطبيق على الجوال (PWA)

- **أندرويد (Chrome/Edge):** زر «تثبيت التطبيق» يظهر في القائمة، أو من قائمة المتصفح › Install app.
- **آيفون (Safari):** مشاركة › Add to Home Screen.

يتطلب التثبيت تشغيل الموقع عبر **HTTPS** (أو `localhost` أثناء التطوير). الملفات: `public/manifest.webmanifest` و `public/sw.js` و `public/icons/`.

## البنية

| المسار | الدور |
|---|---|
| `app/Models/Training.php` | التدريب، المنصات والتصنيفات، وإخفاء رابط الاجتماع عن غير المسجّلين |
| `app/Http/Requests/StoreTrainingRequest.php` | التحقق: رابط https فقط ومطابق لنطاق Zoom أو Meet |
| `app/Http/Controllers/*` | الرئيسية، التدريبات، لوحة المدرّب، المصادقة |
| `resources/views` | قوالب Blade (RTL) |
| `public/css/app.css` | الثيم والتصميم المتجاوب |

## الأمان

- رابط الاجتماع لا يظهر إلا للمدرّب والمسجّلين.
- يُقبل فقط `https://zoom.us/...` أو `https://*.zoom.us/...` أو `https://meet.google.com/...`.
- الدور (`role`) غير قابل للتعيين بالـ mass assignment، وتسجيل الدخول والتسجيل محدودان بمعدّل الطلبات.

## النشر

GitHub Pages يستضيف ملفات ثابتة فقط ولا يشغّل PHP، لذلك يُنشر Laravel على استضافة PHP (Laravel Cloud أو Forge أو Railway أو Render أو VPS). عند النشر: اضبط `APP_ENV=production` و `APP_DEBUG=false` و `APP_KEY` وقاعدة بيانات دائمة، ثم `php artisan migrate --force`. وجّه جذر الخادم إلى مجلد `public/`.
