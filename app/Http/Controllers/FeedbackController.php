<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\Review;
use App\Models\Training;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FeedbackController extends Controller
{
    public function review(Request $request, Training $training): RedirectResponse
    {
        $user = $request->user();
        abort_if($training->isOwnedBy($user), 403, __('لا يمكنك تقييم تدريبك.'));
        abort_unless($training->attendees()->whereKey($user->id)->exists(), 403, __('التقييم للمسجّلين في التدريب فقط.'));
        abort_unless($training->hasEnded(), 403, __('يمكنك التقييم بعد انتهاء التدريب.'));

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:500'],
        ]);
        Review::updateOrCreate(['user_id' => $user->id, 'training_id' => $training->id], $data);

        return back()->with('status', __('شكراً، تم حفظ تقييمك.'));
    }

    public function trainingCertificate(Request $request, Training $training)
    {
        $user = $request->user();
        abort_unless($training->attendees()->whereKey($user->id)->exists(), 403, __('الشهادة للمسجّلين في التدريب.'));
        abort_unless($training->hasEnded(), 403, __('تصدر الشهادة بعد انتهاء التدريب.'));
        $training->loadMissing('trainer');
        $extra = [];
        if ($training->platform === 'darb') {
            // Darb Live knows who really attended, so the certificate proves presence, not just a booking.
            $live = $training->live_started_at ? max(1, (int) ceil(($training->live_ended_at ?? now())->diffInSeconds($training->live_started_at, true) / 60)) : 0;
            abort_unless($live > 0, 403, __('لم تُعقد جلسة البث بعد.'));
            $seconds = (int) DB::table('live_viewers')->where('training_id', $training->id)->where('user_id', $user->id)->value('seconds_present');
            $attended = intdiv($seconds, 60);
            $needed = max(1, (int) ceil(min($live, $training->duration_minutes) * 0.5));
            abort_unless($attended >= $needed, 403, __('تُمنح الشهادة لمن حضر نصف الجلسة على الأقل. حضورك المسجّل: :a دقيقة من :n المطلوبة.', ['a' => $attended, 'n' => $needed]));
            $extra = ['attended_minutes' => $attended, 'session_minutes' => $live];
        }
        $cert = Certificate::issue($user, 'training', $training->id, $training->title, $training->trainer->name, $extra);

        return redirect()->route('certificates.show', $cert->code);
    }

    public function courseCertificate(Request $request, Course $course)
    {
        $user = $request->user();
        abort_unless($course->isEnrolled($user), 403, __('الشهادة للمسجّلين في الدورة.'));
        $total = $course->lessons()->count();
        $done = $user->completedLessons()->whereIn('lessons.id', $course->lessons()->pluck('id'))->count();
        abort_unless($total > 0 && $done >= $total, 403, __('أكمل جميع الدروس لتحصل على الشهادة.'));
        $course->loadMissing('trainer');
        $cert = Certificate::issue($user, 'course', $course->id, $course->title, $course->trainer->name);

        return redirect()->route('certificates.show', $cert->code);
    }

    /** Public lookup form: type a certificate code, land on its verification page. */
    public function verify(Request $request)
    {
        $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $request->query('code', '')));
        if ($code !== '' && Certificate::where('code', $code)->exists()) {
            return redirect()->route('certificates.show', $code);
        }

        return view('certificates.verify', ['code' => $code, 'notFound' => $code !== '']);
    }

    /** Public: anyone with the code can verify a certificate. */
    public function show(string $code)
    {
        $cert = Certificate::with('user')->where('code', strtoupper($code))->firstOrFail();

        return view('certificates.show', ['cert' => $cert]);
    }
}
