<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourseTest extends TestCase
{
    use RefreshDatabase;

    private function trainer(): User
    {
        return User::factory()->create(['role' => 'trainer']);
    }

    private function lesson(Course $c, array $attrs = []): Lesson
    {
        return $c->lessons()->create($attrs + ['title' => 'الدرس الأول', 'body' => 'نص الدرس', 'position' => 1]);
    }

    public function test_embed_url_accepts_only_youtube_and_drive(): void
    {
        $this->assertSame('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', Lesson::embedUrl('https://www.youtube.com/watch?v=dQw4w9WgXcQ'));
        $this->assertSame('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', Lesson::embedUrl('https://youtu.be/dQw4w9WgXcQ'));
        $this->assertSame('https://drive.google.com/file/d/abc123/preview', Lesson::embedUrl('https://drive.google.com/file/d/abc123/view'));
        $this->assertNull(Lesson::embedUrl('https://evil.example/watch?v=dQw4w9WgXcQ'));
        $this->assertNull(Lesson::embedUrl('http://youtu.be/dQw4w9WgXcQ'));
        $this->assertNull(Lesson::embedUrl('https://youtube.com.evil.example/watch?v=dQw4w9WgXcQ'));
        $this->assertNull(Lesson::embedUrl('javascript:alert(1)'));
    }

    public function test_only_published_courses_are_listed_and_viewable(): void
    {
        $pub = Course::factory()->create(['title' => 'دورة منشورة']);
        $draft = Course::factory()->create(['title' => 'دورة مسودة', 'is_published' => false]);

        $this->get(route('courses.index'))->assertSee('دورة منشورة')->assertDontSee('دورة مسودة');
        $this->get(route('courses.show', $draft))->assertNotFound();
        $this->actingAs($draft->trainer)->get(route('courses.show', $draft))->assertOk();
        $this->get(route('courses.show', $pub))->assertOk();
    }

    public function test_course_description_keeps_line_breaks_and_escapes_html(): void
    {
        $c = Course::factory()->create(['description' => "سطر أول\nسطر ثاني <script>alert(1)</script>"]);

        $this->get(route('courses.show', $c))
            ->assertOk()
            ->assertSee('سطر أول<br />', false)
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_lesson_body_renders_code_blocks_and_strips_html(): void
    {
        $c = Course::factory()->create();
        $l = $this->lesson($c, ['body' => "سطر أول\nسطر ثانٍ\n\n```html\n<h1>Hello</h1>\n```\n\n<script>alert(1)</script>"]);

        $this->actingAs($c->trainer)->get(route('courses.lesson', [$c, $l]))
            ->assertOk()
            ->assertSee('سطر أول<br>', false)
            ->assertSee('<pre><code class="language-html">&lt;h1&gt;Hello&lt;/h1&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_first_two_lessons_are_a_free_preview_and_the_rest_require_enrollment(): void
    {
        $c = Course::factory()->create();
        $l1 = $this->lesson($c, ['title' => 'أول', 'body' => 'محتوى مفتوح', 'position' => 1]);
        $l2 = $this->lesson($c, ['title' => 'ثان', 'position' => 2]);
        $l3 = $this->lesson($c, ['title' => 'ثالث', 'body' => 'محتوى سري', 'position' => 3]);
        $u = User::factory()->create();

        // guests watch the first two lessons without an account
        $this->get(route('courses.lesson', [$c, $l1]))->assertOk()->assertSee('محتوى مفتوح')->assertSee('درس تجريبي');
        $this->get(route('courses.lesson', [$c, $l2]))->assertOk();
        // the rest asks for login, then for enrollment
        $this->get(route('courses.lesson', [$c, $l3]))->assertRedirect('/login');
        $this->actingAs($u)->get(route('courses.lesson', [$c, $l3]))->assertRedirect(route('courses.show', $c));
        $this->actingAs($u)->get(route('courses.show', $c))->assertDontSee('href="'.route('courses.lesson', [$c, $l3]).'"', false)->assertSee('href="'.route('courses.lesson', [$c, $l1]).'"', false);

        $this->actingAs($u)->post(route('courses.enroll', $c))->assertRedirect();
        $this->actingAs($u)->get(route('courses.lesson', [$c, $l3]))->assertOk()->assertSee('محتوى سري');
        $this->actingAs($c->trainer)->get(route('courses.lesson', [$c, $l3]))->assertOk();
    }

    public function test_cannot_enroll_in_draft_and_lesson_must_belong_to_course(): void
    {
        $draft = Course::factory()->create(['is_published' => false]);
        $u = User::factory()->create();
        $this->actingAs($u)->post(route('courses.enroll', $draft))->assertNotFound();

        $a = Course::factory()->create();
        $b = Course::factory()->create();
        $lb = $this->lesson($b);
        $a->students()->attach($u);
        $this->actingAs($u)->get(route('courses.lesson', [$a, $lb]))->assertNotFound();
    }

    public function test_progress_toggle_requires_enrollment(): void
    {
        $c = Course::factory()->create();
        $l = $this->lesson($c);
        $u = User::factory()->create();

        $this->actingAs($u)->post(route('courses.complete', [$c, $l]))->assertForbidden();
        $c->students()->attach($u);
        $this->actingAs($u)->post(route('courses.complete', [$c, $l]));
        $this->assertTrue($u->completedLessons()->whereKey($l->id)->exists());
        $this->actingAs($u)->post(route('courses.complete', [$c, $l]));
        $this->assertFalse($u->completedLessons()->whereKey($l->id)->exists());
    }

    public function test_trainer_creates_course_and_lessons_and_others_cannot_touch_them(): void
    {
        $owner = $this->trainer();
        $this->actingAs($owner)->post(route('trainer.courses.store'), ['title' => 'دورتي', 'category' => 'tech', 'is_published' => '1'])->assertRedirect();
        $c = Course::firstOrFail();
        $this->assertTrue($c->is_published);
        $this->assertTrue($c->isOwnedBy($owner));

        $this->actingAs($owner)->post(route('trainer.lessons.store', $c), ['title' => 'د1', 'video_url' => 'https://youtu.be/dQw4w9WgXcQ'])->assertSessionHasNoErrors();
        $this->assertSame(1, $c->lessons()->count());
        $l = $c->lessons()->first();

        $this->actingAs($owner)->post(route('trainer.lessons.store', $c), ['title' => 'x', 'video_url' => 'https://evil.example/v'])->assertSessionHasErrors('video_url');

        $other = $this->trainer();
        $this->actingAs($other)->get(route('trainer.courses.edit', $c))->assertForbidden();
        $this->actingAs($other)->put(route('trainer.courses.update', $c), ['title' => 'x', 'category' => 'tech'])->assertForbidden();
        $this->actingAs($other)->delete(route('trainer.courses.destroy', $c))->assertForbidden();
        $this->actingAs($other)->post(route('trainer.lessons.store', $c), ['title' => 'x'])->assertForbidden();
        $this->actingAs($other)->put(route('trainer.lessons.update', [$c, $l]), ['title' => 'x'])->assertForbidden();
        $this->actingAs($other)->delete(route('trainer.lessons.destroy', [$c, $l]))->assertForbidden();
        $this->actingAs(User::factory()->create())->get(route('trainer.courses'))->assertForbidden();

        $this->actingAs($owner)->get(route('trainer.courses.edit', $c))->assertOk();
        $this->actingAs($owner)->delete(route('trainer.lessons.destroy', [$c, $l]))->assertRedirect();
        $this->assertSame(0, $c->lessons()->count());
    }

    public function test_lesson_body_is_escaped(): void
    {
        $c = Course::factory()->create();
        $l = $this->lesson($c, ['body' => '<script>alert(1)</script>']);
        $c->students()->attach($u = User::factory()->create());

        $this->actingAs($u)->get(route('courses.lesson', [$c, $l]))->assertDontSee('<script>alert(1)</script>', false);
    }
}
