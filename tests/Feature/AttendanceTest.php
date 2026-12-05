<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Registration;
use App\Models\Training;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    private function darbSession(): array
    {
        $t = Training::factory()->create(['platform' => 'darb', 'meeting_url' => null, 'starts_at' => now()->subHours(3), 'duration_minutes' => 60, 'live_started_at' => now()->subHours(2), 'live_ended_at' => now()->subHour()]);
        $u = User::factory()->create();
        Registration::create(['user_id' => $u->id, 'training_id' => $t->id, 'status' => 'confirmed']);

        return [$t, $u];
    }

    private function present(Training $t, User $u, int $seconds): void
    {
        DB::table('live_viewers')->insert(['training_id' => $t->id, 'user_id' => $u->id, 'first_seen_at' => now(), 'last_seen_at' => now(), 'seconds_present' => $seconds]);
    }

    public function test_certificate_needs_half_the_live_session(): void
    {
        [$t, $u] = $this->darbSession();
        $this->present($t, $u, 10 * 60);
        $this->actingAs($u)->get(route('trainings.certificate', $t))->assertForbidden();
        DB::table('live_viewers')->update(['seconds_present' => 31 * 60]);
        $r = $this->actingAs($u)->get(route('trainings.certificate', $t));
        $cert = Certificate::first();
        $r->assertRedirect(route('certificates.show', $cert->code));
        $this->assertSame(31, (int) $cert->attended_minutes);
        $this->get(route('certificates.show', $cert->code))->assertSee('حضور موثّق');
    }

    public function test_no_certificate_if_nobody_went_live(): void
    {
        $t = Training::factory()->create(['platform' => 'darb', 'meeting_url' => null, 'starts_at' => now()->subHours(3)]);
        $u = User::factory()->create();
        Registration::create(['user_id' => $u->id, 'training_id' => $t->id, 'status' => 'confirmed']);
        $this->actingAs($u)->get(route('trainings.certificate', $t))->assertForbidden();
    }

    public function test_poll_counts_time_only_while_on_air(): void
    {
        $t = Training::factory()->create(['platform' => 'darb', 'meeting_url' => null, 'live_started_at' => now()->subMinutes(5)]);
        $u = User::factory()->create();
        Registration::create(['user_id' => $u->id, 'training_id' => $t->id, 'status' => 'confirmed']);
        DB::table('live_viewers')->insert(['training_id' => $t->id, 'user_id' => $u->id, 'first_seen_at' => now()->subSeconds(40), 'last_seen_at' => now()->subSeconds(10), 'seconds_present' => 0]);
        $this->actingAs($u)->getJson(route('live.poll', $t))->assertOk();
        $s = (int) DB::table('live_viewers')->value('seconds_present');
        $this->assertGreaterThan(0, $s);
        $this->assertLessThanOrEqual(15, $s);
        $t->update(['live_ended_at' => now()]);
        $this->actingAs($u)->getJson(route('live.poll', $t));
        $this->assertSame($s, (int) DB::table('live_viewers')->value('seconds_present'));
    }

    public function test_verify_page_finds_certificates(): void
    {
        $u = User::factory()->create();
        $c = Certificate::issue($u, 'course', 1, 'دورة', 'مدرب');
        $this->get('/verify')->assertOk();
        $this->get('/verify?code='.strtolower($c->code))->assertRedirect(route('certificates.show', $c->code));
        $this->get('/verify?code=NOPE')->assertSee('لا توجد شهادة');
    }
}
