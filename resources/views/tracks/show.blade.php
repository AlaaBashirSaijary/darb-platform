@extends('layouts.app')
@section('title', $track->title)
@section('description', \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/u', ' ', ($track->description ?: $track->title).' — '.$sessions->count().' '.__('جلسات').' · '.__('مع').' '.$track->trainer->name)), 155))
@if($track->cover_url)@section('og_image', url($track->cover_url))@endif
@push('jsonld')
<script type="application/ld+json">{!! json_encode(array_filter([
    '@context' => 'https://schema.org', '@type' => 'Course', 'name' => $track->title, 'description' => $track->description ?: $track->title,
    'provider' => ['@type' => 'Organization', 'name' => __('درب'), 'sameAs' => url('/')],
    'instructor' => ['@type' => 'Person', 'name' => $track->trainer->name],
    'image' => $track->cover_url ? [url($track->cover_url)] : null,
    'offers' => ['@type' => 'Offer', 'category' => $track->isPaid() ? 'Paid' : 'Free', 'price' => (string) (float) $track->price, 'priceCurrency' => $track->currency, 'url' => route('tracks.show', $track)],
    'hasCourseInstance' => $sessions->map(fn ($s) => ['@type' => 'CourseInstance', 'name' => $s->title, 'courseMode' => 'online', 'startDate' => $s->starts_at->toIso8601String(), 'endDate' => $s->endsAt()->toIso8601String(), 'instructor' => ['@type' => 'Person', 'name' => $track->trainer->name]])->values()->all(),
]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endpush
@section('content')
<section class="page-head"><div class="container">
    <span class="pill">{{ $track->category_label }} · {{ __('مسار من') }} {{ $sessions->count() }} {{ __('جلسات') }}</span>
    <h1>{{ $track->title }}</h1>
    @if($track->description)<p>{{ \Illuminate\Support\Str::limit($track->description, 220) }}</p>@endif
    @unless($track->is_published)<p style="color:var(--amber-2)">{{ __('مسودة: لا يراها غيرك والمشرفين.') }}</p>@endunless
</div></section>
<div class="container pull-up"><div class="layout-2 side-first">
    <div class="main">
        @if($track->cover_url)<img class="cover-hero" src="{{ $track->cover_url }}" alt="{{ $track->title }}" width="1280" height="640" fetchpriority="high">@endif
        @if($track->description)<div class="card"><h2 style="font-size:24px;margin-bottom:8px">{{ __('عن المسار') }}</h2><div style="line-height:1.9">{!! nl2br(e($track->description)) !!}</div></div>@endif
        <div class="card" id="sessions">
            <h2 style="font-size:24px;margin-bottom:12px">{{ __('جلسات المسار') }}</h2>
            @if($progress)
                <p class="muted" style="margin-bottom:10px">{{ __('حضرت') }} <strong>{{ $progress['attended'] }}</strong> {{ __('من') }} {{ $progress['ended'] }} {{ __('جلسات انتهت') }} · {{ __('المجموع') }} {{ $progress['total'] }}</p>
                <div class="progress" style="margin-bottom:14px"><i style="width:{{ $progress['total'] ? round($progress['attended'] / $progress['total'] * 100) : 0 }}%"></i></div>
            @endif
            <ol class="stack" style="list-style:none;padding:0">
                @foreach($sessions as $i => $s)
                    @php($p = $progress['rows'][$s->id] ?? null)
                    <li class="card" style="padding:14px;background:var(--tint);display:flex;gap:12px;align-items:center;flex-wrap:wrap;justify-content:space-between">
                        <div><strong>{{ $i + 1 }}. {{ $s->title }}</strong>
                            <div class="meta"><span>{{ $s->starts_at->translatedFormat('l j F') }} · {{ $s->starts_at->format('H:i') }}</span><span>{{ $s->duration_minutes }} {{ __('دقيقة') }}</span><span class="badge {{ $s->platform }}">{{ $s->platform_label }}</span></div></div>
                        <div>
                            @if($p && $p['ended'])
                                @if($p['attended'])<span class="chip chip-ok">✓ {{ __('حضرت') }}</span>@else<span class="chip chip-warn">{{ __('فاتتك') }}</span>@endif
                                <a class="btn btn-light btn-sm" href="{{ route('trainings.show', $s) }}">{{ __('المواد') }}</a>
                            @elseif($isMember || $track->isOwnedBy(auth()->user()))
                                <a class="btn btn-primary btn-sm" href="{{ route('trainings.show', $s) }}">{{ $s->platform === 'darb' && $s->isLiveNow() ? '🔴 '.__('مباشر الآن') : __('تفاصيل الجلسة') }}</a>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>
        @if($canPost)
            <div class="card" id="discussion">
                <h2 style="font-size:24px;margin-bottom:6px">{{ __('نقاش الدفعة') }}</h2>
                <p class="muted" style="margin-bottom:12px;font-size:14px">{{ __('مساحة خاصة لمسجّلي المسار والمدرّب: اسألوا وشاركوا ما تعلمتم.') }}</p>
                <form class="form" method="POST" action="{{ route('tracks.post', $track) }}">@csrf
                    <div class="field"><label class="sr-only" for="tp-body">{{ __('مشاركتك') }}</label><textarea class="input" id="tp-body" name="body" rows="3" maxlength="1000" required dir="auto" placeholder="{{ __('اكتب مشاركتك…') }}"></textarea>@error('body')<span class="error">{{ $message }}</span>@enderror</div>
                    <button class="btn btn-primary btn-sm" type="submit" style="align-self:flex-start">{{ __('نشر') }}</button>
                </form>
                <div class="stack" style="margin-top:16px">
                    @forelse($posts as $post)
                        <div class="card" style="padding:12px;background:var(--tint)">
                            <strong>{{ $post->user->name }}</strong>@if((int) $post->user_id === (int) $track->trainer_id) <span class="chip chip-ok">{{ __('المدرّب') }}</span>@endif
                            <span class="muted" style="font-size:13px">{{ $post->created_at->diffForHumans() }}</span>
                            <div style="margin-top:4px;line-height:1.8" dir="auto">{!! nl2br(e($post->body)) !!}</div>
                            @if((int) $post->user_id === (int) auth()->id() || $track->isOwnedBy(auth()->user()) || auth()->user()->isAdmin())
                                <form method="POST" action="{{ route('tracks.post.destroy', [$track, $post]) }}" onsubmit="return confirm(@js(__('حذف هذه المشاركة؟')))" style="margin-top:6px">@csrf @method('DELETE')<button class="link" type="submit" style="color:#b3261e">{{ __('حذف') }}</button></form>
                            @endif
                        </div>
                    @empty
                        <p class="muted">{{ __('لا مشاركات بعد. كن أول من يكتب!') }}</p>
                    @endforelse
                </div>
            </div>
        @endif
        <div class="card"><div class="muted" style="font-size:14px">{{ __('المدرّب') }}</div><div style="font-size:22px;font-weight:800">{{ $track->trainer->name }}</div>
            @auth @if(auth()->user()->canMessage($track->trainer))<a class="btn btn-light btn-sm" style="margin-top:10px" href="{{ route('messages.show', $track->trainer) }}">✉ {{ __('راسل المدرّب') }}</a>@endif @endauth</div>
    </div>
    <div class="side">
        <div class="card">
            <div style="font-size:26px;font-weight:800;margin-bottom:6px">{{ $track->priceLabel() }}</div>
            <div class="facts" style="margin-bottom:14px">
                <div><span>{{ __('عدد الجلسات') }}</span><strong>{{ $sessions->count() }}</strong></div>
                <div><span>{{ __('شهادة المسار') }}</span><strong>{{ __('عند حضور 70%') }}</strong></div>
            </div>
            @if($seatsLeft !== null)<p class="muted" style="margin-bottom:10px">{{ $seatsLeft > 0 ? __('المقاعد المتبقية: ').$seatsLeft : __('اكتملت المقاعد') }}</p>@endif
            @auth
                @if($track->isOwnedBy(auth()->user()))
                    <a class="btn btn-primary btn-block" href="{{ route('trainer.tracks.edit', $track) }}">{{ __('إدارة المسار') }}</a>
                @elseif($enrollment && $enrollment->isPending())
                    <p style="font-weight:800;margin-bottom:8px">{{ __('بانتظار تأكيد الدفع') }} ⏳</p>
                    <p class="muted" style="margin-bottom:12px;font-size:14px">{{ __('أرسلنا إثبات الدفع للمدرّب. ستُفتح جميع الجلسات فور التأكيد.') }}</p>
                    <form method="POST" action="{{ route('tracks.cancel', $track) }}">@csrf @method('DELETE')<button class="btn btn-danger btn-block" type="submit">{{ __('إلغاء التسجيل') }}</button></form>
                @elseif($isMember)
                    <p style="font-weight:800;margin-bottom:12px">{{ __('أنت مسجّل في هذا المسار ✓') }}</p>
                    @if($certificate)
                        <a class="btn btn-sun btn-block" href="{{ route('certificates.show', $certificate->code) }}">{{ __('عرض شهادتي') }}</a>
                    @elseif($sessions->isNotEmpty() && $sessions->every(fn ($s) => $s->hasEnded()))
                        <a class="btn btn-sun btn-block" href="{{ route('tracks.certificate', $track) }}">{{ __('احصل على شهادة المسار') }}</a>
                    @else
                        <p class="muted" style="font-size:13px">{{ __('تصدر الشهادة بعد انتهاء الجلسات لمن حضر 70% منها على الأقل.') }}</p>
                    @endif
                    @unless($enrollment->isPaidAndConfirmed())<form method="POST" action="{{ route('tracks.cancel', $track) }}" style="margin-top:12px">@csrf @method('DELETE')<button class="btn btn-danger btn-block" type="submit">{{ __('إلغاء التسجيل') }}</button></form>
                    @else<p class="muted" style="font-size:13px;margin-top:10px">{{ __('التسجيل مدفوع. للاسترداد تواصل مع المدرّب.') }}</p>@endunless
                @elseif($track->isPaid())
                    @if($enrollment && $enrollment->status === 'rejected')<p class="error" style="margin-bottom:10px">{{ __('لم يؤكَّد دفعك السابق.') }} {{ $enrollment->reject_reason }}</p>@endif
                    <p class="muted" style="margin-bottom:8px;font-size:14px">{{ __('1) حوّل') }} <strong>{{ $track->priceLabel() }}</strong> {{ __('إلى المدرّب مباشرة:') }}</p>
                    <div class="card" style="background:var(--tint);padding:12px;margin-bottom:12px;white-space:pre-line;font-size:14px">{{ $track->pay_instructions }}</div>
                    <form class="form" method="POST" action="{{ route('tracks.enroll', $track) }}" enctype="multipart/form-data">@csrf
                        <div class="field"><label for="payment_ref">{{ __('2) رقم العملية / اسم المحوِّل') }}</label><input class="input" id="payment_ref" name="payment_ref" maxlength="120" value="{{ old('payment_ref') }}">@error('payment_ref')<span class="error">{{ $message }}</span>@enderror</div>
                        @include('partials.dropzone', ['name' => 'proof', 'id' => 'proof', 'label' => __('أو صورة الإيصال (اختياري)')])
                        <button class="btn btn-primary btn-block" type="submit" @disabled($seatsLeft === 0)>{{ $seatsLeft === 0 ? __('اكتملت المقاعد') : __('3) أرسل إثبات الدفع') }}</button>
                    </form>
                    <p class="muted" style="margin-top:10px;font-size:12px">{{ __('الدفع يتم بينك وبين المدرّب مباشرة، والمنصة لا تستلم أموالك. تأكّد من هوية المدرّب قبل التحويل.') }}</p>
                @else
                    <form method="POST" action="{{ route('tracks.enroll', $track) }}">@csrf<button class="btn btn-primary btn-block" type="submit" @disabled($seatsLeft === 0)>{{ $seatsLeft === 0 ? __('اكتملت المقاعد') : __('سجّل في المسار') }}</button></form>
                @endif
            @else
                <a href="{{ route('login') }}" class="btn btn-primary btn-block">{{ __('سجّل دخولك للتسجيل') }}</a>
            @endauth
        </div>
    </div>
</div></div>
@endsection
