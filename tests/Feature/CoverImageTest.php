<?php

namespace Tests\Feature;

use App\Models\Image;
use App\Models\Training;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class CoverImageTest extends TestCase
{
    use RefreshDatabase;

    /** Minimal valid PNG of the given size, built without GD. */
    private function png(int $w, int $h): string
    {
        $raw = '';
        for ($y = 0; $y < $h; $y++) {
            $raw .= "\0".str_repeat("\x35\x52\xF5", $w);
        }
        $chunk = fn ($t, $d) => pack('N', strlen($d)).$t.$d.pack('N', crc32($t.$d));

        return "\x89PNG\r\n\x1a\n".$chunk('IHDR', pack('NNCCCCC', $w, $h, 8, 2, 0, 0, 0)).$chunk('IDAT', gzcompress($raw)).$chunk('IEND', '');
    }

    private function payload(array $extra = []): array
    {
        return $extra + ['title' => 'T', 'description' => 'd', 'category' => 'tech', 'platform' => 'zoom',
            'meeting_url' => 'https://zoom.us/j/123', 'starts_at' => now()->addDay()->format('Y-m-d\TH:i'), 'duration_minutes' => 60];
    }

    public function test_trainer_uploads_cover_and_it_is_served(): void
    {
        $t = User::factory()->create(['role' => 'trainer']);
        $file = UploadedFile::fake()->createWithContent('c.png', $this->png(640, 320));
        $this->actingAs($t)->post('/trainer/trainings', $this->payload(['cover' => $file]))->assertRedirect();

        $training = Training::first();
        $this->assertNotNull($training->cover_key);
        $res = $this->get('/media/'.$training->cover_key)->assertOk();
        $this->assertSame('image/png', $res->headers->get('Content-Type'));
        $this->get(route('trainings.show', $training))->assertSee($training->cover_key);
    }

    public function test_non_image_and_oversized_are_rejected(): void
    {
        $t = User::factory()->create(['role' => 'trainer']);
        $bad = UploadedFile::fake()->createWithContent('x.png', '<?php echo 1;');
        $this->actingAs($t)->post('/trainer/trainings', $this->payload(['cover' => $bad]))->assertSessionHasErrors('cover');
        $big = UploadedFile::fake()->createWithContent('b.png', $this->png(640, 320).str_repeat('0', Image::MAX_BYTES));
        $this->actingAs($t)->post('/trainer/trainings', $this->payload(['cover' => $big]))->assertSessionHasErrors('cover');
        $this->assertSame(0, Training::count());
    }

    public function test_replace_and_remove_clean_up_old_images(): void
    {
        $t = User::factory()->create(['role' => 'trainer']);
        $this->actingAs($t)->post('/trainer/trainings', $this->payload(['cover' => UploadedFile::fake()->createWithContent('a.png', $this->png(640, 320))]));
        $training = Training::first();
        $old = $training->cover_key;

        $this->actingAs($t)->put('/trainer/trainings/'.$training->id, $this->payload(['cover' => UploadedFile::fake()->createWithContent('b.png', $this->png(800, 400))]))->assertRedirect();
        $training->refresh();
        $this->assertNotSame($old, $training->cover_key);
        $this->assertSame(1, Image::count());

        $this->actingAs($t)->put('/trainer/trainings/'.$training->id, $this->payload(['remove_cover' => 1]))->assertRedirect();
        $this->assertNull($training->fresh()->cover_key);
        $this->assertSame(0, Image::count());
    }

    public function test_unknown_media_key_is_404(): void
    {
        $this->get('/media/'.\Illuminate\Support\Str::uuid())->assertNotFound();
    }

    public function test_trainer_dashboard_and_create_page_render(): void
    {
        $t = User::factory()->create(['role' => 'trainer']);
        $this->actingAs($t)->get('/trainer')->assertOk()->assertSee(__('جلسات قادمة'));
        $this->actingAs($t)->get('/trainer/trainings/create')->assertOk()->assertSee('multipart/form-data', false);
    }
}
