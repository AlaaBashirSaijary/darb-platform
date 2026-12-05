@extends('layouts.app')
@section('title', __('حجوزاتي'))
@section('content')
<section class="page-head"><div class="container"><h1>{{ __('حجوزاتي') }}</h1><p>{{ __('تدريباتك المحجوزة وروابط الانضمام إليها.') }}</p></div></section>
<div class="container pull-up">
    @if($streak['sessions'] > 0)
        <div class="card" style="margin-bottom:16px;display:flex;gap:18px;flex-wrap:wrap;align-items:center">
            <div style="font-size:40px" aria-hidden="true">🔥</div>
            <div><strong style="font-size:22px">{{ $streak['weeks'] }}</strong> {{ __('أسبوع متتالٍ من التعلّم') }}
                <div class="muted" style="font-size:14px">{{ $streak['active_this_week'] ? __('أحسنت! حضرت هذا الأسبوع.') : ($streak['weeks'] > 0 ? __('احضر جلسة هذا الأسبوع لتحافظ على سلسلتك.') : __('ابدأ سلسلة جديدة بحضور جلسة هذا الأسبوع.')) }}</div></div>
            <div class="muted" style="margin-inline-start:auto;font-size:14px">{{ __('أفضل سلسلة:') }} {{ $streak['best'] }} · {{ __('جلسات حضرتها:') }} {{ $streak['sessions'] }}</div>
        </div>
    @endif
    @if($trainings->isEmpty())
        <div class="empty-state"><span class="ico">🎟</span><strong>{{ __('لم تحجز أي تدريب بعد.') }}</strong><p>{{ __('احجز مقعدك في جلسة مباشرة أو سجّل في مسار كامل، وستظهر هنا مع روابط الانضمام.') }}</p><div style="display:flex;gap:10px;flex-wrap:wrap;justify-content:center"><a class="btn btn-primary" href="{{ route('home') }}#trainings">{{ __('تصفّح التدريبات') }}</a><a class="btn btn-light" href="{{ route('tracks.index') }}">{{ __('المسارات') }}</a></div></div>
    @else
        <div class="grid">
            @foreach($trainings as $training)
                @include('partials.training-card', ['training' => $training])
            @endforeach
        </div>
    @endif
</div>
@endsection
