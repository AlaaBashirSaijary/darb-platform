<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModerationTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        config(['app.admin_emails' => ['boss@example.com']]);

        return User::factory()->create(['email' => 'Boss@Example.com']);
    }

    private function reportedPost(int $n = 3): Post
    {
        $author = User::factory()->create();
        $post = $author->posts()->create(['kind' => 'question', 'category' => 'tech', 'title' => 'Bad post', 'body' => 'x']);
        for ($i = 0; $i < $n; $i++) {
            $this->actingAs(User::factory()->create())->post('/cafe/'.$post->id.'/report');
        }

        return $post->fresh();
    }

    public function test_only_admins_can_open_panel(): void
    {
        $this->get('/admin/moderation')->assertRedirect();
        $this->actingAs(User::factory()->create())->get('/admin/moderation')->assertForbidden();
        $this->actingAs($this->admin())->get('/admin/moderation')->assertOk();
    }

    public function test_admin_sees_hidden_post_and_can_dismiss(): void
    {
        $post = $this->reportedPost();
        $this->get(route('cafe.show', $post))->assertNotFound();
        $admin = $this->admin();
        $this->actingAs($admin)->get('/admin/moderation')->assertSee('Bad post');
        $this->actingAs($admin)->get(route('cafe.show', $post))->assertOk();
        $this->actingAs($admin)->post('/admin/moderation/posts/'.$post->id.'/dismiss')->assertRedirect();
        $this->assertSame(0, $post->fresh()->reports_count);
        $this->assertDatabaseCount('post_reports', 0);
    }

    public function test_admin_can_delete_post_but_others_cannot(): void
    {
        $post = $this->reportedPost(1);
        $this->actingAs(User::factory()->create())->delete('/admin/moderation/posts/'.$post->id)->assertForbidden();
        $this->actingAs($this->admin())->delete('/admin/moderation/posts/'.$post->id)->assertRedirect();
        $this->assertDatabaseMissing('posts', ['id' => $post->id]);
    }
}
