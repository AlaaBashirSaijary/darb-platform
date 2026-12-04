<?php

namespace Tests\Feature;

use App\Models\Training;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrainingFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private function trainer(): User
    {
        return User::factory()->create(['role' => 'trainer']);
    }

    public function test_booking_stops_when_capacity_is_reached(): void
    {
        $t = Training::factory()->create(['capacity' => 1]);
        $a = User::factory()->create();
        $b = User::factory()->create();

        $this->actingAs($a)->post(route('trainings.register', $t))->assertSessionHas('status');
        $this->actingAs($b)->post(route('trainings.register', $t))->assertSessionHas('error');

        $this->assertSame(1, $t->attendees()->count());
        $this->assertFalse($t->fresh()->canSeeMeetingUrl($b));
    }

    public function test_registered_user_is_not_blocked_by_full_state_and_double_booking_is_idempotent(): void
    {
        $t = Training::factory()->create(['capacity' => 1]);
        $a = User::factory()->create();

        $this->actingAs($a)->post(route('trainings.register', $t));
        $this->actingAs($a)->post(route('trainings.register', $t));

        $this->assertSame(1, $t->attendees()->count());
    }

    public function test_trainer_can_edit_own_training_but_not_others(): void
    {
        $owner = $this->trainer();
        $other = $this->trainer();
        $t = Training::factory()->create(['trainer_id' => $owner->id]);
        $payload = [
            'title' => 'عنوان جديد', 'description' => '', 'category' => 'tech', 'platform' => 'zoom',
            'meeting_url' => 'https://zoom.us/j/123', 'starts_at' => now()->addDays(2)->format('Y-m-d H:i'),
            'duration_minutes' => 90, 'capacity' => 20,
        ];

        $this->actingAs($other)->get(route('trainer.edit', $t))->assertForbidden();
        $this->actingAs($other)->put(route('trainer.update', $t), $payload)->assertForbidden();
        $this->actingAs($owner)->get(route('trainer.edit', $t))->assertOk();
        $this->actingAs($owner)->put(route('trainer.update', $t), $payload)->assertRedirect(route('trainer.index'));

        $this->assertSame('عنوان جديد', $t->fresh()->title);
        $this->assertSame(20, $t->fresh()->capacity);
    }

    public function test_capacity_cannot_drop_below_current_attendees(): void
    {
        $owner = $this->trainer();
        $t = Training::factory()->create(['trainer_id' => $owner->id]);
        $t->attendees()->attach(User::factory()->count(3)->create());

        $this->actingAs($owner)->put(route('trainer.update', $t), [
            'title' => $t->title, 'category' => 'tech', 'platform' => 'zoom',
            'meeting_url' => 'https://zoom.us/j/1', 'starts_at' => now()->addDay()->format('Y-m-d H:i'),
            'duration_minutes' => 60, 'capacity' => 2,
        ])->assertSessionHasErrors('capacity');
    }

    public function test_attendees_list_and_csv_are_owner_only_and_formula_safe(): void
    {
        $owner = $this->trainer();
        $t = Training::factory()->create(['trainer_id' => $owner->id]);
        $t->attendees()->attach(User::factory()->create(['name' => '=HYPERLINK("x")', 'email' => 'a@example.com']));

        $this->actingAs($this->trainer())->get(route('trainer.attendees', $t))->assertForbidden();
        $this->actingAs($this->trainer())->get(route('trainer.attendees.csv', $t))->assertForbidden();
        $this->actingAs(User::factory()->create())->get(route('trainer.attendees', $t))->assertForbidden();

        $this->actingAs($owner)->get(route('trainer.attendees', $t))->assertOk()->assertSee('a@example.com');
        $csv = $this->actingAs($owner)->get(route('trainer.attendees.csv', $t))->assertOk()->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString(',=HYPERLINK', $csv);
    }

    public function test_calendar_file_hides_link_from_outsiders(): void
    {
        $t = Training::factory()->create(['meeting_url' => 'https://zoom.us/j/777']);
        $member = User::factory()->create();
        $t->attendees()->attach($member);

        $this->get(route('trainings.calendar', $t))->assertOk()
            ->assertHeader('Content-Type', 'text/calendar; charset=utf-8')
            ->assertDontSee('zoom.us/j/777');
        $this->actingAs($member)->get(route('trainings.calendar', $t))->assertSee('zoom.us/j/777', false);
    }

    public function test_home_search_and_platform_filter(): void
    {
        Training::factory()->create(['title' => 'مقدمة في لارافيل', 'platform' => 'zoom']);
        Training::factory()->create(['title' => 'مبادئ التسويق', 'platform' => 'meet']);

        $this->get('/?q=لارافيل')->assertSee('مقدمة في لارافيل')->assertDontSee('مبادئ التسويق');
        $this->get('/?platform=meet')->assertSee('مبادئ التسويق')->assertDontSee('مقدمة في لارافيل');
        $this->get('/?q=%25')->assertOk()->assertDontSee('مبادئ التسويق');
    }
}
