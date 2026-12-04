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
}
