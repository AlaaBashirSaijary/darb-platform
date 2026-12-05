@extends('layouts.app')
@section('content')
<div class="auth-wrap">
    <aside class="auth-brand" aria-hidden="false">
        <div class="auth-brand-in">
            <span class="auth-kicker">{{ __('منصة التدريب التفاعلي') }}</span>
            <h2>@yield('brand_title')</h2>
            <p>@yield('brand_text')</p>
            <ul class="auth-points">
                <li><i>●</i><span><b>{{ __('جلسات مباشرة') }}</b> {{ __('بالصوت والفيديو والدردشة داخل المنصة') }}</span></li>
                <li><i>●</i><span><b>{{ __('شهادات حضور موثّقة') }}</b> {{ __('يمكن لأي جهة التحقق منها برابط') }}</span></li>
                <li><i>●</i><span><b>{{ __('مسارات متكاملة') }}</b> {{ __('سجّل مرة واحدة واحضر كل الجلسات') }}</span></li>
            </ul>
            <div class="auth-stats">
                <div><strong>3</strong><span>{{ __('مجالات') }}</span></div>
                <div><strong>2</strong><span>{{ __('لغتان') }}</span></div>
                <div><strong>24/7</strong><span>{{ __('وصول للمواد') }}</span></div>
            </div>
        </div>
    </aside>
    <section class="auth-panel">
        <div class="auth-card">
            @yield('form')
        </div>
    </section>
</div>
@endsection
