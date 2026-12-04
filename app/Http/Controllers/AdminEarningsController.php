<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Earnings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** The platform owner's ledger: commission owed by each trainer, and settlements received. */
class AdminEarningsController extends Controller
{
    public function index()
    {
        $rows = Earnings::rows();
        $users = User::whereIn('id', $rows->pluck('trainer_id')->unique())->get()->keyBy('id');
        $totals = $rows->groupBy('currency')->map(fn ($g) => ['gross' => $g->sum('gross'), 'commission' => $g->sum('commission'), 'settled' => $g->sum('settled'), 'owed' => $g->sum('owed')]);

        return view('admin.earnings', [
            'rows' => $rows->sortByDesc('owed')->values(),
            'users' => $users,
            'totals' => $totals,
            'percent' => config('app.commission_percent'),
            'settlements' => DB::table('commission_settlements')->join('users', 'users.id', '=', 'commission_settlements.trainer_id')
                ->select('commission_settlements.*', 'users.name')->orderByDesc('commission_settlements.id')->limit(30)->get(),
        ]);
    }

    public function settle(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'trainer_id' => ['required', 'exists:users,id'],
            'currency' => ['required', 'in:'.implode(',', config('app.currencies'))],
            'amount' => ['required', 'numeric', 'gt:0', 'max:10000000'],
            'note' => ['nullable', 'string', 'max:200'],
        ]);
        DB::table('commission_settlements')->insert($data + ['created_at' => now(), 'updated_at' => now()]);

        return back()->with('status', __('تم تسجيل التسوية.'));
    }
}
