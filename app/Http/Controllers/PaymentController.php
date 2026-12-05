<?php

namespace App\Http\Controllers;

use App\Mail\PaymentUpdate;
use App\Models\Image;
use App\Models\Registration;
use App\Models\TrackEnrollment;
use App\Support\Earnings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

/** Manual payments: the trainer approves or rejects the trainee's proof; the platform's commission is recorded on approval. */
class PaymentController extends Controller
{
    public function confirm(Request $request, Registration $registration): RedirectResponse
    {
        $this->authorizeOwner($request, $registration);
        abort_unless($registration->isPending(), 409);
        $amount = (float) $registration->amount;
        $registration->update([
            'status' => 'confirmed', 'confirmed_at' => now(), 'reject_reason' => null,
            'commission' => Registration::commissionFor($amount),
        ]);
        $this->notify($registration);

        return back()->with('status', __('تم تأكيد الدفع وفُتح الحجز للمتدرّب.'));
    }

    public function reject(Request $request, Registration $registration): RedirectResponse
    {
        $this->authorizeOwner($request, $registration);
        abort_if($registration->status === 'rejected', 409);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:200']]);
        $registration->update(['status' => 'rejected', 'commission' => 0, 'confirmed_at' => null, 'reject_reason' => $data['reason'] ?? null]);
        $this->notify($registration);

        return back()->with('status', __('تم رفض الدفع وتحرير المقعد.'));
    }

    public function confirmEnrollment(Request $request, TrackEnrollment $enrollment): RedirectResponse
    {
        $this->authorizeTrackOwner($request, $enrollment);
        abort_unless($enrollment->isPending(), 409);
        $enrollment->update(['status' => 'confirmed', 'confirmed_at' => now(), 'reject_reason' => null, 'commission' => Registration::commissionFor((float) $enrollment->amount)]);
        $enrollment->grantAll();
        $this->notify($enrollment);

        return back()->with('status', __('تم تأكيد الدفع وفُتحت جميع جلسات المسار للمتدرّب.'));
    }

    public function rejectEnrollment(Request $request, TrackEnrollment $enrollment): RedirectResponse
    {
        $this->authorizeTrackOwner($request, $enrollment);
        abort_if($enrollment->status === 'rejected', 409);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:200']]);
        $enrollment->update(['status' => 'rejected', 'commission' => 0, 'confirmed_at' => null, 'reject_reason' => $data['reason'] ?? null]);
        $enrollment->revokeAll();
        $this->notify($enrollment);

        return back()->with('status', __('تم رفض الدفع وتحرير المقعد.'));
    }

    public function enrollmentProof(Request $request, TrackEnrollment $enrollment)
    {
        $user = $request->user();
        $allowed = $user->isAdmin() || (int) $enrollment->user_id === (int) $user->id || $enrollment->track->isOwnedBy($user);
        abort_unless($allowed && $enrollment->proof_key, 404);

        return $this->image($enrollment->proof_key);
    }

    /** Receipts are private: only the trainer, the trainee and platform admins may open them. */
    public function proof(Request $request, Registration $registration)
    {
        $user = $request->user();
        $allowed = $user->isAdmin() || (int) $registration->user_id === (int) $user->id || $registration->training->isOwnedBy($user);
        abort_unless($allowed && $registration->proof_key, 404);

        return $this->image($registration->proof_key);
    }

    private function image(string $key)
    {
        $image = Image::where('key', $key)->firstOrFail();

        return response(base64_decode($image->data), 200, [
            'Content-Type' => $image->mime,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }

    public function earnings(Request $request)
    {
        $user = $request->user();

        return view('trainer.earnings', [
            'rows' => Earnings::rows($user->id),
            'pending' => Registration::with(['user', 'training'])->where('status', 'pending')
                ->whereHas('training', fn ($q) => $q->where('trainer_id', $user->id))->orderBy('created_at')->get()
                ->concat(TrackEnrollment::with(['user', 'track'])->where('status', 'pending')->whereHas('track', fn ($q) => $q->where('trainer_id', $user->id))->orderBy('created_at')->get()),
            'settlements' => \Illuminate\Support\Facades\DB::table('commission_settlements')->where('trainer_id', $user->id)->orderByDesc('id')->limit(20)->get(),
        ]);
    }

    private function authorizeTrackOwner(Request $request, TrackEnrollment $enrollment): void
    {
        abort_unless($enrollment->track->isOwnedBy($request->user()), 403, __('هذا المسار ليس من مساراتك.'));
    }

    private function authorizeOwner(Request $request, Registration $registration): void
    {
        abort_unless($registration->training->isOwnedBy($request->user()), 403, __('هذا التدريب ليس من تدريباتك.'));
    }

    private function notify(Registration|TrackEnrollment $registration): void
    {
        $registration->loadMissing($registration instanceof TrackEnrollment ? ['user', 'track'] : ['user', 'training']);
        $mail = new PaymentUpdate($registration);
        defer(fn () => rescue(fn () => Mail::to($registration->user->email)->send($mail)));
    }
}
