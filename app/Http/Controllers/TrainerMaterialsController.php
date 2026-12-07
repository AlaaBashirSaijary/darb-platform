<?php

namespace App\Http\Controllers;

use App\Mail\RecapReady;
use App\Models\Training;
use App\Models\TrainingQa;
use App\Models\TrainingResource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

/**
 * Post-session materials: recording, slides, files and a written summary,
 * visible only to the trainer and registered attendees.
 */
class TrainerMaterialsController extends Controller
{
    public function edit(Request $request, Training $training)
    {
        $this->authorizeOwner($request, $training);

        return view('trainer.materials', [
            'training' => $training->load(['resources', 'qa']),
            'attendeesCount' => $training->attendees()->count(),
        ]);
    }

    public function updateSummary(Request $request, Training $training): RedirectResponse
    {
        $this->authorizeOwner($request, $training);

        $data = $request->validate(['summary' => ['nullable', 'string', 'max:5000']]);
        $training->update(['summary' => $data['summary'] ?? null]);

        return back()->with('status', __('تم حفظ الملخص.'));
    }

    public function storeResource(Request $request, Training $training): RedirectResponse
    {
        $this->authorizeOwner($request, $training);

        $max = (int) config('filesystems.resources_max_mb', 200);
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(TrainingResource::TYPES))],
            'title' => ['required', 'string', 'max:150'],
            'url' => ['nullable', 'required_without:file', 'url:https', 'max:500'],
            'file' => ['nullable', 'required_without:url', 'file', 'max:'.($max * 1024), 'extensions:'.implode(',', TrainingResource::EXTENSIONS)],
        ], [
            'url.url' => __('أدخل رابطاً صحيحاً يبدأ بـ https://'),
            'url.required_without' => __('ارفع ملفاً أو ألصق رابطاً.'),
            'file.required_without' => __('ارفع ملفاً أو ألصق رابطاً.'),
            'file.max' => __('حجم الملف أكبر من الحد المسموح (:max ميغابايت).', ['max' => $max]),
            'file.extensions' => __('نوع الملف غير مدعوم.'),
            'file.uploaded' => __('تعذّر رفع الملف؛ قد يتجاوز حجمه حد الخادم.'),
        ]);
        abort_if($training->resources()->count() >= 50, 422, __('بلغت الحد الأقصى من المواد (50).'));

        $attrs = ['type' => $data['type'], 'title' => $data['title']];
        if ($request->hasFile('file')) {
            $f = $request->file('file');
            $attrs += [
                'path' => $f->storeAs('training-resources/'.$training->id, \Illuminate\Support\Str::uuid().'.'.strtolower($f->getClientOriginalExtension()), TrainingResource::disk()),
                'original_name' => \Illuminate\Support\Str::limit(basename($f->getClientOriginalName()), 190, ''),
                'mime' => $f->getMimeType(),
                'size' => $f->getSize(),
            ];
        } else {
            $attrs['url'] = $data['url'];
        }
        $training->resources()->create($attrs);

        return back()->with('status', __('تمت إضافة المادة.'));
    }

    public function destroyResource(Request $request, Training $training, TrainingResource $resource): RedirectResponse
    {
        $this->authorizeOwner($request, $training);
        abort_unless((int) $resource->training_id === (int) $training->id, 404);

        $resource->delete();

        return back()->with('status', __('تم حذف المادة.'));
    }

    public function storeQa(Request $request, Training $training): RedirectResponse
    {
        $this->authorizeOwner($request, $training);
        $data = $request->validate(['question' => ['required', 'string', 'max:300'], 'answer' => ['nullable', 'string', 'max:2000']]);
        abort_if($training->qa()->count() >= 100, 422, __('بلغت الحد الأقصى من الأسئلة (100).'));
        $training->qa()->create($data);

        return back()->with('status', __('تمت إضافة السؤال.'));
    }

    public function updateQa(Request $request, Training $training, TrainingQa $qa): RedirectResponse
    {
        $this->authorizeOwner($request, $training);
        abort_unless((int) $qa->training_id === (int) $training->id, 404);
        $data = $request->validate(['answer' => ['nullable', 'string', 'max:2000']]);
        $qa->update(['answer' => $data['answer'] ?? null]);

        return back()->with('status', __('تم حفظ الإجابة.'));
    }

    public function destroyQa(Request $request, Training $training, TrainingQa $qa): RedirectResponse
    {
        $this->authorizeOwner($request, $training);
        abort_unless((int) $qa->training_id === (int) $training->id, 404);
        $qa->delete();

        return back()->with('status', __('تم حذف السؤال.'));
    }

    /** Pulls the attendees' chat questions (messages containing a question mark) into the Q&A list, once each. */
    public function importQa(Request $request, Training $training): RedirectResponse
    {
        $this->authorizeOwner($request, $training);
        $existing = $training->qa()->pluck('question')->all();
        $room = $training->qa()->count();
        $added = 0;
        $messages = DB::table('live_messages')->where('training_id', $training->id)->where('user_id', '!=', $training->trainer_id)->orderBy('id')->limit(300)->pluck('body');
        foreach ($messages as $body) {
            $body = trim((string) $body);
            if ($room + $added >= 100) {
                break;
            }
            if ($body === '' || ! preg_match('/[؟?]/u', $body) || in_array($body, $existing, true)) {
                continue;
            }
            $training->qa()->create(['question' => $body]);
            $existing[] = $body;
            $added++;
        }

        return back()->with('status', $added ? __('تم استيراد :n سؤال من الدردشة. اكتب إجاباتها ثم أرسل الملخص.', ['n' => $added]) : __('لا أسئلة جديدة في الدردشة.'));
    }

    /** One email to the confirmed attendees announcing the recap; at most once a day so nobody is spammed. */
    public function sendRecap(Request $request, Training $training): RedirectResponse
    {
        $this->authorizeOwner($request, $training);
        $hasContent = $training->summary || $training->resources()->exists() || $training->qa()->whereNotNull('answer')->where('answer', '!=', '')->exists();
        if (! $hasContent) {
            return back()->with('error', __('أضف ملخصاً أو مادة أو إجابة أولاً.'));
        }
        if ($training->recap_sent_at && $training->recap_sent_at->gt(now()->subDay())) {
            return back()->with('error', __('أُرسل الملخص قبل أقل من 24 ساعة.'));
        }
        $training->forceFill(['recap_sent_at' => now()])->save();
        $users = $training->attendees()->limit(500)->get();
        foreach ($users as $user) {
            $mail = new RecapReady($training, $user);
            defer(fn () => rescue(fn () => Mail::to($user->email)->send($mail)));
        }

        return back()->with('status', __('سيصل الملخص إلى :n مسجّل بالبريد.', ['n' => $users->count()]));
    }

    private function authorizeOwner(Request $request, Training $training): void
    {
        abort_unless($training->isOwnedBy($request->user()), 403, __('هذا التدريب ليس من تدريباتك.'));
    }
}
