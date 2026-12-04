<?php

namespace Tests\Feature;

use App\Models\Training;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MessageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected(): void
    {
        $u = User::factory()->create(['is_public' => true]);
        $this->get('/messages')->assertRedirect();
        $this->post("/messages/{$u->id}", ['body' => 'hi'])->assertRedirect();
    }

    public function test_message_flow_unread_and_read(): void
    {
        $a = User::factory()->create(['is_public' => true]);
        $b = User::factory()->create(['is_public' => true]);
        $this->actingAs($a)->post("/messages/{$b->id}", ['body' => "hello\n<b>x</b>"])->assertRedirect();
        $this->assertSame(1, $b->unreadMessagesCount());
        $this->actingAs($b)->get('/messages')->assertOk()->assertSee($a->name);
        $page = $this->actingAs($b)->get("/messages/{$a->id}")->assertOk();
        $page->assertDontSee('<b>x</b>', false)->assertSee('&lt;b&gt;x&lt;/b&gt;', false);
        $this->assertSame(0, $b->unreadMessagesCount());
        $this->actingAs($b)->postJson("/messages/{$a->id}", ['body' => 'reply'])->assertOk();
        $this->actingAs($a)->getJson("/messages/{$b->id}/poll?after=0")->assertJsonCount(2, 'messages')->assertJsonPath('messages.1.body', 'reply');
    }

    public function test_threads_are_private(): void
    {
        $a = User::factory()->create(['is_public' => true]);
        $b = User::factory()->create(['is_public' => true]);
        $spy = User::factory()->create(['is_public' => true]);
        $this->actingAs($a)->post("/messages/{$b->id}", ['body' => 'secret']);
        $this->actingAs($spy)->getJson("/messages/{$a->id}/poll")->assertJsonCount(0, 'messages');
        $this->actingAs($spy)->get("/messages/{$b->id}")->assertDontSee('secret');
    }

    public function test_private_profile_needs_a_link_and_opt_out_and_blocks_are_respected(): void
    {
        $a = User::factory()->create();
        $hidden = User::factory()->create(['is_public' => false]);
        $this->actingAs($a)->post("/messages/{$hidden->id}", ['body' => 'hi'])->assertForbidden(); // no link

        $trainer = User::factory()->create(['role' => 'trainer']);
        $t = Training::create(['trainer_id' => $trainer->id, 'title' => 'T', 'category' => 'tech', 'platform' => 'darb', 'starts_at' => now()->addDay(), 'duration_minutes' => 60]);
        $t->attendees()->attach($a->id);
        $this->actingAs($a)->post("/messages/{$trainer->id}", ['body' => 'question'])->assertRedirect(); // attendee -> trainer
        $this->actingAs($trainer)->post("/messages/{$a->id}", ['body' => 'answer'])->assertRedirect();

        $public = User::factory()->create(['is_public' => true, 'accepts_messages' => false]);
        $this->actingAs($a)->post("/messages/{$public->id}", ['body' => 'hi'])->assertForbidden();

        $this->actingAs($trainer)->post("/messages/{$a->id}/block");
        $this->actingAs($a)->post("/messages/{$trainer->id}", ['body' => 'again'])->assertForbidden();
        $this->actingAs($trainer)->post("/messages/{$a->id}", ['body' => 'me too'])->assertForbidden();
        $this->actingAs($trainer)->delete("/messages/{$a->id}/block");
        $this->actingAs($a)->post("/messages/{$trainer->id}", ['body' => 'back'])->assertRedirect();
    }

    public function test_validation_and_self_message(): void
    {
        $a = User::factory()->create(['is_public' => true]);
        $b = User::factory()->create(['is_public' => true]);
        $this->actingAs($a)->post("/messages/{$b->id}", ['body' => ''])->assertSessionHasErrors('body');
        $this->actingAs($a)->post("/messages/{$b->id}", ['body' => str_repeat('a', 2001)])->assertSessionHasErrors('body');
        $this->actingAs($a)->post("/messages/{$a->id}", ['body' => 'me'])->assertForbidden();
        $this->actingAs($a)->get("/messages/{$a->id}")->assertNotFound();
    }

    public function test_email_is_sent_once_per_unread_run_without_message_text(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        $a = User::factory()->create(['is_public' => true]);
        $b = User::factory()->create(['is_public' => true]);
        $this->actingAs($a)->post("/messages/{$b->id}", ['body' => 'top secret text']);
        $this->actingAs($a)->post("/messages/{$b->id}", ['body' => 'second']);
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\NewMessageNotice::class, 1);
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\NewMessageNotice::class, function ($mail) use ($b) {
            return $mail->hasTo($b->email) && ! str_contains($mail->render(), 'top secret text');
        });

        $this->actingAs($b)->get("/messages/{$a->id}"); // reads them
        $this->actingAs($a)->post("/messages/{$b->id}", ['body' => 'third']);
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\NewMessageNotice::class, 2);
    }

    public function test_no_email_when_opted_out_and_signed_unsubscribe_works(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        $a = User::factory()->create(['is_public' => true]);
        $b = User::factory()->create(['is_public' => true, 'notify_messages' => false]);
        $this->actingAs($a)->post("/messages/{$b->id}", ['body' => 'hi']);
        \Illuminate\Support\Facades\Mail::assertNothingSent();

        $c = User::factory()->create(['is_public' => true]);
        $this->get("/messages/unsubscribe/{$c->id}")->assertForbidden(); // unsigned
        $url = \Illuminate\Support\Facades\URL::signedRoute('messages.unsubscribe', ['user' => $c->id]);
        $this->get($url)->assertOk();
        $this->assertFalse($c->fresh()->notify_messages);
    }
}
