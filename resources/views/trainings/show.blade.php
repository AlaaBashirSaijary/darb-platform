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
                    <div class="card" style="background:var(--tint);border:0;padding:16px"><small class="muted">اليوم</small><div style="font-size:21px;font-weight:800">{{ $training->starts_at->locale('ar')->translatedFormat('l j F') }}</div></div>
                    <div class="card" style="background:var(--tint);border:0;padding:16px"><small class="muted">الوقت</small><div style="font-size:21px;font-weight:800">{{ $training->starts_at->format('H:i') }}</div></div>
                    <div class="card" style="background:var(--tint);border:0;padding:16px"><small class="muted">المدة</small><div style="font-size:21px;font-weight:800">{{ $training->duration_minutes }} دقيقة</div></div>
                </div>
                <p class="muted" style="margin-top:12px;font-size:14px">التوقيت: {{ config('app.timezone') }}</p>
                <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:12px">
                    <a class="btn btn-light" href="{{ route('trainings.calendar', $training) }}">أضف إلى التقويم (.ics)</a>
                    <a class="btn btn-light" target="_blank" rel="noopener noreferrer" href="https://calendar.google.com/calendar/render?action=TEMPLATE&text={{ urlencode($training->title) }}&dates={{ $training->starts_at->copy()->utc()->format('Ymd\THis\Z') }}/{{ $training->starts_at->copy()->utc()->addMinutes($training->duration_minutes)->format('Ymd\THis\Z') }}">Google Calendar</a>
                </div>
            </div>
            @php($past = $training->starts_at->isPast())
            @if($canSeeLink)
                <div class="card" id="materials">
                    <h2 style="font-size:26px;margin-bottom:6px">مواد التدريب</h2>
                    @if($training->resources->isEmpty() && ! $training->summary)
                        <p class="muted">{{ $past ? 'لم يُضف المدرّب مواد بعد، وستظهر هنا فور إضافتها.' : 'سيضيف المدرّب تسجيل الجلسة والملفات والملخص هنا بعد انتهائها، فإن فاتتك لأي ظرف ستجد كل شيء في هذه الصفحة.' }}</p>
                    @else
                        @if($training->resources->firstWhere('type', 'recording'))
                            <p class="muted" style="margin-bottom:14px">فاتتك الجلسة؟ شاهد التسجيل وراجع الملفات من هنا.</p>
                        @endif
                        <div class="stack">
                            @foreach($training->resources as $r)
                                <a class="card" style="padding:16px;display:flex;justify-content:space-between;align-items:center;gap:12px;background:var(--tint)" href="{{ $r->url }}" target="_blank" rel="noopener noreferrer nofollow">
                                    <span><span class="badge {{ $r->type === 'recording' ? 'zoom' : 'meet' }}" style="margin-inline-end:8px">{{ $r->type_label }}</span><strong>{{ $r->title }}</strong></span>
                                    <span aria-hidden="true">←</span>
                                </a>
                            @endforeach
                        </div>
                        @if($training->summary)
                            <h3 style="font-size:20px;margin:22px 0 8px">ملخص الجلسة</h3>
                            <div style="line-height:1.9">{!! nl2br(e($training->summary)) !!}</div>
                        @endif
                    @endif
                </div>
            @elseif($training->resources->isNotEmpty() || $training->summary)
                <div class="card">
                    <h2 style="font-size:22px;margin-bottom:6px">مواد التدريب</h2>
                    <p class="muted">يتوفر لهذا التدريب تسجيل وملفات وملخص للمسجّلين فقط. سجّل لتصل إليها في أي وقت.</p>
                </div>
            @endif
            <div class="card" id="reviews">
                <h2 style="font-size:24px;margin-bottom:6px">التقييمات</h2>
                @if($training->reviews->isNotEmpty())
                    <p style="font-weight:700;margin-bottom:12px">{{ number_format($training->reviews->avg('rating'), 1) }} من 5 · {{ $training->reviews->count() }} تقييم</p>
                    <div class="stack">
                        @foreach($training->reviews->sortByDesc('id')->take(10) as $rv)
                            <div class="card" style="padding:14px;background:var(--tint)"><strong>{{ $rv->user->name }}</strong> <span style="color:#b97a00">{{ str_repeat('★', $rv->rating) }}{{ str_repeat('☆', 5 - $rv->rating) }}</span>@if($rv->comment)<p style="margin-top:4px">{{ $rv->comment }}</p>@endif</div>
                        @endforeach
                    </div>
                @else
                    <p class="muted">لا توجد تقييمات بعد.</p>
                @endif
                @if($registered && $past && ! $training->isOwnedBy(auth()->user()))
                    <form class="form" method="POST" action="{{ route('trainings.review', $training) }}" style="margin-top:18px">
                        @csrf
                        <div class="field"><span class="label">تقييمك</span>
                            <div class="radio-pills">@foreach([5,4,3,2,1] as $n)<label><input type="radio" name="rating" value="{{ $n }}" @checked(($myReview->rating ?? null) === $n) required><span>{{ $n }} ★</span></label>@endforeach</div>
                            @error('rating')<span class="error">{{ $message }}</span>@enderror</div>
                        <div class="field"><label for="comment">تعليق (اختياري)</label><textarea class="input" id="comment" name="comment" rows="3" maxlength="500">{{ old('comment', $myReview->comment ?? '') }}</textarea></div>
                        <button class="btn btn-primary" type="submit" style="align-self:flex-start">{{ $myReview ? 'تحديث التقييم' : 'إرسال التقييم' }}</button>
                    </form>
                    <a class="btn btn-light" style="margin-top:12px" href="{{ route('trainings.certificate', $training) }}">احصل على شهادة المشاركة</a>
                @endif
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
                    <p style="color:#bfe3d5;margin-top:6px">افتح الرابط قبل الموعد بدقائق.</p>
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
                            @if($seatsLeft !== null)<p class="muted" style="margin-bottom:10px">{{ $seatsLeft > 0 ? 'المقاعد المتبقية: '.$seatsLeft : 'اكتملت المقاعد' }}</p>@endif
                            <p class="muted" style="margin-bottom:10px;font-size:13px">سيرى المدرّب اسمك وبريدك كمسجّل.</p>
                            <form method="POST" action="{{ route('trainings.register', $training) }}">@csrf<button class="btn btn-primary btn-block" type="submit" @disabled($seatsLeft === 0)>{{ $seatsLeft === 0 ? 'اكتملت المقاعد' : 'تأكيد الحجز' }}</button></form>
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
