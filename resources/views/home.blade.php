@extends('layouts.app')
@section('full_title', __('درب | دورات برمجة وذكاء اصطناعي مجانية بالعربي بشهادة'))
@section('description', __('تعلّم البرمجة والذكاء الاصطناعي وPrompt Engineering وتصميم المواقع مجاناً بالعربي على منصة درب: دورات أونلاين بشهادة إتمام، وتدريبات مباشرة تفاعلية مع مدرّبين.'))
@push('jsonld')
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => __('درب'), 'url' => url('/'), 'potentialAction' => ['@type' => 'SearchAction', 'target' => url('/').'?q={search_term_string}', 'query-input' => 'required name=search_term_string']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endpush
@section('content')
<section class="hero">
    <div class="container">
        <div class="hero-card">
            <svg class="route" viewBox="0 0 1100 520" preserveAspectRatio="xMidYMid slice" aria-hidden="true"><path d="M-20 470 C 200 500, 260 380, 470 420 S 760 520, 900 380 S 1080 250, 1130 280"/></svg>
            <div>
                <span class="pill"><span class="dot"></span> {{ __('تدريبات أونلاين مباشرة وتفاعلية') }}</span>
                <h1>{{ __('ابدأ دربك مع مدرّبين يعلّمونك مباشرة') }}</h1>
                <p class="lead">{{ __('احجز مقعدك في تدريبات تفاعلية، وانضم بضغطة واحدة عبر Zoom أو Google Meet من أي جهاز، دون تحميل أو تعقيد.') }}</p>
                <form class="hero-search" method="GET" action="{{ route('home') }}#trainings" role="search">
                    <input type="search" name="q" value="{{ $q }}" placeholder="{{ __('ابحث عن تدريب...') }}" maxlength="100" aria-label="{{ __('بحث') }}">
                    <button class="btn btn-primary" type="submit">{{ __('بحث') }}</button>
                </form>
                <div class="hero-chips">
                    @foreach(\App\Models\Training::CATEGORIES as $key => $label)<a href="{{ route('home', ['category' => $key]) }}#trainings">{{ __($label) }}</a>@endforeach
                </div>
            </div>
            <div class="ticket-stack">
                @forelse($trainings->take(3) as $t)
                    <a class="ticket cat-{{ $t->category }}" href="{{ route('trainings.show', $t) }}">
                        <div class="ticket-date"><b>{{ $t->starts_at->format('j') }}</b><small>{{ $t->starts_at->translatedFormat('M') }}</small></div>
                        <div class="ticket-body"><strong>{{ $t->title }}</strong><span>{{ $t->trainer->name }} · {{ $t->starts_at->format('H:i') }} · {{ $t->platform_label }}</span></div>
                    </a>
                @empty
                    <div class="ticket-empty">
                        <h3 style="color:#fff;font-size:22px;margin-bottom:8px">{{ __('أول التدريبات في الطريق') }}</h3>
                        <p style="color:#c9d3f5;margin-bottom:16px">{{ __('سجّل كمدرّب وانشر أول تدريب لك خلال دقائق.') }}</p>
                        <a href="{{ route('register') }}" class="btn btn-sun">{{ __('ابدأ الآن') }}</a>
                    </div>
                @endforelse
            </div>
        </div>
        {{-- Zero counters read as an empty site to a first visitor; show them once there is content. --}}
        @if($stats['trainings'] + $stats['courses'] > 0)
        <div class="stats">
            <div><b>{{ $stats['trainings'] }}</b><span>{{ __('تدريب قادم') }}</span></div>
            <div><b>{{ $stats['courses'] }}</b><span>{{ __('دورة منشورة') }}</span></div>
            <div><b>{{ $stats['members'] }}</b><span>{{ __('عضو') }}</span></div>
            <div><b>{{ $stats['posts'] }}</b><span>{{ __('مشاركة في المقهى') }}</span></div>
        </div>
        @endif
    </div>
</section>

<section class="section" style="padding-bottom:30px">
    <div class="container">
        <div class="head-row"><h2>{{ __('اختر مجالك') }}</h2></div>
        <div class="tiles">
            @foreach(\App\Models\Training::CATEGORIES as $key => $label)
                <a class="tile cat-{{ $key }}" href="{{ route('home', ['category' => $key]) }}#trainings">
                    <h3>{{ __($label) }}</h3>
                    <p>{{ $counts[$key] ?? 0 }} {{ __('تدريب قادم') }}</p>
                </a>
            @endforeach
        </div>
    </div>
</section>

<section class="section" id="trainings">
    <div class="container">
        <div class="head-row">
            <h2>{{ __('التدريبات القادمة') }}</h2>
            <nav class="tabs" aria-label="{{ __('تصفية حسب المجال') }}">
                <a class="tab" href="{{ route('home') }}#trainings" @if(! $category) aria-current="true" @endif>{{ __('الكل') }}</a>
                @foreach(\App\Models\Training::CATEGORIES as $key => $label)
                    <a class="tab" href="{{ route('home', ['category' => $key]) }}#trainings" @if($category === $key) aria-current="true" @endif>{{ __($label) }}</a>
                @endforeach
            </nav>
        </div>
        <form method="GET" action="{{ route('home') }}#trainings" class="form" style="flex-direction:row;gap:8px;flex-wrap:wrap;margin-bottom:22px">
            <input class="input" style="flex:1 1 220px" type="search" name="q" value="{{ $q }}" placeholder="{{ __('ابحث عن تدريب...') }}" maxlength="100" aria-label="{{ __('بحث') }}">
            <select class="input" style="flex:0 1 170px" name="platform" aria-label="{{ __('المنصة') }}"><option value="">{{ __('كل المنصات') }}</option>@foreach(\App\Models\Training::PLATFORMS as $k => $l)<option value="{{ $k }}" @selected($platform === $k)>{{ __($l) }}</option>@endforeach</select>
            @if($category)<input type="hidden" name="category" value="{{ $category }}">@endif
            <button class="btn btn-dark" type="submit">{{ __('بحث') }}</button>
        </form>
        @if($trainings->isEmpty())
            <div class="empty-state"><span class="ico">📅</span><strong>{{ __('لا توجد تدريبات قادمة في هذا القسم حالياً.') }}</strong><p>{{ __('تصفّح الدورات المسجّلة أو كن أول من يُنشئ تدريباً هنا.') }}</p><div style="display:flex;gap:10px;flex-wrap:wrap;justify-content:center"><a class="btn btn-primary" href="{{ route('courses.index') }}">{{ __('تصفّح الدورات') }}</a><a class="btn btn-light" href="{{ route('for-trainers') }}">{{ __('أنشئ تدريبك') }}</a></div></div>
        @else
            <div class="grid">
                @foreach($trainings as $training)
                    @include('partials.training-card', ['training' => $training])
                @endforeach
            </div>
        @endif
    </div>
</section>

<section class="section alt" id="how">
    <div class="container">
        <div class="section-head"><h2>{{ __('من التسجيل إلى الانضمام في ثلاث خطوات') }}</h2></div>
        <div class="path-steps">
            <div class="step"><div class="num">1</div><h3>{{ __('اختر التدريب') }}</h3><p class="muted">{{ __('تصفّح التدريبات القادمة حسب المجال واختر ما يناسبك.') }}</p></div>
            <div class="step"><div class="num">2</div><h3>{{ __('احجز مقعدك') }}</h3><p class="muted">{{ __('سجّل دخولك واحجز بضغطة؛ يظهر لك رابط الجلسة مباشرة.') }}</p></div>
            <div class="step"><div class="num">3</div><h3>{{ __('انضم وتفاعل') }}</h3><p class="muted">{{ __('افتح Zoom أو Google Meet من الرابط وشارك بأسئلتك.') }}</p></div>
        </div>
    </div>
</section>

<section class="section cafe">
    <div class="container cafe-grid">
        <div>
            <h2 style="font-size:clamp(28px,4.2vw,40px)">{{ __('المقهى: حيث تلتقي الخبرات') }}</h2>
            <p style="margin:12px 0 22px;font-size:18px;max-width:480px">{{ __('اسأل من سبقك، شارك ما تعلّمته، أو ادعُ أحدهم إلى لقاء قهوة أونلاين. تعرّف على الأعضاء وتابع من يلهمك.') }}</p>
            <div style="display:flex;gap:10px;flex-wrap:wrap"><a class="btn btn-dark" href="{{ route('cafe.index') }}">{{ __('ادخل المقهى') }}</a><a class="btn btn-light" href="{{ route('people.index') }}">{{ __('تعرّف على الأعضاء') }}</a></div>
        </div>
        <div class="bubbles">
            @forelse($latestPosts as $i => $p)
                <a class="bubble {{ $i % 2 ? 'alt' : '' }}" href="{{ route('cafe.show', $p) }}">
                    @include('partials.avatar', ['name' => $p->user->name])
                    <div><strong>{{ $p->title }}</strong><span>{{ $p->user->name }} · {{ $p->kind_label }}</span></div>
                </a>
            @empty
                <div class="bubble"><div><strong>{{ __('المقهى هادئ الآن. كن أول من يبدأ الحديث.') }}</strong></div></div>
            @endforelse
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="cta">
            <div style="flex:1 1 380px">
                <h2>{{ __('هل أنت مدرّب؟ أنشئ تدريبك خلال دقائق') }}</h2>
                <p>{{ __('حدّد العنوان والموعد والصق رابط Zoom أو Google Meet، وابدأ باستقبال المسجّلين.') }}</p>
            </div>
            <a href="{{ auth()->check() && auth()->user()->isTrainer() ? route('trainer.index') : route('register') }}" class="btn btn-sun">{{ __('أنشئ تدريبك') }}</a>
        </div>
    </div>
</section>
@endsection
