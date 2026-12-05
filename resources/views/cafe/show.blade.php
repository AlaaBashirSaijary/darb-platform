@extends('layouts.app')
@section('title', $post->title)
@section('description', \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/u', ' ', $post->body)), 155))
@section('og_type', 'article')
@section('content')
<section class="page-head"><div class="container"><a href="{{ route('cafe.index') }}">{{ __('← المقهى') }}</a><h1>{{ $post->title }}</h1><p>{{ $post->kind_label }} · {{ $post->category_label }}</p></div></section>
<div class="container pull-up"><div class="layout-2">
    <div class="main">
        <div class="card">
            <div style="line-height:1.9">{!! nl2br(e($post->body)) !!}</div>
            <div class="meta" style="margin-top:14px">
                <span>{{ __('بقلم:') }} @if($post->user->is_public)<a href="{{ route('people.show', $post->user) }}" style="color:var(--link);font-weight:700">{{ $post->user->name }}</a>@else{{ $post->user->name }}@endif</span>
                <span>{{ $post->created_at->diffForHumans() }}</span>
            </div>
            @auth
                <div style="display:flex;gap:8px;margin-top:14px;flex-wrap:wrap">
                    @if((int) $post->user_id === (int) auth()->id())
                        <form method="POST" action="{{ route('cafe.destroy', $post) }}" onsubmit="return confirm(@js(__('حذف هذه المشاركة؟')))">@csrf @method('DELETE')<button class="btn btn-danger" type="submit">{{ __('حذف') }}</button></form>
                    @else
                        <form method="POST" action="{{ route('cafe.report', $post) }}">@csrf<button class="btn btn-light" type="submit">{{ __('إبلاغ عن إساءة') }}</button></form>
                    @endif
                </div>
            @endauth
        </div>
        <h2 style="font-size:22px">{{ $post->replies->count() }} {{ __('رد') }}</h2>
        @foreach($post->replies as $r)
            <div class="card" style="padding:18px">
                <div style="line-height:1.9">{!! nl2br(e($r->body)) !!}</div>
                <div class="meta" style="margin-top:8px"><span>{{ $r->user->name }}</span><span>{{ $r->created_at->diffForHumans() }}</span>
                    @auth @if(auth()->id() === $r->user_id || auth()->id() === $post->user_id)
                        <form method="POST" action="{{ route('cafe.reply.destroy', [$post, $r]) }}">@csrf @method('DELETE')<button class="link" type="submit" style="background:none;border:0;color:var(--danger);cursor:pointer;font:inherit">{{ __('حذف') }}</button></form>
                    @endif @endauth
                </div>
            </div>
        @endforeach
        @auth
            <div class="card">
                <form class="form" method="POST" action="{{ route('cafe.reply', $post) }}">
                    @csrf
                    <div class="field"><label for="body">{{ __('ردّك') }}</label><textarea class="input" id="body" name="body" rows="4" required maxlength="2000">{{ old('body') }}</textarea>@error('body')<span class="error">{{ $message }}</span>@enderror</div>
                    <button class="btn btn-primary" type="submit" style="align-self:flex-start">{{ __('أضف الرد') }}</button>
                </form>
            </div>
        @else
            <div class="card"><a class="btn btn-primary" href="{{ route('login') }}">{{ __('سجّل دخولك لتردّ') }}</a></div>
        @endauth
    </div>
    <div class="side">
        <div class="card trainer-card">
            @include('partials.avatar', ['name' => $post->user->name, 'size' => 'lg'])
            <div><div class="muted" style="font-size:13px">{{ __('كاتب المشاركة') }}</div>
            @if($post->user->is_public)<a href="{{ route('people.show', $post->user) }}" style="font-size:19px;font-weight:800">{{ $post->user->name }}</a>@else<strong style="font-size:19px">{{ $post->user->name }}</strong>@endif</div>
        </div>
        <div class="card tips-card"><h2 style="font-size:20px;margin-bottom:10px">{{ __('آداب المقهى') }}</h2>
            <ul class="tips"><li>{{ __('كن لطيفاً ومحترماً مع الجميع.') }}</li><li>{{ __('أجب بما تعرفه وشارك مصدرك إن أمكن.') }}</li><li>{{ __('بلّغ عن أي إساءة وسنراجعها.') }}</li></ul></div>
        <a class="btn btn-light btn-block" href="{{ route('cafe.index') }}">{{ __('← كل المشاركات') }}</a>
    </div>
</div></div>
@endsection
