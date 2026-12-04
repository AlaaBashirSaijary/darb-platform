@extends('layouts.app')
@section('title', 'المقهى')
@section('content')
<section class="page-head"><div class="container"><h1>المقهى</h1><p>مكان تلتقي فيه الخبرات: اسأل، شارك تجربتك، أو ادعُ أحدهم إلى لقاء قهوة أونلاين.</p></div></section>
<div class="container pull-up"><div class="layout-2">
    <div class="main">
        <nav class="tabs" aria-label="تصفية" style="margin-top:56px">
            <a class="tab" href="{{ route('cafe.index') }}" @if(! $kind) aria-current="true" @endif>الكل</a>
            @foreach(\App\Models\Post::KINDS as $k => $l)<a class="tab" href="{{ route('cafe.index', ['kind' => $k]) }}" @if($kind === $k) aria-current="true" @endif>{{ $l }}</a>@endforeach
        </nav>
        @forelse($posts as $p)
            <article class="card t-card" style="border-inline-start-color:var(--amber)">
                <div class="t-top"><span class="badge recording">{{ $p->kind_label }}</span><span>{{ $p->category_label }}</span></div>
                <h3><a href="{{ route('cafe.show', $p) }}">{{ $p->title }}</a></h3>
                <p class="muted">{{ \Illuminate\Support\Str::limit($p->body, 160) }}</p>
                <div class="meta"><span>{{ $p->user->name }}</span><span>{{ $p->replies_count }} رد</span><span>{{ $p->created_at->locale('ar')->diffForHumans() }}</span></div>
            </article>
        @empty
            <div class="card empty">المقهى هادئ الآن. كن أول من يبدأ الحديث.</div>
        @endforelse
    </div>
    <div class="side"><div class="card">
        <h2 style="font-size:22px;margin-bottom:14px">ابدأ حديثاً</h2>
        @auth
            <form class="form" method="POST" action="{{ route('cafe.store') }}">
                @csrf
                <div class="field"><span class="label">النوع</span><div class="radio-pills">@foreach(\App\Models\Post::KINDS as $k => $l)<label><input type="radio" name="kind" value="{{ $k }}" @checked(old('kind', 'question') === $k)><span>{{ $l }}</span></label>@endforeach</div></div>
                <div class="field"><label for="category">المجال</label><select class="input" id="category" name="category">@foreach(\App\Models\Training::CATEGORIES as $k => $l)<option value="{{ $k }}" @selected(old('category') === $k)>{{ $l }}</option>@endforeach</select></div>
                <div class="field"><label for="title">العنوان</label><input class="input" id="title" name="title" value="{{ old('title') }}" required maxlength="150">@error('title')<span class="error">{{ $message }}</span>@enderror</div>
                <div class="field"><label for="body">التفاصيل</label><textarea class="input" id="body" name="body" rows="5" required maxlength="3000">{{ old('body') }}</textarea>@error('body')<span class="error">{{ $message }}</span>@enderror</div>
                <button class="btn btn-primary" type="submit">انشر</button>
            </form>
        @else
            <p class="muted" style="margin-bottom:12px">سجّل دخولك لتشارك في الحديث.</p>
            <a class="btn btn-primary btn-block" href="{{ route('login') }}">تسجيل الدخول</a>
        @endauth
    </div></div>
</div></div>
@endsection
