@extends('layouts.app')
@section('hero', '1')
@section('content')
<section class="hero">
    <svg class="route" viewBox="0 0 1200 560" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
        <path class="road" d="M1240 520 C 1000 540, 900 470, 700 500 S 420 560, 260 500 S 120 440, -40 470"/>
        <path class="line" d="M1240 520 C 1000 540, 900 470, 700 500 S 420 560, 260 500 S 120 440, -40 470"/>
        <circle cx="905" cy="490" r="8"/><circle cx="560" cy="535" r="8"/><circle cx="215" cy="505" r="8"/>
    </svg>
    <div class="container hero-grid">
        <div>
            <span class="pill"><span class="dot"></span> تدريبات أونلاين مباشرة وتفاعلية</span>
            <h1>ابدأ دربك مع مدرّبين يعلّمونك مباشرة</h1>
            <p class="lead">احجز مقعدك في تدريبات تفاعلية، وانضم بضغطة واحدة عبر Zoom أو Google Meet من أي جهاز، دون تحميل أو تعقيد.</p>
            <div class="hero-actions">
                <a href="#trainings" class="btn btn-sun">استعرض التدريبات</a>
                <a href="#how" class="btn btn-ghost" style="color:#fff">كيف تعمل؟</a>
            </div>
            <div class="platforms">
                <span>ننظّم الجلسات عبر:</span>
                <span class="chip"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="2" y="6" width="14" height="12" rx="3" fill="#2d8cff"/><path d="M16 10l6-3v10l-6-3z" fill="#2d8cff"/></svg>Zoom</span>
                <span class="chip"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="2" y="6" width="14" height="12" rx="3" fill="#00ac47"/><path d="M16 10l6-3v10l-6-3z" fill="#ffba00"/></svg>Google Meet</span>
            </div>
        </div>
        @php($next = $trainings->first())
        <div>
            <div class="live-card">
                @if($next)
                    <span class="live-badge"><i></i> التدريب القادم</span>
                    <h3 style="font-size:23px;margin:16px 0 4px">{{ $next->title }}</h3>
                    <p class="muted">مع {{ $next->trainer->name }} · {{ $next->platform_label }}</p>
                    <div class="stat-row">
                        <div>{{ $next->starts_at->format('H:i') }}<small>الوقت</small></div>
                        <div>{{ $next->duration_minutes }}<small>دقيقة</small></div>
                        <div>مباشر<small>تفاعلي</small></div>
                    </div>
                    <a href="{{ route('trainings.show', $next) }}" class="btn btn-primary btn-block">احجز مقعدك</a>
                @else
                    <span class="live-badge"><i></i> قريباً</span>
                    <h3 style="font-size:23px;margin:16px 0 8px">أول التدريبات في الطريق</h3>
                    <p class="muted" style="margin-bottom:18px">سجّل كمدرّب وانشر أول تدريب لك خلال دقائق.</p>
                    <a href="{{ route('register') }}" class="btn btn-primary btn-block">ابدأ الآن</a>
                @endif
            </div>
        </div>
    </div>
</section>

<section class="section" id="how">
    <div class="container">
        <div class="section-head"><h2>من التسجيل إلى الانضمام في ثلاث خطوات</h2></div>
        <div class="grid">
            <div class="card"><div class="step-icon"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="var(--sign)" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg></div><h3>١. اختر التدريب</h3><p class="muted">تصفّح التدريبات القادمة حسب المجال واختر ما يناسبك.</p></div>
            <div class="card"><div class="step-icon mint"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#0b8f78" stroke-width="2" stroke-linecap="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M3 10h18M8 3v4M16 3v4"/></svg></div><h3>٢. احجز مقعدك</h3><p class="muted">سجّل دخولك واحجز بضغطة؛ يظهر لك رابط الجلسة مباشرة.</p></div>
            <div class="card"><div class="step-icon sun"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#a86a00" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="6" width="14" height="12" rx="3"/><path d="M16 10l6-3v10l-6-3z"/></svg></div><h3>٣. انضم وتفاعل</h3><p class="muted">افتح Zoom أو Google Meet من الرابط وشارك بأسئلتك.</p></div>
        </div>
    </div>
</section>

<section class="section" id="trainings" style="padding-top:20px">
    <div class="container">
        <div class="head-row">
            <div><h2>التدريبات القادمة</h2></div>
            <nav class="tabs" aria-label="تصفية حسب المجال">
                <a class="tab" href="{{ route('home') }}#trainings" @if(! $category) aria-current="true" @endif>الكل</a>
                @foreach(\App\Models\Training::CATEGORIES as $key => $label)
                    <a class="tab" href="{{ route('home', ['category' => $key]) }}#trainings" @if($category === $key) aria-current="true" @endif>{{ $label }}</a>
                @endforeach
            </nav>
        </div>
        <form method="GET" action="{{ route('home') }}#trainings" class="form" style="flex-direction:row;gap:8px;flex-wrap:wrap;margin-bottom:20px">
            <input class="input" style="flex:1 1 220px" type="search" name="q" value="{{ $q }}" placeholder="ابحث عن تدريب..." maxlength="100" aria-label="بحث">
            <select class="input" style="flex:0 1 160px" name="platform" aria-label="المنصة"><option value="">كل المنصات</option>@foreach(\App\Models\Training::PLATFORMS as $k => $l)<option value="{{ $k }}" @selected($platform === $k)>{{ $l }}</option>@endforeach</select>
            @if($category)<input type="hidden" name="category" value="{{ $category }}">@endif
            <button class="btn btn-primary" type="submit">بحث</button>
        </form>
        @if($trainings->isEmpty())
            <div class="card empty">لا توجد تدريبات قادمة في هذا القسم حالياً.</div>
        @else
            <div class="grid">
                @foreach($trainings as $training)
                    @include('partials.training-card', ['training' => $training])
                @endforeach
            </div>
        @endif
    </div>
</section>

<section class="section" style="padding-top:0">
    <div class="container">
        <div class="head-row"><div><h2>المقهى: حيث تلتقي الخبرات</h2><p class="muted" style="max-width:620px;margin-top:6px">اسأل من سبقك، شارك ما تعلّمته، أو ادعُ أحدهم إلى لقاء قهوة أونلاين. تعرّف على الأعضاء وتابع من يلهمك.</p></div>
            <div style="display:flex;gap:10px;flex-wrap:wrap"><a class="btn btn-dark" href="{{ route('cafe.index') }}">ادخل المقهى</a><a class="btn btn-light" href="{{ route('people.index') }}">تعرّف على الأعضاء</a></div></div>
    </div>
</section>

<section class="section" style="padding-top:0">
    <div class="container">
        <div class="cta">
            <div style="flex:1 1 380px">
                <h2>هل أنت مدرّب؟ أنشئ تدريبك خلال دقائق</h2>
                <p>حدّد العنوان والموعد والصق رابط Zoom أو Google Meet، وابدأ باستقبال المسجّلين.</p>
            </div>
            <a href="{{ auth()->check() && auth()->user()->isTrainer() ? route('trainer.index') : route('register') }}" class="btn btn-sun">أنشئ تدريبك</a>
        </div>
    </div>
</section>
@endsection
