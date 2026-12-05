<?php

namespace Tests\Feature;

use App\Models\Registration;
use App\Models\Training;
use App\Models\User;
use App\Support\Streak;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StreakTest extends TestCase
{
    use RefreshDatabase;

    private function attend(User $u, $when, int $seconds = 600, string $platform = 'darb'): void
    {
        $t = Training::factory()->create(['platform' => $platform, 'meeting_url' => $platform === 'darb' ? null : 'https://zoom.us/j/1', 'starts_at' => $when, 'duration_minutes' => 60]);
        Registration::create(['user_id' => $u->id, 'training_id' => $t->id, 'status' => 'confirmed']);
        if ($platform === 'darb') {
            DB::table('live_viewers')->insert(['training_id' => $t->id, 'user_id' => $u->id, 'first_seen_at' => $when, 'last_seen_at' => $when, 'seconds_present' => $seconds]);
        }
    }

    public function test_counts_consecutive_weeks_and_ignores_short_presence(): void
    {
        $u = User::factory()->create();
        $this->attend($u, now()->startOfWeek()->subWeeks(1)->addDay());
        $this->attend($u, now()->startOfWeek()->subWeeks(2)->addDay());
        $this->attend($u, now()->startOfWeek()->subWeeks(3)->addDay(), 60); // too short, breaks the chain
        $this->attend($u, now()->startOfWeek()->subWeeks(4)->addDay());
        $s = Streak::for($u);
        $this->assertSame(2, $s['weeks']);
        $this->assertSame(2, $s['best']);
        $this->assertSame(3, $s['sessions']);
        $this->assertFalse($s['active_this_week']);
    }

    public function test_current_week_extends_and_future_sessions_dont_count(): void
    {
        $u = User::factory()->create();
        $this->attend($u, now()->subHours(3));
        $this->attend($u, now()->startOfWeek()->subWeek()->addDay(), 0, 'zoom');
        $this->attend($u, now()->addDays(3), 900);
        $s = Streak::for($u);
        $this->assertGreaterThanOrEqual(1, $s['weeks']);
        $this->assertSame(2, $s['sessions']);
    }

    public function test_my_bookings_shows_streak_card(): void
    {
        $u = User::factory()->create();
        $this->attend($u, now()->subHours(3));
        $this->actingAs($u)->get(route('mine'))->assertOk()->assertSee('أسبوع متتالٍ');
    }
}
