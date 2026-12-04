@extends('layouts.app')
@section('title', $c['title'])
@section('description', \Illuminate\Support\Str::limit($c['intro'], 155))
@push('jsonld')
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
    ['@type' => 'ListItem', 'position' => 1, 'name' => __('درب'), 'item' => route('home')],
    ['@type' => 'ListItem', 'position' => 2, 'name' => $c['title'], 'item' => url()->current()],
]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endpush
@section('content')
<section class="page-head"><div class="container"><h1>{{ $c['title'] }}</h1><p>{{ $c['intro'] }}</p><p style="opacity:.8;font-size:14px">{{ __('آخر تحديث:') }} {{ config('app.legal_updated') }}</p></div></section>
<div class="container pull-up"><div class="layout-2">
    <article class="main prose">
        @foreach($c['sections'] as $s)
            <section class="card" id="{{ $s['id'] }}">
                <h2>{{ $s['title'] }}</h2>
                @foreach($s['paragraphs'] as $p)<p>{{ $p }}</p>@endforeach
                @if($s['bullets'])<ul>@foreach($s['bullets'] as $b)<li>{{ $b }}</li>@endforeach</ul>@endif
            </section>
        @endforeach
    </article>
    <aside class="side"><nav class="card toc" aria-label="{{ __('محتويات الصفحة') }}"><strong>{{ __('محتويات الصفحة') }}</strong>
        <ul>@foreach($c['sections'] as $s)<li><a href="#{{ $s['id'] }}">{{ $s['title'] }}</a></li>@endforeach</ul>
        <hr style="margin:12px 0;border:0;border-top:1px solid var(--line)">
        <ul>
            @unless($page === 'terms')<li><a href="{{ route('terms') }}">{{ __('شروط الاستخدام') }}</a></li>@endunless
            @unless($page === 'privacy')<li><a href="{{ route('privacy') }}">{{ __('سياسة الخصوصية') }}</a></li>@endunless
            @unless($page === 'refunds')<li><a href="{{ route('refunds') }}">{{ __('سياسة الاسترداد') }}</a></li>@endunless
        </ul></nav></aside>
</div></div>
@endsection
