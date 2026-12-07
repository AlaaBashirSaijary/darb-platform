@extends('layouts.app')
@section('title', __('لوحة المدرّب'))
@section('content')
<section class="page-head"><div class="container">
    <h1>{{ __('لوحة المدرّب') }}</h1>
    <p>{{ __('تابع جلساتك ومسجّليك ودوراتك من مكان واحد.') }}</p>
    <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:14px">
        <a class="btn btn-primary" href="{{ route('trainer.create') }}">＋ {{ __('تدريب جديد') }}</a>
        <a class="btn btn-light" href="{{ route('trainer.courses') }}">{{ __('دوراتي المسجّلة') }}</a>
        <a class="btn btn-light" href="{{ route('trainer.tracks.index') }}">{{ __('مساراتي') }}</a>
        <a class="btn btn-light" href="{{ route('trainer.earnings') }}">{{ __('أرباحي') }}</a>
        <a class="btn btn-light" href="{{ route('trainer.articles.index') }}">✍ {{ __('مقالاتي') }}</a>
    </div>
</div></section>
<div class="container pull-up">
    <div class="dash-stats">
        <div class="card"><b>{{ $stats['upcoming'] }}</b><span>{{ __('جلسات قادمة') }}</span></div>
        <div class="card"><b>{{ $stats['registrants'] }}</b><span>{{ __('إجمالي المسجّلين') }}</span></div>
        <div class="card"><b>{{ $stats['sessions'] }}</b><span>{{ __('كل الجلسات') }}</span></div>
        <div class="card"><b>{{ $stats['courses'] }}</b><span>{{ __('دورات') }} · {{ $stats['students'] }} {{ __('طالب') }}</span></div>
    </div>

    @if($next)
        <div class="card next-card">
            <small>{{ __('جلستك القادمة') }}</small>
            <h2><a href="{{ route('trainings.show', $next) }}">{{ $next->title }}</a></h2>
            <p>{{ $next->starts_at->translatedFormat('l j F') }} · {{ $next->starts_at->format('H:i') }} · {{ $next->attendees_count }} {{ __('مسجّل') }}</p>
            <a class="btn btn-light btn-sm" href="{{ route('trainer.attendees', $next) }}">{{ __('المسجّلون') }}</a>
        </div>
    @endif

    <h2 class="section-h">{{ __('الجلسات القادمة') }}</h2>
    <div class="stack">
        @forelse($upcoming as $t)@include('trainer._row', ['t' => $t])
        @empty
            <div class="card empty"><p class="muted">{{ __('لا جلسات قادمة. انشر تدريبك الأول!') }}</p><a class="btn btn-primary btn-sm" href="{{ route('trainer.create') }}">{{ __('تدريب جديد') }}</a></div>
        @endforelse
    </div>

    @if($past->isNotEmpty())
        <h2 class="section-h">{{ __('الجلسات السابقة') }}</h2>
        <div class="stack">@foreach($past as $t)@include('trainer._row', ['t' => $t])@endforeach</div>
    @endif
</div>
@endsection
