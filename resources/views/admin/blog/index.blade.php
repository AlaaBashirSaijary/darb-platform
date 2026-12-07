@extends('layouts.app')
@section('title', (($prefix ?? 'admin.blog') === 'admin.blog' ? __('إدارة المدوّنة') : __('مقالاتي')))
@section('content')
<section class="page-head"><div class="container"><h1>{{ (($prefix ?? 'admin.blog') === 'admin.blog' ? __('إدارة المدوّنة') : __('مقالاتي')) }}</h1><div style="margin-top:12px"><a class="btn btn-sun" href="{{ route(($prefix ?? 'admin.blog').'.create') }}">＋ {{ __('مقال جديد') }}</a></div></div></section>
<div class="container pull-up"><div class="stack">
    @forelse($articles as $a)
        <div class="card" style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:center">
            <div><strong>{{ $a->title }}</strong>
                <div class="meta"><span class="chip {{ $a->isPublished() ? 'chip-ok' : 'chip-muted' }}">{{ $a->isPublished() ? __('منشور') : __('مسودة') }}</span><span>{{ strtoupper($a->locale) }}</span><span>{{ $a->updated_at->diffForHumans() }}</span></div></div>
            <div style="display:flex;gap:8px;flex-wrap:wrap">
                <a class="btn btn-light btn-sm" href="{{ route(($prefix ?? 'admin.blog').'.edit', $a) }}">{{ __('تعديل') }}</a>
                @if($a->isPublished())<a class="btn btn-light btn-sm" href="{{ route('blog.show', $a) }}">{{ __('عرض') }}</a>@endif
                <form method="POST" action="{{ route(($prefix ?? 'admin.blog').'.destroy', $a) }}" onsubmit="return confirm(@js(__('حذف هذا المقال؟')))">@csrf @method('DELETE')<button class="btn btn-danger btn-sm" type="submit">{{ __('حذف') }}</button></form>
            </div>
        </div>
    @empty
        <div class="card empty"><p class="muted">{{ __('لا مقالات بعد.') }}</p></div>
    @endforelse
</div></div>
@endsection
