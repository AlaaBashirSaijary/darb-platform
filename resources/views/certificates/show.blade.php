@extends('layouts.app')
@section('title', 'شهادة — '.$cert->title)
@section('content')
<div class="container section" style="max-width:820px">
    <div class="cert" id="certificate">
        <div class="cert-inner">
            <div class="brand" style="color:var(--ink);justify-content:center">@include('partials.logo') درب</div>
            <p class="muted" style="margin-top:18px">{{ $cert->kind === 'course' ? 'شهادة إتمام دورة' : 'شهادة مشاركة في تدريب' }}</p>
            <h1 style="font-size:clamp(28px,5vw,44px);margin:10px 0">{{ $cert->user->name }}</h1>
            <p>{{ $cert->kind === 'course' ? 'أتمّ بنجاح جميع دروس' : 'شارك في' }}</p>
            <h2 style="font-size:clamp(22px,4vw,30px);margin:8px 0 18px">{{ $cert->title }}</h2>
            <p class="muted">المدرّب: {{ $cert->issuer }} · {{ $cert->created_at->locale('ar')->translatedFormat('j F Y') }}</p>
            <p class="muted ltr" style="margin-top:14px;font-size:14px">رمز التحقق: {{ $cert->code }}</p>
        </div>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:18px" class="no-print">
        <button class="btn btn-primary" type="button" onclick="window.print()">طباعة / حفظ PDF</button>
        <a class="btn btn-light" href="{{ route('home') }}">الرئيسية</a>
    </div>
    <p class="muted no-print" style="margin-top:12px;font-size:14px">أي شخص لديه رابط هذه الصفحة يمكنه التحقق من صحة الشهادة.</p>
</div>
@endsection
