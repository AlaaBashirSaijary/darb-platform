@extends('layouts.auth')
@section('title', __('حساب جديد'))
@section('brand_title', __('ابدأ رحلتك التدريبية'))
@section('brand_text', __('تعلّم من مدرّبين حقيقيين أو درّب وانشر خبرتك. حسابك مجاني.'))
@section('form')
<h1>{{ __('إنشاء حساب') }}</h1>
<p class="auth-sub">{{ __('دقيقة واحدة وتبدأ') }}</p>
<form class="form" method="POST" action="{{ url('/register') }}">
    @csrf
    <div class="field">
        <span class="label">{{ __('أريد أن أكون') }}</span>
        <div class="role-cards">
            <label><input type="radio" name="role" value="trainee" @checked(old('role', 'trainee') === 'trainee')><span><b>🎓 {{ __('متدرّب') }}</b><small>{{ __('أحجز وأحضر وأحصل على شهادات') }}</small></span></label>
            <label><input type="radio" name="role" value="trainer" @checked(old('role') === 'trainer')><span><b>🎤 {{ __('مدرّب') }}</b><small>{{ __('أنشئ جلسات ومسارات وأحصّل دفعاتي') }}</small></span></label>
        </div>
    </div>
    <div class="field"><label for="name">{{ __('الاسم') }}</label><input class="input" id="name" name="name" value="{{ old('name') }}" required autocomplete="name">@error('name')<span class="error">{{ $message }}</span>@enderror</div>
    <div class="field"><label for="email">{{ __('البريد الإلكتروني') }}</label><input class="input ltr" type="email" id="email" name="email" value="{{ old('email') }}" required autocomplete="email">@error('email')<span class="error">{{ $message }}</span>@enderror</div>
    <div class="field"><label for="password">{{ __('كلمة المرور (٨ أحرف على الأقل)') }}</label>
        <div class="pw"><input class="input ltr" type="password" id="password" name="password" required autocomplete="new-password" minlength="8"><button type="button" class="pw-toggle" data-pw aria-label="{{ __('إظهار/إخفاء كلمة المرور') }}">👁</button></div>
        <div class="pw-meter" data-meter aria-hidden="true"><i></i><i></i><i></i><i></i></div>
        @error('password')<span class="error">{{ $message }}</span>@enderror
    </div>
    <div class="field"><label for="password_confirmation">{{ __('تأكيد كلمة المرور') }}</label><input class="input ltr" type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password"></div>
    <label class="check"><input type="checkbox" name="is_public" value="1" @checked(old('is_public', '1'))> {{ __('أظهر اسمي ونبذتي في دليل الأعضاء ليتعرّف عليّ الآخرون (لا يظهر بريدك أبداً، ويمكنك التغيير لاحقاً)') }}</label>
    <label class="check"><input type="checkbox" name="accept_terms" value="1" required @checked(old('accept_terms'))> <span>{{ __('أوافق على') }} <a href="{{ route('terms') }}" target="_blank">{{ __('شروط الاستخدام') }}</a> {{ __('و') }} <a href="{{ route('privacy') }}" target="_blank">{{ __('سياسة الخصوصية') }}</a></span></label>
    @error('accept_terms')<span class="error">{{ $message }}</span>@enderror
    <button class="btn btn-primary btn-block" type="submit">{{ __('إنشاء الحساب') }}</button>
    <p class="muted auth-alt">{{ __('لديك حساب؟') }} <a href="{{ route('login') }}">{{ __('سجّل دخولك') }}</a></p>
</form>
@endsection
