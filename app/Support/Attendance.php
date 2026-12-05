<?php

namespace App\Support;

use App\Models\Training;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Verified presence in a Darb Live session (other platforms can't be verified). */
class Attendance
{
    /**
     * @return array{live:int, attended:int, needed:int, ok:bool}  live = minutes the session was on air (0 if never held)
     */
    public static function darb(Training $training, User $user): array
    {
        $live = $training->live_started_at
            ? max(1, (int) ceil(($training->live_ended_at ?? now())->diffInSeconds($training->live_started_at, true) / 60))
            : 0;
        $seconds = (int) DB::table('live_viewers')->where('training_id', $training->id)->where('user_id', $user->id)->value('seconds_present');
        $attended = intdiv($seconds, 60);
        $needed = max(1, (int) ceil(min($live ?: $training->duration_minutes, $training->duration_minutes) * 0.5));

        return ['live' => $live, 'attended' => $attended, 'needed' => $needed, 'ok' => $live > 0 && $attended >= $needed];
    }

    /** Did the member attend this (finished) session? Unverifiable platforms count a confirmed booking. */
    public static function counts(Training $training, User $user): bool
    {
        return $training->platform === 'darb' ? self::darb($training, $user)['ok'] : true;
    }
}
