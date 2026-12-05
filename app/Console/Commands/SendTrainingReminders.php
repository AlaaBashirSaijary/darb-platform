<?php

namespace App\Console\Commands;

use App\Mail\TrainingReminder;
use App\Models\Training;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class SendTrainingReminders extends Command
{
    protected $signature = 'trainings:remind {--minutes=60 : Remind registrants of sessions starting within this many minutes}';

    protected $description = 'Email registrants shortly before their training starts (once each)';

    public function handle(): int
    {
        $sent = self::dispatchReminders((int) $this->option('minutes'));
        $this->info("Sent {$sent} reminders.");

        return self::SUCCESS;
    }

    /** Both reminder kinds: "tomorrow" (about a day ahead) and "starting soon". */
    public static function dispatchReminders(int $minutes = 60): int
    {
        return self::send($minutes, 'hour') + self::sendDayAhead();
    }

    /** Sessions between 90 minutes and 24 hours away, for people who booked at least 2 hours ago. */
    private static function sendDayAhead(): int
    {
        return self::send(24 * 60, 'day');
    }

    private static function send(int $minutes, string $kind): int
    {
        $sent = 0;
        $column = $kind === 'day' ? 'day_reminded_at' : 'reminded_at';
        $from = $kind === 'day' ? now()->addMinutes(90) : now();
        $trainings = Training::query()->whereBetween('starts_at', [$from, now()->addMinutes($minutes)])->get();

        foreach ($trainings as $training) {
            $rows = DB::table('registrations')->where('training_id', $training->id)->where('status', 'confirmed')->whereNull($column)
                ->when($kind === 'day', fn ($q) => $q->where('created_at', '<=', now()->subHours(2)))->get();
            foreach ($rows as $row) {
                // Claim the row first so overlapping runs can't email twice.
                $claimed = DB::table('registrations')->where('id', $row->id)->whereNull($column)->update([$column => now()]);
                if (! $claimed) {
                    continue;
                }
                $user = \App\Models\User::find($row->user_id);
                if (! $user) {
                    continue;
                }
                try {
                    Mail::to($user->email)->send(new TrainingReminder($training, $user, $kind, \App\Support\Streak::for($user)));
                    $sent++;
                } catch (\Throwable $e) {
                    DB::table('registrations')->where('id', $row->id)->update([$column => null]);
                    report($e);
                }
            }
        }

        return $sent;
    }
}
