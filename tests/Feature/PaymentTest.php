<?php

namespace Tests\Feature;

use App\Models\Registration;
use App\Models\Training;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    private function paid(array $o = []): Training
    {
        return Training::factory()->create($o + ['meeting_url' => 'https://zoom.us/j/777', 'platform' => 'zoom', 'price' => 20, 'currency' => 'USD', 'pay_instructions' => 'Wallet 0999']);
    }

    private function pay(User $u, Training $t, array $extra = ['payment_ref' => 'TX123'])
    {
        return $this->actingAs($u)->post(route('trainings.register', $t), $extra);
    }

    public function test_trainer_must_explain_how_to_pay(): void
    {
        $trainer = User::factory()->create(['role' => 'trainer']);
        $base = ['title' => 'x', 'category' => 'tech', 'platform' => 'darb', 'starts_at' => now()->addDay()->format('Y-m-d H:i'), 'duration_minutes' => 60, 'price' => 15, 'currency' => 'USD'];
        $this->actingAs($trainer)->post('/trainer/trainings', $base)->assertSessionHasErrors('pay_instructions');
        $this->actingAs($trainer)->post('/trainer/trainings', $base + ['pay_instructions' => 'Wallet'])->assertSessionDoesntHaveErrors();
        $this->assertEquals(15, Training::first()->price);
    }

    public function test_paid_booking_needs_proof_and_stays_pending(): void
    {
        $t = $this->paid();
        $u = User::factory()->create();
        $this->actingAs($u)->get(route('trainings.show', $t))->assertOk()->assertSee('Wallet 0999')->assertSee('20 USD');
        $this->pay($u, $t, [])->assertSessionHasErrors('payment_ref');
        $this->pay($u, $t)->assertSessionHas('status');
        $reg = Registration::first();
        $this->assertSame('pending', $reg->status);
        $this->assertEquals(20, $reg->amount);
        $this->actingAs($u)->get(route('trainings.show', $t))->assertSee('بانتظار تأكيد الدفع')->assertDontSee('zoom.us/j/777');
        $this->assertFalse($t->canSeeMeetingUrl($u));
    }

    public function test_pending_payment_holds_a_seat(): void
    {
        $t = $this->paid(['capacity' => 1]);
        $this->pay(User::factory()->create(), $t);
        $this->assertTrue($t->fresh()->isFull());
        $this->pay(User::factory()->create(), $t)->assertSessionHas('error');
        $this->assertSame(1, Registration::count());
    }

    public function test_trainer_confirms_and_commission_is_recorded(): void
    {
        config(['app.commission_percent' => 10]);
        $t = $this->paid();
        $u = User::factory()->create();
        $this->pay($u, $t);
        $reg = Registration::first();

        $this->actingAs(User::factory()->create(['role' => 'trainer']))->post(route('trainer.payments.confirm', $reg))->assertForbidden();
        $this->actingAs($t->trainer)->post(route('trainer.payments.confirm', $reg))->assertSessionHas('status');

        $reg->refresh();
        $this->assertSame('confirmed', $reg->status);
        $this->assertEquals(2, $reg->commission);
        $this->assertTrue($t->canSeeMeetingUrl($u));
        // Changing the rate later doesn't rewrite history.
        config(['app.commission_percent' => 50]);
        $this->assertEquals(2, $reg->fresh()->commission);
        // A paid, confirmed booking can't be self-cancelled.
        $this->actingAs($u)->delete(route('trainings.cancel', $t))->assertSessionHas('error');
        $this->assertSame(1, Registration::count());
    }

    public function test_reject_frees_seat_and_allows_resubmit(): void
    {
        $t = $this->paid(['capacity' => 1]);
        $u = User::factory()->create();
        $this->pay($u, $t);
        $reg = Registration::first();
        $this->actingAs($t->trainer)->post(route('trainer.payments.reject', $reg), ['reason' => 'لم يصل'])->assertSessionHas('status');
        $this->assertFalse($t->fresh()->isFull());
        $this->assertFalse($t->canSeeMeetingUrl($u));
        $this->pay($u, $t, ['payment_ref' => 'TX999'])->assertSessionHas('status');
        $this->assertSame(1, Registration::count());
        $this->assertSame('TX999', Registration::first()->payment_ref);
        $this->assertSame('pending', Registration::first()->status);
    }

    public function test_receipt_is_private(): void
    {
        $t = $this->paid();
        $u = User::factory()->create();
        $png = UploadedFile::fake()->createWithContent('r.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='));
        $this->pay($u, $t, ['proof' => $png])->assertSessionHasNoErrors();
        $reg = Registration::first();
        $this->assertNotNull($reg->proof_key);
        $this->app['auth']->forgetGuards();
        $this->get(route('registrations.proof', $reg))->assertRedirect();
        $this->actingAs(User::factory()->create())->get(route('registrations.proof', $reg))->assertNotFound();
        $this->actingAs($u)->get(route('registrations.proof', $reg))->assertOk();
        $this->actingAs($t->trainer)->get(route('registrations.proof', $reg))->assertOk();
    }

    public function test_earnings_and_admin_settlement(): void
    {
        config(['app.commission_percent' => 10, 'app.admin_emails' => ['boss@example.com']]);
        $t = $this->paid(['price' => 50]);
        $this->pay(User::factory()->create(), $t);
        $this->pay(User::factory()->create(), $t);
        foreach (Registration::all() as $r) {
            $this->actingAs($t->trainer)->post(route('trainer.payments.confirm', $r));
        }
        $this->actingAs($t->trainer)->get('/trainer/earnings')->assertOk()->assertSee('10.00');

        $admin = User::factory()->create(['email' => 'boss@example.com']);
        $this->actingAs($t->trainer)->get('/admin/earnings')->assertForbidden();
        $this->actingAs($admin)->get('/admin/earnings')->assertOk()->assertSee('10.00');
        $this->actingAs($admin)->post('/admin/earnings/settle', ['trainer_id' => $t->trainer_id, 'currency' => 'USD', 'amount' => 4])->assertSessionHas('status');
        $rows = \App\Support\Earnings::rows($t->trainer_id);
        $this->assertSame(6.0, $rows[0]['owed']);
        $this->assertSame(100.0, $rows[0]['gross']);
    }

    public function test_free_training_still_books_instantly(): void
    {
        $t = Training::factory()->create();
        $u = User::factory()->create();
        $this->actingAs($u)->post(route('trainings.register', $t))->assertSessionHas('status');
        $this->assertSame('confirmed', Registration::first()->status);
        $this->assertTrue($t->attendees()->whereKey($u->id)->exists());
    }
}
