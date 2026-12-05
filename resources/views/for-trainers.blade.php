@extends('layouts.app')
@section('title', __('لماذا تدرّب على درب؟'))
@section('description', __('انشر تدريباتك المباشرة ودوراتك المسجّلة على درب: بث مباشر مدمج، حجز مقاعد، شهادات، ومجتمع يتابع خبرتك. ابدأ مجاناً.'))
@php($faq = [
    [__('هل أحتاج Zoom أو Meet؟'), __('لا. يوفّر درب بثاً مباشراً مدمجاً من المتصفح مع دردشة ورفع يد ومنح الكلمة وتسجيل الجلسة، ويمكنك أيضاً لصق رابط Zoom أو Google Meet إن فضّلت.')],
    [__('كم تكلفة نشر تدريب؟'), __('النشر والحجز مجانيان للمدرّب والمتدرّب.')],
    [__('هل أستطيع نشر دورات مسجّلة؟'), __('نعم. أضف دروساً بالفيديو (YouTube أو Drive) والنص والملفات، وتتبّع تقدّم طلابك ومنحهم شهادة إتمام.')],
    [__('كيف يجدني المتدرّبون؟'), __('عبر صفحة التدريبات والبحث ومقهى المجتمع وملفك العام وتقييمات من حضروا جلساتك.')],
])
@push('jsonld')
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faq)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endpush
@section('content')
<section class="page-head"><div class="container">
    <h1>{{ __('درّب أونلاين وابنِ جمهورك على درب') }}</h1>
    <p>{{ __('منصة عربية متكاملة للمدرّبين: بث مباشر، دورات مسجّلة، حجوزات، شهادات ومجتمع.') }}</p>
    <div style="margin-top:14px"><a class="btn btn-sun" href="{{ auth()->check() && auth()->user()->isTrainer() ? route('trainer.create') : route('register') }}">{{ __('ابدأ التدريب الآن') }}</a></div>
</div></section>
<div class="container pull-up">
    <div class="dash-stats" style="grid-template-columns:repeat(auto-fit,minmax(220px,1fr))">
        <div class="card"><h2 style="font-size:20px">📡 {{ __('بث مباشر مدمج') }}</h2><p class="muted">{{ __('كاميرا وصوت ومشاركة شاشة ودردشة وتسجيل، بلا أدوات خارجية.') }}</p></div>
        <div class="card"><h2 style="font-size:20px">🎓 {{ __('دورات وشهادات') }}</h2><p class="muted">{{ __('دروس مسجّلة، متابعة تقدّم الطلاب، وشهادة إتمام تلقائية.') }}</p></div>
        <div class="card"><h2 style="font-size:20px">🗓 {{ __('حجز وتذكير') }}</h2><p class="muted">{{ __('مقاعد محدودة، قائمة مسجّلين، وبريد تذكير قبل الموعد.') }}</p></div>
        <div class="card"><h2 style="font-size:20px">☕ {{ __('مجتمع يعرفك') }}</h2><p class="muted">{{ __('ملف عام وتقييمات ومقهى خبرات ورسائل مباشرة مع المتدرّبين.') }}</p></div>
    </div>
    <h2 class="section-h">{{ __('كيف تبدأ؟') }}</h2>
    <div class="path-steps" style="margin-bottom:32px">
        <div class="step"><div class="num">1</div><h3>{{ __('أنشئ حساب مدرّب مجاناً.') }}</h3></div>
        <div class="step"><div class="num">2</div><h3>{{ __('انشر تدريبك مع غلاف ووصف وموعد.') }}</h3></div>
        <div class="step"><div class="num">3</div><h3>{{ __('ابدأ البث في الموعد وتفاعل مع حضورك، ثم شارك التسجيل.') }}</h3></div>
    </div>
    <p class="muted">{{ __('هل أنت متدرّب؟') }} <a href="{{ route('guide') }}" style="color:var(--blue)">{{ __('دليل المتدرّب') }}</a> · <a href="{{ route('faq') }}" style="color:var(--blue)">{{ __('الأسئلة الشائعة') }}</a></p>
    <h2 class="section-h">{{ __('أسئلة شائعة') }}</h2>
    <div class="stack">
        @foreach($faq as $f)<details class="card"><summary style="font-weight:700;cursor:pointer">{{ $f[0] }}</summary><p class="muted" style="margin-top:8px">{{ $f[1] }}</p></details>@endforeach
    </div>
</div>
@endsection
