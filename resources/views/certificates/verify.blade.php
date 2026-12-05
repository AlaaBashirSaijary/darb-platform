@extends('layouts.app')
@section('title', __('تحقّق من شهادة'))
@section('description', __('أدخل رمز الشهادة للتأكد من صحتها وصاحبها وتفاصيل التدريب.'))
@section('content')
<section class="page-head"><div class="container"><h1>{{ __('تحقّق من شهادة') }}</h1><p>{{ __('أدخل رمز التحقق المكتوب أسفل الشهادة للتأكد من صحتها.') }}</p></div></section>
<div class="container pull-up"><div class="card" style="max-width:560px;margin-inline:auto">
    <form class="form" method="GET" action="{{ route('certificates.verify') }}">
        <div class="field"><label for="code">{{ __('رمز التحقق') }}</label><input class="input ltr" id="code" name="code" value="{{ $code }}" maxlength="20" required autocomplete="off" placeholder="ABCD1234EFGH">
            @if($notFound)<span class="error">{{ __('لا توجد شهادة بهذا الرمز. تأكد من كتابته.') }}</span>@endif</div>
        <button class="btn btn-primary" type="submit" style="align-self:flex-start">{{ __('تحقّق') }}</button>
    </form>
</div></div>
@endsection
