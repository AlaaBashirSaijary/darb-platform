<?php

namespace App\Http\Controllers;

use App\Models\Image;
use App\Models\Registration;
use App\Models\Training;
use App\Rules\ProofImage;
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
        $training->load(['trainer', 'resources', 'reviews.user', 'track']);
        $answered = $training->qa()->whereNotNull('answer')->where('answer', '!=', '')->get();
        $user = $request->user();

        return view('trainings.show', [
            'training' => $training,
            'answered' => $answered,
            'canSeeLink' => $training->canSeeMeetingUrl($user),
            'myReview' => $user ? $training->reviews->firstWhere('user_id', $user->id) : null,
            'seatsLeft' => $training->seatsLeft(),
            'registered' => $user ? $training->attendees()->whereKey($user->id)->exists() : false,
            'registration' => $user ? $user->registrationFor($training) : null,
        ]);
    }

    public function register(Request $request, Training $training): RedirectResponse
    {
        $user = $request->user();
        if ($training->hasEnded()) {
            return back()->with('error', __('انتهى هذا التدريب ولم يعد الحجز متاحاً.'));
        }
        if ($training->track_id) {
            return redirect()->route('tracks.show', $training->track)->with('error', __('هذه الجلسة جزء من مسار؛ سجّل في المسار لتحضر جميع جلساته.'));
        }
        $paid = $training->isPaid();
        if ($paid) {
            $request->validate([
                'payment_ref' => ['nullable', 'string', 'max:120'],
                'proof' => ['nullable', new ProofImage],
            ]);
            if (! $request->filled('payment_ref') && ! $request->hasFile('proof')) {
                return back()->withErrors(['payment_ref' => __('أدخل رقم العملية أو ارفع صورة الإيصال ليتحقق المدرّب من الدفع.')]);
            }
        }

        $result = DB::transaction(function () use ($training, $user, $paid, $request) {
            // Lock the row so two simultaneous bookings can't exceed the capacity.
            $locked = Training::query()->lockForUpdate()->findOrFail($training->id);
            $existing = Registration::where('user_id', $user->id)->where('training_id', $locked->id)->first();
            if ($existing && $existing->status !== 'rejected') {
                return 'already';
            }
            if ($locked->isFull()) {
                return 'full';
            }
            $data = ['status' => 'confirmed', 'amount' => null, 'currency' => null, 'commission' => 0, 'payment_ref' => null, 'reject_reason' => null, 'confirmed_at' => now()];
            if ($paid) {
                Image::forget($existing?->proof_key);
                $data = [
                    'status' => 'pending', 'amount' => $locked->price, 'currency' => $locked->currency, 'commission' => 0,
                    'payment_ref' => $request->filled('payment_ref') ? trim($request->string('payment_ref')) : null,
                    'proof_key' => $request->hasFile('proof') ? Image::storeUpload($request->file('proof'), $user, Image::PROOF_MAX_BYTES) : null,
                    'reject_reason' => null, 'confirmed_at' => null,
                ];
            }
            Registration::updateOrCreate(['user_id' => $user->id, 'training_id' => $locked->id], $data);

            return $paid ? 'pending' : 'ok';
        });

        if ($result === 'full') {
            return back()->with('error', __('عذراً، اكتملت المقاعد لهذا التدريب.'));
        }
        if ($result === 'pending') {
            return back()->with('status', __('وصل إثبات الدفع للمدرّب. سيُفتح لك رابط الانضمام فور تأكيده.'));
        }

        return back()->with('status', __('تم حجز مقعدك. رابط الانضمام ظاهر لك الآن.'));
    }

    public function cancel(Request $request, Training $training): RedirectResponse
    {
        $reg = $request->user()->registrationFor($training);
        if ($reg && $reg->isConfirmed() && $reg->amount !== null && (float) $reg->amount > 0) {
            return back()->with('error', __('الحجز مدفوع. للاسترجاع تواصل مع المدرّب.'));
        }
        if ($reg) {
            Image::forget($reg->proof_key);
            $reg->delete();
        }

        return back()->with('status', __('تم إلغاء الحجز.'));
    }

    public function mine(Request $request)
    {
        return view('trainings.mine', [
            'trainings' => $request->user()->registeredTrainings()->with('trainer')->orderBy('starts_at')->get(),
            'streak' => \App\Support\Streak::for($request->user()),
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
