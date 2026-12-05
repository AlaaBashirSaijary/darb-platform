@extends('layouts.app')
@section('title', $track->exists ? __('إدارة المسار') : __('مسار جديد'))
@section('content')
<section class="page-head"><div class="container"><a href="{{ route('trainer.tracks.index') }}" style="color:#bfe3d5;font-weight:700">{{ __('← مساراتي') }}</a><h1>{{ $track->exists ? $track->title : __('مسار جديد') }}</h1></div></section>
<div class="container pull-up"><div class="layout-2">
    <div class="main"><div class="card">
        <form class="form" method="POST" action="{{ $action }}" enctype="multipart/form-data">
            @csrf @if($track->exists) @method('PUT') @endif
            @include('partials.cover-field', ['model' => $track->exists ? $track : null])
            <div class="field"><label for="title">{{ __('عنوان المسار') }}</label><input class="input" id="title" name="title" value="{{ old('title', $track->title) }}" required maxlength="150">@error('title')<span class="error">{{ $message }}</span>@enderror</div>
            <div class="field"><label for="description">{{ __('وصف المسار وما سيتعلمه المتدرّب') }}</label><textarea class="input" id="description" name="description" rows="5" maxlength="3000">{{ old('description', $track->description) }}</textarea></div>
            <div class="field"><label for="category">{{ __('المجال') }}</label><select class="input" id="category" name="category">@foreach(\App\Models\Training::CATEGORIES as $k => $l)<option value="{{ $k }}" @selected(old('category', $track->category) === $k)>{{ __($l) }}</option>@endforeach</select></div>
            @php($locked = $track->exists && $track->enrollments()->whereIn('status', ['confirmed', 'pending'])->exists())
            <div class="field"><span class="label">{{ __('السعر') }}</span>
                <div class="row">
                    <div class="field"><input class="input" type="number" step="0.01" min="0" name="price" id="price" value="{{ old('price', (float) $track->price) }}" @readonly($locked) aria-label="{{ __('السعر') }}"></div>
                    <div class="field"><select class="input" name="currency" aria-label="{{ __('العملة') }}" @disabled($locked)>@foreach(config('app.currencies') as $c)<option value="{{ $c }}" @selected(old('currency', $track->currency) === $c)>{{ $c }}</option>@endforeach</select>@if($locked)<input type="hidden" name="currency" value="{{ $track->currency }}">@endif</div>
                </div>
                <span class="hint">@if($locked){{ __('السعر مقفل لأن هناك مسجّلين.') }}@else{{ __('سعر المسار كاملاً (0 = مجاني). تُقتطع عمولة المنصة من كل تسجيل مدفوع.') }}@endif</span>@error('price')<span class="error">{{ $message }}</span>@enderror</div>
            <div class="field" id="pay-field"><label for="pay_instructions">{{ __('طريقة الدفع (تظهر للمتدرّب)') }}</label><textarea class="input" id="pay_instructions" name="pay_instructions" rows="3" maxlength="1000">{{ old('pay_instructions', $track->pay_instructions) }}</textarea>@error('pay_instructions')<span class="error">{{ $message }}</span>@enderror</div>
            <div class="field"><label for="capacity">{{ __('عدد المقاعد (اختياري)') }}</label><input class="input" type="number" id="capacity" name="capacity" min="1" max="1000" value="{{ old('capacity', $track->capacity) }}">@error('capacity')<span class="error">{{ $message }}</span>@enderror</div>
            <div class="field"><label style="font-weight:600"><input type="checkbox" name="is_published" value="1" @checked(old('is_published', $track->is_published))> {{ __('انشر المسار') }}</label><span class="hint">{{ __('لا يُنشر إلا إذا أضفت جلسة واحدة على الأقل.') }}</span>@error('is_published')<span class="error">{{ $message }}</span>@enderror</div>
            <button class="btn btn-primary" type="submit" style="align-self:flex-start">{{ __('حفظ') }}</button>
        </form>
        <script>
        (function () {
            var price = document.getElementById('price'), pay = document.getElementById('pay-field'), txt = document.getElementById('pay_instructions');
            function sync() { var paid = parseFloat(price.value) > 0; pay.style.display = paid ? '' : 'none'; txt.required = paid; }
            price.addEventListener('input', sync); sync();
        })();
        </script>
    </div></div>
    <div class="side">
        @if($track->exists)
            <div class="card">
                <h2 style="font-size:22px;margin-bottom:10px">{{ __('جلسات المسار') }}</h2>
                @forelse($sessions as $s)
                    <div class="card" style="background:var(--tint);padding:12px;margin-bottom:8px"><strong>{{ $s->title }}</strong><div class="muted" style="font-size:13px">{{ $s->starts_at->format('Y-m-d H:i') }}</div>
                        <a class="btn btn-light btn-sm" style="margin-top:6px" href="{{ route('trainer.edit', $s) }}">{{ __('تعديل') }}</a> <a class="btn btn-light btn-sm" style="margin-top:6px" href="{{ route('trainer.attendees', $s) }}">{{ __('المسجّلون') }}</a></div>
                @empty
                    <p class="muted">{{ __('لا جلسات بعد.') }}</p>
                @endforelse
                <a class="btn btn-sun btn-block" href="{{ route('trainer.create', ['track' => $track->id]) }}">＋ {{ __('أضف جلسة للمسار') }}</a>
            </div>
            @if($pending->isNotEmpty())
                <div class="card"><h2 style="font-size:22px;margin-bottom:10px">{{ __('دفعات بانتظار تأكيدك') }}</h2><div class="stack">@foreach($pending as $r)@include('trainer._pending', ['r' => $r])@endforeach</div></div>
            @endif
            <div class="card"><h2 style="font-size:22px;margin-bottom:10px">{{ __('المسجّلون') }} ({{ $members->count() }})</h2>
                @forelse($members as $m)<div class="muted" style="font-size:14px">{{ $m->user->name }} <span class="ltr">{{ $m->user->email }}</span></div>@empty<p class="muted">{{ __('لا مسجّلين بعد.') }}</p>@endforelse</div>
            <a class="btn btn-light btn-block" href="{{ route('tracks.show', $track) }}">{{ __('عرض الصفحة كما يراها المتدرّب') }}</a>
            @unless($locked)<form method="POST" action="{{ route('trainer.tracks.destroy', $track) }}" style="margin-top:10px" onsubmit="return confirm(@js(__('حذف هذا المسار؟')))">@csrf @method('DELETE')<button class="btn btn-danger btn-block" type="submit">{{ __('حذف المسار') }}</button></form>@endunless
        @else
            <div class="card tips-card">
                <h2 style="font-size:22px;margin-bottom:10px">{{ __('كيف يعمل المسار؟') }}</h2>
                <ol class="tips">
                    <li>{{ __('أنشئ المسار وحدّد سعره مرة واحدة.') }}</li>
                    <li>{{ __('أضف إليه جلسات من نموذج «تدريب جديد».') }}</li>
                    <li>{{ __('المتدرّب يسجّل مرة واحدة فيحجز كل الجلسات.') }}</li>
                    <li>{{ __('يحصل على شهادة عند حضور 70% من الجلسات.') }}</li>
                </ol>
            </div>
        @endif
    </div>
</div></div>
@endsection
