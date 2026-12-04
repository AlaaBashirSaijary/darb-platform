@extends('layouts.app')
@section('title', __('دليل المتدرّب'))
@section('description', __('دليل المتدرّب في درب: كيف تنشئ حسابك، تحجز تدريباً، تدخل البث المباشر، تتفاعل، وتحصل على شهادتك، مع حلول للمشاكل الشائعة.'))
@push('jsonld')
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
    ['@type' => 'ListItem', 'position' => 1, 'name' => __('درب'), 'item' => route('home')],
    ['@type' => 'ListItem', 'position' => 2, 'name' => __('دليل المتدرّب'), 'item' => url()->current()],
]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endpush
@section('content')
<section class="page-head"><div class="container"><h1>{{ __('دليل المتدرّب') }}</h1><p>{{ __('كل ما تحتاجه لتبدأ: من إنشاء الحساب حتى الحصول على شهادتك.') }}</p></div></section>
<div class="container pull-up"><div class="layout-2">
    <article class="main prose">
        @foreach($sections as $s)
            <section class="card" id="{{ $s['id'] }}">
                <h2>{{ $s['title'] }}</h2>
                @foreach($s['paragraphs'] as $p)<p>{{ $p }}</p>@endforeach
                @if($s['bullets'])<ul>@foreach($s['bullets'] as $b)<li>{{ $b }}</li>@endforeach</ul>@endif
            </section>
        @endforeach
        <div class="card"><h2>{{ __('جاهز للبدء؟') }}</h2>
            <p>{{ __('تصفّح التدريبات القادمة واحجز مقعدك، أو راجع الأسئلة الشائعة.') }}</p>
            <div style="display:flex;gap:8px;flex-wrap:wrap"><a class="btn btn-primary" href="{{ route('home') }}#trainings">{{ __('تصفّح التدريبات') }}</a><a class="btn btn-light" href="{{ route('faq') }}">{{ __('الأسئلة الشائعة') }}</a></div></div>
    </article>
    <aside class="side"><nav class="card toc" aria-label="{{ __('محتويات الدليل') }}"><strong>{{ __('محتويات الدليل') }}</strong>
        <ul>@foreach($sections as $s)<li><a href="#{{ $s['id'] }}">{{ $s['title'] }}</a></li>@endforeach</ul></nav></aside>
</div></div>
@endsection
