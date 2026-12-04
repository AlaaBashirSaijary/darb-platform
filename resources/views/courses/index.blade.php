@extends('layouts.app')
@section('title', __('الدورات'))
@section('content')
<section class="page-head"><div class="container"><h1>{{ __('الدورات المسجّلة') }}</h1><p>{{ __('تعلّم في الوقت الذي يناسبك: دروس مرتبة بالفيديو والنص والملفات.') }}</p></div></section>
<div class="container pull-up">
    <form method="GET" action="{{ route('courses.index') }}" class="form" style="flex-direction:row;gap:8px;margin-bottom:20px">
        <input class="input" style="flex:1" type="search" name="q" value="{{ $q }}" placeholder="{{ __('ابحث عن دورة...') }}" maxlength="100" aria-label="{{ __('بحث') }}">
        <button class="btn btn-primary" type="submit">{{ __('بحث') }}</button>
    </form>
    @if($courses->isEmpty())
        <div class="card empty">{{ __('لا توجد دورات منشورة حالياً.') }}</div>
    @else
        <div class="grid">
            @foreach($courses as $c)
                <article class="card t-card">
                    <div class="t-top"><span class="badge meet">{{ $c->category_label }}</span><span>{{ $c->lessons_count }} {{ __('درس') }}</span></div>
                    <h3><a href="{{ route('courses.show', $c) }}">{{ $c->title }}</a></h3>
                    <p class="muted">{{ __('مع') }} {{ $c->trainer->name }} · {{ $c->students_count }} {{ __('مسجّل') }}</p>
                    <a href="{{ route('courses.show', $c) }}" class="btn btn-dark btn-block" style="margin-top:6px">{{ __('عرض الدورة') }}</a>
                </article>
            @endforeach
        </div>
    @endif
</div>
@endsection
