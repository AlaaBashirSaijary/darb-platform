@extends('layouts.app')
@section('title', $course->title)
@section('description', \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/u', ' ', $course->description ?: $course->title)), 155))
@push('jsonld')
<script type="application/ld+json">{!! json_encode(array_filter([
    '@context' => 'https://schema.org', '@type' => 'Course', 'name' => $course->title,
    'description' => $course->description ?: $course->title,
    'provider' => ['@type' => 'Organization', 'name' => __('درب'), 'sameAs' => url('/')],
    'instructor' => ['@type' => 'Person', 'name' => $course->trainer->name],
    'image' => $course->cover_url ? url($course->cover_url) : null,
    'inLanguage' => 'ar',
    'isAccessibleForFree' => true,
    'offers' => ['@type' => 'Offer', 'category' => 'Free', 'price' => 0, 'priceCurrency' => 'USD'],
    'hasCourseInstance' => ['@type' => 'CourseInstance', 'courseMode' => 'Online', 'courseWorkload' => 'PT'.max(1, $course->lessons->count()).'H'],
]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endpush
@if($course->cover_url)@section('og_image', url($course->cover_url))@endif
@section('content')
<section class="page-head"><div class="container">
    <span class="pill">{{ $course->category_label }} {{ __('· دورة مسجّلة') }}</span>
    <h1>{{ $course->title }}</h1>
    @if($course->description)<p>{!! nl2br(e($course->description)) !!}</p>@endif
    @unless($course->is_published)<p style="color:var(--amber-2)">{{ __('مسودة: لا يراها غيرك.') }}</p>@endunless
</div></section>
<div class="container pull-up"><div class="layout-2 side-first">
    <div class="main">@if($course->cover_url)<img class="cover-hero" src="{{ $course->cover_url }}" alt="{{ $course->title }}" width="1280" height="640" fetchpriority="high">@endif<div class="card">
        <h2 style="font-size:24px;margin-bottom:14px">{{ __('محتوى الدورة (') }}{{ $course->lessons->count() }} {{ __('درس)') }}</h2>
        @if($course->lessons->isEmpty())
            <p class="muted">{{ __('لم تُضف دروس بعد.') }}</p>
        @else
            <div class="stack">
                @foreach($course->lessons as $i => $l)
                    @if($canView)
                        <a class="card" style="padding:14px;background:var(--tint);display:flex;justify-content:space-between;gap:10px" href="{{ route('courses.lesson', [$course, $l]) }}">
                            <span><strong>{{ $i + 1 }}. {{ $l->title }}</strong></span>
                            <span>{{ in_array($l->id, $done, true) ? '✓' : '←' }}</span>
                        </a>
                    @elseif(in_array($l->id, $previewIds, true))
                        <a class="card" style="padding:14px;background:var(--tint);display:flex;justify-content:space-between;gap:10px" href="{{ route('courses.lesson', [$course, $l]) }}">
                            <span><strong>{{ $i + 1 }}. {{ $l->title }}</strong></span>
                            <span class="chip chip-ok">▶ {{ __('معاينة مجانية') }}</span>
                        </a>
                    @else
                        <div class="card" style="padding:14px;background:var(--tint);display:flex;justify-content:space-between;gap:10px"><strong>{{ $i + 1 }}. {{ $l->title }}</strong><span aria-hidden="true">🔒</span></div>
                    @endif
                @endforeach
            </div>
        @endif
    </div></div>
    <div class="side">
        <div class="card">
            <div class="trainer-card" style="margin-bottom:14px">
                @include('partials.avatar', ['name' => $course->trainer->name, 'size' => 'lg'])
                <div><div class="muted" style="font-size:13px">{{ __('المدرّب') }}</div>
                <a href="{{ route('people.show', $course->trainer) }}" style="font-size:19px;font-weight:800">{{ $course->trainer->name }}</a></div>
            </div>
            <div class="facts">
                <div><span>{{ __('الدروس') }}</span><strong>{{ $course->lessons->count() }}</strong></div>
                <div><span>{{ __('المجال') }}</span><strong>{{ __(\App\Models\Training::CATEGORIES[$course->category] ?? $course->category) }}</strong></div>
                <div><span>{{ __('السعر') }}</span><strong>{{ __('مجاني') }}</strong></div>
            </div>
            @auth
                @if($course->isOwnedBy(auth()->user()))
                    <a class="btn btn-primary btn-block" href="{{ route('trainer.courses.edit', $course) }}">{{ __('تحرير الدورة') }}</a>
                @elseif($canView)
                    @php($total = $course->lessons->count())
                    <p style="font-weight:800;margin-bottom:10px">{{ __('تقدّمك:') }} {{ count($done) }} {{ __('من') }} {{ $total }}</p>
                    @if($total > 0 && count($done) >= $total)<a class="btn btn-sun btn-block" style="margin-bottom:10px" href="{{ route('courses.certificate', $course) }}">{{ __('احصل على شهادتك') }}</a>@endif
                    <form method="POST" action="{{ route('courses.leave', $course) }}">@csrf @method('DELETE')<button class="btn btn-danger btn-block" type="submit">{{ __('إلغاء التسجيل') }}</button></form>
                @else
                    <form method="POST" action="{{ route('courses.enroll', $course) }}">@csrf<button class="btn btn-primary btn-block" type="submit">{{ __('سجّل مجاناً') }}</button></form>
                @endif
            @else
                <a href="{{ route('login') }}" class="btn btn-primary btn-block">{{ __('سجّل دخولك للبدء') }}</a>
            @endauth
        </div>
    </div>
</div></div>
@endsection
