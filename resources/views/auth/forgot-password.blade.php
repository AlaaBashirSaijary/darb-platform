@extends('layouts.auth')
@section('title', __('نسيت كلمة المرور'))
@section('brand_title', __('لا تقلق، نعيدك إلى حسابك'))
@section('brand_text', __('نرسل لك رابطاً آمناً لاختيار كلمة مرور جديدة.'))
@section('form')
<h1>{{ __('نسيت كلمة المرور') }}</h1>
<p class="auth-sub">{{ __('أدخل بريدك وسنرسل لك رابط إعادة التعيين.') }}</p>
@if(session('status'))<div class="alert" role="status">{{ session('status') }}</div>@endif
<form class="form" method="POST" action="{{ route('password.email') }}">
    @csrf
    <div class="field"><label for="email">{{ __('البريد الإلكتروني') }}</label><input class="input ltr" type="email" id="email" name="email" value="{{ old('email') }}" required autocomplete="email" autofocus>@error('email')<span class="error">{{ $message }}</span>@enderror</div>
    <button class="btn btn-primary btn-block" type="submit">{{ __('أرسل الرابط') }}</button>
    <p class="muted auth-alt"><a href="{{ route('login') }}">{{ __('العودة لتسجيل الدخول') }}</a></p>
</form>
@endsection
