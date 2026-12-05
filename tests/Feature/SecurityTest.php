<?php

namespace Tests\Feature;

use App\Mail\VerifyEmail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_unverified_email_cannot_be_admin(): void
    {
        config(['app.admin_emails' => ['boss@example.com']]);
        $squatter = User::factory()->unverified()->create(['email' => 'boss@example.com']);
        $this->actingAs($squatter)->get('/admin/blog')->assertForbidden();
        $squatter->forceFill(['email_verified_at' => now()])->save();
        $this->actingAs($squatter->fresh())->get('/admin/blog')->assertOk();
    }

    public function test_registration_sends_verification_and_link_verifies_only_the_owner(): void
    {
        Mail::fake();
        $this->post('/register', ['name' => 'A', 'email' => 'a@x.test', 'password' => 'secret123', 'password_confirmation' => 'secret123', 'role' => 'trainee', 'accept_terms' => 1])->assertRedirect();
        Mail::assertSent(VerifyEmail::class);
        $u = User::where('email', 'a@x.test')->first();
        $this->assertNull($u->email_verified_at);

        $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $u->id, 'hash' => sha1('a@x.test')]);
        $other = User::factory()->create();
        $this->actingAs($other)->get($url)->assertForbidden();
        $this->actingAs($u)->get($url)->assertRedirect();
        $this->assertNotNull($u->fresh()->email_verified_at);
        $this->actingAs($u)->get('/email/verify/'.$u->id.'/'.sha1('a@x.test'))->assertForbidden(); // unsigned
    }

    public function test_security_headers_present(): void
    {
        $r = $this->get('/');
        $r->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('Referrer-Policy');
        $this->assertStringContainsString("frame-ancestors 'self'", $r->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString('camera=(self)', $r->headers->get('Permissions-Policy'));
    }

    public function test_login_is_rate_limited_per_email(): void
    {
        User::factory()->create(['email' => 'v@x.test']);
        for ($i = 0; $i < 6; $i++) {
            $this->post('/login', ['email' => 'v@x.test', 'password' => 'wrong'])->assertSessionHasErrors('email');
        }
        $this->post('/login', ['email' => 'v@x.test', 'password' => 'wrong'])->assertStatus(429);
    }

    public function test_role_cannot_be_escalated_through_profile_update(): void
    {
        $u = User::factory()->create();
        $this->actingAs($u)->put('/profile', ['name' => 'X', 'role' => 'trainer', 'email_verified_at' => null, 'is_admin' => 1])->assertSessionHasNoErrors();
        $this->assertSame('trainee', $u->fresh()->role);
    }

    public function test_private_receipts_and_private_pages_need_login(): void
    {
        $this->get('/my')->assertRedirect('/login');
        $this->get('/registrations/1/proof')->assertRedirect('/login');
        $this->get('/trainer')->assertRedirect('/login');
        $this->get('/admin/blog')->assertRedirect('/login');
    }
}
