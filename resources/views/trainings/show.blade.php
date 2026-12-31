@extends('layouts.app')
@section('title', $training->title)
@section('description', \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/u', ' ', ($training->description ?: $training->title).' — '.__('مع').' '.$training->trainer->name.' · '.$training->starts_at->translatedFormat('j F Y'))), 155))
@push('jsonld')
<script type="application/ld+json">{!! json_encode(array_filter([
    '@context' => 'https://schema.org', '@type' => 'Event', 'name' => $training->title,
    'description' => $training->description ?: $training->title,
    'startDate' => $training->starts_at->toIso8601String(), 'endDate' => $training->endsAt()->toIso8601String(),
    'eventStatus' => 'https://schema.org/EventScheduled', 'eventAttendanceMode' => 'https://schema.org/OnlineEventAttendanceMode',
    'location' => ['@type' => 'VirtualLocation', 'url' => route('trainings.show', $training)],
    'image' => $training->cover_url ? [url($training->cover_url)] : null,
    'organizer' => ['@type' => 'Person', 'name' => $training->trainer->name],
    'offers' => ['@type' => 'Offer', 'url' => route('trainings.show', $training), 'price' => (string) (float) $training->price, 'priceCurrency' => $training->currency, 'availability' => $training->isFull() ? 'https://schema.org/SoldOut' : 'https://schema.org/InStock'],
]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endpush
@if($training->cover_url)@section('og_image', url($training->cover_url))@endif
@section('content')
<section class="page-head">
    <div class="container">
        <span class="pill">{{ $training->category_label }} {{ __('· عبر') }} {{ $training->platform_label }}</span>
        <h1>{{ $training->title }}</h1>
        @if($training->description)<p>{!! nl2br(e($training->description)) !!}</p>@endif
    </div>
</section>
<div class="container pull-up">
    <div class="layout-2 side-first">
        <div class="main">
            @if($training->cover_url)<img class="cover-hero" src="{{ $training->cover_url }}" alt="{{ $training->title }}" width="1280" height="640" fetchpriority="high">@endif
            <div class="card">
                <h2 style="font-size:26px;margin-bottom:18px">{{ __('موعد التدريب') }}</h2>
                <div class="row">
                    <div class="card" style="background:var(--tint);border:0;padding:16px"><small class="muted">{{ __('اليوم') }}</small><div style="font-size:21px;font-weight:800">{{ $training->starts_at->translatedFormat('l j F') }}</div></div>
                    <div class="card" style="background:var(--tint);border:0;padding:16px"><small class="muted">{{ __('الوقت') }}</small><div style="font-size:21px;font-weight:800">{{ $training->starts_at->format('H:i') }}</div></div>
                    <div class="card" style="background:var(--tint);border:0;padding:16px"><small class="muted">{{ __('المدة') }}</small><div style="font-size:21px;font-weight:800">{{ $training->duration_minutes }} {{ __('دقيقة') }}</div></div>
                </div>
                <p class="muted" style="margin-top:12px;font-size:14px">{{ __('التوقيت:') }} {{ config('app.timezone') }}</p>
                <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:12px">
                    <a class="btn btn-light" href="{{ route('trainings.calendar', $training) }}">{{ __('أضف إلى التقويم (.ics)') }}</a>
                    <a class="btn btn-light" target="_blank" rel="noopener noreferrer" href="https://calendar.google.com/calendar/render?action=TEMPLATE&text={{ urlencode($training->title) }}&dates={{ $training->starts_at->copy()->utc()->format('Ymd\THis\Z') }}/{{ $training->starts_at->copy()->utc()->addMinutes($training->duration_minutes)->format('Ymd\THis\Z') }}">Google Calendar</a>
                </div>
            </div>
            @php($past = $training->starts_at->isPast())
            @if($canSeeLink)
                <div class="card" id="materials">
                    <h2 style="font-size:26px;margin-bottom:6px">{{ __('مواد التدريب') }}</h2>
                    @if($training->resources->isEmpty() && ! $training->summary && $answered->isEmpty())
                        <p class="muted">{{ $past ? __('لم يُضف المدرّب مواد بعد، وستظهر هنا فور إضافتها.') : __('سيضيف المدرّب تسجيل الجلسة والملفات والملخص هنا بعد انتهائها، فإن فاتتك لأي ظرف ستجد كل شيء في هذه الصفحة.') }}</p>
                    @else
                        @if($training->resources->whereIn('type', ['recording', 'video'])->isNotEmpty())
                            <p class="muted" style="margin-bottom:14px">{{ __('فاتتك الجلسة؟ شاهد التسجيل وراجع الملفات من هنا.') }}</p>
                        @endif
                        <div class="stack">
                            @foreach($training->resources as $r)
                                @if($r->isPlayable())
                                    <div class="card" style="padding:16px;background:var(--tint)">
                                        <span class="badge zoom" style="margin-inline-end:8px">{{ $r->type_label }}</span><strong>{{ $r->title }}</strong>
                                        <video controls preload="metadata" playsinline style="width:100%;margin-top:10px;border-radius:12px;background:#000" src="{{ $r->href() }}?play=1"></video>
                                        <a href="{{ $r->href() }}" class="muted" style="font-size:14px">⤓ {{ __('تنزيل') }} ({{ $r->sizeLabel() }})</a>
                                    </div>
                                @else
                                <a class="card" style="padding:16px;display:flex;justify-content:space-between;align-items:center;gap:12px;background:var(--tint)" href="{{ $r->href() }}" @unless($r->isFile()) target="_blank" rel="noopener noreferrer nofollow" @endunless>
                                    <span><span class="badge {{ in_array($r->type, ['recording','video']) ? 'zoom' : 'meet' }}" style="margin-inline-end:8px">{{ $r->type_label }}</span><strong>{{ $r->title }}</strong>@if($r->isFile())<small class="muted ltr" style="margin-inline-start:8px">{{ $r->sizeLabel() }}</small>@endif</span>
                                    <span aria-hidden="true">{{ $r->isFile() ? '⤓' : '←' }}</span>
                                </a>
                                @endif
                            @endforeach
                        </div>
                        @if($training->summary)
                            <h3 style="font-size:20px;margin:22px 0 8px">{{ __('ملخص الجلسة') }}</h3>
                            <div style="line-height:1.9">{!! nl2br(e($training->summary)) !!}</div>
                        @endif
                    @endif
                    @if($answered->isNotEmpty())
                        <h3 style="font-size:20px;margin:22px 0 8px">{{ __('أسئلة وأجوبة من الجلسة') }}</h3>
                        <div class="stack">@foreach($answered as $q)<details class="card" style="padding:14px;background:var(--tint)"><summary style="font-weight:800;cursor:pointer" dir="auto">{{ $q->question }}</summary><div style="margin-top:8px;line-height:1.9" dir="auto">{!! nl2br(e($q->answer)) !!}</div></details>@endforeach</div>
                    @endif
                </div>
            @elseif($training->resources->isNotEmpty() || $training->summary || $answered->isNotEmpty())
                <div class="card">
                    <h2 style="font-size:22px;margin-bottom:6px">{{ __('مواد التدريب') }}</h2>
                    <p class="muted">{{ __('يتوفر لهذا التدريب تسجيل وملفات وملخص للمسجّلين فقط. سجّل لتصل إليها في أي وقت.') }}</p>
                </div>
            @endif
            <div class="card" id="reviews">
                <h2 style="font-size:24px;margin-bottom:6px">{{ __('التقييمات') }}</h2>
                @if($training->reviews->isNotEmpty())
                    <p style="font-weight:700;margin-bottom:12px">{{ number_format($training->reviews->avg('rating'), 1) }} {{ __('من 5 ·') }} {{ $training->reviews->count() }} {{ __('تقييم') }}</p>
                    <div class="stack">
                        @foreach($training->reviews->sortByDesc('id')->take(10) as $rv)
                            <div class="card" style="padding:14px;background:var(--tint)"><strong>{{ $rv->user->name }}</strong> <span style="color:#b97a00">{{ str_repeat('★', $rv->rating) }}{{ str_repeat('☆', 5 - $rv->rating) }}</span>@if($rv->comment)<p style="margin-top:4px">{{ $rv->comment }}</p>@endif</div>
                        @endforeach
                    </div>
                @else
                    <p class="muted">{{ __('لا توجد تقييمات بعد.') }}</p>
                @endif
                @if($registered && $past && ! $training->isOwnedBy(auth()->user()))
                    <form class="form" method="POST" action="{{ route('trainings.review', $training) }}" style="margin-top:18px">
                        @csrf
                        <div class="field"><span class="label">{{ __('تقييمك') }}</span>
                            <div class="radio-pills">@foreach([5,4,3,2,1] as $n)<label><input type="radio" name="rating" value="{{ $n }}" @checked(($myReview->rating ?? null) === $n) required><span>{{ $n }} ★</span></label>@endforeach</div>
                            @error('rating')<span class="error">{{ $message }}</span>@enderror</div>
                        <div class="field"><label for="comment">{{ __('تعليق (اختياري)') }}</label><textarea class="input" id="comment" name="comment" rows="3" maxlength="500">{{ old('comment', $myReview->comment ?? '') }}</textarea></div>
                        <button class="btn btn-primary" type="submit" style="align-self:flex-start">{{ $myReview ? __('تحديث التقييم') : __('إرسال التقييم') }}</button>
                    </form>
                    <a class="btn btn-light" style="margin-top:12px" href="{{ route('trainings.certificate', $training) }}">{{ __('احصل على شهادة المشاركة') }}</a>
                @endif
            </div>
        </div>
        <div class="side">
            @if($canSeeLink)
                <div class="join-box">
                    <h2 style="font-size:22px">{{ __('رابط الانضمام') }}</h2>
                    <p style="color:#bfe3d5;margin-top:6px">{{ __('افتح الرابط قبل الموعد بدقائق.') }}</p>
                    @if($training->platform === 'darb')
                        <a class="btn btn-sun btn-block" href="{{ route('live.room', $training) }}">{{ $training->isLiveNow() ? '🔴 '.__('البث مباشر الآن — ادخل') : __('ادخل غرفة البث') }}</a>
                    @else
                    <a class="btn btn-sun btn-block" href="{{ $training->meeting_url }}" target="_blank" rel="noopener noreferrer">{{ __('انضم عبر') }} {{ $training->platform_label }}</a>
                    @endif
                </div>
            @endif
            @if($training->track_id && ! $registered && ! $training->isOwnedBy(auth()->user()))
                <div class="card"><h2 style="font-size:22px;margin-bottom:8px">{{ __('جلسة ضمن مسار') }}</h2>
                    <p class="muted" style="margin-bottom:12px">{{ __('تُحجز هذه الجلسة مع المسار كاملاً:') }} <strong>{{ $training->track->title }}</strong></p>
                    <a class="btn btn-primary btn-block" href="{{ route('tracks.show', $training->track) }}">{{ __('عرض المسار والتسجيل') }}</a></div>
            @elseif($training->hasEnded() && ! $registered && ! $training->isOwnedBy(auth()->user()))
                <div class="card"><h2 style="font-size:22px;margin-bottom:8px">{{ __('انتهى هذا التدريب') }}</h2>
                    <p class="muted" style="margin-bottom:12px">{{ __('لم يعد الحجز متاحاً. تصفّح التدريبات القادمة أو تابع المدرّب لتعرف بجلساته الجديدة.') }}</p>
                    <a class="btn btn-primary btn-block" href="{{ route('home') }}#trainings">{{ __('التدريبات القادمة') }}</a></div>
            @else
            @auth
                @if(! $canSeeLink || $registered)
                    <div class="card">
                        @if($registration && $registration->isPending())
                            <p style="font-weight:800;margin-bottom:8px">{{ __('بانتظار تأكيد الدفع') }} ⏳</p>
                            <p class="muted" style="margin-bottom:12px;font-size:14px">{{ __('أرسلنا إثبات الدفع للمدرّب. سيصلك بريد ويُفتح رابط الانضمام فور التأكيد.') }}</p>
                            <form method="POST" action="{{ route('trainings.cancel', $training) }}">@csrf @method('DELETE')<button class="btn btn-danger btn-block" type="submit">{{ __('إلغاء الحجز') }}</button></form>
                        @elseif($registered)
                            <p style="font-weight:800;margin-bottom:12px">{{ __('أنت مسجّل في هذا التدريب ✓') }}</p>
                            @unless($training->isPaid())<form method="POST" action="{{ route('trainings.cancel', $training) }}">@csrf @method('DELETE')<button class="btn btn-danger btn-block" type="submit">{{ __('إلغاء الحجز') }}</button></form>
                            @else<p class="muted" style="font-size:13px">{{ __('الحجز مدفوع. للاسترجاع تواصل مع المدرّب.') }}</p>@endunless
                        @elseif($training->isPaid())
                            <h2 style="font-size:22px;margin-bottom:10px">{{ __('احجز مقعدك') }} · {{ $training->priceLabel() }}</h2>
                            @if($registration && $registration->status === 'rejected')<p class="error" style="margin-bottom:10px">{{ __('لم يؤكَّد دفعك السابق.') }} {{ $registration->reject_reason }}</p>@endif
                            @if($seatsLeft !== null)<p class="muted" style="margin-bottom:10px">{{ $seatsLeft > 0 ? __('المقاعد المتبقية: ').$seatsLeft : __('اكتملت المقاعد') }}</p>@endif
                            <ol class="muted" style="margin:0 0 12px;padding-inline-start:20px;font-size:14px;line-height:1.9">
                                <li>{{ __('حوّل') }} <strong>{{ $training->priceLabel() }}</strong> {{ __('إلى المدرّب مباشرة:') }}</li>
                            </ol>
                            <div class="card" style="background:var(--tint);padding:12px;margin-bottom:12px;white-space:pre-line;font-size:14px">{{ $training->pay_instructions }}</div>
                            <form class="form" method="POST" action="{{ route('trainings.register', $training) }}" enctype="multipart/form-data">@csrf
                                <div class="field"><label for="payment_ref">{{ __('2) رقم العملية / اسم المحوِّل') }}</label><input class="input" id="payment_ref" name="payment_ref" maxlength="120" value="{{ old('payment_ref') }}">@error('payment_ref')<span class="error">{{ $message }}</span>@enderror</div>
                                @include('partials.dropzone', ['name' => 'proof', 'id' => 'proof', 'label' => __('أو صورة الإيصال (اختياري)')])
                                <button class="btn btn-primary btn-block" type="submit" @disabled($seatsLeft === 0)>{{ $seatsLeft === 0 ? __('اكتملت المقاعد') : __('3) أرسل إثبات الدفع') }}</button>
                            </form>
                            <p class="muted" style="margin-top:10px;font-size:12px">{{ __('الدفع يتم بينك وبين المدرّب مباشرة، والمنصة لا تستلم أموالك. تأكّد من هوية المدرّب قبل التحويل.') }}</p>
                        @else
                            <h2 style="font-size:22px;margin-bottom:10px">{{ __('احجز مقعدك') }}</h2>
                            @if($seatsLeft !== null)<p class="muted" style="margin-bottom:10px">{{ $seatsLeft > 0 ? __('المقاعد المتبقية: ').$seatsLeft : __('اكتملت المقاعد') }}</p>@endif
                            <p class="muted" style="margin-bottom:10px;font-size:13px">{{ __('سيرى المدرّب اسمك وبريدك كمسجّل.') }}</p>
                            <form method="POST" action="{{ route('trainings.register', $training) }}">@csrf<button class="btn btn-primary btn-block" type="submit" @disabled($seatsLeft === 0)>{{ $seatsLeft === 0 ? __('اكتملت المقاعد') : __('تأكيد الحجز') }}</button></form>
                        @endif
                    </div>
                @endif
            @else
                <div class="card">
                    <h2 style="font-size:22px;margin-bottom:8px">{{ __('احجز مقعدك') }}</h2>
                    <p class="muted" style="margin-bottom:14px">{{ __('سجّل دخولك ليظهر لك رابط الانضمام بعد الحجز.') }}</p>
                    <a href="{{ route('login') }}" class="btn btn-primary btn-block">{{ __('تسجيل الدخول') }}</a>
                </div>
            @endauth
            @endif
            <div class="card trainer-card">
                <span class="avatar lg">{{ mb_substr($training->trainer->name, 0, 1) }}</span>
                <div><div class="muted" style="font-size:13px">{{ __('المدرّب') }}</div>
                <a href="{{ route('people.show', $training->trainer) }}" style="font-size:20px;font-weight:800">{{ $training->trainer->name }}</a>
                @auth @if(auth()->user()->canMessage($training->trainer))<div><a class="btn btn-light btn-sm" style="margin-top:8px" href="{{ route('messages.show', $training->trainer) }}">✉ {{ __('راسل المدرّب') }}</a></div>@endif @endauth</div>
            </div>
        </div>
    </div>
</div>
@endsection
