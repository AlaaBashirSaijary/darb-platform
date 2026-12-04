@extends('layouts.app')
@section('title', __('حساب جديد'))
@section('content')
<div class="container section" style="max-width:520px">
    <div class="card">
        <h1 style="font-size:30px;margin-bottom:20px">{{ __('إنشاء حساب') }}</h1>
        <form class="form" method="POST" action="{{ url('/register') }}">
            @csrf
            <div class="field"><label for="name">{{ __('الاسم') }}</label><input class="input" id="name" name="name" value="{{ old('name') }}" required autocomplete="name">@error('name')<span class="error">{{ $message }}</span>@enderror</div>
            <div class="field"><label for="email">{{ __('البريد الإلكتروني') }}</label><input class="input ltr" type="email" id="email" name="email" value="{{ old('email') }}" required autocomplete="email">@error('email')<span class="error">{{ $message }}</span>@enderror</div>
            <div class="field"><label for="password">{{ __('كلمة المرور (٨ أحرف على الأقل)') }}</label><input class="input ltr" type="password" id="password" name="password" required autocomplete="new-password">@error('password')<span class="error">{{ $message }}</span>@enderror</div>
            <div class="field"><label for="password_confirmation">{{ __('تأكيد كلمة المرور') }}</label><input class="input ltr" type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password"></div>
            <div class="field">
                <span class="label">{{ __('أريد أن أكون') }}</span>
                <div class="radio-pills">
                    <label><input type="radio" name="role" value="trainee" @checked(old('role', 'trainee') === 'trainee')><span>{{ __('متدرّب') }}</span></label>
                    <label><input type="radio" name="role" value="trainer" @checked(old('role') === 'trainer')><span>{{ __('مدرّب') }}</span></label>
                </div>
            </div>
            <div class="field"><label style="font-weight:600"><input type="checkbox" name="is_public" value="1" @checked(old('is_public', '1'))> {{ __('أظهر اسمي ونبذتي في دليل الأعضاء ليتعرّف عليّ الآخرون (لا يظهر بريدك أبداً، ويمكنك التغيير لاحقاً)') }}</label></div>
            <div class="field"><label style="font-weight:600"><input type="checkbox" name="accept_terms" value="1" required @checked(old('accept_terms'))> {{ __('أوافق على') }} <a href="{{ route('terms') }}" target="_blank" style="color:var(--link)">{{ __('شروط الاستخدام') }}</a> {{ __('و') }} <a href="{{ route('privacy') }}" target="_blank" style="color:var(--link)">{{ __('سياسة الخصوصية') }}</a></label>@error('accept_terms')<span class="error">{{ $message }}</span>@enderror</div>
            <button class="btn btn-primary btn-block" type="submit">{{ __('إنشاء الحساب') }}</button>
            <p class="muted">{{ __('لديك حساب؟') }} <a href="{{ route('login') }}" style="color:var(--link);font-weight:800">{{ __('سجّل دخولك') }}</a></p>
        </form>
    </div>
</div>
@endsection
