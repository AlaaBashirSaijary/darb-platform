<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommunityTest extends TestCase
{
    use RefreshDatabase;

    public function test_profiles_are_opt_in_and_never_expose_email(): void
    {
        $hidden = User::factory()->create(['name' => 'خفي', 'is_public' => false, 'headline' => 'سرّي', 'city' => 'مدينة خفية', 'email' => 'secret@example.com']);
        $shown = User::factory()->create(['name' => 'ظاهرة', 'is_public' => true, 'headline' => 'خبيرة', 'email' => 'shown@example.com']);

        $this->get(route('people.index'))->assertSee('ظاهرة')->assertSee('خفي') // everyone is listed, private members by name only
            ->assertDontSee('سرّي')->assertDontSee('مدينة خفية')->assertDontSee('secret@example.com')->assertDontSee('shown@example.com')
            ->assertDontSee(route('people.show', $hidden), false);
        $this->get(route('people.show', $hidden))->assertNotFound();
        $this->actingAs($hidden)->get(route('people.show', $hidden))->assertOk();
        $this->get(route('people.show', $shown))->assertOk()->assertSee('خبيرة')->assertDontSee('shown@example.com');
    }

    public function test_registration_checkbox_controls_listing(): void
    {
        $base = ['name' => 'علي', 'password' => 'password123', 'password_confirmation' => 'password123', 'role' => 'trainee', 'accept_terms' => '1'];
        $this->post('/register', $base + ['email' => 'a@example.com']);
        $this->assertFalse(User::where('email', 'a@example.com')->first()->is_public);
        auth()->logout();
        $this->post('/register', $base + ['email' => 'b@example.com', 'is_public' => '1']);
        $this->assertTrue(User::where('email', 'b@example.com')->first()->is_public);
    }

    public function test_follow_requires_public_target_and_is_idempotent(): void
    {
        $me = User::factory()->create();
        $pub = User::factory()->create(['is_public' => true]);
        $priv = User::factory()->create(['is_public' => false]);

        $this->actingAs($me)->post(route('people.follow', $priv))->assertNotFound();
        $this->actingAs($me)->post(route('people.follow', $pub));
        $this->actingAs($me)->post(route('people.follow', $pub));
        $this->assertSame(1, $pub->followers()->count());
        $this->actingAs($me)->delete(route('people.unfollow', $pub));
        $this->assertSame(0, $pub->followers()->count());
        $this->actingAs($pub)->post(route('people.follow', $pub))->assertStatus(422);
    }

    public function test_profile_update_does_not_touch_role(): void
    {
        $u = User::factory()->create(['role' => 'trainee']);
        $this->actingAs($u)->put(route('profile.update'), ['name' => 'جديد', 'headline' => 'ح', 'role' => 'trainer', 'is_public' => '1'])->assertSessionHasNoErrors();
        $u->refresh();
        $this->assertSame('trainee', $u->role);
        $this->assertTrue($u->is_public);
        $this->assertSame('جديد', $u->name);
    }

    public function test_posting_replying_and_deleting_permissions(): void
    {
        $a = User::factory()->create();
        $b = User::factory()->create();

        $this->post(route('cafe.store'), [])->assertRedirect('/login');
        $this->actingAs($a)->post(route('cafe.store'), ['kind' => 'bogus', 'category' => 'tech', 'title' => 'x', 'body' => 'y'])->assertSessionHasErrors('kind');
        $this->actingAs($a)->post(route('cafe.store'), ['kind' => 'meetup', 'category' => 'tech', 'title' => 'قهوة؟', 'body' => '<b>تعالوا</b>'])->assertRedirect();
        $post = Post::firstOrFail();

        $this->get(route('cafe.show', $post))->assertOk()->assertDontSee('<b>تعالوا</b>', false);
        $this->actingAs($b)->post(route('cafe.reply', $post), ['body' => 'أنا معكم'])->assertRedirect();
        $reply = $post->replies()->first();

        $this->actingAs($b)->delete(route('cafe.destroy', $post))->assertForbidden();
        $this->actingAs(User::factory()->create())->delete(route('cafe.reply.destroy', [$post, $reply]))->assertForbidden();
        $this->actingAs($a)->delete(route('cafe.reply.destroy', [$post, $reply]))->assertRedirect(); // post author may moderate
        $this->actingAs($a)->delete(route('cafe.destroy', $post))->assertRedirect(route('cafe.index'));
        $this->assertSame(0, Post::count());
    }

    public function test_posts_are_hidden_after_repeated_reports_one_per_member(): void
    {
        $post = Post::factory()->create(['title' => 'مسيء']);
        $r = User::factory()->create();
        $this->actingAs($r)->post(route('cafe.report', $post));
        $this->actingAs($r)->post(route('cafe.report', $post));
        $this->assertSame(1, $post->fresh()->reports_count);

        foreach (User::factory()->count(2)->create() as $u) {
            $this->actingAs($u)->post(route('cafe.report', $post));
        }
        $this->get(route('cafe.index'))->assertDontSee('مسيء');
        $this->get(route('cafe.show', $post))->assertNotFound();
    }
}
