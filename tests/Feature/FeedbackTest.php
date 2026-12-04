<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\Training;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeedbackTest extends TestCase
{
    use RefreshDatabase;

    private function ended(): Training
    {
        return Training::factory()->create(['starts_at' => now()->subDays(2)]);
    }

    public function test_only_registered_attendees_can_review_after_the_end(): void
    {
        $t = $this->ended();
        $a = User::factory()->create();
        $out = User::factory()->create();
        $t->attendees()->attach($a);

        $this->actingAs($out)->post(route('trainings.review', $t), ['rating' => 5])->assertForbidden();
        $this->actingAs($t->trainer)->post(route('trainings.review', $t), ['rating' => 5])->assertForbidden();
        $this->actingAs($a)->post(route('trainings.review', $t), ['rating' => 6])->assertSessionHasErrors('rating');
        $this->actingAs($a)->post(route('trainings.review', $t), ['rating' => 4, 'comment' => 'ممتاز'])->assertSessionHas('status');
        $this->actingAs($a)->post(route('trainings.review', $t), ['rating' => 5]);

        $this->assertSame(1, $t->reviews()->count());
        $this->assertSame(5, $t->reviews()->first()->rating);
        $this->get(route('trainings.show', $t))->assertSee('5.0 من 5');
    }

    public function test_cannot_review_before_it_ends(): void
    {
        $t = Training::factory()->create();
        $a = User::factory()->create();
        $t->attendees()->attach($a);
        $this->actingAs($a)->post(route('trainings.review', $t), ['rating' => 5])->assertForbidden();
    }

    public function test_review_comment_is_escaped(): void
    {
        $t = $this->ended();
        $a = User::factory()->create();
        $t->attendees()->attach($a);
        $this->actingAs($a)->post(route('trainings.review', $t), ['rating' => 5, 'comment' => '<script>x()</script>']);
        $this->get(route('trainings.show', $t))->assertDontSee('<script>x()</script>', false);
    }

    public function test_training_certificate_requires_registration_and_end(): void
    {
        $t = $this->ended();
        $a = User::factory()->create();
        $this->actingAs($a)->get(route('trainings.certificate', $t))->assertForbidden();
        $t->attendees()->attach($a);
        $r = $this->actingAs($a)->get(route('trainings.certificate', $t));
        $cert = Certificate::firstOrFail();
        $r->assertRedirect(route('certificates.show', $cert->code));
        $this->actingAs($a)->get(route('trainings.certificate', $t));
        $this->assertSame(1, Certificate::count());

        $future = Training::factory()->create();
        $future->attendees()->attach($a);
        $this->actingAs($a)->get(route('trainings.certificate', $future))->assertForbidden();
    }

    public function test_course_certificate_needs_all_lessons_and_is_publicly_verifiable(): void
    {
        $c = Course::factory()->create();
        $l1 = $c->lessons()->create(['title' => 'a', 'position' => 1]);
        $l2 = $c->lessons()->create(['title' => 'b', 'position' => 2]);
        $u = User::factory()->create(['name' => 'سارة']);
        $c->students()->attach($u);

        $u->completedLessons()->attach($l1);
        $this->actingAs($u)->get(route('courses.certificate', $c))->assertForbidden();
        $u->completedLessons()->attach($l2);
        $this->actingAs($u)->get(route('courses.certificate', $c))->assertRedirect();

        $code = Certificate::firstOrFail()->code;
        auth()->logout();
        $this->get(route('certificates.show', $code))->assertOk()->assertSee('سارة')->assertSee($c->title);
        $this->get(route('certificates.show', 'NOPE'))->assertNotFound();
    }
}
