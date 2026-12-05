@extends('layouts.auth')
@section('title', __('تسجيل الدخول'))
@section('brand_title', __('أهلاً بعودتك إلى درب'))
@section('brand_text', __('تابع جلساتك ومساراتك من حيث توقفت.'))
@section('form')
<h1>{{ __('تسجيل الدخول') }}</h1>
<p class="auth-sub">{{ __('أدخل بياناتك للمتابعة') }}</p>
<form class="form" method="POST" action="{{ url('/login') }}">
    @csrf
    <div class="field"><label for="email">{{ __('البريد الإلكتروني') }}</label><input class="input ltr" type="email" id="email" name="email" value="{{ old('email') }}" required autocomplete="email" autofocus>@error('email')<span class="error">{{ $message }}</span>@enderror</div>
    <div class="field"><label for="password">{{ __('كلمة المرور') }}</label>
        <div class="pw"><input class="input ltr" type="password" id="password" name="password" required autocomplete="current-password"><button type="button" class="pw-toggle" data-pw aria-label="{{ __('إظهار/إخفاء كلمة المرور') }}">👁</button></div>
    </div>
    <label class="check"><input type="checkbox" name="remember" value="1"> {{ __('تذكّرني') }}</label>
    <button class="btn btn-primary btn-block" type="submit">{{ __('دخول') }}</button>
    <p class="muted auth-alt">{{ __('ليس لديك حساب؟') }} <a href="{{ route('register') }}">{{ __('أنشئ حساباً') }}</a></p>
</form>
@endsection
