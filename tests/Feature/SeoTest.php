<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Training;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    private function training(): Training
    {
        $t = User::factory()->create(['role' => 'trainer', 'name' => 'Sara']);

        return Training::create(['trainer_id' => $t->id, 'title' => 'Laravel Live', 'description' => 'Learn it', 'category' => 'tech', 'platform' => 'darb',
            'starts_at' => now()->addDay(), 'duration_minutes' => 60]);
    }

    public function test_robots_and_sitemap(): void
    {
        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: '.url('/sitemap.xml'), false)->assertSee('Disallow: /trainer', false);

        $training = $this->training();
        $course = Course::factory()->create(['is_published' => true, 'trainer_id' => $training->trainer_id]);
        $draft = Course::factory()->create(['is_published' => false, 'trainer_id' => $training->trainer_id]);
        $xml = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=utf-8')->getContent();
        $this->assertStringContainsString(route('trainings.show', $training), $xml);
        $this->assertStringContainsString(route('courses.show', $course), $xml);
        $this->assertStringNotContainsString(route('courses.show', $draft), $xml);
        $this->assertStringNotContainsString('/trainer', $xml);
    }

    public function test_robots_keeps_course_pages_crawlable_but_hides_lessons(): void
    {
        $robots = $this->get('/robots.txt')->assertOk()->getContent();
        $this->assertStringNotContainsString("Disallow: /courses/\n", $robots);
        $this->assertStringContainsString('Disallow: /courses/*/lessons/', $robots);
        $this->assertStringContainsString('Disallow: /trainings/*/resources/', $robots);
    }

    public function test_home_and_course_pages_carry_search_keywords_and_free_course_schema(): void
    {
        $home = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('<title>درب | دورات برمجة وذكاء اصطناعي مجانية بالعربي بشهادة</title>', $home);
        $this->assertStringContainsString('name="keywords"', $home);

        $course = Course::factory()->create(['is_published' => true, 'trainer_id' => $this->training()->trainer_id]);
        $html = $this->get(route('courses.show', $course))->assertOk()->getContent();
        $this->assertStringContainsString('"@type":"Course"', $html);
        $this->assertStringContainsString('"category":"Free"', $html);
        $this->assertStringContainsString('"courseMode":"Online"', $html);
    }

    public function test_training_page_has_meta_and_event_schema_without_meeting_url(): void
    {
        $training = $this->training();
        $html = $this->get(route('trainings.show', $training))->assertOk()->getContent();
        $this->assertStringContainsString('<link rel="canonical" href="'.route('trainings.show', $training).'">', $html);
        $this->assertStringContainsString('property="og:title"', $html);
        $this->assertStringContainsString('"@type":"Event"', $html);
        $this->assertStringContainsString('OnlineEventAttendanceMode', $html);
        $this->assertStringContainsString('name="description"', $html);
    }

    public function test_private_areas_are_noindex_and_public_are_not(): void
    {
        $this->get('/login')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->actingAs(User::factory()->create())->get('/messages')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get('/')->assertHeaderMissing('X-Robots-Tag');
        $this->get('/for-trainers')->assertOk()->assertSee('FAQPage', false)->assertHeaderMissing('X-Robots-Tag');
    }

    public function test_readable_slug_urls_and_canonical_redirects(): void
    {
        $training = $this->training(); // title "Laravel Live"
        $url = route('trainings.show', $training);
        $this->assertStringEndsWith("/trainings/{$training->id}-laravel-live", $url);
        $this->get($url)->assertOk();
        $this->get("/trainings/{$training->id}")->assertRedirect($url)->assertStatus(301);
        $this->get("/trainings/{$training->id}-old-title")->assertRedirect($url);
        $this->get('/trainings/abc')->assertNotFound();

        $training->update(['title' => 'دورة لارافيل المتقدمة']);
        $arabic = route('trainings.show', $training->fresh());
        $this->assertStringContainsString($training->id.'-', $arabic);
        $this->get($arabic)->assertOk();
        $this->get($url)->assertStatus(301); // old slug redirects to the new canonical
    }

    public function test_english_pages_live_under_en_with_hreflang_and_prefixed_links(): void
    {
        $training = $this->training();
        $en = $this->get('/en')->assertOk()->assertSee('lang="en" dir="ltr"', false)->getContent();
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/en').'">', $en);
        $this->assertStringContainsString('hreflang="ar" href="'.url('/').'"', $en);
        $this->assertStringContainsString('hreflang="en" href="'.url('/en').'"', $en);
        $this->assertStringContainsString('hreflang="x-default" href="'.url('/').'"', $en);
        $this->assertStringContainsString(url('/en/trainings/'.$training->id.'-laravel-live'), $en); // links keep /en

        $page = $this->get('/en/trainings/'.$training->id)->assertStatus(301)->headers->get('Location');
        $this->assertSame(url('/en/trainings/'.$training->id.'-laravel-live'), $page);
        $this->get($page)->assertOk()->assertSee('"@type":"Event"', false);

        $ar = $this->get('/')->getContent();
        $this->assertStringNotContainsString('href="'.url('/en/courses').'"', $ar);
    }

    public function test_sitemap_lists_both_languages_with_alternates(): void
    {
        $training = $this->training();
        $xml = $this->get('/sitemap.xml')->getContent();
        $this->assertStringContainsString('<loc>'.url('/en').'</loc>', $xml);
        $this->assertStringContainsString('<loc>'.url('/en/trainings/'.$training->id.'-laravel-live').'</loc>', $xml);
        $this->assertStringContainsString('hreflang="x-default"', $xml);
    }

    public function test_language_switch_returns_to_same_page_in_other_language(): void
    {
        $training = $this->training();
        $ar = route('trainings.show', $training);
        $this->from($ar)->get('/lang/en')->assertRedirect(url('/en/trainings/'.$training->id.'-laravel-live'));
        $this->from(url('/en/courses'))->get('/lang/ar')->assertRedirect(url('/courses'));
    }

    public function test_guide_and_faq_pages_in_both_languages(): void
    {
        $this->get('/guide')->assertOk()->assertSee('دليل المتدرّب')->assertSee('id="live"', false)->assertSee('BreadcrumbList', false)->assertHeaderMissing('X-Robots-Tag');
        $faq = $this->get('/faq')->assertOk()->assertSee('FAQPage', false)->getContent();
        $this->assertStringContainsString('<link rel="alternate" hreflang="en" href="'.url('/en/faq').'">', $faq);
        $this->get('/en/guide')->assertOk()->assertSee('Trainee guide')->assertSee('lang="en" dir="ltr"', false)->assertDontSee('دليل المتدرّب');
        $this->get('/en/faq')->assertOk()->assertSee('Is Darb free to use?');
        $xml = $this->get('/sitemap.xml')->getContent();
        foreach (['/guide', '/faq', '/en/guide', '/en/faq'] as $path) {
            $this->assertStringContainsString('<loc>'.url($path).'</loc>', $xml);
        }
    }
}
