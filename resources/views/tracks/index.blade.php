@extends('layouts.app')
@section('title', __('المسارات التدريبية'))
@section('description', __('مسارات تدريبية من عدة جلسات مباشرة: تحجز مرة واحدة وتتعلم خطوة بخطوة مع مدرّبك وزملائك، وتنال شهادة حضور موثّقة.'))
@push('jsonld')
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'ItemList', 'itemListElement' => $tracks->values()->map(fn ($t, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'url' => route('tracks.show', $t), 'name' => $t->title])->all()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endpush
@section('content')
<section class="page-head"><div class="container"><h1>{{ __('المسارات التدريبية') }}</h1><p>{{ __('احجز مرة واحدة واحضر سلسلة جلسات مباشرة مع المدرّب نفسه ودفعة من الزملاء، وانل شهادة حضور موثّقة.') }}</p></div></section>
<div class="container pull-up">
    @if($tracks->isEmpty())
        <div class="empty-state"><span class="ico">🧭</span><strong>{{ __('لا مسارات منشورة بعد.') }}</strong><p>{{ __('المسارات تجمع عدة جلسات مباشرة في حجز واحد وشهادة واحدة.') }}</p><a class="btn btn-primary" href="{{ route('home') }}#trainings">{{ __('تصفّح التدريبات') }}</a></div>
    @else
        <div class="grid">
            @foreach($tracks as $t)
                <article class="card t-card cat-{{ $t->category }}">
                    <a class="t-cover {{ $t->cover_url ? 'has-img' : '' }}" href="{{ route('tracks.show', $t) }}" @if($t->cover_url) style="background-image:url('{{ $t->cover_url }}')" @endif aria-label="{{ $t->title }}"><span class="t-cat">{{ $t->category_label }}</span></a>
                    <div class="t-body">
                        <h2 style="font-size:20px;margin:0"><a href="{{ route('tracks.show', $t) }}">{{ $t->title }}</a></h2>
                        <div class="t-by">@include('partials.avatar', ['name' => $t->trainer->name]) <span>{{ $t->trainer->name }}</span></div>
                        <div class="meta"><span>{{ $t->sessions_count }} {{ __('جلسات') }}</span><span class="badge" style="background:#fff3d6;color:#7a4b00">{{ $t->priceLabel() }}</span></div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</div>
@endsection
