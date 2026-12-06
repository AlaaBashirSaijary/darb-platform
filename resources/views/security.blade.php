@extends('layouts.app')
@section('title', __('الأمان'))
@section('content')
<section class="page-head"><div class="container"><h1>{{ __('الأمان') }}</h1><p>{{ __('احمِ حسابك بخطوة تحقق ثانية من هاتفك.') }}</p></div></section>
<div class="container pull-up"><div class="layout-2 side-first"><div class="main">

@if($codes)
<div class="card sec-codes">
    <h2>{{ __('رموز الاسترداد') }}</h2>
    <div class="alert" role="status">{{ __('احفظ رموز الاسترداد هذه الآن في مكان آمن؛ كل رمز يعمل مرة واحدة ولن تُعرض مرة أخرى.') }}</div>
    <ul class="code-grid ltr">@foreach($codes as $c)<li>{{ $c }}</li>@endforeach</ul>
</div>
@endif

@if($user->hasTwoFactor())
<div class="card">
    <h2>{{ __('إنشاء رموز استرداد جديدة') }}</h2>
    <p class="muted">{{ __('الرموز القديمة تتوقف عن العمل فور إنشاء رموز جديدة.') }}</p>
    <form class="form" method="POST" action="{{ route('two-factor.recovery') }}">@csrf
        <div class="field"><label for="p1">{{ __('كلمة المرور') }}</label><input class="input ltr" type="password" id="p1" name="password" required autocomplete="current-password"></div>
        <button class="btn btn-light" type="submit">{{ __('إنشاء رموز استرداد جديدة') }}</button>
    </form>
</div>
<div class="card sec-danger">
    <h2>{{ __('إيقاف التحقق بخطوتين') }}</h2>
    <p class="muted">{{ __('سيعود الدخول بكلمة المرور فقط، وهذا أقل أماناً.') }}</p>
    <form class="form" method="POST" action="{{ route('two-factor.disable') }}">@csrf @method('DELETE')
        <div class="field"><label for="p2">{{ __('كلمة المرور') }}</label><input class="input ltr" type="password" id="p2" name="password" required autocomplete="current-password">@error('password')<span class="error">{{ $message }}</span>@enderror</div>
        <button class="btn btn-light" type="submit">{{ __('إيقاف التحقق بخطوتين') }}</button>
    </form>
</div>
@elseif($secret)
<div class="card">
    <h2>{{ __('التحقق بخطوتين') }}</h2>
    <div class="sec-setup">
        <div class="qr-box ltr" role="img" aria-label="{{ __('رمز QR للتفعيل') }}">{!! $qr !!}</div>
        <ol class="sec-steps">
            <li><b>1</b><span>{{ __('افتح تطبيق المصادقة (Google Authenticator أو Authy أو غيرهما) وامسح الرمز أعلاه، أو اختر إضافة حساب بمفتاح.') }}</span></li>
            <li><b>2</b><span>{{ __('أو أدخل هذا المفتاح:') }} <code class="key ltr">{{ $secret }}</code></span></li>
            <li><b>3</b><span>{{ __('اكتب الرمز الظاهر في التطبيق للتأكيد.') }}</span></li>
        </ol>
    </div>
    <form class="form" method="POST" action="{{ route('two-factor.confirm') }}">@csrf
        <div class="field"><label for="code">{{ __('الرمز') }}</label><input class="input ltr code-input" type="text" id="code" name="code" required inputmode="numeric" maxlength="10" autocomplete="one-time-code" placeholder="000000">@error('code')<span class="error">{{ $message }}</span>@enderror</div>
        <button class="btn btn-primary" type="submit">{{ __('تفعيل') }}</button>
    </form>
</div>
@else
<div class="card empty-state">
    <div class="sec-shield" aria-hidden="true">🛡️</div>
    <h2>{{ __('التحقق بخطوتين') }}</h2>
    <p class="muted">{{ __('غير مفعّل. عند التفعيل سنطلب رمزاً من هاتفك عند كل تسجيل دخول.') }}</p>
    <form method="POST" action="{{ route('two-factor.start') }}">@csrf<button class="btn btn-primary" type="submit">{{ __('ابدأ التفعيل') }}</button></form>
</div>
@endif
</div>
<div class="side">
    <div class="card trainer-card">
        <span class="avatar lg">{{ mb_substr($user->name, 0, 1) }}</span>
        <div><strong style="font-size:20px">{{ $user->name }}</strong>
            <div style="margin-top:6px">@if($user->hasTwoFactor())<span class="badge meet">{{ __('مفعّل') }}</span>@else<span class="badge recording">{{ __('غير مفعّل') }}</span>@endif</div></div>
    </div>
    <div class="card tips-card">
        <h2 style="font-size:20px;margin-bottom:10px">{{ __('نصائح للأمان') }}</h2>
        <ul class="tips"><li>{{ __('استخدم كلمة مرور فريدة لا تستخدمها في موقع آخر.') }}</li><li>{{ __('احتفظ برموز الاسترداد بعيداً عن هاتفك.') }}</li><li>{{ __('لا تشارك رموز التحقق مع أحد، حتى لو ادّعى أنه من الدعم.') }}</li></ul>
    </div>
    <a class="btn btn-light btn-block" href="{{ route('profile.edit') }}">{{ __('ملفي') }}</a>
</div></div></div>
@endsection
