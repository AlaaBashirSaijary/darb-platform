@extends('layouts.app')
@section('title', __('الأرباح والعمولات'))
@section('content')
<section class="page-head"><div class="container"><h1>{{ __('الأرباح والعمولات') }}</h1><p>{{ __('نسبة العمولة الحالية:') }} {{ rtrim(rtrim(number_format($percent, 2), '0'), '.') }}% — {{ __('تُثبَّت على كل حجز عند تأكيده، فتغيير النسبة لا يمس الماضي.') }}</p></div></section>
<div class="container pull-up">
    <div class="card" style="margin-bottom:16px">
        <h2 style="font-size:22px;margin-bottom:10px">{{ __('الإجمالي') }}</h2>
        @forelse($totals as $cur => $t)
            <div class="row"><div><strong>{{ $cur }}</strong></div><div>{{ __('مبيعات') }}: {{ number_format($t['gross'], 2) }}</div><div>{{ __('عمولة') }}: {{ number_format($t['commission'], 2) }}</div><div>{{ __('مستلَم') }}: {{ number_format($t['settled'], 2) }}</div><div>{{ __('مستحَق لك') }}: <strong>{{ number_format($t['owed'], 2) }}</strong></div></div>
        @empty
            <p class="muted">{{ __('لا مبيعات مؤكَّدة بعد.') }}</p>
        @endforelse
    </div>
    <div class="card" style="margin-bottom:16px">
        <h2 style="font-size:22px;margin-bottom:10px">{{ __('حسب المدرّب') }}</h2>
        <div class="stack">
        @foreach($rows as $r)
            <div class="card" style="background:var(--tint);padding:14px">
                <strong>{{ $users[$r['trainer_id']]->name ?? '#'.$r['trainer_id'] }}</strong> <span class="muted ltr">{{ $users[$r['trainer_id']]->email ?? '' }}</span>
                <div class="muted" style="margin:6px 0">{{ $r['currency'] }} · {{ $r['sales'] }} {{ __('عملية') }} · {{ __('مبيعات') }} {{ number_format($r['gross'], 2) }} · {{ __('عمولة') }} {{ number_format($r['commission'], 2) }} · {{ __('مستلَم') }} {{ number_format($r['settled'], 2) }} · <strong>{{ __('متبقٍ') }} {{ number_format($r['owed'], 2) }}</strong></div>
                <form method="POST" action="{{ route('admin.earnings.settle') }}" style="display:flex;gap:6px;flex-wrap:wrap">@csrf
                    <input type="hidden" name="trainer_id" value="{{ $r['trainer_id'] }}"><input type="hidden" name="currency" value="{{ $r['currency'] }}">
                    <input class="input" type="number" step="0.01" min="0.01" name="amount" value="{{ $r['owed'] > 0 ? $r['owed'] : '' }}" required style="max-width:140px" aria-label="{{ __('المبلغ') }}">
                    <input class="input" name="note" maxlength="200" placeholder="{{ __('ملاحظة (طريقة التحويل)') }}">
                    <button class="btn btn-primary btn-sm" type="submit">{{ __('سجّل استلام عمولة') }}</button>
                </form>
            </div>
        @endforeach
        </div>
    </div>
    @if($settlements->isNotEmpty())
    <div class="card"><h2 style="font-size:22px;margin-bottom:10px">{{ __('آخر التسويات') }}</h2>
        @foreach($settlements as $s)<div class="muted" style="font-size:14px">{{ \Illuminate\Support\Carbon::parse($s->created_at)->format('Y-m-d') }} · {{ $s->name }} · {{ number_format((float) $s->amount, 2) }} {{ $s->currency }} @if($s->note)· {{ $s->note }}@endif</div>@endforeach
    </div>@endif
</div>
@endsection
