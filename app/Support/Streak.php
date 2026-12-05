<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Weekly learning streak: consecutive weeks (Mon–Sun, app timezone) with at least one attended live session.
 * A Darb Live session counts after 5 minutes in the room; Zoom/Meet sessions can't be verified, so a confirmed booking
 * for a finished session counts. The current week keeps the streak alive until it ends.
 */
class Streak
{
    public const MIN_SECONDS = 300;

    /** @return array{weeks:int, best:int, sessions:int, active_this_week:bool} */
    public static function for(User $user): array
    {
        $rows = DB::table('registrations as r')
            ->join('trainings as t', 't.id', '=', 'r.training_id')
            ->leftJoin('live_viewers as v', fn ($j) => $j->on('v.training_id', '=', 't.id')->on('v.user_id', '=', 'r.user_id'))
            ->where('r.user_id', $user->id)->where('r.status', 'confirmed')
            ->orderByDesc('t.starts_at')->limit(500)
            ->get(['t.starts_at', 't.duration_minutes', 't.platform', 'v.seconds_present']);

        $weeks = [];
        $sessions = 0;
        foreach ($rows as $r) {
            $start = Carbon::parse($r->starts_at);
            if ($start->copy()->addMinutes((int) $r->duration_minutes)->isFuture()) {
                continue;
            }
            $counts = $r->platform === 'darb' ? (int) $r->seconds_present >= self::MIN_SECONDS : true;
            if ($counts) {
                $sessions++;
                $weeks[$start->copy()->startOfWeek()->toDateString()] = true;
            }
        }

        $current = now()->startOfWeek();
        $cursor = isset($weeks[$current->toDateString()]) ? $current->copy() : $current->copy()->subWeek();
        $run = 0;
        while (isset($weeks[$cursor->toDateString()])) {
            $run++;
            $cursor->subWeek();
        }

        $best = 0;
        $len = 0;
        $prev = null;
        $keys = array_keys($weeks);
        sort($keys);
        foreach ($keys as $k) {
            $len = ($prev !== null && Carbon::parse($prev)->addWeek()->toDateString() === $k) ? $len + 1 : 1;
            $best = max($best, $len);
            $prev = $k;
        }

        return ['weeks' => $run, 'best' => $best, 'sessions' => $sessions, 'active_this_week' => isset($weeks[$current->toDateString()])];
    }
}
