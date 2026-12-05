<?php

namespace Tests\Feature;

use App\Models\Registration;
use App\Models\Training;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LowDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_viewer_can_signal_low_data_to_trainer_only(): void
    {
        $t = Training::factory()->create(['platform' => 'darb', 'meeting_url' => null, 'live_started_at' => now()]);
        $a = User::factory()->create();
        $b = User::factory()->create();
        foreach ([$a, $b] as $u) {
            Registration::create(['user_id' => $u->id, 'training_id' => $t->id, 'status' => 'confirmed']);
        }
        $payload = json_encode(['sid' => 'x', 'on' => true]);
        $this->actingAs($a)->postJson(route('live.signal', $t), ['to' => $t->trainer_id, 'type' => 'lowdata', 'payload' => $payload])->assertOk();
        $this->assertDatabaseHas('live_signals', ['type' => 'lowdata', 'to_user_id' => $t->trainer_id]);
        // never relayed trainee -> trainee
        $this->actingAs($a)->postJson(route('live.signal', $t), ['to' => $b->id, 'type' => 'lowdata', 'payload' => $payload])->assertStatus(422);
    }

    public function test_room_offers_the_data_saver_button_to_viewers_only(): void
    {
        $t = Training::factory()->create(['platform' => 'darb', 'meeting_url' => null]);
        $u = User::factory()->create();
        Registration::create(['user_id' => $u->id, 'training_id' => $t->id, 'status' => 'confirmed']);
        $this->actingAs($u)->get(route('live.room', $t))->assertOk()->assertSee('btn-low', false);
        $this->actingAs($t->trainer)->get(route('live.room', $t))->assertOk()->assertDontSee('btn-low', false);
    }
}
