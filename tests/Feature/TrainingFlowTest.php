<?php

namespace Tests\Feature;

use App\Models\Training;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrainingFlowTest extends TestCase
{
    use RefreshDatabase;

    private function trainer(): User
    {
        return User::factory()->create(['role' => 'trainer']);
    }

    public function test_home_lists_upcoming_trainings(): void
    {
        $t = Training::factory()->create(['title' => 'تدريب الاختبار']);

        $this->get('/')->assertOk()->assertSee($t->title);
    }

    public function test_training_description_keeps_line_breaks_and_escapes_html(): void
    {
        $t = Training::factory()->create(['description' => "سطر أول\nسطر ثاني <script>alert(1)</script>"]);

        $this->get(route('trainings.show', $t))
            ->assertOk()
            ->assertSee('سطر أول<br />', false)
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_home_hides_past_trainings(): void
    {
        Training::factory()->create(['title' => 'قديم جداً', 'starts_at' => now()->subDays(3)]);

        $this->get('/')->assertOk()->assertDontSee('قديم جداً');
    }

    public function test_meeting_link_is_hidden_from_guests_and_unregistered_users(): void
    {
        $t = Training::factory()->create(['meeting_url' => 'https://zoom.us/j/999']);

        $this->get(route('trainings.show', $t))->assertOk()->assertDontSee('zoom.us/j/999');

        $this->actingAs(User::factory()->create())
            ->get(route('trainings.show', $t))->assertDontSee('zoom.us/j/999');
    }

    public function test_registered_user_sees_link(): void
    {
        $t = Training::factory()->create(['meeting_url' => 'https://zoom.us/j/999']);
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('trainings.register', $t))->assertRedirect();
        $this->assertDatabaseHas('registrations', ['user_id' => $user->id, 'training_id' => $t->id]);

        $this->actingAs($user)->get(route('trainings.show', $t))->assertSee('zoom.us/j/999');
    }

    public function test_registering_twice_does_not_duplicate(): void
    {
        $t = Training::factory()->create();
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('trainings.register', $t));
        $this->actingAs($user)->post(route('trainings.register', $t));

        $this->assertSame(1, $t->attendees()->count());
    }

    public function test_guest_cannot_register(): void
    {
        $t = Training::factory()->create();

        $this->post(route('trainings.register', $t))->assertRedirect('/login');
    }

    public function test_trainee_cannot_access_trainer_area(): void
    {
        $this->actingAs(User::factory()->create())->get('/trainer')->assertForbidden();
    }

    public function test_trainer_can_create_training_with_matching_url(): void
    {
        $trainer = $this->trainer();

        $this->actingAs($trainer)->post('/trainer/trainings', [
            'title' => 'تدريب جديد',
            'category' => 'tech',
            'platform' => 'meet',
            'meeting_url' => 'https://meet.google.com/abc-defg-hij',
            'starts_at' => now()->addDay()->format('Y-m-d\TH:i'),
            'duration_minutes' => 60,
        ])->assertRedirect(route('trainer.index'));

        $this->assertDatabaseHas('trainings', ['title' => 'تدريب جديد', 'trainer_id' => $trainer->id]);
    }

    public function test_rejects_url_that_does_not_match_platform_or_host(): void
    {
        $trainer = $this->trainer();
        $base = [
            'title' => 'x', 'category' => 'tech', 'duration_minutes' => 60,
            'starts_at' => now()->addDay()->format('Y-m-d\TH:i'),
        ];

        foreach ([
            ['platform' => 'zoom', 'meeting_url' => 'https://meet.google.com/abc-defg-hij'],
            ['platform' => 'zoom', 'meeting_url' => 'https://evilzoom.us/j/1'],
            ['platform' => 'zoom', 'meeting_url' => 'https://zoom.us.evil.com/j/1'],
            ['platform' => 'meet', 'meeting_url' => 'http://meet.google.com/abc'],
            ['platform' => 'meet', 'meeting_url' => 'javascript:alert(1)'],
        ] as $bad) {
            $this->actingAs($trainer)->post('/trainer/trainings', $base + $bad)->assertSessionHasErrors('meeting_url');
        }

        $this->assertDatabaseCount('trainings', 0);
    }

    public function test_trainer_cannot_delete_others_training(): void
    {
        $t = Training::factory()->create();

        $this->actingAs($this->trainer())->delete(route('trainer.destroy', $t))->assertForbidden();
        $this->assertDatabaseHas('trainings', ['id' => $t->id]);
    }

    public function test_registration_and_role_cannot_be_escalated_by_mass_assignment(): void
    {
        $this->post('/register', [
            'name' => 'علي', 'email' => 'a@b.test', 'password' => 'password1', 'password_confirmation' => 'password1',
            'role' => 'admin', 'accept_terms' => '1',
        ])->assertSessionHasErrors('role');
    }

    public function test_pwa_assets_are_served(): void
    {
        $this->assertFileExists(public_path('manifest.webmanifest'));
        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('icons/icon-512.png'));
        $this->get('/')->assertSee('manifest.webmanifest', false);
        $this->get('/offline')->assertOk();
    }

    public function test_cannot_book_an_ended_training(): void
    {
        $t = Training::factory()->create(['starts_at' => now()->subDays(2), 'duration_minutes' => 60]);
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('trainings.register', $t))->assertRedirect();
        $this->assertDatabaseMissing('registrations', ['user_id' => $user->id, 'training_id' => $t->id]);

        $this->actingAs($user)->get(route('trainings.show', $t))
            ->assertOk()->assertSee('انتهى هذا التدريب')->assertDontSee('تأكيد الحجز');
        $this->get(route('trainings.show', $t))->assertOk()->assertSee('انتهى هذا التدريب');
    }

    public function test_home_hides_zero_counters_until_there_is_content(): void
    {
        $this->get('/')->assertOk()->assertDontSee('دورة منشورة');

        Training::factory()->create();
        $this->get('/')->assertOk()->assertSee('دورة منشورة');
    }
}
