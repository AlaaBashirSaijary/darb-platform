<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Post;
use App\Models\Registration;
use App\Models\Track;
use App\Models\Training;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Demo content for local/staging previews only:  php artisan db:seed --class=DemoSeeder
 * Refuses to run in production.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('DemoSeeder is disabled in production.');

            return;
        }

        $pw = Hash::make('secret123');
        $mk = fn (string $name, string $email, string $role, array $x = []) => User::firstOrCreate(['email' => $email], $x + [
            'name' => $name, 'password' => $pw, 'role' => $role, 'is_public' => true, 'email_verified_at' => now(),
        ]);
        $trainers = [
            $mk('سارة الخطيب', 'sara@demo.test', 'trainer', ['headline' => 'مهندسة برمجيات ومدرّبة لارافيل', 'city' => 'دمشق', 'bio' => 'عشر سنوات في تطوير الويب وتدريب الفرق.']),
            $mk('أحمد العلي', 'ahmad@demo.test', 'trainer', ['headline' => 'مستشار ريادة أعمال', 'city' => 'حلب', 'bio' => 'ساعدتُ أكثر من 40 مشروعاً ناشئاً.']),
            $mk('لينا حداد', 'lina@demo.test', 'trainer', ['headline' => 'مدرّبة مهارات التواصل', 'city' => 'اللاذقية', 'bio' => 'أدرّب على العرض والإلقاء والتفاوض.']),
        ];
        $learners = collect([['ليث', 'a'], ['رنا', 'b'], ['عمر', 'c'], ['هبة', 'd'], ['كرم', 'e'], ['ميس', 'f']])
            ->map(fn ($l) => $mk($l[0].' المتدرّب', $l[1].'@demo.test', 'trainee', ['headline' => 'متعلّم شغوف', 'city' => 'سوريا']));

        $sessions = [
            ['أساسيات Laravel 12 من الصفر', 'tech', 0, 1, 'zoom', 0],
            ['بناء خطة مشروع ناشئ خطوة بخطوة', 'business', 1, 2, 'meet', 25],
            ['مهارات العرض والإلقاء بثقة', 'skills', 2, 3, 'zoom', 0],
            ['تحليل البيانات بـ Excel وPower BI', 'tech', 0, 5, 'zoom', 15],
            ['التسويق الرقمي للمشاريع الصغيرة', 'business', 1, 7, 'meet', 0],
            ['إدارة الوقت والإنتاجية', 'skills', 2, 9, 'zoom', 10],
        ];
        foreach ($sessions as [$title, $cat, $ti, $days, $platform, $price]) {
            $t = Training::firstOrCreate(['title' => $title], [
                'trainer_id' => $trainers[$ti]->id, 'description' => 'جلسة تفاعلية مباشرة مع تطبيق عملي وأسئلة مفتوحة وملخص بعد الجلسة.',
                'category' => $cat, 'platform' => $platform, 'meeting_url' => $platform === 'zoom' ? 'https://zoom.us/j/123456789' : 'https://meet.google.com/abc-defg-hij',
                'starts_at' => now()->addDays($days)->setTime(20, 0), 'duration_minutes' => 90, 'price' => $price, 'currency' => 'USD',
                'pay_instructions' => $price ? "حوّل عبر شام كاش إلى الرقم 0999 000 000\nثم أدخل رقم العملية." : null,
            ]);
            foreach ($learners->take(1 + ($days % 4)) as $u) {
                Registration::firstOrCreate(['training_id' => $t->id, 'user_id' => $u->id], ['status' => 'confirmed', 'amount' => $price, 'currency' => 'USD', 'commission' => $price ? $price * 0.1 : 0]);
            }
        }

        $courses = [
            ['احترف Laravel: من الصفر إلى النشر', 'tech', 0, ['مقدمة وتجهيز البيئة', 'المسارات والمتحكمات', 'قواعد البيانات وEloquent', 'المصادقة والصلاحيات', 'النشر على الإنتاج']],
            ['أساسيات ريادة الأعمال', 'business', 1, ['فكرة المشروع وتحقيقها', 'دراسة السوق', 'النموذج المالي', 'العرض للمستثمرين']],
            ['فن التواصل والإقناع', 'skills', 2, ['لغة الجسد', 'بناء الرسالة', 'التفاوض', 'الإلقاء أمام الجمهور']],
        ];
        foreach ($courses as [$title, $cat, $ti, $lessons]) {
            if (Course::where('title', $title)->exists()) {
                continue;
            }
            $c = new Course(['title' => $title, 'description' => 'دورة مسجّلة مرتبة الدروس بالفيديو والنص والملفات، تتعلّم فيها بالسرعة التي تناسبك.', 'category' => $cat, 'is_published' => true]);
            $c->trainer_id = $trainers[$ti]->id;
            $c->save();
            foreach ($lessons as $i => $lt) {
                $c->lessons()->create(['title' => $lt, 'body' => "شرح مفصّل لدرس «{$lt}» مع أمثلة عملية.", 'position' => $i + 1]);
            }
        }

        if (! Track::where('title', 'مسار مطوّر الويب')->exists()) {
            $tr = new Track(['title' => 'مسار مطوّر الويب', 'description' => 'ثلاث جلسات مباشرة تأخذك من الأساسيات إلى مشروع منشور.', 'category' => 'tech', 'price' => 30, 'currency' => 'USD', 'pay_instructions' => 'حوّل إلى 0999 000 000', 'is_published' => true]);
            $tr->trainer_id = $trainers[0]->id;
            $tr->save();
            Training::whereIn('title', ['أساسيات Laravel 12 من الصفر', 'تحليل البيانات بـ Excel وPower BI'])->update(['track_id' => $tr->id, 'price' => 0]);
        }

        foreach ([['question', 'tech', 'ما أفضل طريقة لبدء تعلّم البرمجة؟'], ['experience', 'business', 'تجربتي في إطلاق متجر إلكتروني من سوريا'], ['invite', 'skills', 'من يرغب بلقاء قهوة حول مهارات العرض؟']] as $i => [$k, $c, $t]) {
            if (! Post::where('title', $t)->exists()) {
                $p = new Post(['kind' => $k, 'category' => $c, 'title' => $t, 'body' => 'أهلاً بكم، أحببتُ مشاركة هذا الموضوع مع المجتمع وسماع آرائكم وتجاربكم.']);
                $p->user_id = $learners[$i]->id;
                $p->save();
            }
        }
    }
}
