<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SkillsProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_certificates_are_hidden_unless_owner_opted_in(): void
    {
        $u = User::factory()->create(['is_public' => true, 'name' => 'سارة']);
        Certificate::issue($u, 'course', 1, 'دورة لارافيل', 'م. أحمد', ['attended_minutes' => 40, 'session_minutes' => 60]);
        $this->get(route('people.show', $u))->assertOk()->assertDontSee('دورة لارافيل');

        $u->update(['show_certificates' => true]);
        $r = $this->get(route('people.show', $u))->assertOk();
        $r->assertSee('دورة لارافيل')->assertSee('حضور موثّق')->assertSee('hasCredential', false);
        $r->assertSee(route('certificates.show', Certificate::first()->code), false);
    }

    public function test_private_profile_never_leaks_certificates(): void
    {
        $u = User::factory()->create(['is_public' => false, 'show_certificates' => true]);
        Certificate::issue($u, 'course', 1, 'سرّي', 'x');
        $this->get(route('people.show', $u))->assertNotFound();
    }

    public function test_owner_can_toggle_from_profile_form(): void
    {
        $u = User::factory()->create();
        $this->actingAs($u)->put(route('profile.update'), ['name' => $u->name, 'show_certificates' => '1'])->assertRedirect();
        $this->assertTrue($u->fresh()->show_certificates);
        $this->actingAs($u)->put(route('profile.update'), ['name' => $u->name])->assertRedirect();
        $this->assertFalse($u->fresh()->show_certificates);
    }
}
