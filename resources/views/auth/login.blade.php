@extends('layouts.app')
@section('title', __('تسجيل الدخول'))
@section('content')
<div class="container section" style="max-width:520px">
    <div class="card">
        <h1 style="font-size:30px;margin-bottom:20px">{{ __('تسجيل الدخول') }}</h1>
        <form class="form" method="POST" action="{{ url('/login') }}">
            @csrf
            <div class="field"><label for="email">{{ __('البريد الإلكتروني') }}</label><input class="input ltr" type="email" id="email" name="email" value="{{ old('email') }}" required autocomplete="email">@error('email')<span class="error">{{ $message }}</span>@enderror</div>
            <div class="field"><label for="password">{{ __('كلمة المرور') }}</label><input class="input ltr" type="password" id="password" name="password" required autocomplete="current-password"></div>
            <label style="display:flex;gap:8px;align-items:center"><input type="checkbox" name="remember" value="1"> {{ __('تذكّرني') }}</label>
            <button class="btn btn-primary btn-block" type="submit">{{ __('دخول') }}</button>
            <p class="muted">{{ __('ليس لديك حساب؟') }} <a href="{{ route('register') }}" style="color:var(--link);font-weight:800">{{ __('أنشئ حساباً') }}</a></p>
        </form>
    </div>
</div>
@endsection
