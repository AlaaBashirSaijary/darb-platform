<?php

namespace App\Http\Controllers;

use App\Models\Training;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Darb Live: browser-to-browser (WebRTC) broadcast from the trainer to registered trainees.
 * Our server only relays signalling + chat; no third-party service touches the media.
 */
class LiveController extends Controller
{
    private const ONLINE_SECONDS = 15;

    public function room(Request $request, Training $training)
    {
        $this->authorizeMember($request, $training);
        if ($training->platform !== 'darb') {
            return redirect()->route('trainings.show', $training);
        }

        return view('live.room', [
            'training' => $training->load('trainer'),
            'isTrainer' => $training->isOwnedBy($request->user()),
            'iceServers' => config('app.live_ice_servers'),
        ]);
    }

    public function poll(Request $request, Training $training): JsonResponse
    {
        $this->authorizeMember($request, $training);
        $me = $request->user();
        $isTrainer = $training->isOwnedBy($me);
        $sig = max(0, (int) $request->query('sig', 0));
        $msg = max(0, (int) $request->query('msg', 0));
        $now = now();

        // Verified attendance: count the time between polls, but only while the session is on air and never more than a short gap.
        $prev = DB::table('live_viewers')->where('training_id', $training->id)->where('user_id', $me->id)->first(['last_seen_at']);
        $onAir = $training->live_started_at !== null && $training->live_ended_at === null;
        $gain = ($onAir && $prev) ? (int) min(self::ONLINE_SECONDS, max(0, $now->diffInSeconds(\Illuminate\Support\Carbon::parse($prev->last_seen_at), true))) : 0;
        DB::table('live_viewers')->upsert(
            [['training_id' => $training->id, 'user_id' => $me->id, 'first_seen_at' => $now, 'last_seen_at' => $now, 'hand_raised' => false]],
            ['training_id', 'user_id'],
            ['last_seen_at']
        );
        if ($gain > 0) {
            DB::table('live_viewers')->where('training_id', $training->id)->where('user_id', $me->id)->increment('seconds_present', $gain);
        }
        if (random_int(1, 60) === 1) {
            DB::table('live_signals')->where('created_at', '<', $now->copy()->subMinutes(10))->delete();
        }

        $signals = DB::table('live_signals')->where('training_id', $training->id)->where('to_user_id', $me->id)
            ->where('id', '>', $sig)->orderBy('id')->limit(100)->get(['id', 'from_user_id as from', 'type', 'payload']);

        $messages = DB::table('live_messages')->join('users', 'users.id', '=', 'live_messages.user_id')
            ->where('live_messages.training_id', $training->id)
            ->when($msg > 0, fn ($q) => $q->where('live_messages.id', '>', $msg))
            ->orderByDesc('live_messages.id')->limit($msg > 0 ? 100 : 50)
            ->get(['live_messages.id', 'users.name', 'live_messages.user_id', 'live_messages.body'])
            ->reverse()->values()->map(fn ($m) => ['id' => $m->id, 'name' => $m->name, 'trainer' => (int) $m->user_id === (int) $training->trainer_id, 'body' => $m->body]);

        $cutoff = $now->copy()->subSeconds(self::ONLINE_SECONDS);
        $online = DB::table('live_viewers')->join('users', 'users.id', '=', 'live_viewers.user_id')
            ->where('training_id', $training->id)->where('last_seen_at', '>=', $cutoff)
            ->where('live_viewers.user_id', '!=', $training->trainer_id)->orderBy('first_seen_at')
            ->get(['users.id', 'users.name', 'live_viewers.hand_raised', 'live_viewers.speaker']);
        $trainerSeen = DB::table('live_viewers')->where('training_id', $training->id)->where('user_id', $training->trainer_id)->where('last_seen_at', '>=', $cutoff)->exists();

        return response()->json([
            'status' => $training->live_ended_at ? 'ended' : ($training->live_started_at ? 'live' : 'idle'),
            'epoch' => (int) $training->live_epoch,
            'recording' => (bool) $training->live_recording && ! $training->live_ended_at,
            'trainer_online' => $trainerSeen,
            'trainer_id' => (int) $training->trainer_id,
            'viewers' => $online->count(),
            'people' => $isTrainer ? $online->map(fn ($v) => ['id' => $v->id, 'name' => $v->name, 'hand' => (bool) $v->hand_raised, 'speaker' => (bool) $v->speaker])->values() : [],
            'speaker' => $online->firstWhere('speaker', true) ? ['id' => $online->firstWhere('speaker', true)->id, 'name' => $online->firstWhere('speaker', true)->name] : null,
            'speaking' => $isTrainer ? false : (bool) $online->firstWhere('id', $me->id)?->speaker,
            'hand' => $isTrainer ? false : (bool) $online->firstWhere('id', $me->id)?->hand_raised,
            'signals' => $signals,
            'messages' => $messages,
        ])->header('Cache-Control', 'no-store');
    }

    public function start(Request $request, Training $training): JsonResponse
    {
        abort_unless($training->isOwnedBy($request->user()) && $training->platform === 'darb', 403);
        DB::transaction(function () use ($training) {
            DB::table('live_signals')->where('training_id', $training->id)->delete();
            DB::table('live_viewers')->where('training_id', $training->id)->update(['hand_raised' => false, 'speaker' => false]);
            $training->forceFill([
                'live_started_at' => $training->live_started_at && ! $training->live_ended_at ? $training->live_started_at : now(),
                'live_ended_at' => null,
                'live_recording' => false,
                'live_epoch' => $training->live_epoch + 1,
            ])->save();
        });

        return response()->json(['epoch' => (int) $training->live_epoch]);
    }

    public function end(Request $request, Training $training): JsonResponse
    {
        abort_unless($training->isOwnedBy($request->user()), 403);
        $training->forceFill(['live_ended_at' => now(), 'live_recording' => false])->save();
        DB::table('live_viewers')->where('training_id', $training->id)->update(['speaker' => false]);
        DB::table('live_signals')->where('training_id', $training->id)->delete();

        return response()->json(['ok' => true]);
    }

    public function signal(Request $request, Training $training): JsonResponse
    {
        $this->authorizeMember($request, $training);
        $data = $request->validate([
            'to' => ['required', 'integer'],
            'type' => ['required', 'in:join,offer,answer,ice,uoffer,uanswer,uice,lowdata'],
            'payload' => ['required', 'string', 'max:20000'],
        ]);
        $me = $request->user();
        $to = (int) $data['to'];
        abort_if($to === (int) $me->id || ! $training->live_started_at || $training->live_ended_at, 422);

        // Trainer -> a registered trainee, or trainee -> trainer only (no trainee-to-trainee relay).
        if ($training->isOwnedBy($me)) {
            abort_unless($training->attendees()->whereKey($to)->exists(), 422);
        } else {
            abort_unless($to === (int) $training->trainer_id, 422);
        }
        // Upstream (trainee voice) signals are only valid for the trainee currently given the floor.
        if (str_starts_with($data['type'], 'u')) {
            $isSpeaker = $training->isOwnedBy($me)
                ? DB::table('live_viewers')->where('training_id', $training->id)->where('user_id', $to)->where('speaker', true)->exists()
                : DB::table('live_viewers')->where('training_id', $training->id)->where('user_id', $me->id)->where('speaker', true)->exists();
            abort_unless($isSpeaker, 422);
        }

        DB::table('live_signals')->insert([
            'training_id' => $training->id, 'from_user_id' => $me->id, 'to_user_id' => $to,
            'type' => $data['type'], 'payload' => $data['payload'], 'created_at' => now(),
        ]);

        return response()->json(['ok' => true]);
    }

    public function message(Request $request, Training $training): JsonResponse
    {
        $this->authorizeMember($request, $training);
        $data = $request->validate(['body' => ['required', 'string', 'max:500']]);
        $body = trim($data['body']);
        abort_if($body === '', 422);
        DB::table('live_messages')->insert(['training_id' => $training->id, 'user_id' => $request->user()->id, 'body' => $body, 'created_at' => now()]);

        return response()->json(['ok' => true]);
    }

    /** Trainee toggles own raised hand; the trainer can lower anyone's. */
    public function hand(Request $request, Training $training): JsonResponse
    {
        $this->authorizeMember($request, $training);
        $me = $request->user();
        $target = $me->id;
        if ($training->isOwnedBy($me) && $request->filled('user')) {
            $target = (int) $request->input('user');
            $raise = false;
        } else {
            abort_if($training->isOwnedBy($me), 422);
            $raise = $request->boolean('raised');
        }
        DB::table('live_viewers')->where('training_id', $training->id)->where('user_id', $target)->update(['hand_raised' => $raise]);

        return response()->json(['ok' => true]);
    }

    /** Trainer gives the floor to one raised-hand trainee (or takes it back); a trainee may release it. */
    public function speaker(Request $request, Training $training): JsonResponse
    {
        $this->authorizeMember($request, $training);
        $me = $request->user();
        if ($training->isOwnedBy($me)) {
            DB::transaction(function () use ($request, $training) {
                DB::table('live_viewers')->where('training_id', $training->id)->update(['speaker' => false]);
                if ($request->filled('user')) {
                    $ok = $training->attendees()->whereKey((int) $request->input('user'))->exists();
                    abort_unless($ok, 422);
                    DB::table('live_viewers')->where('training_id', $training->id)->where('user_id', (int) $request->input('user'))
                        ->update(['speaker' => true, 'hand_raised' => false]);
                }
            });
        } else {
            DB::table('live_viewers')->where('training_id', $training->id)->where('user_id', $me->id)->update(['speaker' => false]);
        }

        return response()->json(['ok' => true]);
    }

    /** Trainer flags that the session is being recorded locally so every attendee sees a notice. */
    public function recording(Request $request, Training $training): JsonResponse
    {
        abort_unless($training->isOwnedBy($request->user()) && $training->live_started_at && ! $training->live_ended_at, 403);
        $training->forceFill(['live_recording' => $request->boolean('on')])->save();

        return response()->json(['recording' => (bool) $training->live_recording]);
    }

    private function authorizeMember(Request $request, Training $training): void
    {
        abort_unless($training->canSeeMeetingUrl($request->user()), 403, __('البث متاح للمدرّب والمسجّلين فقط.'));
    }
}
