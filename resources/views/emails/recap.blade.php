<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ config('app.locales.'.app()->getLocale().'.dir', 'rtl') }}"><body style="font-family:Tahoma,Arial,sans-serif;background:#f6f7fb;padding:24px;color:#0f1b3d">
<div style="max-width:520px;margin:auto;background:#fff;border-radius:16px;padding:28px;border-top:6px solid #3552f5">
    <h2 style="margin-top:0">{{ __('مرحباً') }} {{ $user->name }}</h2>
    <p>{{ __('أضاف المدرّب ملخص جلسة') }} <strong>{{ $training->title }}</strong>.</p>
    @if($excerpt)<p style="background:#f3f5ff;border-radius:10px;padding:12px 14px;white-space:pre-line">{{ $excerpt }}</p>@endif
    <ul style="padding-inline-start:20px;line-height:1.9">
        @if($resourceCount)<li>{{ $resourceCount }} {{ __('مواد (تسجيل وملفات)') }}</li>@endif
        @if($qaCount)<li>{{ $qaCount }} {{ __('أسئلة وأجوبة من الجلسة') }}</li>@endif
    </ul>
    <p><a href="{{ $url }}" style="display:inline-block;background:#3552f5;color:#fff;padding:12px 22px;border-radius:10px;text-decoration:none;font-weight:bold">{{ __('افتح مواد الجلسة') }}</a></p>
</div></body></html>
