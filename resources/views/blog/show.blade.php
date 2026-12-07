@extends('layouts.app')
@section('title', $article->title)
@section('description', $article->summary())
@section('og_type', 'article')
@if($article->cover_url)@section('og_image', url($article->cover_url))@endif
@push('jsonld')
<script type="application/ld+json">{!! json_encode(array_filter([
    '@context' => 'https://schema.org', '@type' => 'Article', 'headline' => $article->title, 'description' => $article->summary(),
    'datePublished' => optional($article->published_at)->toIso8601String(), 'dateModified' => $article->updated_at->toIso8601String(),
    'inLanguage' => $article->locale, 'mainEntityOfPage' => url()->current(),
    'image' => $article->cover_url ? [url($article->cover_url)] : null,
    'author' => ['@type' => 'Person', 'name' => $article->author->name],
    'publisher' => ['@type' => 'Organization', 'name' => __('درب'), 'logo' => ['@type' => 'ImageObject', 'url' => asset('icons/icon-512.png')]],
]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
    ['@type' => 'ListItem', 'position' => 1, 'name' => __('درب'), 'item' => route('home')],
    ['@type' => 'ListItem', 'position' => 2, 'name' => __('المدوّنة'), 'item' => route('blog.index')],
    ['@type' => 'ListItem', 'position' => 3, 'name' => $article->title, 'item' => url()->current()],
]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endpush
@section('content')
<section class="page-head"><div class="container">
    <a href="{{ route('blog.index') }}" style="color:#dfe5ff">{{ __('← المدوّنة') }}</a>
    <h1>{{ $article->title }}</h1>
    <p>{{ $article->author->name }} · {{ $article->published_at?->translatedFormat('j F Y') }} · {{ $article->readingMinutes() }} {{ __('دقيقة قراءة') }}</p>
    @unless($article->isPublished())<p style="color:var(--amber-2)">{{ __('مسودة: لا يراها غير المشرفين وكاتب المقال.') }}</p>@endunless
</div></section>
<div class="container pull-up">
    <article class="card article-body" style="max-width:780px;margin-inline:auto">
        @if($article->cover_url)<img class="cover-hero" src="{{ $article->cover_url }}" alt="{{ $article->title }}" width="1280" height="640" fetchpriority="high">@endif
        <div class="md">{!! $article->html() !!}</div>
        <hr style="margin:24px 0;border:0;border-top:1px solid var(--line)">
        <p><strong>{{ __('جاهز لتطبّق ما تعلّمته؟') }}</strong> <a href="{{ route('home') }}#trainings" style="color:var(--blue)">{{ __('تصفّح التدريبات القادمة') }}</a> · <a href="{{ route('guide') }}" style="color:var(--blue)">{{ __('دليل المتدرّب') }}</a></p>
    </article>
    @if($related->isNotEmpty())
        <h2 class="section-h" style="max-width:780px;margin-inline:auto">{{ __('مقالات أخرى') }}</h2>
        <div class="stack" style="max-width:780px;margin-inline:auto">@foreach($related as $r)<a class="card" style="padding:14px" href="{{ route('blog.show', $r) }}"><strong>{{ $r->title }}</strong><br><span class="muted">{{ \Illuminate\Support\Str::limit($r->summary(), 110) }}</span></a>@endforeach</div>
    @endif
</div>
@endsection
