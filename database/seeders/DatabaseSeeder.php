<?php

namespace Database\Seeders;

use App\Models\Training;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $trainer = User::factory()->create([
            'name' => 'مدرّب تجريبي',
            'email' => 'trainer@darb.test',
            'role' => 'trainer',
        ]);

        User::factory()->create(['name' => 'متدرّب تجريبي', 'email' => 'trainee@darb.test']);

        $samples = [
            ['أساسيات تحليل البيانات للمبتدئين', 'tech', 'zoom', 'https://zoom.us/j/1234567890', 2],
            ['بناء خطة مشروع ناشئ خطوة بخطوة', 'business', 'meet', 'https://meet.google.com/abc-defg-hij', 3],
            ['مهارات العرض والإلقاء بثقة', 'skills', 'zoom', 'https://zoom.us/j/1234567891', 4],
            ['مدخل إلى تصميم واجهات الاستخدام', 'tech', 'meet', 'https://meet.google.com/klm-nopq-rst', 6],
        ];

        foreach ($samples as [$title, $cat, $platform, $url, $days]) {
            Training::create([
                'trainer_id' => $trainer->id,
                'title' => $title,
                'description' => 'جلسة تفاعلية مباشرة مع تطبيق عملي وأسئلة مفتوحة.',
                'category' => $cat,
                'platform' => $platform,
                'meeting_url' => $url,
                'starts_at' => now()->addDays($days)->setTime(20, 0),
                'duration_minutes' => 90,
            ]);
        }
    }
}
