<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Models\Image;
use App\Models\Track;
use App\Models\TrackEnrollment;
use App\Models\TrackPost;
use App\Rules\ProofImage;
use App\Support\Attendance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TrackController extends Controller
{
    /** Share of sessions a member must attend to earn the track certificate. */
    public const CERT_RATIO = 0.7;

    public function index()
    {
        $tracks = Track::query()->where('is_published', true)->with('trainer')
            ->withCount('sessions')->has('sessions')->latest()->limit(48)->get();

        return view('tracks.index', ['tracks' => $tracks]);
    }

    public function show(Request $request, Track $track)
    {
        $user = $request->user();
        abort_unless($track->isVisibleTo($user), 404);
        if ($redirect = $track->canonicalRedirect($request, 'tracks.show', 'track')) {
            return $redirect;
        }
        $track->load('trainer');
        $sessions = $track->sessions()->get();
        $enrollment = $track->enrollmentOf($user);
        $isMember = $enrollment?->isConfirmed() ?? false;
        $canPost = $isMember || $track->isOwnedBy($user) || (bool) $user?->isAdmin();

        return view('tracks.show', [
            'track' => $track,
            'sessions' => $sessions,
            'enrollment' => $enrollment,
            'isMember' => $isMember,
            'canPost' => $canPost,
            'seatsLeft' => $track->seatsLeft(),
            'posts' => $canPost ? $track->posts()->with('user')->orderByDesc('id')->limit(50)->get() : collect(),
            'progress' => $isMember ? $this->progress($sessions, $user) : null,
            'certificate' => $user ? Certificate::where(['user_id' => $user->id, 'kind' => 'track', 'subject_id' => $track->id])->first() : null,
        ]);
    }

    public function enroll(Request $request, Track $track): RedirectResponse
    {
        $user = $request->user();
        abort_unless($track->is_published, 404);
        if ($track->isOwnedBy($user)) {
            return back()->with('error', __('لا يمكنك التسجيل في مسارك.'));
        }
        if (! $track->sessions()->exists()) {
            return back()->with('error', __('لم تُضف جلسات لهذا المسار بعد.'));
        }
        $paid = $track->isPaid();
        if ($paid) {
            $request->validate(['payment_ref' => ['nullable', 'string', 'max:120'], 'proof' => ['nullable', new ProofImage]]);
            if (! $request->filled('payment_ref') && ! $request->hasFile('proof')) {
                return back()->withErrors(['payment_ref' => __('أدخل رقم العملية أو ارفع صورة الإيصال ليتحقق المدرّب من الدفع.')]);
            }
        }

        $result = DB::transaction(function () use ($track, $user, $paid, $request) {
            $locked = Track::query()->lockForUpdate()->findOrFail($track->id);
            $existing = TrackEnrollment::where('track_id', $locked->id)->where('user_id', $user->id)->first();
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
            $enrollment = TrackEnrollment::updateOrCreate(['track_id' => $locked->id, 'user_id' => $user->id], $data);
            if (! $paid) {
                $enrollment->setRelation('track', $locked);
                $enrollment->grantAll();
            }

            return $paid ? 'pending' : 'ok';
        });

        return match ($result) {
            'full' => back()->with('error', __('عذراً، اكتملت المقاعد لهذا المسار.')),
            'already' => back(),
            'pending' => back()->with('status', __('وصل إثبات الدفع للمدرّب. ستُفتح لك جميع جلسات المسار فور تأكيده.')),
            default => back()->with('status', __('تم تسجيلك في المسار. جلساته ظاهرة في «حجوزاتي».')),
        };
    }

    public function cancel(Request $request, Track $track): RedirectResponse
    {
        $enrollment = $track->enrollmentOf($request->user());
        if ($enrollment && $enrollment->isPaidAndConfirmed()) {
            return back()->with('error', __('التسجيل مدفوع. للاسترداد تواصل مع المدرّب.'));
        }
        if ($enrollment) {
            $enrollment->revokeAll();
            Image::forget($enrollment->proof_key);
            $enrollment->delete();
        }

        return back()->with('status', __('تم إلغاء تسجيلك في المسار.'));
    }

    public function post(Request $request, Track $track): RedirectResponse
    {
        $user = $request->user();
        abort_unless($track->enrollmentOf($user)?->isConfirmed() || $track->isOwnedBy($user) || $user->isAdmin(), 403, __('المناقشة لمسجّلي المسار فقط.'));
        $data = $request->validate(['body' => ['required', 'string', 'max:1000']]);
        $body = trim($data['body']);
        abort_if($body === '', 422);
        $post = new TrackPost(['body' => $body]);
        $post->track_id = $track->id;
        $post->user_id = $user->id;
        $post->save();

        return back()->with('status', __('تم نشر مشاركتك.'));
    }

    public function destroyPost(Request $request, Track $track, TrackPost $post): RedirectResponse
    {
        $user = $request->user();
        abort_unless((int) $post->track_id === (int) $track->id, 404);
        abort_unless((int) $post->user_id === (int) $user->id || $track->isOwnedBy($user) || $user->isAdmin(), 403);
        $post->delete();

        return back()->with('status', __('تم حذف المشاركة.'));
    }

    public function certificate(Request $request, Track $track): RedirectResponse
    {
        $user = $request->user();
        abort_unless($track->enrollmentOf($user)?->isConfirmed(), 403, __('الشهادة لمسجّلي المسار.'));
        $sessions = $track->sessions()->get();
        abort_if($sessions->isEmpty(), 403, __('لم تُضف جلسات لهذا المسار بعد.'));
        abort_if($sessions->contains(fn ($s) => ! $s->hasEnded()), 403, __('تصدر الشهادة بعد انتهاء جميع جلسات المسار.'));

        $total = $sessions->count();
        $attended = $sessions->filter(fn ($s) => Attendance::counts($s, $user))->count();
        $needed = (int) ceil($total * self::CERT_RATIO);
        abort_unless($attended >= $needed, 403, __('تُمنح الشهادة لمن حضر :n جلسات على الأقل من :t. حضورك المسجّل: :a.', ['n' => $needed, 't' => $total, 'a' => $attended]));

        $extra = ['sessions_attended' => $attended, 'sessions_total' => $total];
        $darb = $sessions->where('platform', 'darb');
        if ($darb->isNotEmpty()) {
            $stats = $darb->map(fn ($s) => Attendance::darb($s, $user));
            $extra += ['attended_minutes' => (int) $stats->sum('attended'), 'session_minutes' => (int) $stats->sum('live')];
        }
        $track->loadMissing('trainer');
        $cert = Certificate::issue($user, 'track', $track->id, $track->title, $track->trainer->name, $extra);

        return redirect()->route('certificates.show', $cert->code);
    }

    /** Per session: has it ended, and did the member attend. */
    private function progress($sessions, $user): array
    {
        $rows = $sessions->map(fn ($s) => ['id' => $s->id, 'ended' => $s->hasEnded(), 'attended' => $s->hasEnded() ? Attendance::counts($s, $user) : null]);
        $done = $rows->where('ended', true);

        return ['rows' => $rows->keyBy('id'), 'ended' => $done->count(), 'attended' => $done->where('attended', true)->count(), 'total' => $sessions->count()];
    }
}
