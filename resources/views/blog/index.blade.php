@extends('layouts.app')
@section('title', __('المدوّنة'))
@section('description', __('مقالات درب: نصائح للتعلّم أونلاين، كيف تختار تدريبك، وأفكار لتطوير مهاراتك ومسيرتك.'))
@push('jsonld')
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'Blog', 'name' => __('مدوّنة درب'), 'url' => route('blog.index'), 'inLanguage' => app()->getLocale()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endpush
@section('content')
<section class="page-head"><div class="container"><h1>{{ __('مدوّنة درب') }}</h1><p>{{ __('نصائح وأفكار للتعلّم أونلاين وتطوير مهاراتك.') }}</p>@if(auth()->user()?->isTrainer())<div style="margin-top:14px"><a class="btn btn-sun" href="{{ route('trainer.articles.create') }}">✍ {{ __('اكتب مقالاً') }}</a></div>@endif</div></section>
<div class="container pull-up">
    @if($articles->isEmpty())
        <div class="empty-state"><span class="ico">✍</span><strong>{{ __('لا مقالات بعد. عد قريباً!') }}</strong><p>{{ __('نكتب نصائح وأفكاراً للتعلّم أونلاين. تابعنا قريباً.') }}</p><a class="btn btn-primary" href="{{ route('home') }}#trainings">{{ __('تصفّح التدريبات') }}</a></div>
    @else
        <div class="grid">
            @foreach($articles as $a)
                <article class="card t-card cat-tech">
                    <a class="t-cover {{ $a->cover_url ? 'has-img' : '' }}" href="{{ route('blog.show', $a) }}" @if($a->cover_url) style="background-image:url('{{ $a->cover_url }}')" @endif aria-label="{{ $a->title }}"></a>
                    <div class="t-body">
                        <h2 style="font-size:20px;margin:0"><a href="{{ route('blog.show', $a) }}">{{ $a->title }}</a></h2>
                        <p class="muted">{{ \Illuminate\Support\Str::limit($a->summary(), 120) }}</p>
                        <div class="meta"><span>{{ $a->published_at->translatedFormat('j F Y') }}</span><span>{{ $a->readingMinutes() }} {{ __('دقيقة قراءة') }}</span></div>
                    </div>
                </article>
            @endforeach
        </div>
        <div style="margin-top:20px">{{ $articles->links() }}</div>
    @endif
</div>
@endsection
