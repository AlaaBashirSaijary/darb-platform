<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BlogTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        config(['app.admin_emails' => ['boss@example.com']]);

        return User::factory()->create(['email' => 'boss@example.com']);
    }

    private function article(array $o = []): Article
    {
        $a = new Article(array_merge(['locale' => 'ar', 'title' => 'كيف تتعلم أونلاين', 'body' => "## عنوان\n\nنص", 'published_at' => now()->subDay()], $o));
        $a->author_id = User::factory()->create()->id;
        $a->save();

        return $a;
    }

    public function test_only_admin_manages_blog(): void
    {
        $this->get('/admin/blog')->assertRedirect();
        $this->actingAs(User::factory()->create())->get('/admin/blog')->assertForbidden();
        $this->actingAs($this->admin())->get('/admin/blog')->assertOk();
    }

    public function test_admin_creates_published_article(): void
    {
        $this->actingAs($this->admin())->post('/admin/blog', ['locale' => 'ar', 'title' => 'مقال', 'body' => 'نص', 'published' => 1])->assertRedirect();
        $a = Article::first();
        $this->assertTrue($a->isPublished());
        $this->get('/blog')->assertOk()->assertSee('مقال');
    }

    public function test_draft_is_hidden_from_public_but_visible_to_admin(): void
    {
        $a = $this->article(['published_at' => null]);
        $this->get('/blog')->assertDontSee($a->title);
        $this->get(route('blog.show', $a))->assertNotFound();
        $this->actingAs($this->admin())->get(route('blog.show', $a))->assertOk();
    }

    public function test_markdown_strips_raw_html(): void
    {
        $a = $this->article(['body' => "نص <script>alert(1)</script> **غامق** [x](javascript:alert(1))"]);
        $html = $a->html();
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringContainsString('<strong>', $html);
    }

    public function test_slug_redirects_to_canonical(): void
    {
        $a = $this->article();
        $this->get('/blog/'.$a->id)->assertStatus(301);
        $this->get(route('blog.show', $a))->assertOk()->assertSee('application/ld+json', false);
    }

    public function test_article_redirects_to_its_language_space(): void
    {
        $a = $this->article(['locale' => 'en', 'title' => 'Learning online']);
        $this->get('/blog/'.$a->id)->assertStatus(301)->assertRedirectContains('/en/blog/');
    }

    public function test_sitemap_lists_published_only(): void
    {
        $pub = $this->article(['title' => 'Published one']);
        $this->article(['title' => 'Draft one', 'published_at' => null]);
        $xml = $this->get('/sitemap.xml')->assertOk()->getContent();
        $this->assertStringContainsString('/blog/'.$pub->id.'-', $xml);
        $this->assertStringNotContainsString('Draft', $xml);
    }

    public function test_index_lists_only_current_locale(): void
    {
        $this->article(['title' => 'عربي واحد']);
        $this->article(['locale' => 'en', 'title' => 'English one']);
        $this->get('/blog')->assertSee('عربي واحد')->assertDontSee('English one');
        $this->get('/en/blog')->assertSee('English one')->assertDontSee('عربي واحد');
    }
}
