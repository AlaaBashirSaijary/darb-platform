@extends('layouts.app')
@section('title', __('الأسئلة الشائعة'))
@section('description', __('أجوبة عن أكثر الأسئلة شيوعاً حول درب: الحجز، البث المباشر، التسجيل، الدورات، الشهادات، الخصوصية والمراسلة.'))
@push('jsonld')
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => collect($groups)->flatMap(fn ($g) => $g['items'])->map(fn ($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]])->values()->all()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endpush
@push('jsonld')
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
    ['@type' => 'ListItem', 'position' => 1, 'name' => __('درب'), 'item' => route('home')],
    ['@type' => 'ListItem', 'position' => 2, 'name' => __('الأسئلة الشائعة'), 'item' => url()->current()],
]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endpush
@section('content')
<section class="page-head"><div class="container"><h1>{{ __('الأسئلة الشائعة') }}</h1><p>{{ __('أجوبة سريعة عن درب. لم تجد سؤالك؟ اطرحه في مقهى المجتمع.') }}</p></div></section>
<div class="container pull-up"><div class="layout-2">
    <div class="main prose">
        @foreach($groups as $g)
            <section class="card" id="{{ $g['id'] }}">
                <h2>{{ $g['title'] }}</h2>
                @foreach($g['items'] as $f)<details><summary>{{ $f[0] }}</summary><p>{{ $f[1] }}</p></details>@endforeach
            </section>
        @endforeach
    </div>
    <aside class="side"><div class="card toc"><strong>{{ __('روابط مفيدة') }}</strong>
        <ul><li><a href="{{ route('guide') }}">{{ __('دليل المتدرّب') }}</a></li><li><a href="{{ route('for-trainers') }}">{{ __('لماذا تدرّب على درب؟') }}</a></li><li><a href="{{ route('cafe.index') }}">{{ __('مقهى الخبرات') }}</a></li></ul></div></aside>
</div></div>
@endsection
