@extends('layouts.auth')
@section('title', __('كلمة مرور جديدة'))
@section('brand_title', __('كلمة مرور جديدة'))
@section('brand_text', __('اختر كلمة مرور قوية لا تستخدمها في موقع آخر.'))
@section('form')
<h1>{{ __('كلمة مرور جديدة') }}</h1>
<form class="form" method="POST" action="{{ route('password.update') }}">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <input type="hidden" name="email" value="{{ $email }}">
    @error('email')<span class="error">{{ $message }}</span>@enderror
    <div class="field"><label for="password">{{ __('كلمة المرور الجديدة') }}</label><input class="input ltr" type="password" id="password" name="password" required minlength="8" autocomplete="new-password" autofocus>@error('password')<span class="error">{{ $message }}</span>@enderror</div>
    <div class="field"><label for="password_confirmation">{{ __('تأكيد كلمة المرور') }}</label><input class="input ltr" type="password" id="password_confirmation" name="password_confirmation" required minlength="8" autocomplete="new-password"></div>
    <button class="btn btn-primary btn-block" type="submit">{{ __('حفظ كلمة المرور') }}</button>
</form>
@endsection
