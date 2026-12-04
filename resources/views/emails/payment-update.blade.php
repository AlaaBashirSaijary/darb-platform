<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ config('app.locales.'.app()->getLocale().'.dir', 'rtl') }}"><body style="font-family:Tahoma,Arial,sans-serif;background:#f6f7fb;padding:24px;color:#0f1b3d">
<div style="max-width:520px;margin:auto;background:#fff;border-radius:16px;padding:28px;border-top:6px solid {{ $registration->isConfirmed() ? '#17a673' : '#d64545' }}">
    <h2 style="margin-top:0">{{ $registration->user->name }}</h2>
    @if($registration->isConfirmed())
        <p>{{ __('أكّد المدرّب وصول دفعتك، وحجزك في') }} <strong>{{ $registration->training->title }}</strong> {{ __('أصبح مؤكَّداً. رابط الانضمام ظاهر لك في صفحة التدريب.') }}</p>
    @else
        <p>{{ __('لم يتمكن المدرّب من تأكيد دفعتك لتدريب') }} <strong>{{ $registration->training->title }}</strong>.</p>
        @if($registration->reject_reason)<p>{{ __('السبب:') }} {{ $registration->reject_reason }}</p>@endif
        <p>{{ __('يمكنك إرسال إثبات دفع جديد من صفحة التدريب.') }}</p>
    @endif
    <p><a href="{{ $url }}" style="display:inline-block;background:#3552f5;color:#fff;padding:12px 22px;border-radius:10px;text-decoration:none;font-weight:bold">{{ __('فتح صفحة التدريب') }}</a></p>
</div></body></html>
