<?php

namespace Tests\Feature;

use App\Models\Registration;
use App\Models\Training;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LegalTest extends TestCase
{
    use RefreshDatabase;

    public function test_legal_pages_render_in_both_languages_with_live_values(): void
    {
        config(['app.commission_percent' => 12.5, 'app.contact_email' => 'help@darb.test']);
        $this->get('/terms')->assertOk()->assertSee('12.5%')->assertSee('help@darb.test');
        $this->get('/privacy')->assertOk()->assertSee('help@darb.test');
        $this->get('/refunds')->assertOk()->assertSee('72');
        $this->get('/en/terms')->assertOk()->assertSee('Terms of Use')->assertSee('12.5%');
        $this->get('/en/refunds')->assertOk()->assertSee('Refund and Cancellation Policy');
    }

    public function test_pages_are_in_sitemap_and_footer(): void
    {
        $this->get('/sitemap.xml')->assertSee('/terms', false)->assertSee('/en/privacy', false);
        $this->get('/')->assertSee(route('privacy'), false);
    }

    public function test_registration_requires_accepting_terms(): void
    {
        $base = ['name' => 'علي', 'email' => 'x@example.com', 'password' => 'password123', 'password_confirmation' => 'password123', 'role' => 'trainee'];
        $this->post('/register', $base)->assertSessionHasErrors('accept_terms');
        $this->assertSame(0, User::count());
        $this->post('/register', $base + ['accept_terms' => '1'])->assertSessionHasNoErrors();
        $this->assertNotNull(User::first()->terms_accepted_at);
    }

    public function test_trainer_refund_button_cancels_paid_booking_and_voids_commission(): void
    {
        $t = Training::factory()->create(['price' => 30, 'currency' => 'USD', 'pay_instructions' => 'w']);
        $u = User::factory()->create();
        $reg = Registration::create(['user_id' => $u->id, 'training_id' => $t->id, 'status' => 'confirmed', 'amount' => 30, 'currency' => 'USD', 'commission' => 3]);
        $this->actingAs($t->trainer)->get(route('trainer.attendees', $t))->assertSee('استرداد وإلغاء الحجز');
        $this->post(route('trainer.payments.reject', $reg), ['reason' => 'refunded']);
        $reg->refresh();
        $this->assertSame('rejected', $reg->status);
        $this->assertEquals(0, $reg->commission);
        $this->assertFalse($t->attendees()->whereKey($u->id)->exists());
    }
}
