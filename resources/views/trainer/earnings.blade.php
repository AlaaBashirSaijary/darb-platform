@extends('layouts.app')
@section('title', __('أرباحي'))
@section('content')
<section class="page-head"><div class="container"><a href="{{ route('trainer.index') }}" style="color:#bfe3d5;font-weight:700">{{ __('← لوحة المدرّب') }}</a><h1>{{ __('أرباحي') }}</h1><p>{{ __('مبيعات تدريباتك المدفوعة وعمولة المنصة') }} ({{ rtrim(rtrim(number_format(config('app.commission_percent'), 2), '0'), '.') }}%).</p></div></section>
<div class="container pull-up">
    @if($pending->isNotEmpty())
        <div class="card" style="margin-bottom:16px"><h2 style="font-size:22px;margin-bottom:10px">{{ __('دفعات بانتظار تأكيدك') }}</h2>
            <div class="stack">@foreach($pending as $r)@include('trainer._pending', ['r' => $r, 'showTraining' => true])@endforeach</div></div>
    @endif
    <div class="card">
        <h2 style="font-size:22px;margin-bottom:10px">{{ __('الحساب مع المنصة') }}</h2>
        @forelse($rows as $r)
            <div class="card" style="background:var(--tint);padding:14px;margin-bottom:10px">
                <strong>{{ $r['currency'] }}</strong> · {{ $r['sales'] }} {{ __('عملية بيع') }}
                <div class="stat-grid">
                    <div class="stat-tile"><small>{{ __('الإجمالي المحصَّل') }}</small><strong>{{ number_format($r['gross'], 2) }}</strong></div>
                    <div class="stat-tile"><small>{{ __('عمولة المنصة') }}</small><strong>{{ number_format($r['commission'], 2) }}</strong></div>
                    <div class="stat-tile"><small>{{ __('سدّدت') }}</small><strong>{{ number_format($r['settled'], 2) }}</strong></div>
                    <div class="stat-tile"><small>{{ __('المتبقي عليك') }}</small><strong style="color:{{ $r['owed'] > 0 ? '#b3261e' : '#17a673' }}">{{ number_format($r['owed'], 2) }}</strong></div>
                </div>
            </div>
        @empty
            <p class="muted">{{ __('لا مبيعات مؤكَّدة بعد.') }}</p>
        @endforelse
        @if(config('app.commission_pay_info'))
            <p style="margin-top:12px"><strong>{{ __('لتسديد العمولة:') }}</strong></p>
            <div class="card" style="background:#fff8e6;padding:12px;white-space:pre-line;font-size:14px">{{ config('app.commission_pay_info') }}</div>
        @endif
        <p class="muted" style="margin-top:10px;font-size:13px">{{ __('تُسجَّل التسوية من إدارة المنصة بعد وصول المبلغ.') }}</p>
        @if($settlements->isNotEmpty())
            <h3 style="font-size:18px;margin:16px 0 8px">{{ __('تسويات سابقة') }}</h3>
            @foreach($settlements as $s)<div class="muted" style="font-size:14px">{{ \Illuminate\Support\Carbon::parse($s->created_at)->format('Y-m-d') }} · {{ number_format((float) $s->amount, 2) }} {{ $s->currency }} @if($s->note)· {{ $s->note }}@endif</div>@endforeach
        @endif
    </div>
</div>
@endsection
