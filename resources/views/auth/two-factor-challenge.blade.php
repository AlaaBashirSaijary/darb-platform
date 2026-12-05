@extends('layouts.auth')
@section('title', __('التحقق بخطوتين'))
@section('brand_title', __('خطوة أمان إضافية'))
@section('brand_text', __('أدخل الرمز من تطبيق المصادقة لإتمام الدخول.'))
@section('form')
<h1>{{ __('التحقق بخطوتين') }}</h1>
<p class="auth-sub">{{ __('أدخل الرمز المكوّن من 6 أرقام من تطبيق المصادقة، أو أحد رموز الاسترداد.') }}</p>
<form class="form" method="POST" action="{{ route('two-factor.challenge') }}">
    @csrf
    <div class="field"><label for="code">{{ __('الرمز') }}</label><input class="input ltr" type="text" id="code" name="code" required autocomplete="one-time-code" inputmode="text" autofocus>@error('code')<span class="error">{{ $message }}</span>@enderror</div>
    <button class="btn btn-primary btn-block" type="submit">{{ __('تأكيد') }}</button>
    <p class="muted auth-alt"><a href="{{ route('login') }}">{{ __('العودة لتسجيل الدخول') }}</a></p>
</form>
@endsection
