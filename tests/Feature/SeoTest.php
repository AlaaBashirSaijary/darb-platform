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

    public function test_training_page_has_meta_and_event_schema_without_meeting_url(): void
    {
        $training = $this->training();
        $html = $this->get('/trainings/'.$training->id)->assertOk()->getContent();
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
}
