@extends('layouts.app')
@section('title', $training->title)
@section('content')
<section class="page-head">
    <div class="container">
        <span class="pill">{{ $training->category_label }} · عبر {{ $training->platform_label }}</span>
        <h1>{{ $training->title }}</h1>
        @if($training->description)<p>{{ $training->description }}</p>@endif
    </div>
</section>
<div class="container pull-up">
    <div class="layout-2">
        <div class="main">
            <div class="card">
                <h2 style="font-size:26px;margin-bottom:18px">موعد التدريب</h2>
                <div class="row">
                    <div class="card" style="background:#f1eeff;border:0;padding:16px"><small class="muted">اليوم</small><div style="font-size:21px;font-weight:800">{{ $training->starts_at->locale('ar')->translatedFormat('l j F') }}</div></div>
                    <div class="card" style="background:#f1eeff;border:0;padding:16px"><small class="muted">الوقت</small><div style="font-size:21px;font-weight:800">{{ $training->starts_at->format('H:i') }}</div></div>
                    <div class="card" style="background:#f1eeff;border:0;padding:16px"><small class="muted">المدة</small><div style="font-size:21px;font-weight:800">{{ $training->duration_minutes }} دقيقة</div></div>
                </div>
            </div>
            <div class="card">
                <div class="muted" style="font-size:14px">المدرّب</div>
                <div style="font-size:22px;font-weight:800">{{ $training->trainer->name }}</div>
            </div>
        </div>
        <div class="side">
            @if($canSeeLink)
                <div class="join-box">
                    <h2 style="font-size:22px">رابط الانضمام</h2>
                    <p style="color:#d9d3ff;margin-top:6px">افتح الرابط قبل الموعد بدقائق.</p>
                    <a class="btn btn-sun btn-block" href="{{ $training->meeting_url }}" target="_blank" rel="noopener noreferrer">انضم عبر {{ $training->platform_label }}</a>
                </div>
            @endif
            @auth
                @if(! $canSeeLink || $registered)
                    <div class="card">
                        @if($registered)
                            <p style="font-weight:800;margin-bottom:12px">أنت مسجّل في هذا التدريب ✓</p>
                            <form method="POST" action="{{ route('trainings.cancel', $training) }}">@csrf @method('DELETE')<button class="btn btn-danger btn-block" type="submit">إلغاء الحجز</button></form>
                        @else
                            <h2 style="font-size:22px;margin-bottom:10px">احجز مقعدك</h2>
                            <form method="POST" action="{{ route('trainings.register', $training) }}">@csrf<button class="btn btn-primary btn-block" type="submit">تأكيد الحجز</button></form>
                        @endif
                    </div>
                @endif
            @else
                <div class="card">
                    <h2 style="font-size:22px;margin-bottom:8px">احجز مقعدك</h2>
                    <p class="muted" style="margin-bottom:14px">سجّل دخولك ليظهر لك رابط الانضمام بعد الحجز.</p>
                    <a href="{{ route('login') }}" class="btn btn-primary btn-block">تسجيل الدخول</a>
                </div>
            @endauth
        </div>
    </div>
</div>
@endsection
