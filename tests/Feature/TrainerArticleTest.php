<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrainerArticleTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $o = []): array
    {
        return $o + ['locale' => 'ar', 'title' => 'مقال تجريبي', 'body' => "## عنوان\nنص", 'published' => 1];
    }

    public function test_trainer_writes_publishes_and_edits_own_article(): void
    {
        $t = User::factory()->create(['role' => 'trainer']);
        $this->actingAs($t)->post(route('trainer.articles.store'), $this->payload())->assertSessionHasNoErrors();
        $a = Article::firstOrFail();
        $this->assertSame($t->id, (int) $a->author_id);
        $this->assertTrue($a->isPublished());
        $this->actingAs($t)->put(route('trainer.articles.update', $a), $this->payload(['title' => 'معدّل']))->assertSessionHasNoErrors();
        $this->assertSame('معدّل', $a->fresh()->title);
        $this->get(route('blog.show', $a->fresh()))->assertOk();
    }

    public function test_trainee_cannot_write_and_trainer_cannot_touch_others(): void
    {
        $this->actingAs(User::factory()->create())->get(route('trainer.articles.create'))->assertForbidden();
        $owner = User::factory()->create(['role' => 'trainer']);
        $this->actingAs($owner)->post(route('trainer.articles.store'), $this->payload());
        $a = Article::firstOrFail();
        $other = User::factory()->create(['role' => 'trainer']);
        $this->actingAs($other)->get(route('trainer.articles.edit', $a))->assertForbidden();
        $this->actingAs($other)->put(route('trainer.articles.update', $a), $this->payload(['title' => 'x']))->assertForbidden();
        $this->actingAs($other)->delete(route('trainer.articles.destroy', $a))->assertForbidden();
        $this->assertSame('مقال تجريبي', $a->fresh()->title);
        $this->assertStringNotContainsString('مقال تجريبي', $this->actingAs($other)->get(route('trainer.articles.index'))->getContent());
    }

    public function test_html_in_article_is_stripped_and_drafts_are_private(): void
    {
        $t = User::factory()->create(['role' => 'trainer']);
        $this->actingAs($t)->post(route('trainer.articles.store'), $this->payload(['body' => '<script>alert(1)</script>نص', 'published' => 0]));
        $a = Article::firstOrFail();
        $this->actingAs($t)->get(route('blog.show', $a))->assertOk()->assertDontSee('<script>alert(1)', false);
        auth()->logout();
        $this->actingAs(User::factory()->create())->get(route('blog.show', $a))->assertNotFound();
    }
}
