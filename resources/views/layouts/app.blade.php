<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ config('app.locales.'.app()->getLocale().'.dir', 'rtl') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>@yield('title', __('درب')) {{ __('— تدريبات أونلاين تفاعلية') }}</title>
    <meta name="description" content="@yield('description', __('احجز مقعدك في تدريبات أونلاين مباشرة وانضم بضغطة واحدة عبر Zoom أو Google Meet.'))">
    <meta name="theme-color" content="#0c2a24">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('icons/icon.svg') }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/icon-192.png') }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="{{ __('درب') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Readex+Pro:wght@600;700;800&display=swap" rel="stylesheet">
    <script>try{var t=localStorage.getItem('darb-theme');if(t==='dark'||t==='light')document.documentElement.setAttribute('data-theme',t)}catch(e){}</script>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
@php($overHero = trim($__env->yieldContent('hero')) === '1')
<header class="site-header {{ $overHero ? 'over-hero' : '' }}">
    <div class="container nav">
        <a href="{{ route('home') }}" class="brand" aria-label="{{ __('درب — الرئيسية') }}">
            @include('partials.logo')
            {{ __('درب') }}
        </a>
        <button class="nav-toggle" type="button" aria-label="{{ __('القائمة') }}" aria-expanded="false" aria-controls="nav-links" data-nav-toggle>
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
        </button>
        <nav class="nav-links" id="nav-links" aria-label="{{ __('التنقل الرئيسي') }}">
            <a href="{{ route('home') }}#trainings">{{ __('التدريبات') }}</a>
            <a href="{{ route('courses.index') }}">{{ __('الدورات') }}</a>
            <a href="{{ route('cafe.index') }}">{{ __('المقهى') }}</a>
            <a href="{{ route('people.index') }}">{{ __('الأعضاء') }}</a>
            @auth
                @if(auth()->user()->isTrainer())
                    <a href="{{ route('trainer.index') }}">{{ __('لوحة المدرّب') }}</a>
                    <a href="{{ route('trainer.courses') }}">{{ __('دوراتي') }}</a>
                @endif
                <a href="{{ route('mine') }}">{{ __('حجوزاتي') }}</a>
                <a href="{{ route('profile.edit') }}">{{ __('ملفي') }}</a>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="link" type="submit">{{ __('خروج') }}</button></form>
            @else
                <a href="{{ route('login') }}">{{ __('دخول') }}</a>
                <a href="{{ route('register') }}" class="btn btn-sun" style="min-height:44px;color:var(--ink)">{{ __('حساب جديد') }}</a>
            @endauth
            @foreach(config('app.locales') as $code => $meta)
                @if($code !== app()->getLocale())<a class="lang-link" href="{{ route('lang', $code) }}" hreflang="{{ $code }}" lang="{{ $code }}">{{ $meta['name'] }}</a>@endif
            @endforeach
            <button type="button" class="link theme-toggle" data-theme-toggle aria-label="{{ __('الوضع الليلي / النهاري') }}" title="{{ __('الوضع الليلي / النهاري') }}"><svg class="i-moon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg><svg class="i-sun" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg></button>
            <button type="button" class="link install-btn" data-install hidden>{{ __('تثبيت التطبيق') }}</button>
        </nav>
    </div>
</header>

<main>
    @if(session('error'))
        <div class="container" style="padding-top:18px"><div class="alert alert-error" role="alert">{{ session('error') }}</div></div>
    @endif
    @if(session('status'))
        <div class="container" style="padding-top:18px"><div class="alert" role="status">{{ session('status') }}</div></div>
    @endif
    @yield('content')
</main>

<footer class="site-footer">
    <div class="container">
        <strong style="font-size:22px;color:#fff;font-family:var(--font-display)">{{ __('درب') }}</strong>
        <span>{{ __('منصة التدريب الأونلاين التفاعلي') }}</span>
    </div>
</footer>
<script src="{{ asset('js/app.js') }}" defer></script>
</body>
</html>
