@extends('layouts.app')
@section('title', __('شهادة — ').$cert->title)
@section('content')
<div class="container section" style="max-width:820px">
    <div class="cert" id="certificate">
        <div class="cert-inner">
            <div class="brand" style="color:var(--ink);justify-content:center">@include('partials.logo') {{ __('درب') }}</div>
            <p class="muted" style="margin-top:18px">{{ $cert->kind === 'course' ? __('شهادة إتمام دورة') : ($cert->kind === 'track' ? __('شهادة إتمام مسار تدريبي') : __('شهادة مشاركة في تدريب')) }}</p>
            <h1 style="font-size:clamp(28px,5vw,44px);margin:10px 0">{{ $cert->user->name }}</h1>
            <p>{{ $cert->kind === 'course' ? __('أتمّ بنجاح جميع دروس') : ($cert->kind === 'track' ? __('أتمّ بنجاح المسار') : __('شارك في')) }}</p>
            <h2 style="font-size:clamp(22px,4vw,30px);margin:8px 0 18px">{{ $cert->title }}</h2>
            <p class="muted">{{ __('المدرّب:') }} {{ $cert->issuer }} · {{ $cert->created_at->translatedFormat('j F Y') }}</p>
            @if($cert->sessions_total)<p class="muted" style="margin-top:6px">{{ __('حضر') }} {{ $cert->sessions_attended }} {{ __('من') }} {{ $cert->sessions_total }} {{ __('جلسات') }}</p>@endif
            @if($cert->isAttendanceVerified())<p style="margin-top:12px"><span class="chip chip-ok">✓ {{ __('حضور موثّق عبر بث درب') }}</span> <span class="muted">{{ $cert->attended_minutes }} {{ __('دقيقة من') }} {{ $cert->session_minutes }}</span></p>@endif
            <p class="muted ltr" style="margin-top:14px;font-size:14px">{{ __('رمز التحقق:') }} {{ $cert->code }}</p>
        </div>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:18px" class="no-print">
        <button class="btn btn-primary" type="button" onclick="window.print()">{{ __('طباعة / حفظ PDF') }}</button>
        <a class="btn btn-light" href="{{ route('home') }}">{{ __('الرئيسية') }}</a>
    </div>
    <p class="muted no-print" style="margin-top:12px;font-size:14px">{{ __('أي شخص لديه رابط هذه الصفحة يمكنه التحقق من صحة الشهادة.') }}</p>
</div>
@endsection
