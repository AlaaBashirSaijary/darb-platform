<?php

namespace Tests\Feature;

use App\Models\Training;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LiveTest extends TestCase
{
    use RefreshDatabase;

    private function setupRoom(): array
    {
        $trainer = User::factory()->create(['role' => 'trainer']);
        $trainee = User::factory()->create();
        $training = Training::create(['trainer_id' => $trainer->id, 'title' => 'Live', 'category' => 'tech', 'platform' => 'darb',
            'meeting_url' => null, 'starts_at' => now()->addHour(), 'duration_minutes' => 60]);
        $training->attendees()->attach($trainee->id);

        return [$trainer, $trainee, $training];
    }

    public function test_trainer_can_create_darb_live_training_without_link(): void
    {
        $t = User::factory()->create(['role' => 'trainer']);
        $this->actingAs($t)->post('/trainer/trainings', ['title' => 'T', 'category' => 'tech', 'platform' => 'darb', 'meeting_url' => 'https://evil.test',
            'starts_at' => now()->addDay()->format('Y-m-d\TH:i'), 'duration_minutes' => 60])->assertSessionHasNoErrors();
        $this->assertNull(Training::first()->meeting_url);
        $this->actingAs($t)->post('/trainer/trainings', ['title' => 'T', 'category' => 'tech', 'platform' => 'zoom',
            'starts_at' => now()->addDay()->format('Y-m-d\TH:i'), 'duration_minutes' => 60])->assertSessionHasErrors('meeting_url');
    }

    public function test_only_trainer_and_attendees_enter_room(): void
    {
        [$trainer, $trainee, $training] = $this->setupRoom();
        $this->get("/live/{$training->id}")->assertRedirect();
        $this->actingAs(User::factory()->create())->get("/live/{$training->id}")->assertForbidden();
        $this->actingAs(User::factory()->create())->getJson("/live/{$training->id}/poll")->assertForbidden();
        $this->actingAs($trainee)->get("/live/{$training->id}")->assertOk();
        $this->actingAs($trainer)->get("/live/{$training->id}")->assertOk()->assertSee('btn-start', false);
    }

    public function test_only_owner_starts_and_ends(): void
    {
        [$trainer, $trainee, $training] = $this->setupRoom();
        $this->actingAs($trainee)->postJson("/live/{$training->id}/start")->assertForbidden();
        $this->actingAs($trainer)->postJson("/live/{$training->id}/start")->assertOk();
        $this->assertTrue($training->fresh()->isLiveNow());
        $this->actingAs($trainee)->postJson("/live/{$training->id}/end")->assertForbidden();
        $this->actingAs($trainer)->postJson("/live/{$training->id}/end")->assertOk();
        $this->assertFalse($training->fresh()->isLiveNow());
    }

    public function test_signalling_is_restricted_and_delivered_only_to_recipient(): void
    {
        [$trainer, $trainee, $training] = $this->setupRoom();
        $other = User::factory()->create();
        $training->attendees()->attach($other->id);
        $url = "/live/{$training->id}/signal";

        $this->actingAs($trainee)->postJson($url, ['to' => $trainer->id, 'type' => 'join', 'payload' => '{}'])->assertStatus(422); // not live yet
        $this->actingAs($trainer)->postJson("/live/{$training->id}/start");

        $this->actingAs($trainee)->postJson($url, ['to' => $other->id, 'type' => 'offer', 'payload' => '{}'])->assertStatus(422); // no trainee-to-trainee
        $this->actingAs($trainee)->postJson($url, ['to' => $trainer->id, 'type' => 'bogus', 'payload' => '{}'])->assertStatus(422);
        $this->actingAs($trainee)->postJson($url, ['to' => $trainer->id, 'type' => 'join', 'payload' => str_repeat('a', 20001)])->assertStatus(422);
        $this->actingAs($trainee)->postJson($url, ['to' => $trainer->id, 'type' => 'join', 'payload' => '{"sid":"a"}'])->assertOk();
        $outsider = User::factory()->create();
        $this->actingAs($trainer)->postJson($url, ['to' => $outsider->id, 'type' => 'offer', 'payload' => '{}'])->assertStatus(422);

        $this->actingAs($other)->getJson("/live/{$training->id}/poll")->assertJsonCount(0, 'signals');
        $this->actingAs($trainee)->getJson("/live/{$training->id}/poll");
        $res = $this->actingAs($trainer)->getJson("/live/{$training->id}/poll")->assertOk();
        $res->assertJsonCount(1, 'signals')->assertJsonPath('signals.0.type', 'join')->assertJsonPath('status', 'live');
        $this->assertContains($trainee->id, collect($res->json('people'))->pluck('id')->all());
    }

    public function test_chat_and_hand_raise(): void
    {
        [$trainer, $trainee, $training] = $this->setupRoom();
        $this->actingAs($trainee)->postJson("/live/{$training->id}/message", ['body' => '<b>hi</b>'])->assertOk();
        $this->actingAs($trainee)->getJson("/live/{$training->id}/poll");
        $this->actingAs($trainee)->postJson("/live/{$training->id}/hand", ['raised' => true])->assertOk();
        $poll = $this->actingAs($trainer)->getJson("/live/{$training->id}/poll");
        $poll->assertJsonPath('messages.0.body', '<b>hi</b>')->assertJsonPath('people.0.hand', true); // raw text; client renders with textContent
        $this->actingAs($trainer)->postJson("/live/{$training->id}/hand", ['user' => $trainee->id])->assertOk();
        $this->actingAs($trainer)->getJson("/live/{$training->id}/poll")->assertJsonPath('people.0.hand', false);
        $this->actingAs(User::factory()->create())->postJson("/live/{$training->id}/message", ['body' => 'x'])->assertForbidden();
    }

    public function test_floor_can_only_be_given_by_trainer_and_gates_upstream_signals(): void
    {
        [$trainer, $trainee, $training] = $this->setupRoom();
        $this->actingAs($trainer)->postJson("/live/{$training->id}/start");
        $this->actingAs($trainee)->getJson("/live/{$training->id}/poll");
        $url = "/live/{$training->id}/signal";

        // No floor yet: upstream offer refused.
        $this->actingAs($trainee)->postJson($url, ['to' => $trainer->id, 'type' => 'uoffer', 'payload' => '{}'])->assertStatus(422);
        $this->actingAs($trainee)->postJson("/live/{$training->id}/speaker", ['user' => $trainee->id])->assertOk(); // trainee path only releases
        $this->actingAs($trainee)->postJson($url, ['to' => $trainer->id, 'type' => 'uoffer', 'payload' => '{}'])->assertStatus(422);

        $this->actingAs($trainer)->postJson("/live/{$training->id}/speaker", ['user' => $trainee->id])->assertOk();
        $this->actingAs($trainee)->postJson($url, ['to' => $trainer->id, 'type' => 'uoffer', 'payload' => '{}'])->assertOk();
        $this->actingAs($trainer)->postJson($url, ['to' => $trainee->id, 'type' => 'uanswer', 'payload' => '{}'])->assertOk();
        $this->actingAs($trainee)->getJson("/live/{$training->id}/poll")->assertJsonPath('speaking', true)->assertJsonPath('speaker.id', $trainee->id);
        $this->actingAs($trainer)->getJson("/live/{$training->id}/poll")->assertJsonPath('people.0.speaker', true);

        // Not an attendee: cannot be given the floor.
        $this->actingAs($trainer)->postJson("/live/{$training->id}/speaker", ['user' => User::factory()->create()->id])->assertStatus(422);

        // Trainer takes it back.
        $this->actingAs($trainer)->postJson("/live/{$training->id}/speaker", [])->assertOk();
        $this->actingAs($trainee)->getJson("/live/{$training->id}/poll")->assertJsonPath('speaking', false);
        $this->actingAs($trainee)->postJson($url, ['to' => $trainer->id, 'type' => 'uice', 'payload' => '{}'])->assertStatus(422);
    }

    public function test_recording_flag_is_trainer_only_and_visible_to_attendees(): void
    {
        [$trainer, $trainee, $training] = $this->setupRoom();
        $this->actingAs($trainer)->postJson("/live/{$training->id}/recording", ['on' => true])->assertForbidden(); // not live yet
        $this->actingAs($trainer)->postJson("/live/{$training->id}/start");
        $this->actingAs($trainee)->postJson("/live/{$training->id}/recording", ['on' => true])->assertForbidden();
        $this->actingAs($trainer)->postJson("/live/{$training->id}/recording", ['on' => true])->assertOk();
        $this->actingAs($trainee)->getJson("/live/{$training->id}/poll")->assertJsonPath('recording', true);
        $this->actingAs($trainer)->postJson("/live/{$training->id}/end");
        $this->actingAs($trainee)->getJson("/live/{$training->id}/poll")->assertJsonPath('recording', false);
    }
}
