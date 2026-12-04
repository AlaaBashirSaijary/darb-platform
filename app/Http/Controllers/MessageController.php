<?php

namespace App\Http\Controllers;

use App\Models\DirectMessage;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MessageController extends Controller
{
    public function index(Request $request)
    {
        $me = (int) $request->user()->id;
        $lastIds = DB::table('direct_messages')->where(fn ($q) => $q->where('sender_id', $me)->orWhere('recipient_id', $me))
            ->groupByRaw('case when sender_id = ? then recipient_id else sender_id end', [$me])
            ->selectRaw('max(id) as id')->pluck('id');
        $last = DirectMessage::whereIn('id', $lastIds)->orderByDesc('id')->get();
        $peers = User::whereIn('id', $last->map(fn ($m) => (int) $m->sender_id === $me ? $m->recipient_id : $m->sender_id))->get()->keyBy('id');
        $unread = DirectMessage::where('recipient_id', $me)->whereNull('read_at')->selectRaw('sender_id, count(*) as c')->groupBy('sender_id')->pluck('c', 'sender_id');

        return view('messages.index', [
            'threads' => $last->map(fn ($m) => [
                'peer' => $peers[(int) $m->sender_id === $me ? $m->recipient_id : $m->sender_id] ?? null,
                'last' => $m,
                'unread' => (int) ($unread[$m->sender_id] ?? 0),
                'mine' => (int) $m->sender_id === $me,
            ])->filter(fn ($t) => $t['peer'])->values(),
        ]);
    }

    public function show(Request $request, User $user)
    {
        $me = $request->user();
        abort_if((int) $user->id === (int) $me->id, 404);
        $messages = $this->conversation($me, $user)->orderByDesc('id')->limit(100)->get()->reverse()->values();
        $this->markRead($me, $user);

        return view('messages.show', [
            'peer' => $user,
            'messages' => $messages,
            'canSend' => $me->canMessage($user),
            'iBlocked' => $me->hasBlocked($user),
        ]);
    }

    public function store(Request $request, User $user): RedirectResponse|JsonResponse
    {
        $me = $request->user();
        abort_unless($me->canMessage($user), 403, __('لا يمكنك مراسلة هذا العضو.'));
        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);
        $m = new DirectMessage(['body' => trim($data['body'])]);
        $m->sender_id = $me->id;
        $m->recipient_id = $user->id;
        $m->save();
        $this->notifyByEmail($m, $me, $user);

        return $request->expectsJson() ? response()->json(['id' => $m->id]) : redirect()->route('messages.show', $user);
    }

    /** New messages after a cursor (the thread page polls this); also marks them as read. */
    public function poll(Request $request, User $user): JsonResponse
    {
        $me = $request->user();
        $after = max(0, (int) $request->query('after', 0));
        $rows = $this->conversation($me, $user)->where('id', '>', $after)->orderBy('id')->limit(100)->get();
        $this->markRead($me, $user);

        return response()->json([
            'messages' => $rows->map(fn ($m) => ['id' => $m->id, 'mine' => (int) $m->sender_id === (int) $me->id, 'body' => $m->body, 'time' => $m->created_at->format('H:i')]),
            'unread' => $me->unreadMessagesCount(),
        ])->header('Cache-Control', 'no-store');
    }

    public function block(Request $request, User $user): RedirectResponse
    {
        abort_if((int) $user->id === (int) $request->user()->id, 422);
        DB::table('user_blocks')->insertOrIgnore(['blocker_id' => $request->user()->id, 'blocked_id' => $user->id, 'created_at' => now(), 'updated_at' => now()]);

        return back()->with('status', __('تم حظر العضو. لن يستطيع مراسلتك.'));
    }

    public function unblock(Request $request, User $user): RedirectResponse
    {
        DB::table('user_blocks')->where('blocker_id', $request->user()->id)->where('blocked_id', $user->id)->delete();

        return back()->with('status', __('أُلغي الحظر.'));
    }

    /** One email per unread run: only the first unread message from this sender triggers it. */
    private function notifyByEmail(DirectMessage $m, User $from, User $to): void
    {
        if (! $to->notify_messages || ! $to->email) {
            return;
        }
        $earlierUnread = DirectMessage::where('sender_id', $from->id)->where('recipient_id', $to->id)->whereNull('read_at')->where('id', '<', $m->id)->exists();
        if ($earlierUnread) {
            return;
        }
        // After the response, and never let a mail outage break sending a message.
        defer(function () use ($to, $from) {
            try {
                \Illuminate\Support\Facades\Mail::to($to->email)->locale($to->locale ?: config('app.default_locale'))->send(new \App\Mail\NewMessageNotice($to, $from));
            } catch (\Throwable $e) {
                report($e);
            }
        });
    }

    public function unsubscribe(Request $request, User $user)
    {
        abort_unless($request->hasValidSignature(), 403);
        $user->forceFill(['notify_messages' => false])->save();

        return view('messages.unsubscribed');
    }

    private function conversation(User $me, User $other)
    {
        return DirectMessage::where(fn ($q) => $q->where(fn ($x) => $x->where('sender_id', $me->id)->where('recipient_id', $other->id))
            ->orWhere(fn ($x) => $x->where('sender_id', $other->id)->where('recipient_id', $me->id)));
    }

    private function markRead(User $me, User $other): void
    {
        DirectMessage::where('recipient_id', $me->id)->where('sender_id', $other->id)->whereNull('read_at')->update(['read_at' => now()]);
    }
}
