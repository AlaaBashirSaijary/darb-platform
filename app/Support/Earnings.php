<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Per trainer + currency: sales confirmed, the platform's commission, what was already settled, what is still owed. */
class Earnings
{
    public static function rows(?int $trainerId = null): Collection
    {
        $registrations = DB::table('registrations as r')
            ->join('trainings as t', 't.id', '=', 'r.training_id')
            ->where('r.status', 'confirmed')->where('r.amount', '>', 0)
            ->when($trainerId, fn ($q) => $q->where('t.trainer_id', $trainerId))
            ->selectRaw('t.trainer_id as trainer_id, r.currency as currency, count(*) as sales, sum(r.amount) as gross, sum(r.commission) as commission')
            ->groupBy('t.trainer_id', 'r.currency')->get();
        $enrollments = DB::table('track_enrollments as e')
            ->join('tracks as k', 'k.id', '=', 'e.track_id')
            ->where('e.status', 'confirmed')->where('e.amount', '>', 0)
            ->when($trainerId, fn ($q) => $q->where('k.trainer_id', $trainerId))
            ->selectRaw('k.trainer_id as trainer_id, e.currency as currency, count(*) as sales, sum(e.amount) as gross, sum(e.commission) as commission')
            ->groupBy('k.trainer_id', 'e.currency')->get();
        $sales = $registrations->concat($enrollments);

        $settled = DB::table('commission_settlements')
            ->when($trainerId, fn ($q) => $q->where('trainer_id', $trainerId))
            ->selectRaw('trainer_id, currency, sum(amount) as settled')
            ->groupBy('trainer_id', 'currency')->get();

        $rows = [];
        foreach ($sales as $r) {
            $k = $r->trainer_id.'|'.$r->currency;
            $rows[$k] ??= ['trainer_id' => (int) $r->trainer_id, 'currency' => $r->currency, 'sales' => 0, 'gross' => 0.0, 'commission' => 0.0, 'settled' => 0.0];
            $rows[$k]['sales'] += (int) $r->sales;
            $rows[$k]['gross'] += (float) $r->gross;
            $rows[$k]['commission'] += (float) $r->commission;
        }
        foreach ($settled as $r) {
            $k = $r->trainer_id.'|'.$r->currency;
            $rows[$k] ??= ['trainer_id' => (int) $r->trainer_id, 'currency' => $r->currency, 'sales' => 0, 'gross' => 0.0, 'commission' => 0.0, 'settled' => 0.0];
            $rows[$k]['settled'] = (float) $r->settled;
        }

        return collect($rows)->map(fn ($r) => $r + ['owed' => round($r['commission'] - $r['settled'], 2)])->values();
    }
}
