<?php

namespace Tests\Feature;

use App\Mail\RecapReady;
use App\Models\Registration;
use App\Models\Training;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RecapTest extends TestCase
{
    use RefreshDatabase;

    private function endedSession(): array
    {
        $t = Training::factory()->create(['platform' => 'darb', 'meeting_url' => null, 'starts_at' => now()->subHours(3)]);
        $u = User::factory()->create();
        Registration::create(['user_id' => $u->id, 'training_id' => $t->id, 'status' => 'confirmed']);

        return [$t, $u];
    }

    public function test_chat_questions_are_imported_once_and_only_answered_ones_are_public(): void
    {
        [$t, $u] = $this->endedSession();
        DB::table('live_messages')->insert([
            ['training_id' => $t->id, 'user_id' => $u->id, 'body' => 'ما الفرق بين الاثنين؟', 'created_at' => now()],
            ['training_id' => $t->id, 'user_id' => $u->id, 'body' => 'شكراً جزيلاً', 'created_at' => now()],
            ['training_id' => $t->id, 'user_id' => $t->trainer_id, 'body' => 'هل وصل الصوت؟', 'created_at' => now()],
        ]);
        $this->actingAs($t->trainer)->post(route('trainer.qa.import', $t))->assertSessionHas('status');
        $this->actingAs($t->trainer)->post(route('trainer.qa.import', $t));
        $this->assertSame(1, $t->qa()->count());

        $qa = $t->qa()->first();
        $this->actingAs($u)->get(route('trainings.show', $t))->assertDontSee('ما الفرق بين الاثنين');
        $this->actingAs($t->trainer)->put(route('trainer.qa.update', [$t, $qa]), ['answer' => 'الأول أسرع']);
        $this->actingAs($u)->get(route('trainings.show', $t))->assertSee('ما الفرق بين الاثنين')->assertSee('الأول أسرع');
        $this->actingAs(User::factory()->create())->get(route('trainings.show', $t))->assertDontSee('الأول أسرع');
    }

    public function test_only_owner_manages_qa(): void
    {
        [$t] = $this->endedSession();
        $other = User::factory()->create(['role' => 'trainer']);
        $this->actingAs($other)->post(route('trainer.qa.store', $t), ['question' => 'x'])->assertForbidden();
        $this->actingAs($other)->post(route('trainer.recap', $t))->assertForbidden();
    }

    public function test_recap_email_goes_to_confirmed_attendees_once_a_day(): void
    {
        Mail::fake();
        [$t, $u] = $this->endedSession();
        $pend = User::factory()->create();
        Registration::create(['user_id' => $pend->id, 'training_id' => $t->id, 'status' => 'pending']);
        $this->actingAs($t->trainer)->post(route('trainer.recap', $t))->assertSessionHas('error'); // nothing to send yet
        $t->update(['summary' => 'ملخص مفيد']);
        $this->actingAs($t->trainer)->post(route('trainer.recap', $t))->assertSessionHas('status');
        $this->actingAs($t->trainer)->post(route('trainer.recap', $t))->assertSessionHas('error');
        Mail::assertSent(RecapReady::class, 1);
        Mail::assertSent(RecapReady::class, fn ($m) => $m->hasTo($u->email));
        Mail::assertNotSent(RecapReady::class, fn ($m) => $m->hasTo($pend->email));
    }

    public function test_materials_page_renders_for_trainer(): void
    {
        [$t] = $this->endedSession();
        $t->qa()->create(['question' => 'سؤال؟']);
        $this->actingAs($t->trainer)->get(route('trainer.materials', $t))->assertOk()->assertSee('سؤال؟')->assertSee('أرسل الملخص للمسجّلين');
    }
}
