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

    public static function dispatchReminders(int $minutes = 60): int
    {
        $sent = 0;
        $trainings = Training::query()
            ->whereBetween('starts_at', [now(), now()->addMinutes($minutes)])
            ->get();

        foreach ($trainings as $training) {
            $rows = DB::table('registrations')->where('training_id', $training->id)->where('status', 'confirmed')->whereNull('reminded_at')->get();
            foreach ($rows as $row) {
                // Claim the row first so overlapping runs can't email twice.
                $claimed = DB::table('registrations')->where('id', $row->id)->whereNull('reminded_at')->update(['reminded_at' => now()]);
                if (! $claimed) {
                    continue;
                }
                $user = \App\Models\User::find($row->user_id);
                if (! $user) {
                    continue;
                }
                try {
                    Mail::to($user->email)->send(new TrainingReminder($training, $user));
                    $sent++;
                } catch (\Throwable $e) {
                    DB::table('registrations')->where('id', $row->id)->update(['reminded_at' => null]);
                    report($e);
                }
            }
        }

        return $sent;
    }
}
