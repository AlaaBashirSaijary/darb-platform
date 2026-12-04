@extends('layouts.app')
@section('title', __('الإشراف'))
@section('content')
<section class="page-head"><div class="container"><h1>{{ __('الإشراف على المقهى') }}</h1><p>{{ __('راجع المشاركات المُبلَّغ عنها: أعدها أو احذفها.') }} <a href="{{ route('admin.blog.index') }}" style="color:#fff;text-decoration:underline">{{ __('إدارة المدوّنة') }}</a> · <a href="{{ route('admin.earnings') }}" style="color:#fff;text-decoration:underline">{{ __('الأرباح والعمولات') }}</a></p></div></section>
<div class="container pull-up">
    <div class="dash-stats" style="grid-template-columns:repeat(2,1fr)">
        <div class="card"><b>{{ $posts->count() }}</b><span>{{ __('مشاركات مُبلَّغ عنها') }}</span></div>
        <div class="card"><b>{{ $hiddenCount }}</b><span>{{ __('مخفية تلقائياً') }}</span></div>
    </div>
    <h2 class="section-h">{{ __('البلاغات') }}</h2>
    <div class="stack">
        @forelse($posts as $p)
            <div class="card">
                <div class="meta" style="margin-bottom:8px">
                    <span class="chip {{ $p->reports_count >= \App\Models\Post::HIDE_AT_REPORTS ? 'chip-warn' : 'chip-muted' }}">{{ $p->reports_count }} {{ __('بلاغ') }}</span>
                    @if($p->reports_count >= \App\Models\Post::HIDE_AT_REPORTS)<span class="chip chip-warn">{{ __('مخفية') }}</span>@endif
                    <span>{{ $p->kind_label }} · {{ $p->user->name }} · {{ $p->created_at->diffForHumans() }}</span>
                </div>
                <h3 style="margin:0 0 6px"><a href="{{ route('cafe.show', $p) }}">{{ $p->title }}</a></h3>
                <div style="line-height:1.8">{!! nl2br(e(\Illuminate\Support\Str::limit($p->body, 400))) !!}</div>
                <div style="display:flex;gap:8px;margin-top:12px;flex-wrap:wrap">
                    <form method="POST" action="{{ route('admin.posts.dismiss', $p) }}">@csrf<button class="btn btn-light btn-sm" type="submit">{{ __('تجاهل البلاغات') }}</button></form>
                    <form method="POST" action="{{ route('admin.posts.destroy', $p) }}" onsubmit="return confirm(@js(__('حذف هذه المشاركة؟')))">@csrf @method('DELETE')<button class="btn btn-danger btn-sm" type="submit">{{ __('حذف') }}</button></form>
                </div>
            </div>
        @empty
            <div class="card empty"><p class="muted">{{ __('لا بلاغات حالياً. المقهى هادئ ☕') }}</p></div>
        @endforelse
    </div>
    <h2 class="section-h">{{ __('أحدث الردود') }}</h2>
    <div class="stack">
        @foreach($recentReplies as $r)
            <div class="card" style="padding:16px">
                <div style="line-height:1.8">{!! nl2br(e(\Illuminate\Support\Str::limit($r->body, 300))) !!}</div>
                <div class="meta" style="margin-top:8px"><span>{{ $r->user->name }}</span><span>{{ $r->created_at->diffForHumans() }}</span>
                    <a href="{{ route('cafe.show', $r->post) }}">{{ $r->post->title }}</a>
                    <form method="POST" action="{{ route('admin.replies.destroy', $r) }}" onsubmit="return confirm(@js(__('حذف هذا الرد؟')))">@csrf @method('DELETE')<button class="btn btn-danger btn-sm" type="submit">{{ __('حذف') }}</button></form>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
