@extends('layouts.app')
@section('title', $lesson->title)
@section('content')
<section class="page-head"><div class="container"><a href="{{ route('courses.show', $course) }}" style="color:#bfe3d5;font-weight:700">← {{ $course->title }}</a><h1>{{ $lesson->title }}</h1></div></section>
<div class="container pull-up"><div class="layout-2"><div class="main"><div class="card">
    @if($lesson->embed_url)
        <div style="position:relative;padding-top:56.25%;margin-bottom:20px;border-radius:14px;overflow:hidden;background:#000">
            <iframe src="{{ $lesson->embed_url }}" title="{{ $lesson->title }}" style="position:absolute;inset:0;width:100%;height:100%;border:0" allow="encrypted-media; picture-in-picture; fullscreen" allowfullscreen referrerpolicy="strict-origin-when-cross-origin" loading="lazy"></iframe>
        </div>
    @endif
    @if($lesson->body)<div style="line-height:1.9">{!! nl2br(e($lesson->body)) !!}</div>@endif
    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:24px;align-items:center">
        @if($prev)<a class="btn btn-light" href="{{ route('courses.lesson', [$course, $prev]) }}">{{ __('→ السابق') }}</a>@endif
        @if($preview)
            <div class="alert" style="margin:0;flex:1 1 100%">{{ __('هذا درس تجريبي مجاني.') }} @guest {{ __('سجّل دخولك لمتابعة باقي الدروس.') }} @else {{ __('سجّل في الدورة لمتابعة باقي الدروس.') }} @endguest
                @guest <a class="btn btn-primary btn-sm" href="{{ route('login') }}">{{ __('تسجيل الدخول') }}</a> @else <a class="btn btn-primary btn-sm" href="{{ route('courses.show', $course) }}">{{ __('سجّل مجاناً') }}</a> @endguest</div>
        @endif
        @if($course->isEnrolled(auth()->user()))
            <form method="POST" action="{{ route('courses.complete', [$course, $lesson]) }}">@csrf<button class="btn {{ $completed ? 'btn-light' : 'btn-primary' }}" type="submit">{{ $completed ? __('✓ مكتمل (إلغاء)') : __('أكملتُ الدرس') }}</button></form>
        @endif
        @if($next)<a class="btn btn-primary" href="{{ route('courses.lesson', [$course, $next]) }}">{{ __('التالي ←') }}</a>@endif
    </div>
</div></div>
    <div class="side">
        <div class="card"><h2 style="font-size:20px;margin-bottom:12px">{{ __('دروس الدورة') }}</h2>
            <div class="stack">@foreach($course->lessons as $i => $l)
                <a class="lesson-link {{ $l->id === $lesson->id ? 'is-current' : '' }}" href="{{ route('courses.lesson', [$course, $l]) }}"><span class="n">{{ $i + 1 }}</span><span>{{ $l->title }}@if($preview && ! in_array($l->id, $previewIds, true)) 🔒@endif</span></a>
            @endforeach</div>
        </div>
    </div>
</div></div>
@endsection