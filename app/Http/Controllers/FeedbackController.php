<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\Review;
use App\Models\Training;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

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
        $cert = Certificate::issue($user, 'training', $training->id, $training->title, $training->trainer->name);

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

    /** Public: anyone with the code can verify a certificate. */
    public function show(string $code)
    {
        $cert = Certificate::with('user')->where('code', strtoupper($code))->firstOrFail();

        return view('certificates.show', ['cert' => $cert]);
    }
}
