<?php

namespace Tests\Feature;

use App\Models\Training;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrainingMaterialsTest extends TestCase
{
    use RefreshDatabase;

    private function ownedTraining(): array
    {
        $trainer = User::factory()->create(['role' => 'trainer']);

        return [$trainer, Training::factory()->create(['trainer_id' => $trainer->id])];
    }

    public function test_trainer_can_add_recording_and_summary(): void
    {
        [$trainer, $t] = $this->ownedTraining();

        $this->actingAs($trainer)->post(route('trainer.resources.store', $t), [
            'type' => 'recording', 'title' => 'التسجيل الكامل', 'url' => 'https://drive.google.com/file/d/abc/view',
        ])->assertRedirect();
        $this->actingAs($trainer)->put(route('trainer.summary', $t), ['summary' => "نقطة ١\nنقطة ٢"])->assertRedirect();

        $this->assertDatabaseHas('training_resources', ['training_id' => $t->id, 'type' => 'recording']);
        $this->assertSame("نقطة ١\nنقطة ٢", $t->fresh()->summary);
    }

    public function test_only_registered_attendees_and_trainer_see_materials(): void
    {
        [$trainer, $t] = $this->ownedTraining();
        $t->update(['summary' => 'ملخص سري للمسجلين']);
        $t->resources()->create(['type' => 'recording', 'title' => 'تسجيل خاص', 'url' => 'https://example.com/rec-1']);

        $this->get(route('trainings.show', $t))->assertOk()
            ->assertDontSee('https://example.com/rec-1')->assertDontSee('ملخص سري للمسجلين')
            ->assertSee('للمسجّلين فقط');

        $stranger = User::factory()->create();
        $this->actingAs($stranger)->get(route('trainings.show', $t))
            ->assertDontSee('https://example.com/rec-1')->assertDontSee('ملخص سري للمسجلين');

        $this->actingAs($stranger)->post(route('trainings.register', $t));
        $this->actingAs($stranger)->get(route('trainings.show', $t))
            ->assertSee('https://example.com/rec-1')->assertSee('ملخص سري للمسجلين')->assertSee('فاتتك الجلسة');

        $this->actingAs($trainer)->get(route('trainings.show', $t))->assertSee('https://example.com/rec-1');
    }

    public function test_rejects_non_https_and_unknown_type(): void
    {
        [$trainer, $t] = $this->ownedTraining();

        foreach (['http://x.com/a', 'javascript:alert(1)', 'ftp://x.com/a'] as $bad) {
            $this->actingAs($trainer)->post(route('trainer.resources.store', $t), [
                'type' => 'file', 'title' => 'x', 'url' => $bad,
            ])->assertSessionHasErrors('url');
        }
        $this->actingAs($trainer)->post(route('trainer.resources.store', $t), [
            'type' => 'hack', 'title' => 'x', 'url' => 'https://x.com/a',
        ])->assertSessionHasErrors('type');

        $this->assertDatabaseCount('training_resources', 0);
    }

    public function test_other_trainer_and_trainee_cannot_manage_materials(): void
    {
        [, $t] = $this->ownedTraining();
        $otherTrainer = User::factory()->create(['role' => 'trainer']);
        $r = $t->resources()->create(['type' => 'link', 'title' => 'x', 'url' => 'https://x.com/a']);

        $this->actingAs($otherTrainer)->get(route('trainer.materials', $t))->assertForbidden();
        $this->actingAs($otherTrainer)->post(route('trainer.resources.store', $t), ['type' => 'link', 'title' => 'y', 'url' => 'https://x.com/b'])->assertForbidden();
        $this->actingAs($otherTrainer)->delete(route('trainer.resources.destroy', [$t, $r]))->assertForbidden();
        $this->actingAs(User::factory()->create())->get(route('trainer.materials', $t))->assertForbidden();
        $this->assertDatabaseHas('training_resources', ['id' => $r->id]);
    }

    public function test_resource_must_belong_to_the_training_in_the_url(): void
    {
        [$trainer, $t] = $this->ownedTraining();
        $other = Training::factory()->create(['trainer_id' => $trainer->id]);
        $r = $other->resources()->create(['type' => 'link', 'title' => 'x', 'url' => 'https://x.com/a']);

        $this->actingAs($trainer)->delete(route('trainer.resources.destroy', [$t, $r]))->assertNotFound();
        $this->assertDatabaseHas('training_resources', ['id' => $r->id]);
    }

    public function test_summary_is_escaped_to_prevent_xss(): void
    {
        [$trainer, $t] = $this->ownedTraining();
        $t->update(['summary' => '<script>alert(1)</script>']);

        $this->actingAs($trainer)->get(route('trainings.show', $t))
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;', false);
    }

    public function test_trainer_uploads_video_zip_and_documents_and_only_attendees_download(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        [$trainer, $t] = $this->ownedTraining();
        $files = [
            ['video', \Illuminate\Http\UploadedFile::fake()->create('lesson.mp4', 2048, 'video/mp4')],
            ['archive', \Illuminate\Http\UploadedFile::fake()->create('code.zip', 512, 'application/zip')],
            ['file', \Illuminate\Http\UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf')],
        ];
        foreach ($files as [$type, $f]) {
            $this->actingAs($trainer)->post(route('trainer.resources.store', $t), ['type' => $type, 'title' => 'm '.$type, 'file' => $f])->assertSessionHasNoErrors();
        }
        $this->assertDatabaseCount('training_resources', 3);
        $r = $t->resources()->where('type', 'video')->first();
        \Illuminate\Support\Facades\Storage::disk('local')->assertExists($r->path);

        auth()->logout();
        $this->get(route('resources.download', [$t, $r]))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get(route('resources.download', [$t, $r]))->assertForbidden();
        $this->actingAs($trainer)->get(route('resources.download', [$t, $r]))->assertOk();

        $attendee = User::factory()->create();
        $t->attendees()->attach($attendee->id, ['status' => 'confirmed']);
        $this->actingAs($attendee)->get(route('trainings.show', $t))->assertSee('<video', false);
    }

    public function test_upload_rejects_dangerous_types_and_requires_file_or_link(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        [$trainer, $t] = $this->ownedTraining();
        $this->actingAs($trainer)->post(route('trainer.resources.store', $t), ['type' => 'file', 'title' => 'x', 'file' => \Illuminate\Http\UploadedFile::fake()->create('a.html', 1, 'text/html')])->assertSessionHasErrors('file');
        $this->actingAs($trainer)->post(route('trainer.resources.store', $t), ['type' => 'file', 'title' => 'x', 'file' => \Illuminate\Http\UploadedFile::fake()->create('a.php', 1)])->assertSessionHasErrors('file');
        $this->actingAs($trainer)->post(route('trainer.resources.store', $t), ['type' => 'file', 'title' => 'x'])->assertSessionHasErrors(['url', 'file']);
        $this->assertDatabaseCount('training_resources', 0);
    }
}
