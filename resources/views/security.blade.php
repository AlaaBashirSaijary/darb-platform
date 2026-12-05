@extends('layouts.app')
@section('title', __('الأمان'))
@section('content')
<section class="page-head"><div class="container"><h1>{{ __('الأمان') }}</h1><p>{{ __('احمِ حسابك بخطوة تحقق ثانية من هاتفك.') }}</p></div></section>
<div class="container pull-up"><div class="layout-2"><div class="main">
<div class="card">
    <h2 style="font-size:22px;margin-bottom:10px">{{ __('التحقق بخطوتين') }}</h2>
    @if($codes)
        <div class="alert" role="status">{{ __('احفظ رموز الاسترداد هذه الآن في مكان آمن؛ كل رمز يعمل مرة واحدة ولن تُعرض مرة أخرى.') }}</div>
        <ul class="ltr" style="columns:2;font-family:monospace;font-size:17px;line-height:2;list-style:none;padding:0">@foreach($codes as $c)<li>{{ $c }}</li>@endforeach</ul>
    @endif
    @if($user->hasTwoFactor())
        <p><span class="badge">{{ __('مفعّل') }}</span></p>
        <form class="form" method="POST" action="{{ route('two-factor.recovery') }}">@csrf
            <div class="field"><label for="p1">{{ __('كلمة المرور') }}</label><input class="input ltr" type="password" id="p1" name="password" required autocomplete="current-password"></div>
            <button class="btn btn-light" type="submit">{{ __('إنشاء رموز استرداد جديدة') }}</button>
        </form>
        <hr style="margin:18px 0;border:0;border-top:1px solid var(--line,#e5e7ef)">
        <form class="form" method="POST" action="{{ route('two-factor.disable') }}">@csrf @method('DELETE')
            <div class="field"><label for="p2">{{ __('كلمة المرور') }}</label><input class="input ltr" type="password" id="p2" name="password" required autocomplete="current-password">@error('password')<span class="error">{{ $message }}</span>@enderror</div>
            <button class="btn btn-light" type="submit">{{ __('إيقاف التحقق بخطوتين') }}</button>
        </form>
    @elseif($secret)
        <div class="ltr" style="width:200px;height:200px;margin:0 auto 14px;background:#fff;padding:6px;border-radius:12px;border:1px solid var(--line,#e5e7ef)" role="img" aria-label="{{ __('رمز QR للتفعيل') }}">{!! $qr !!}</div>
        <ol class="tips">
            <li>{{ __('افتح تطبيق المصادقة (Google Authenticator أو Authy أو غيرهما) وامسح الرمز أعلاه، أو اختر إضافة حساب بمفتاح.') }}</li>
            <li>{{ __('أو أدخل هذا المفتاح:') }} <b class="ltr" style="font-family:monospace;word-break:break-all">{{ $secret }}</b> <a class="ltr" href="{{ $uri }}">otpauth</a></li>
            <li>{{ __('اكتب الرمز الظاهر في التطبيق للتأكيد.') }}</li>
        </ol>
        <form class="form" method="POST" action="{{ route('two-factor.confirm') }}">@csrf
            <div class="field"><label for="code">{{ __('الرمز') }}</label><input class="input ltr" type="text" id="code" name="code" required inputmode="numeric" maxlength="10" autocomplete="one-time-code">@error('code')<span class="error">{{ $message }}</span>@enderror</div>
            <button class="btn btn-primary" type="submit">{{ __('تفعيل') }}</button>
        </form>
    @else
        <p class="muted">{{ __('غير مفعّل. عند التفعيل سنطلب رمزاً من هاتفك عند كل تسجيل دخول.') }}</p>
        <form method="POST" action="{{ route('two-factor.start') }}">@csrf<button class="btn btn-primary" type="submit">{{ __('ابدأ التفعيل') }}</button></form>
    @endif
</div></div>
<div class="side"><a class="btn btn-light btn-block" href="{{ route('profile.edit') }}">{{ __('ملفي') }}</a></div>
</div></div>
@endsection
