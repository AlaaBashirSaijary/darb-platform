@extends('layouts.app')
@section('title', $person->name)
@section('description', \Illuminate\Support\Str::limit(trim(($person->headline ? $person->headline.'. ' : '').preg_replace('/\s+/u', ' ', (string) $person->bio)), 155))
@section('og_type', 'profile')
@if($certificates->isNotEmpty())
@push('jsonld')
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'Person', 'name' => $person->name, 'url' => url()->current(),
    'hasCredential' => $certificates->map(fn ($c) => ['@type' => 'EducationalOccupationalCredential', 'name' => $c->title, 'url' => route('certificates.show', $c->code), 'dateCreated' => $c->created_at->toDateString(), 'credentialCategory' => 'certificate'])->values()->all(),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endpush
@endif
@section('content')
<section class="page-head"><div class="container">
    <span class="pill">{{ $person->role === 'trainer' ? __('مدرّب') : __('متدرّب') }}@if($person->city) · {{ $person->city }}@endif</span>
    <h1>{{ $person->name }}</h1>
    @if($person->headline)<p>{{ $person->headline }}</p>@endif
    @unless($person->is_public)<p style="color:var(--amber-2)">{{ __('ملفك غير ظاهر للآخرين حالياً.') }}</p>@endunless
</div></section>
<div class="container pull-up"><div class="layout-2">
    <div class="main">
        @if($person->bio)<div class="card"><h2 style="font-size:22px;margin-bottom:8px">{{ __('نبذة') }}</h2><div style="line-height:1.9">{!! nl2br(e($person->bio)) !!}</div></div>@endif
        @if($certificates->isNotEmpty())
            <div class="card" id="certificates"><h2 style="font-size:22px;margin-bottom:6px">{{ __('الشهادات الموثّقة') }}</h2>
                @if($streak && $streak['sessions'] > 0)<p class="muted" style="margin-bottom:12px">{{ __('جلسات حضرتها:') }} <strong>{{ $streak['sessions'] }}</strong> · {{ __('أفضل سلسلة:') }} <strong>{{ $streak['best'] }}</strong> {{ __('أسبوع') }}</p>@endif
                <div class="stack">@foreach($certificates as $c)
                    <a class="card" style="padding:14px;background:var(--tint)" href="{{ route('certificates.show', $c->code) }}"><strong>{{ $c->title }}</strong>
                        <div class="meta"><span>{{ $c->issuer }}</span><span>{{ $c->created_at->translatedFormat('j F Y') }}</span>@if($c->isAttendanceVerified())<span class="chip chip-ok">✓ {{ __('حضور موثّق') }} · {{ $c->attended_minutes }} {{ __('دقيقة') }}</span>@endif</div></a>
                @endforeach</div>
            </div>
        @endif
        @if($trainings->isNotEmpty())
            <div class="card"><h2 style="font-size:22px;margin-bottom:12px">{{ __('تدريبات قادمة') }}</h2><div class="stack">@foreach($trainings as $t)<a class="card" style="padding:14px;background:var(--tint)" href="{{ route('trainings.show', $t) }}"><strong>{{ $t->title }}</strong> <span class="muted">{{ $t->starts_at->format('Y-m-d H:i') }}</span></a>@endforeach</div></div>
        @endif
        @if($courses->isNotEmpty())
            <div class="card"><h2 style="font-size:22px;margin-bottom:12px">{{ __('دورات') }}</h2><div class="stack">@foreach($courses as $c)<a class="card" style="padding:14px;background:var(--tint)" href="{{ route('courses.show', $c) }}"><strong>{{ $c->title }}</strong></a>@endforeach</div></div>
        @endif
        @if($posts->isNotEmpty())
            <div class="card"><h2 style="font-size:22px;margin-bottom:12px">{{ __('من المقهى') }}</h2><div class="stack">@foreach($posts as $p)<a class="card" style="padding:14px;background:var(--tint)" href="{{ route('cafe.show', $p) }}"><strong>{{ $p->title }}</strong></a>@endforeach</div></div>
        @endif
    </div>
    <div class="side">
        <div class="card trainer-card">@include('partials.avatar', ['name' => $person->name, 'size' => 'lg'])<div><strong style="font-size:19px">{{ $person->name }}</strong><div class="muted" style="font-size:14px">{{ $person->headline }}</div></div></div><div class="card">
        <p><strong>{{ $followersCount }}</strong> {{ __('متابع') }}</p>
        @if($certificates->isNotEmpty())<p style="margin-top:6px"><strong>{{ $certificates->count() }}</strong> {{ __('شهادة موثّقة') }}</p>@endif
        @if($isMe && $person->is_public)<div style="margin-top:12px"><label class="muted" style="font-size:13px" for="share-link">{{ __('رابط ملفك للمشاركة') }}</label><input class="input ltr" id="share-link" readonly value="{{ url()->current() }}" onclick="this.select()"></div>@endif
        @if($rating && $rating->c)<p style="margin-top:6px">{{ __('تقييم المدرّب:') }} <strong>{{ number_format($rating->a, 1) }}</strong> {{ __('من 5 (') }}{{ $rating->c }})</p>@endif
        @auth
            @if($isMe)
                <a class="btn btn-primary btn-block" style="margin-top:12px" href="{{ route('profile.edit') }}">{{ __('تعديل ملفي') }}</a>
            @else
                @if(auth()->user()->canMessage($person))<a class="btn btn-sun btn-block" style="margin-top:12px" href="{{ route('messages.show', $person) }}">✉ {{ __('أرسل رسالة') }}</a>@endif
            @endif
            @if($isMe)
            @elseif($isFollowing)
                <form method="POST" action="{{ route('people.unfollow', $person) }}" style="margin-top:12px">@csrf @method('DELETE')<button class="btn btn-light btn-block" type="submit">{{ __('إلغاء المتابعة') }}</button></form>
            @else
                <form method="POST" action="{{ route('people.follow', $person) }}" style="margin-top:12px">@csrf<button class="btn btn-primary btn-block" type="submit">{{ __('تابع') }}</button></form>
            @endif
        @else
            <a class="btn btn-primary btn-block" style="margin-top:12px" href="{{ route('login') }}">{{ __('سجّل دخولك للمتابعة') }}</a>
        @endauth
    </div></div>
</div></div>
@endsection
