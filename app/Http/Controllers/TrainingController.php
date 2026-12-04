<?php

namespace App\Http\Controllers;

use App\Models\Training;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TrainingController extends Controller
{
    public function show(Request $request, Training $training)
    {
        if ($redirect = $training->canonicalRedirect($request, 'trainings.show', 'training')) {
            return $redirect;
        }
        $training->load(['trainer', 'resources', 'reviews.user']);
        $user = $request->user();

        return view('trainings.show', [
            'training' => $training,
            'canSeeLink' => $training->canSeeMeetingUrl($user),
            'myReview' => $user ? $training->reviews->firstWhere('user_id', $user->id) : null,
            'seatsLeft' => $training->seatsLeft(),
            'registered' => $user ? $training->attendees()->whereKey($user->id)->exists() : false,
        ]);
    }

    public function register(Request $request, Training $training): RedirectResponse
    {
        $userId = $request->user()->id;

        $result = DB::transaction(function () use ($training, $userId) {
            // Lock the row so two simultaneous bookings can't exceed the capacity.
            $locked = Training::query()->lockForUpdate()->findOrFail($training->id);
            if ($locked->attendees()->whereKey($userId)->exists()) {
                return 'already';
            }
            if ($locked->isFull()) {
                return 'full';
            }
            $locked->attendees()->attach($userId);

            return 'ok';
        });

        if ($result === 'full') {
            return back()->with('error', __('عذراً، اكتملت المقاعد لهذا التدريب.'));
        }

        return back()->with('status', __('تم حجز مقعدك. رابط الانضمام ظاهر لك الآن.'));
    }

    public function cancel(Request $request, Training $training): RedirectResponse
    {
        $training->attendees()->detach($request->user()->id);

        return back()->with('status', __('تم إلغاء الحجز.'));
    }

    public function mine(Request $request)
    {
        return view('trainings.mine', [
            'trainings' => $request->user()->registeredTrainings()->with('trainer')->orderBy('starts_at')->get(),
        ]);
    }

    /** iCalendar file; the meeting link is included only for the trainer and registered attendees. */
    public function calendar(Request $request, Training $training)
    {
        $esc = fn (string $v) => str_replace(["\\", ';', ',', "\r\n", "\n", "\r"], ["\\\\", '\\;', '\\,', '\\n', '\\n', '\\n'], $v);
        $start = $training->starts_at->copy()->utc();
        $end = $start->copy()->addMinutes($training->duration_minutes);
        $desc = (string) $training->description;
        if ($training->canSeeMeetingUrl($request->user())) {
            $desc = trim($desc."\n".__('رابط الانضمام: ').($training->platform === 'darb' ? route('live.room', $training) : $training->meeting_url));
        }
        $lines = [
            'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Darb//AR', 'CALSCALE:GREGORIAN', 'BEGIN:VEVENT',
            'UID:training-'.$training->id.'@darb',
            'DTSTAMP:'.now()->utc()->format('Ymd\THis\Z'),
            'DTSTART:'.$start->format('Ymd\THis\Z'),
            'DTEND:'.$end->format('Ymd\THis\Z'),
            'SUMMARY:'.$esc($training->title),
            'DESCRIPTION:'.$esc($desc),
            'END:VEVENT', 'END:VCALENDAR',
        ];

        return response(implode("\r\n", $lines)."\r\n", 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="training-'.$training->id.'.ics"',
        ]);
    }
}
