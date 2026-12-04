@extends('layouts.app')
@section('title', 'حساب جديد')
@section('content')
<div class="container section" style="max-width:520px">
    <div class="card">
        <h1 style="font-size:30px;margin-bottom:20px">إنشاء حساب</h1>
        <form class="form" method="POST" action="{{ url('/register') }}">
            @csrf
            <div class="field"><label for="name">الاسم</label><input class="input" id="name" name="name" value="{{ old('name') }}" required autocomplete="name">@error('name')<span class="error">{{ $message }}</span>@enderror</div>
            <div class="field"><label for="email">البريد الإلكتروني</label><input class="input ltr" type="email" id="email" name="email" value="{{ old('email') }}" required autocomplete="email">@error('email')<span class="error">{{ $message }}</span>@enderror</div>
            <div class="field"><label for="password">كلمة المرور (٨ أحرف على الأقل)</label><input class="input ltr" type="password" id="password" name="password" required autocomplete="new-password">@error('password')<span class="error">{{ $message }}</span>@enderror</div>
            <div class="field"><label for="password_confirmation">تأكيد كلمة المرور</label><input class="input ltr" type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password"></div>
            <div class="field">
                <span class="label">أريد أن أكون</span>
                <div class="radio-pills">
                    <label><input type="radio" name="role" value="trainee" @checked(old('role', 'trainee') === 'trainee')><span>متدرّب</span></label>
                    <label><input type="radio" name="role" value="trainer" @checked(old('role') === 'trainer')><span>مدرّب</span></label>
                </div>
            </div>
            <div class="field"><label style="font-weight:600"><input type="checkbox" name="is_public" value="1" @checked(old('is_public', '1'))> أظهر اسمي ونبذتي في دليل الأعضاء ليتعرّف عليّ الآخرون (لا يظهر بريدك أبداً، ويمكنك التغيير لاحقاً)</label></div>
            <button class="btn btn-primary btn-block" type="submit">إنشاء الحساب</button>
            <p class="muted">لديك حساب؟ <a href="{{ route('login') }}" style="color:var(--link);font-weight:800">سجّل دخولك</a></p>
        </form>
    </div>
</div>
@endsection
