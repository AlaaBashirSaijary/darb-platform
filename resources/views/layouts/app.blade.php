<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ config('app.locales.'.app()->getLocale().'.dir', 'rtl') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    @php($seoTitle = trim($__env->yieldContent('full_title')) ?: trim($__env->yieldContent('title', __('درب')).' '.__('— تدريبات أونلاين تفاعلية')))
    <title>{{ $seoTitle }}</title>
    @php($seoDesc = trim($__env->yieldContent('description')) ?: __('منصة درب: احجز مقعدك في تدريبات أونلاين مباشرة وتفاعلية، وتعلّم من دورات مسجّلة وبث مباشر مدمج، وتعرّف على خبراء في مقهى المجتمع.'))
    @php($seoImage = trim($__env->yieldContent('og_image')) ?: asset('icons/og-default.jpg'))
    <meta name="description" content="{{ $seoDesc }}">
    <meta name="keywords" content="{{ trim($__env->yieldContent('keywords')) ?: __('درب، دورات مجانية، دورات أونلاين، كورسات بالعربي، تعلم البرمجة، الذكاء الاصطناعي، Prompt Engineering، تصميم المواقع، HTML، CSS، شهادة إتمام، تدريب أونلاين، منصة تعليمية عربية') }}">
    <link rel="canonical" href="{{ url()->current() }}">
    @php($alts = \App\Support\LocaleLinks::alternates())
    @if($alts)
    <link rel="alternate" hreflang="ar" href="{{ $alts['ar'] }}">
    <link rel="alternate" hreflang="en" href="{{ $alts['en'] }}">
    <link rel="alternate" hreflang="x-default" href="{{ $alts['ar'] }}">
    @endif
    <meta property="og:site_name" content="{{ __('درب') }}">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:title" content="{{ $seoTitle }}">
    <meta property="og:description" content="{{ $seoDesc }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ $seoImage }}">
    <meta property="og:locale" content="{{ app()->getLocale() === 'ar' ? 'ar_AR' : 'en_US' }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $seoTitle }}">
    <meta name="twitter:description" content="{{ $seoDesc }}">
    <meta name="twitter:image" content="{{ $seoImage }}">
    <script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'Organization', 'name' => __('درب'), 'url' => url('/'), 'logo' => asset('icons/icon-512.png')], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    @stack('jsonld')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0f1b3d">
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
<header class="site-header">
    <div class="container nav">
        <a href="{{ route('home') }}" class="brand" aria-label="{{ __('درب — الرئيسية') }}">
            @include('partials.logo')
            {{ __('درب') }}
        </a>
        <nav class="nav-links" id="nav-links" aria-label="{{ __('التنقل الرئيسي') }}">
            <a href="{{ route('home') }}#trainings">{{ __('التدريبات') }}</a>
            <a href="{{ route('courses.index') }}">{{ __('الدورات') }}</a>
            <a href="{{ route('tracks.index') }}">{{ __('المسارات') }}</a>
            <details class="menu nav-menu" data-menu>
                <summary>{{ __('المجتمع') }} <span aria-hidden="true">▾</span></summary>
                <div class="menu-pop">
                    <a href="{{ route('cafe.index') }}">☕ {{ __('المقهى') }}</a>
                    <a href="{{ route('people.index') }}">👥 {{ __('الأعضاء') }}</a>
                    <a href="{{ route('blog.index') }}">✍ {{ __('المدوّنة') }}</a>
                </div>
            </details>
            <span class="spacer"></span>
            @auth
                @php($unreadDm = auth()->user()->unreadMessagesCount())
                <a href="{{ route('messages.index') }}" class="nav-msg">✉ {{ __('الرسائل') }}@if($unreadDm)<span class="dm-badge">{{ $unreadDm }}</span>@endif</a>
                <details class="menu nav-menu user-menu" data-menu>
                    <summary>@include('partials.avatar', ['name' => auth()->user()->name]) <span class="user-name">{{ \Illuminate\Support\Str::limit(auth()->user()->name, 14) }}</span> <span aria-hidden="true">▾</span></summary>
                    <div class="menu-pop">
                        @if(auth()->user()->isTrainer())
                            <a href="{{ route('trainer.index') }}">{{ __('لوحة المدرّب') }}</a>
                            <a href="{{ route('trainer.courses') }}">{{ __('دوراتي') }}</a>
                        @endif
                        @if(auth()->user()->isAdmin())
                            <a href="{{ route('admin.moderation') }}">{{ __('الإشراف') }}</a>
                        @endif
                        <a href="{{ route('mine') }}">{{ __('حجوزاتي') }}</a>
                        <a href="{{ route('profile.edit') }}">{{ __('ملفي') }}</a>
                        <button type="button" class="link install-btn" data-install hidden>{{ __('تثبيت التطبيق') }}</button>
                        <form method="POST" action="{{ route('logout') }}">@csrf<button class="link" type="submit">{{ __('خروج') }}</button></form>
                    </div>
                </details>
            @else
                <a href="{{ route('login') }}">{{ __('دخول') }}</a>
                <a href="{{ route('register') }}" class="btn btn-primary btn-sm">{{ __('حساب جديد') }}</a>
                <button type="button" class="link install-btn" data-install hidden>{{ __('تثبيت التطبيق') }}</button>
            @endauth
        </nav>
        <div class="nav-tools">
            <details class="menu" data-menu>
                <summary class="icon-btn" aria-label="{{ __('اللغة') }}" title="{{ __('اللغة') }}"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.5 2.6 3.8 5.6 3.8 9s-1.3 6.4-3.8 9c-2.5-2.6-3.8-5.6-3.8-9S9.5 5.6 12 3z"/></svg></summary>
                <div class="menu-pop">
                    @foreach(config('app.locales') as $code => $meta)
                        <a href="{{ $alts[$code] ?? route('lang', $code) }}" @unless($alts) rel="nofollow" @endunless hreflang="{{ $code }}" lang="{{ $code }}" @if($code === app()->getLocale()) aria-current="true" @endif>{{ $meta['name'] }}@if($code === app()->getLocale())<span aria-hidden="true">✓</span>@endif</a>
                    @endforeach
                </div>
            </details>
            <button type="button" class="icon-btn theme-toggle" data-theme-toggle aria-label="{{ __('الوضع الليلي / النهاري') }}" title="{{ __('الوضع الليلي / النهاري') }}"><svg class="i-moon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg><svg class="i-sun" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg></button>
        </div>
        <button class="icon-btn nav-toggle" type="button" aria-label="{{ __('القائمة') }}" aria-expanded="false" aria-controls="nav-links" data-nav-toggle>
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
        </button>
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
        <div class="foot-grid">
            <div>
                <div class="brand" style="color:#fff;margin-bottom:10px">@include('partials.logo') {{ __('درب') }}</div>
                <p>{{ __('منصة التدريب الأونلاين التفاعلي') }}</p>
            </div>
            <div>
                <h4>{{ __('استكشف') }}</h4>
                <a href="{{ route('home') }}#trainings">{{ __('التدريبات') }}</a>
                <a href="{{ route('courses.index') }}">{{ __('الدورات') }}</a>
                <a href="{{ route('tracks.index') }}">{{ __('المسارات') }}</a>
                <a href="{{ route('cafe.index') }}">{{ __('المقهى') }}</a>
                <a href="{{ route('people.index') }}">{{ __('الأعضاء') }}</a>
                <a href="{{ route('guide') }}">{{ __('دليل المتدرّب') }}</a>
                <a href="{{ route('faq') }}">{{ __('الأسئلة الشائعة') }}</a>
                <a href="{{ route('blog.index') }}">{{ __('المدوّنة') }}</a>
                <a href="{{ route('terms') }}">{{ __('شروط الاستخدام') }}</a>
                <a href="{{ route('privacy') }}">{{ __('سياسة الخصوصية') }}</a>
                <a href="{{ route('refunds') }}">{{ __('سياسة الاسترداد') }}</a>
                <a href="{{ route('certificates.verify') }}">{{ __('تحقّق من شهادة') }}</a>
            </div>
            <div>
                <h4>{{ __('للمدرّبين') }}</h4>
                <a href="{{ route('for-trainers') }}">{{ __('لماذا تدرّب على درب؟') }}</a>
                <a href="{{ auth()->check() && auth()->user()->isTrainer() ? route('trainer.index') : route('register') }}">{{ __('أنشئ تدريبك') }}</a>
                @foreach(config('app.locales') as $code => $meta)
                    @if($code !== app()->getLocale())<a href="{{ $alts[$code] ?? route('lang', $code) }}" @unless($alts) rel="nofollow" @endunless hreflang="{{ $code }}" lang="{{ $code }}">{{ $meta['name'] }}</a>@endif
                @endforeach
            </div>
        </div>
        <div class="foot-bottom"><span>© {{ date('Y') }} {{ __('درب') }}</span></div>
    </div>
</footer>
<script src="{{ asset('js/app.js') }}" defer></script>
</body>
</html>
