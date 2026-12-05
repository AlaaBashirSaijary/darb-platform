@extends('layouts.app')
@section('title', $training->title)
@section('content')
<section class="live-wrap container">
    <div class="live-top">
        <div>
            <a class="muted" href="{{ route('trainings.show', $training) }}">{{ __('← صفحة التدريب') }}</a>
            <h1>{{ $training->title }}</h1>
            <div class="meta"><span>{{ $training->trainer->name }}</span><span id="live-badge" class="chip chip-muted">{{ __('بانتظار البدء') }}</span><span id="live-viewers"></span></div>
        </div>
        @if($isTrainer)
            <div class="live-controls">
                <button class="btn btn-sun" id="btn-start" type="button">{{ __('ابدأ البث') }}</button>
                <button class="btn btn-light btn-sm" id="btn-mic" type="button" hidden>🎙 {{ __('الميكروفون') }}</button>
                <button class="btn btn-light btn-sm" id="btn-cam" type="button" hidden>📷 {{ __('الكاميرا') }}</button>
                <button class="btn btn-light btn-sm" id="btn-screen" type="button" hidden>🖥 {{ __('مشاركة الشاشة') }}</button>
                <button class="btn btn-light btn-sm" id="btn-rec" type="button" hidden>⏺ {{ __('تسجيل الجلسة') }}</button>
                <button class="btn btn-danger btn-sm" id="btn-end" type="button" hidden>{{ __('إنهاء البث') }}</button>
            </div>
        @endif
    </div>

    <div class="live-grid">
        <div class="live-stage">
            <video id="stage" playsinline autoplay @if($isTrainer) muted @endif></video>
            <div class="stage-badge rec-badge" id="rec-badge" hidden>⏺ {{ __('الجلسة تُسجَّل') }}</div>
            <div class="stage-msg" id="stage-msg">{{ $isTrainer ? __('اضغط «ابدأ البث» وامنح المتصفح إذن الكاميرا والميكروفون.') : __('سيبدأ البث هنا فور دخول المدرّب.') }}</div>
            @unless($isTrainer)<div class="stage-badge speaker-banner" id="speaker-banner" hidden></div><button class="btn btn-danger btn-sm stage-release" id="btn-release" type="button" hidden>{{ __('إنهاء مشاركتي') }}</button>@endunless
            @unless($isTrainer)<button class="btn btn-sun stage-play" id="btn-play" type="button" hidden>▶ {{ __('اضغط لتشغيل الصوت') }}</button>@endunless
            @unless($isTrainer)<button class="btn btn-light btn-sm stage-full" id="btn-full" type="button">⛶</button>@endunless
        </div>
        <aside class="live-side card">
            @if($isTrainer)
                <h3>{{ __('المتدرّبون') }} <span id="people-count"></span></h3>
                <ul class="people-list" id="people"></ul>
            @else
                <button class="btn btn-light btn-block" id="btn-hand" type="button">✋ {{ __('ارفع يدك') }}</button>
                <button class="btn btn-light btn-block btn-sm" id="btn-low" type="button" aria-pressed="false" style="margin-top:8px">📉 {{ __('وضع توفير البيانات (صوت فقط)') }}</button>
            @endif
            <h3>{{ __('الدردشة') }}</h3>
            <div class="chat-log" id="chat" aria-live="polite"></div>
            <form class="chat-form" id="chat-form" autocomplete="off">
                <input class="input" id="chat-input" maxlength="500" placeholder="{{ __('اكتب رسالة…') }}" required>
                <button class="btn btn-primary btn-sm" type="submit">{{ __('إرسال') }}</button>
            </form>
        </aside>
    </div>
    <div class="card" id="rec-files" hidden></div>
    <p class="muted live-note">{{ $isTrainer ? __('البث مباشر من متصفحك إلى متصفحات المتدرّبين. أبقِ هذه الصفحة مفتوحة طوال الجلسة.') : __('البث مباشر ومشفّر من متصفح المدرّب إلى متصفحك.') }}</p>
</section>
@php
$liveCfg = [
    'isTrainer' => $isTrainer,
    'me' => auth()->id(),
    'ice' => $iceServers,
    'urls' => ['poll' => route('live.poll', $training), 'signal' => route('live.signal', $training), 'message' => route('live.message', $training), 'hand' => route('live.hand', $training), 'recording' => route('live.recording', $training), 'materials' => $isTrainer ? route('trainer.materials', $training) : null, 'speaker' => route('live.speaker', $training), 'start' => route('live.start', $training), 'end' => route('live.end', $training), 'review' => route('trainings.show', $training)],
    'i18n' => [
        'idle' => __('بانتظار البدء'), 'live' => __('مباشر'), 'ended' => __('انتهى البث'),
        'waiting' => __('سيبدأ البث هنا فور دخول المدرّب.'), 'connecting' => __('جارٍ الاتصال بالبث…'),
        'offline' => __('انقطع اتصال المدرّب مؤقتاً… سيعود البث تلقائياً.'), 'endedMsg' => __('انتهى البث. شكراً لحضورك!'),
        'viewers' => __('متابع'), 'handUp' => __('✋ أنزل يدك'), 'handDown' => __('✋ ارفع يدك'), 'lower' => __('إنزال'),
        'noMedia' => __('تعذّر الوصول إلى الكاميرا أو الميكروفون. تحقق من الأذونات.'), 'camOff' => __('الكاميرا مغلقة'),
        'live2' => __('أنت تبث الآن'), 'recStop' => __('إيقاف التسجيل'), 'recStart' => __('تسجيل الجلسة'), 'part' => __('الجزء'), 'download' => __('تنزيل'), 'recDone' => __('تم التسجيل. نزّل الملفات ثم ارفعها (YouTube أو Drive) وأضف الرابط من صفحة المواد:'), 'recUnsupported' => __('متصفحك لا يدعم التسجيل.'), 'materials' => __('صفحة المواد'), 'recWarn' => __('لديك تسجيل غير منزَّل. هل تريد المغادرة؟'), 'grant' => __('امنح الكلمة'), 'revoke' => __('سحب الكلمة'), 'youSpeak' => __('أنت تتحدث الآن'), 'speaking' => __('يتحدث الآن'), 'noMic' => __('تعذّر استخدام الميكروفون لمنحك الكلمة.'), 'resume' => __('استئناف البث'), 'noPeople' => __('لا أحد بعد.'), 'sharing' => __('أنت تشارك شاشتك'), 'lowOn' => __('وضع توفير البيانات (صوت فقط)'), 'lowOff' => __('أعد الفيديو'), 'audioOnly' => __('وضع الصوت فقط لتوفير بياناتك. اضغط «أعد الفيديو» لرؤية المدرّب.'),
    ],
];
@endphp
<script id="live-config" type="application/json">{!! json_encode($liveCfg, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
<script src="{{ asset('js/live.js') }}?v=7" defer></script>
@endsection
