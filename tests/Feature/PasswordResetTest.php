<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_request_does_not_reveal_whether_email_exists(): void
    {
        Mail::fake();
        $u = User::factory()->create();
        $a = $this->post('/forgot-password', ['email' => $u->email]);
        $b = $this->post('/forgot-password', ['email' => 'nobody@x.test']);
        $a->assertSessionHas('status');
        $this->assertSame(session('status'), $b->getSession()->get('status'));
    }

    public function test_token_resets_password_once(): void
    {
        $u = User::factory()->create();
        $token = Password::createToken($u);
        $this->post('/reset-password', ['token' => $token, 'email' => $u->email, 'password' => 'newpass123', 'password_confirmation' => 'newpass123'])->assertRedirect('/login');
        $this->assertTrue(Hash::check('newpass123', $u->fresh()->password));
        $this->post('/reset-password', ['token' => $token, 'email' => $u->email, 'password' => 'another123', 'password_confirmation' => 'another123'])->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('newpass123', $u->fresh()->password));
    }

    public function test_totp_verify_and_window(): void
    {
        $s = Totp::secret();
        $now = 1_700_000_000;
        $code = Totp::code($s, intdiv($now, 30));
        $this->assertSame(intdiv($now, 30), Totp::verify($s, $code, $now));
        $this->assertNull(Totp::verify($s, $code, $now + 300));
        $this->assertNull(Totp::verify($s, '000000x', $now));
    }

    public function test_enable_two_factor_and_login_challenge(): void
    {
        $u = User::factory()->create(['password' => Hash::make('secret123')]);
        $this->actingAs($u)->post('/security/two-factor');
        $u->refresh();
        $step = intdiv(time(), 30);
        $this->actingAs($u)->post('/security/two-factor/confirm', ['code' => Totp::code($u->two_factor_secret, $step)])->assertSessionHas('recovery_codes');
        $u->refresh();
        $this->assertTrue($u->hasTwoFactor());
        $this->assertCount(8, $u->two_factor_recovery_codes);
        auth()->logout();

        $this->post('/login', ['email' => $u->email, 'password' => 'secret123'])->assertRedirect(route('two-factor.challenge'));
        $this->assertGuest();
        $this->post('/two-factor-challenge', ['code' => '123456'])->assertSessionHasErrors('code');
        $this->assertGuest();
        // the code used at enable time is a replay
        $this->post('/two-factor-challenge', ['code' => Totp::code($u->two_factor_secret, $step)])->assertSessionHasErrors('code');

        $rc = $u->two_factor_recovery_codes[0];
        $this->post('/two-factor-challenge', ['code' => $rc])->assertRedirect();
        $this->assertAuthenticatedAs($u);
        $this->assertCount(7, $u->fresh()->two_factor_recovery_codes);
    }

    public function test_setup_page_shows_qr_code(): void
    {
        $u = User::factory()->create();
        $this->actingAs($u)->post('/security/two-factor');
        $this->actingAs($u)->get('/security')->assertOk()->assertSee('<svg', false);
    }

    public function test_disable_requires_password(): void
    {
        $u = User::factory()->create(['password' => Hash::make('secret123')]);
        $u->forceFill(['two_factor_secret' => Totp::secret(), 'two_factor_recovery_codes' => ['aaaaa-bbbbb'], 'two_factor_confirmed_at' => now()])->save();
        $this->actingAs($u)->delete('/security/two-factor', ['password' => 'wrong'])->assertSessionHasErrors('password');
        $this->assertTrue($u->fresh()->hasTwoFactor());
        $this->actingAs($u)->delete('/security/two-factor', ['password' => 'secret123']);
        $this->assertFalse($u->fresh()->hasTwoFactor());
    }
}
