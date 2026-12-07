<?php

namespace Tests\Feature;

use App\Models\Training;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_is_arabic_rtl(): void
    {
        $this->get('/')->assertOk()->assertSee('lang="ar" dir="rtl"', false)->assertSee('اختر مجالك');
    }

    public function test_switching_to_english_flips_language_direction_and_text(): void
    {
        $this->get('/lang/en')->assertRedirect(url('/en'));
        $this->get('/en')->assertSee('lang="en" dir="ltr"', false)->assertSee('Pick your field')->assertDontSee('اختر مجالك');
        $this->get('/lang/ar');
        $this->get('/')->assertSee('dir="rtl"', false);
        $this->get('/en')->assertSee('dir="ltr"', false); // URL decides on public pages, not the session
    }

    public function test_unknown_language_is_rejected(): void
    {
        $this->get('/lang/xx')->assertNotFound();
    }

    public function test_browser_language_is_used_when_nothing_is_chosen(): void
    {
        $this->withHeader('Accept-Language', 'en-US,en;q=0.9')->get('/login')->assertSee('lang="ar"', false); // browser language no longer flips private pages
        $this->withHeader('Referer', url('/en/trainings'))->get('/login')->assertSee('lang="en"', false);
        $this->withHeader('Accept-Language', 'fr-FR')->get('/login')->assertSee('lang="ar"', false);
        $this->withHeader('Accept-Language', 'en-US')->get('/')->assertSee('lang="ar"', false); // public pages ignore the browser header
    }

    public function test_member_language_is_saved_and_applied(): void
    {
        $u = User::factory()->create();
        $this->actingAs($u)->get('/lang/en');
        $this->assertSame('en', $u->fresh()->locale);

        $this->flushSession();
        $this->actingAs($u->fresh())->get('/profile')->assertSee('lang="en"', false);
    }

    public function test_constant_labels_and_flash_messages_are_translated(): void
    {
        $t = Training::factory()->create(['category' => 'tech']);
        $this->get('/lang/en');
        $this->get(route('en.trainings.show', $t))->assertSee('Technology')->assertSee('Add to calendar');
        $this->actingAs(User::factory()->create())->post(route('trainings.register', $t))->assertSessionHas('status', 'Your seat is booked. The join link is now visible to you.');
    }

    public function test_every_arabic_translation_key_has_an_english_entry(): void
    {
        $en = json_decode(file_get_contents(base_path('lang/en.json')), true);
        $missing = [];
        $files = array_merge(
            glob(resource_path('views/*.php')), glob(resource_path('views/*/*.php')),
            glob(app_path('*/*.php')), glob(app_path('*/*/*.php')) ?: [], glob(app_path('*.php')) ?: [],
        );
        foreach ($files as $f) {
            preg_match_all("/__\('((?:[^'\\\\]|\\\\.)*)'\)/u", file_get_contents($f), $m);
            foreach ($m[1] as $k) {
                $k = stripslashes($k);
                if (preg_match('/\p{Arabic}/u', $k) && ! array_key_exists($k, $en)) {
                    $missing[] = basename($f).': '.$k;
                }
            }
        }
        $this->assertSame([], $missing);
    }
}
