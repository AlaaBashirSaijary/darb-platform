<?php

namespace Tests\Feature;

use App\Mail\TrainingReminder;
use App\Models\Training;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ReminderTest extends TestCase
{
    use RefreshDatabase;

    public function test_reminders_go_once_to_registrants_of_imminent_sessions_only(): void
    {
        Mail::fake();
        $soon = Training::factory()->create(['starts_at' => now()->addMinutes(30)]);
        $later = Training::factory()->create(['starts_at' => now()->addDays(2)]);
        $u = User::factory()->create();
        $soon->attendees()->attach($u);
        $later->attendees()->attach($u);

        $this->artisan('trainings:remind')->assertSuccessful();
        $this->artisan('trainings:remind')->assertSuccessful();

        Mail::assertSent(TrainingReminder::class, 1);
        Mail::assertSent(TrainingReminder::class, fn ($m) => $m->hasTo($u->email) && $m->training->is($soon));
    }

    public function test_cron_endpoint_requires_token(): void
    {
        config(['app.cron_token' => '']);
        $this->get('/cron/reminders?token=')->assertNotFound();

        config(['app.cron_token' => 'secret-token']);
        $this->get('/cron/reminders?token=wrong')->assertNotFound();
        $this->get('/cron/reminders?token=secret-token')->assertOk()->assertJson(['sent' => 0]);
        $this->withHeader('X-Cron-Token', 'secret-token')->post('/cron/reminders')->assertOk();
    }

    private function booked(User $u, Training $t, string $status, $when): void
    {
        $r = \App\Models\Registration::create(['user_id' => $u->id, 'training_id' => $t->id, 'status' => $status]);
        \Illuminate\Support\Facades\DB::table('registrations')->where('id', $r->id)->update(['created_at' => $when]);
    }

    public function test_day_ahead_reminder_goes_once_and_skips_last_minute_bookings(): void
    {
        Mail::fake();
        $t = Training::factory()->create(['starts_at' => now()->addHours(20)]);
        $early = User::factory()->create();
        $late = User::factory()->create();
        $this->booked($early, $t, 'confirmed', now()->subDay());
        $this->booked($late, $t, 'confirmed', now());
        $pending = User::factory()->create();
        $this->booked($pending, $t, 'pending', now()->subDay());

        $this->artisan('trainings:remind')->assertSuccessful();
        $this->artisan('trainings:remind')->assertSuccessful();

        Mail::assertSent(TrainingReminder::class, 1);
        Mail::assertSent(TrainingReminder::class, fn ($m) => $m->hasTo($early->email) && $m->kind === 'day');
    }

    public function test_hour_and_day_reminders_are_independent(): void
    {
        Mail::fake();
        $t = Training::factory()->create(['starts_at' => now()->addHours(20)]);
        $u = User::factory()->create();
        $this->booked($u, $t, 'confirmed', now()->subDays(2));
        $this->artisan('trainings:remind');
        $t->update(['starts_at' => now()->addMinutes(30)]);
        $this->artisan('trainings:remind');
        Mail::assertSent(TrainingReminder::class, 2);
    }
}
