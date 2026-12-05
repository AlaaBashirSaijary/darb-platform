@extends('layouts.app')
@section('title', __('المقهى'))
@section('description', __('مقهى درب: مجتمع الخبرات. اطرح سؤالاً، شارك تجربتك، أو ادعُ لقاءً مع أصحاب الاهتمام نفسه.'))
@section('content')
<section class="page-head"><div class="container"><h1>{{ __('المقهى') }}</h1><p>{{ __('مكان تلتقي فيه الخبرات: اسأل، شارك تجربتك، أو ادعُ أحدهم إلى لقاء قهوة أونلاين.') }}</p></div></section>
<div class="container pull-up"><div class="layout-2">
    <div class="main">
        <nav class="tabs" aria-label="{{ __('تصفية') }}" >
            <a class="tab" href="{{ route('cafe.index') }}" @if(! $kind) aria-current="true" @endif>{{ __('الكل') }}</a>
            @foreach(\App\Models\Post::KINDS as $k => $l)<a class="tab" href="{{ route('cafe.index', ['kind' => $k]) }}" @if($kind === $k) aria-current="true" @endif>{{ __($l) }}</a>@endforeach
        </nav>
        @forelse($posts as $p)
            <a class="card post-row" href="{{ route('cafe.show', $p) }}">
                @include('partials.avatar', ['name' => $p->user->name, 'size' => 'lg'])
                <div style="min-width:0">
                    <div class="t-top" style="justify-content:flex-start;gap:10px"><span class="badge recording">{{ $p->kind_label }}</span><span>{{ $p->category_label }}</span></div>
                    <h3 style="font-size:19px;margin:6px 0 4px">{{ $p->title }}</h3>
                    <p class="muted">{{ \Illuminate\Support\Str::limit($p->body, 160) }}</p>
                    <div class="meta" style="margin-top:8px"><span>{{ $p->user->name }}</span><span>{{ $p->replies_count }} {{ __('رد') }}</span><span>{{ $p->created_at->diffForHumans() }}</span></div>
                </div>
            </a>
        @empty
            <div class="empty-state"><span class="ico">☕</span><strong>{{ __('المقهى هادئ الآن. كن أول من يبدأ الحديث.') }}</strong><p>{{ __('اطرح سؤالاً، شارك تجربة، أو ادعُ أحدهم إلى لقاء قهوة أونلاين.') }}</p><a class="btn btn-primary" href="#title" onclick="document.getElementById('title')?.focus()">{{ __('ابدأ حديثاً') }}</a></div>
        @endforelse
    </div>
    <div class="side"><div class="card">
        <h2 style="font-size:22px;margin-bottom:14px">{{ __('ابدأ حديثاً') }}</h2>
        @auth
            <form class="form" method="POST" action="{{ route('cafe.store') }}">
                @csrf
                <div class="field"><span class="label">{{ __('النوع') }}</span><div class="radio-pills">@foreach(\App\Models\Post::KINDS as $k => $l)<label><input type="radio" name="kind" value="{{ $k }}" @checked(old('kind', 'question') === $k)><span>{{ __($l) }}</span></label>@endforeach</div></div>
                <div class="field"><label for="category">{{ __('المجال') }}</label><select class="input" id="category" name="category">@foreach(\App\Models\Training::CATEGORIES as $k => $l)<option value="{{ $k }}" @selected(old('category') === $k)>{{ __($l) }}</option>@endforeach</select></div>
                <div class="field"><label for="title">{{ __('العنوان') }}</label><input class="input" id="title" name="title" value="{{ old('title') }}" required maxlength="150">@error('title')<span class="error">{{ $message }}</span>@enderror</div>
                <div class="field"><label for="body">{{ __('التفاصيل') }}</label><textarea class="input" id="body" name="body" rows="5" required maxlength="3000">{{ old('body') }}</textarea>@error('body')<span class="error">{{ $message }}</span>@enderror</div>
                <button class="btn btn-primary" type="submit">{{ __('انشر') }}</button>
            </form>
        @else
            <p class="muted" style="margin-bottom:12px">{{ __('سجّل دخولك لتشارك في الحديث.') }}</p>
            <a class="btn btn-primary btn-block" href="{{ route('login') }}">{{ __('تسجيل الدخول') }}</a>
        @endauth
    </div></div>
</div></div>
@endsection
