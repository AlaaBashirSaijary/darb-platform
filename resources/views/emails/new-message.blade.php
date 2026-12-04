<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ config('app.locales.'.app()->getLocale().'.dir', 'rtl') }}"><body style="font-family:Tahoma,Arial,sans-serif;background:#f6f7fb;padding:24px;color:#0f1b3d">
<div style="max-width:520px;margin:auto;background:#fff;border-radius:16px;padding:28px;border-top:6px solid #3552f5">
    <h2 style="margin-top:0">{{ __('مرحباً') }} {{ $recipient->name }}</h2>
    <p>{{ __('وصلتك رسالة خاصة جديدة من') }} <strong>{{ $sender->name }}</strong>.</p>
    <p><a href="{{ $openUrl }}" style="display:inline-block;background:#3552f5;color:#fff;padding:12px 22px;border-radius:10px;text-decoration:none;font-weight:bold">{{ __('اقرأ الرسالة وردّ') }}</a></p>
    <p style="color:#5b6785;font-size:13px">{{ __('لن نرسل لك بريداً آخر عن هذه المحادثة قبل أن تقرأ الرسائل الواردة.') }}
        <a href="{{ $unsubscribeUrl }}" style="color:#3552f5">{{ __('إيقاف إشعارات الرسائل') }}</a></p>
</div></body></html>
