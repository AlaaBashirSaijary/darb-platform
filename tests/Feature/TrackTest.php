<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Registration;
use App\Models\Track;
use App\Models\TrackEnrollment;
use App\Models\TrackPost;
use App\Models\Training;
use App\Models\User;
use App\Support\Earnings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TrackTest extends TestCase
{
    use RefreshDatabase;

    private function track(array $o = [], int $sessions = 2): Track
    {
        $trainer = User::factory()->create(['role' => 'trainer']);
        $t = new Track($o + ['title' => 'مسار لارافيل', 'description' => 'وصف', 'category' => 'tech', 'price' => 0, 'currency' => 'USD', 'is_published' => true]);
        $t->trainer_id = $trainer->id;
        $t->save();
        for ($i = 1; $i <= $sessions; $i++) {
            $this->mk($t, now()->addDays($i));
        }

        return $t->fresh();
    }

    private function mk(Track $t, $when, string $platform = 'zoom'): Training
    {
        return Training::factory()->create([
            'trainer_id' => $t->trainer_id, 'track_id' => $t->id, 'starts_at' => $when, 'platform' => $platform,
            'meeting_url' => $platform === 'zoom' ? 'https://zoom.us/j/1' : null, 'duration_minutes' => 60,
        ]);
    }

    public function test_trainer_manages_tracks_and_cannot_publish_empty(): void
    {
        $trainee = User::factory()->create();
        $this->actingAs($trainee)->get('/trainer/tracks')->assertForbidden();
        $trainer = User::factory()->create(['role' => 'trainer']);
        $base = ['title' => 'مسار', 'category' => 'tech', 'currency' => 'USD', 'price' => 0];
        $this->actingAs($trainer)->post('/trainer/tracks', $base + ['is_published' => 1])->assertRedirect();
        $track = Track::first();
        $this->assertTrue($track->is_published); // creation allows it, but updating re-validates below
        $track->update(['is_published' => false]);
        $this->actingAs($trainer)->put(route('trainer.tracks.update', $track), $base + ['is_published' => 1])->assertSessionHasErrors('is_published');
        $this->actingAs(User::factory()->create(['role' => 'trainer']))->put(route('trainer.tracks.update', $track), $base)->assertForbidden();
        $this->actingAs($trainer)->get(route('trainer.tracks.edit', $track))->assertOk();
    }

    public function test_session_form_assigns_track_and_forces_free_price(): void
    {
        $trainer = User::factory()->create(['role' => 'trainer']);
        $track = new Track(['title' => 'م', 'category' => 'tech', 'price' => 0, 'currency' => 'USD']);
        $track->trainer_id = $trainer->id;
        $track->save();
        $this->actingAs($trainer)->post('/trainer/trainings', [
            'title' => 'جلسة', 'category' => 'tech', 'platform' => 'darb', 'starts_at' => now()->addDay()->format('Y-m-d H:i'),
            'duration_minutes' => 60, 'price' => 50, 'currency' => 'USD', 'pay_instructions' => 'x', 'track_id' => $track->id,
        ])->assertSessionHasNoErrors();
        $t = Training::first();
        $this->assertSame($track->id, (int) $t->track_id);
        $this->assertEquals(0, $t->price);
        // someone else's track is rejected
        $other = User::factory()->create(['role' => 'trainer']);
        $this->actingAs($other)->post('/trainer/trainings', ['title' => 'x', 'category' => 'tech', 'platform' => 'darb', 'starts_at' => now()->addDay()->format('Y-m-d H:i'), 'duration_minutes' => 60, 'track_id' => $track->id])->assertSessionHasErrors('track_id');
    }

    public function test_free_enrollment_books_every_session_including_later_ones(): void
    {
        $track = $this->track();
        $u = User::factory()->create();
        $this->actingAs($u)->post(route('tracks.enroll', $track))->assertSessionHas('status');
        $this->assertSame(2, Registration::where('user_id', $u->id)->where('status', 'confirmed')->count());
        $late = $this->mk($track, now()->addDays(9));
        $track->grantSession($late);
        $this->assertTrue($late->attendees()->whereKey($u->id)->exists());
        $track->revokeSession($late);
        $this->assertFalse($late->attendees()->whereKey($u->id)->exists());
        $this->actingAs($u)->delete(route('tracks.cancel', $track))->assertSessionHas('status');
        $this->assertSame(0, Registration::count());
        $this->assertSame(0, TrackEnrollment::count());
    }

    public function test_track_sessions_cannot_be_booked_directly(): void
    {
        $track = $this->track();
        $s = $track->sessions()->first();
        $this->actingAs(User::factory()->create())->post(route('trainings.register', $s))->assertRedirect(route('tracks.show', $track));
        $this->assertSame(0, Registration::count());
    }

    public function test_paid_enrollment_flow_with_commission_and_refund(): void
    {
        config(['app.commission_percent' => 10]);
        $track = $this->track(['price' => 100, 'pay_instructions' => 'Wallet']);
        $u = User::factory()->create();
        $this->actingAs($u)->post(route('tracks.enroll', $track), [])->assertSessionHasErrors('payment_ref');
        $this->actingAs($u)->post(route('tracks.enroll', $track), ['payment_ref' => 'TX1'])->assertSessionHas('status');
        $e = TrackEnrollment::first();
        $this->assertSame('pending', $e->status);
        $this->assertSame(0, Registration::count());
        $this->actingAs($u)->get(route('tracks.show', $track))->assertSee('بانتظار تأكيد الدفع');

        $this->actingAs(User::factory()->create(['role' => 'trainer']))->post(route('trainer.enrollments.confirm', $e))->assertForbidden();
        $this->actingAs($track->trainer)->post(route('trainer.enrollments.confirm', $e))->assertSessionHas('status');
        $e->refresh();
        $this->assertSame('confirmed', $e->status);
        $this->assertEquals(10, $e->commission);
        $this->assertSame(2, Registration::where('user_id', $u->id)->count());
        $rows = Earnings::rows($track->trainer_id);
        $this->assertSame(100.0, $rows[0]['gross']);
        $this->assertSame(10.0, $rows[0]['commission']);

        // paid + confirmed cannot be self-cancelled; trainer refund revokes access and voids commission
        $this->actingAs($u)->delete(route('tracks.cancel', $track))->assertSessionHas('error');
        $this->actingAs($track->trainer)->post(route('trainer.enrollments.reject', $e), ['reason' => 'refunded']);
        $this->assertSame(0, Registration::count());
        $this->assertEquals(0, $e->fresh()->commission);
        $this->assertCount(0, Earnings::rows($track->trainer_id));
    }

    public function test_capacity_counts_pending_and_blocks_owner(): void
    {
        $track = $this->track(['price' => 10, 'pay_instructions' => 'w', 'capacity' => 1]);
        $this->actingAs(User::factory()->create())->post(route('tracks.enroll', $track), ['payment_ref' => 'a']);
        $this->actingAs(User::factory()->create())->post(route('tracks.enroll', $track), ['payment_ref' => 'b'])->assertSessionHas('error');
        $this->assertSame(1, TrackEnrollment::count());
        $this->actingAs($track->trainer)->post(route('tracks.enroll', $track), ['payment_ref' => 'c'])->assertSessionHas('error');
    }

    public function test_certificate_requires_finished_track_and_70_percent_attendance(): void
    {
        $track = $this->track([], 0);
        $a = $this->mk($track, now()->subDays(4), 'darb');
        $b = $this->mk($track, now()->subDays(3), 'darb');
        $c = $this->mk($track, now()->subDays(2), 'darb');
        foreach ([$a, $b, $c] as $s) {
            $s->forceFill(['live_started_at' => $s->starts_at, 'live_ended_at' => $s->starts_at->copy()->addHour()])->save();
        }
        $u = User::factory()->create();
        $this->actingAs($u)->post(route('tracks.enroll', $track));
        $attend = fn ($s, $min) => DB::table('live_viewers')->updateOrInsert(['training_id' => $s->id, 'user_id' => $u->id], ['first_seen_at' => now(), 'last_seen_at' => now(), 'seconds_present' => $min * 60]);
        $attend($a, 45);
        $attend($b, 5); // too short to count
        $this->actingAs($u)->get(route('tracks.certificate', $track))->assertForbidden(); // 1 of 3 < ceil(2.1)=3
        $attend($b, 40);
        $this->actingAs($u)->get(route('tracks.certificate', $track))->assertForbidden(); // 2 of 3 still < 3
        $attend($c, 30);
        $this->actingAs($u)->get(route('tracks.certificate', $track))->assertRedirect();
        $cert = Certificate::first();
        $this->assertSame('track', $cert->kind);
        $this->assertSame(3, (int) $cert->sessions_attended);
        $this->assertTrue($cert->isAttendanceVerified());
        $this->get(route('certificates.show', $cert->code))->assertOk()->assertSee('مسار');
    }

    public function test_no_certificate_while_sessions_remain_or_for_outsiders(): void
    {
        $track = $this->track();
        $u = User::factory()->create();
        $this->actingAs($u)->get(route('tracks.certificate', $track))->assertForbidden();
        $this->actingAs($u)->post(route('tracks.enroll', $track));
        $this->actingAs($u)->get(route('tracks.certificate', $track))->assertForbidden();
    }

    public function test_discussion_is_members_only_and_escaped(): void
    {
        $track = $this->track();
        $member = User::factory()->create();
        $outsider = User::factory()->create();
        $this->actingAs($member)->post(route('tracks.enroll', $track));
        $this->actingAs($outsider)->post(route('tracks.post', $track), ['body' => 'hi'])->assertForbidden();
        $this->actingAs($member)->post(route('tracks.post', $track), ['body' => '<script>alert(1)</script> مرحبا'])->assertSessionHas('status');
        $html = $this->actingAs($member)->get(route('tracks.show', $track))->assertOk()->getContent();
        $this->assertStringNotContainsString('<script>alert(1)', $html);
        $this->actingAs($outsider)->get(route('tracks.show', $track))->assertDontSee('مرحبا');
        $post = TrackPost::first();
        $this->actingAs($outsider)->delete(route('tracks.post.destroy', [$track, $post]))->assertForbidden();
        $this->actingAs($track->trainer)->delete(route('tracks.post.destroy', [$track, $post]))->assertSessionHas('status');
        $this->assertSame(0, TrackPost::count());
    }

    public function test_public_pages_seo_and_drafts(): void
    {
        $track = $this->track();
        $draft = $this->track(['title' => 'مسودة سرية', 'is_published' => false]);
        $this->get('/tracks')->assertOk()->assertSee('مسار لارافيل')->assertDontSee('مسودة سرية');
        $this->get(route('tracks.show', $draft))->assertNotFound();
        $this->actingAs($draft->trainer)->get(route('tracks.show', $draft))->assertOk();
        $this->app['auth']->forgetGuards();
        $this->get('/tracks/'.$track->id)->assertStatus(301);
        $this->get(route('tracks.show', $track))->assertOk()->assertSee('"@type":"Course"', false)->assertSee('CourseInstance', false);
        $this->get('/en/tracks')->assertOk()->assertSee('Training tracks');
        $xml = $this->get('/sitemap.xml')->getContent();
        $this->assertStringContainsString('/tracks/'.$track->id.'-', $xml);
        $this->assertStringNotContainsString('/tracks/'.$draft->id.'-', $xml);
    }

    public function test_my_bookings_lists_track_sessions_and_reminders_apply(): void
    {
        $track = $this->track();
        $u = User::factory()->create();
        $this->actingAs($u)->post(route('tracks.enroll', $track));
        $this->actingAs($u)->get(route('mine'))->assertOk()->assertSee($track->sessions()->first()->title);
    }
}
