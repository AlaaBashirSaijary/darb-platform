@extends('layouts.app')
@section('title', $article->exists ? __('تعديل المقال') : __('مقال جديد'))
@section('content')
<section class="page-head"><div class="container"><h1>{{ $article->exists ? __('تعديل المقال') : __('مقال جديد') }}</h1></div></section>
<div class="container pull-up"><div class="card" style="max-width:820px;margin-inline:auto">
    <form class="form" method="POST" action="{{ $action }}" enctype="multipart/form-data">
        @csrf @if($article->exists) @method('PUT') @endif
        @include('partials.cover-field', ['model' => $article->exists ? $article : null])
        <div class="field"><label for="locale">{{ __('لغة المقال') }}</label><select class="input" id="locale" name="locale">@foreach(config('app.locales') as $code => $meta)<option value="{{ $code }}" @selected(old('locale', $article->locale) === $code)>{{ $meta['name'] }}</option>@endforeach</select></div>
        <div class="field"><label for="title">{{ __('العنوان') }}</label><input class="input" id="title" name="title" value="{{ old('title', $article->title) }}" required maxlength="150">@error('title')<span class="error">{{ $message }}</span>@enderror</div>
        <div class="field"><label for="excerpt">{{ __('ملخص قصير (يظهر في نتائج البحث)') }}</label><textarea class="input" id="excerpt" name="excerpt" rows="2" maxlength="300">{{ old('excerpt', $article->excerpt) }}</textarea></div>
        <div class="field"><label for="body">{{ __('النص (Markdown)') }}</label><textarea class="input" id="body" name="body" rows="18" required dir="auto">{{ old('body', $article->body) }}</textarea><span class="hint">{{ __('استخدم ## للعناوين الفرعية و- للقوائم و**نص** للتغليظ و[نص](رابط) للروابط. وسوم HTML تُحذف.') }}</span>@error('body')<span class="error">{{ $message }}</span>@enderror</div>
        <div class="field"><label><input type="checkbox" name="published" value="1" @checked(old('published', $article->isPublished()))> {{ __('انشر المقال') }}</label></div>
        <div style="display:flex;gap:8px;flex-wrap:wrap"><button class="btn btn-primary" type="submit">{{ __('حفظ') }}</button><a class="btn btn-light" href="{{ route(($prefix ?? 'admin.blog').'.index') }}">{{ __('رجوع') }}</a></div>
    </form>
</div></div>
@endsection
