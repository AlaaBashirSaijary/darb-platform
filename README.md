# درب (Darb)

منصة لتنظيم تدريبات أونلاين تفاعلية. المدرّب ينشئ تدريباً ويلصق رابط **Zoom** أو **Google Meet** الجاهز، والمتدرّب يحجز مقعده ثم ينضم بضغطة واحدة. متجاوبة مع كل الشاشات وقابلة للتثبيت على الجوال (PWA).

**التقنية:** Laravel 12 · PHP 8.3 · SQLite (افتراضياً) · Blade · CSS بلا خطوات بناء.

## مواد التدريب (لمن تفوته الجلسة)

المدرّب يضيف لكل تدريب من لوحته (زر «المواد») تسجيل الجلسة وملفات العرض والمستندات وروابط مفيدة وملخصاً نصياً. تظهر هذه المواد للمدرّب والمسجّلين فقط، فإذا فاتت أحداً الجلسة لأي ظرف (كانقطاع الكهرباء أو الإنترنت) يجد كل شيء في صفحة التدريب. الملفات تُرفع على خدمة تخزين (Google Drive أو YouTube غير مدرج أو تسجيل Zoom السحابي) ويُلصق رابطها (https فقط)، فلا حاجة لتخزين ملفات على الخادم. فكرة من الزميل عماد.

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

## النشر المجاني (Render + Neon)

1. **قاعدة البيانات:** أنشئ مشروعاً مجانياً على [Neon](https://neon.tech) (Postgres) وانسخ رابط الاتصال `postgres://...`.
2. **مفتاح التطبيق:** محلياً شغّل `php artisan key:generate --show` وانسخ الناتج.
3. **الخدمة:** على [Render](https://render.com) اختر New › Blueprint واربط هذا المستودع (يقرأ `render.yaml` و`Dockerfile` تلقائياً).
4. عند الطلب أدخل: `APP_KEY` و`DB_URL` (رابط Neon) و`APP_URL` (عنوان موقعك على Render).
5. بعد النشر يُنفَّذ `php artisan migrate --force` تلقائياً عند كل تشغيل.

ملاحظات: الخطة المجانية على Render تنام بعد فترة خمول (أول زيارة تتأخر نحو دقيقة)، وقاعدة SQLite لا تصلح هناك لأن القرص مؤقت، لذلك نستخدم Postgres خارجية. الحسابات التجريبية لا تُنشأ في الإنتاج؛ سجّل حساباً جديداً واختر «مدرّب».

لأي استضافة PHP أخرى: اضبط `APP_ENV=production` و`APP_DEBUG=false` و`APP_KEY` وقاعدة بيانات دائمة، ووجّه الجذر إلى `public/`.
