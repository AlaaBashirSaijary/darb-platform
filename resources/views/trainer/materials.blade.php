@extends('layouts.app')
@section('title', __('مواد التدريب'))
@section('content')
<section class="page-head">
    <div class="container">
        <a href="{{ route('trainer.index') }}" style="color:#bfe3d5;font-weight:700">{{ __('← لوحة المدرّب') }}</a>
        <h1>{{ __('مواد:') }} {{ $training->title }}</h1>
        <p>{{ __('أضف تسجيل الجلسة والملفات والملخص ليصل إليها') }} {{ $attendeesCount }} {{ __('مسجّل، خصوصاً من فاتتهم الجلسة.') }}</p>
    </div>
</section>
<div class="container pull-up">
    <div class="layout-2">
        <div class="main">
            <div class="card">
                <h2 style="font-size:24px;margin-bottom:6px">{{ __('إضافة مادة') }}</h2>
                <p class="muted" style="margin-bottom:18px">{{ __('ارفع فيديو أو ملفاً مضغوطاً أو مستندات مباشرة، أو الصق رابطاً من Google Drive أو YouTube.') }}</p>
                <form class="form" method="POST" action="{{ route('trainer.resources.store', $training) }}" enctype="multipart/form-data">
                    @csrf
                    <div class="field">
                        <span class="label">{{ __('النوع') }}</span>
                        <div class="radio-pills">
                            @foreach(\App\Models\TrainingResource::TYPES as $k => $l)
                                <label><input type="radio" name="type" value="{{ $k }}" @checked(old('type', 'recording') === $k)><span>{{ __($l) }}</span></label>
                            @endforeach
                        </div>
                        @error('type')<span class="error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field"><label for="title">{{ __('العنوان') }}</label><input class="input" id="title" name="title" value="{{ old('title') }}" required maxlength="150" placeholder="{{ __('مثال: تسجيل الجلسة كاملة') }}">@error('title')<span class="error">{{ $message }}</span>@enderror</div>
                    <div class="field">
                        <span class="label">{{ __('الملف') }}</span>
                        <div class="dz" data-dz>
                            <input type="file" id="file" name="file" accept=".{{ implode(',.', \App\Models\TrainingResource::EXTENSIONS) }}" aria-label="{{ __('الملف') }}">
                            <div class="dz-empty">
                                <span class="dz-ico" aria-hidden="true">⬆</span>
                                <strong>{{ __('اسحب الملف هنا أو اضغط للاختيار') }}</strong>
                                <small>{{ __('فيديو MP4/WebM، ZIP، PDF، عروض، مستندات، صور — حتى :n ميغابايت', ['n' => config('filesystems.resources_max_mb')]) }}</small>
                            </div>
                            <div class="dz-file" hidden>
                                <span class="dz-ico" aria-hidden="true">📎</span>
                                <span class="dz-meta"><b class="dz-name"></b><small class="dz-size"></small></span>
                                <button type="button" class="dz-clear" aria-label="{{ __('إزالة') }}">✕</button>
                            </div>
                        </div>
                        @error('file')<span class="error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field"><label for="url">{{ __('أو رابط') }}</label><input class="input ltr" type="url" id="url" name="url" value="{{ old('url') }}" placeholder="https://...">@error('url')<span class="error">{{ $message }}</span>@enderror</div>
                    <button class="btn btn-primary" type="submit" style="align-self:flex-start">{{ __('إضافة') }}</button>
                </form>
            </div>

            <div class="card">
                <h2 style="font-size:24px;margin-bottom:6px">{{ __('ملخص الجلسة') }}</h2>
                <p class="muted" style="margin-bottom:14px">{{ __('نقاط رئيسية يقرؤها من فاتته الجلسة في دقيقتين.') }}</p>
                <form class="form" method="POST" action="{{ route('trainer.summary', $training) }}">
                    @csrf @method('PUT')
                    <div class="field">
                        <label class="sr-only" for="summary">{{ __('الملخص') }}</label>
                        <textarea class="input" id="summary" name="summary" rows="8" maxlength="5000">{{ old('summary', $training->summary) }}</textarea>
                        @error('summary')<span class="error">{{ $message }}</span>@enderror
                    </div>
                    <button class="btn btn-dark" type="submit" style="align-self:flex-start">{{ __('حفظ الملخص') }}</button>
                </form>
            </div>
            <div class="card" id="qa">
                <h2 style="font-size:24px;margin-bottom:6px">{{ __('أسئلة وأجوبة الجلسة') }}</h2>
                <p class="muted" style="margin-bottom:14px">{{ __('تظهر للمسجّلين الأسئلة التي كتبتَ لها إجابة فقط.') }}</p>
                <form method="POST" action="{{ route('trainer.qa.import', $training) }}" style="margin-bottom:16px">@csrf<button class="btn btn-light btn-sm" type="submit">⤓ {{ __('استورد أسئلة الدردشة') }}</button></form>
                <div class="stack">
                @foreach($training->qa as $q)
                    <div class="card" style="background:var(--tint);padding:14px">
                        <strong dir="auto">{{ $q->question }}</strong>
                        <form class="form" method="POST" action="{{ route('trainer.qa.update', [$training, $q]) }}" style="margin-top:8px">@csrf @method('PUT')
                            <textarea class="input" name="answer" rows="3" maxlength="2000" placeholder="{{ __('اكتب الإجابة') }}" aria-label="{{ __('الإجابة') }}">{{ $q->answer }}</textarea>
                            <button class="btn btn-dark btn-sm" type="submit" style="align-self:flex-start">{{ __('حفظ') }}</button>
                        </form>
                        <form method="POST" action="{{ route('trainer.qa.destroy', [$training, $q]) }}" style="margin-top:6px" onsubmit="return confirm(@js(__('حذف هذا السؤال؟')))">@csrf @method('DELETE')<button class="btn btn-danger btn-sm" type="submit">{{ __('حذف') }}</button></form>
                    </div>
                @endforeach
                </div>
                <form class="form" method="POST" action="{{ route('trainer.qa.store', $training) }}" style="margin-top:16px">@csrf
                    <div class="field"><label for="qa-q">{{ __('سؤال جديد') }}</label><input class="input" id="qa-q" name="question" maxlength="300" required></div>
                    <div class="field"><label for="qa-a">{{ __('الإجابة (اختياري)') }}</label><textarea class="input" id="qa-a" name="answer" rows="3" maxlength="2000"></textarea></div>
                    <button class="btn btn-primary" type="submit" style="align-self:flex-start">{{ __('إضافة') }}</button>
                </form>
            </div>
        </div>

        <div class="side">
            <div class="card">
                <h2 style="font-size:22px;margin-bottom:8px">{{ __('إعلام المسجّلين') }}</h2>
                <p class="muted" style="margin-bottom:10px;font-size:14px">{{ __('أرسل بريداً واحداً للمسجّلين بأن الملخص والمواد جاهزة.') }}@if($training->recap_sent_at) {{ __('آخر إرسال:') }} {{ $training->recap_sent_at->diffForHumans() }}@endif</p>
                <form method="POST" action="{{ route('trainer.recap', $training) }}">@csrf<button class="btn btn-primary btn-block" type="submit">✉ {{ __('أرسل الملخص للمسجّلين') }}</button></form>
            </div>
            <div class="card">
                <h2 style="font-size:22px;margin-bottom:14px">{{ __('المواد الحالية') }}</h2>
                @forelse($training->resources as $r)
                    <div class="card" style="background:var(--tint);padding:14px;margin-bottom:10px">
                        <span class="badge zoom" style="margin-bottom:6px">{{ $r->type_label }}</span>
                        <div style="font-weight:800">{{ $r->title }}</div>@if($r->isFile())<small class="muted ltr">{{ $r->original_name }} · {{ $r->sizeLabel() }}</small>@endif
                        <div style="display:flex;gap:8px;margin-top:8px;flex-wrap:wrap">
                            <a class="btn btn-light" style="min-height:40px;padding:0 16px" href="{{ $r->href() }}" target="_blank" rel="noopener noreferrer nofollow">{{ $r->isFile() ? __('تنزيل') : __('فتح') }}</a>
                            <form method="POST" action="{{ route('trainer.resources.destroy', [$training, $r]) }}" onsubmit="return confirm(@js(__('حذف هذه المادة؟')))">@csrf @method('DELETE')<button class="btn btn-danger" style="min-height:40px;padding:0 16px" type="submit">{{ __('حذف') }}</button></form>
                        </div>
                    </div>
                @empty
                    <p class="muted">{{ __('لم تُضف أي مادة بعد.') }}</p>
                @endforelse
            </div>
            <a class="btn btn-light btn-block" href="{{ route('trainings.show', $training) }}">{{ __('عرض الصفحة كما يراها المتدرّب') }}</a>
        </div>
    </div>
</div>
@endsection
