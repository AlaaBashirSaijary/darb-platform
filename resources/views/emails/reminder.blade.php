<!doctype html>
<html lang="ar" dir="rtl"><body style="font-family:Tahoma,Arial,sans-serif;background:#f4f7f5;padding:24px;color:#0c2a24">
<div style="max-width:520px;margin:auto;background:#fff;border-radius:12px;padding:28px;border-top:6px solid #ffb400">
    <h2 style="margin-top:0">{{ __('مرحباً') }} {{ $user->name }}</h2>
    <p>{{ __('تدريبك «') }}{{ $training->title }}{{ __('» يبدأ في') }} {{ $training->starts_at->format('Y-m-d H:i') }} ({{ config('app.timezone') }}).</p>
    @if(($streak['weeks'] ?? 0) >= 2)<p style="background:#fff3d6;border-radius:8px;padding:10px 14px">🔥 {{ __('سلسلة مواظبتك') }}: <strong>{{ $streak['weeks'] }}</strong> {{ __('أسابيع متتالية. لا تكسرها!') }}</p>@endif
    <p><a href="{{ route('trainings.show', $training) }}" style="display:inline-block;background:#0f6b54;color:#fff;padding:12px 22px;border-radius:8px;text-decoration:none;font-weight:bold">{{ __('افتح صفحة التدريب وانضم') }}</a></p>
    <p style="color:#4f6860;font-size:13px">{{ __('رابط الانضمام يظهر لك بعد تسجيل الدخول.') }}</p>
</div></body></html>
