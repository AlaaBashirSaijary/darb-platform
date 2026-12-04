@extends('layouts.app')
@section('title', __('المسجّلون'))
@section('content')
<section class="page-head"><div class="container"><a href="{{ route('trainer.index') }}" style="color:#bfe3d5;font-weight:700">{{ __('← لوحة المدرّب') }}</a><h1>{{ __('المسجّلون:') }} {{ $training->title }}</h1><p>{{ $attendees->count() }}{{ $training->capacity ? __(' من ').$training->capacity : '' }} {{ __('مسجّل.') }}@if($pending->isNotEmpty()) · {{ $pending->count() }} {{ __('بانتظار تأكيد الدفع') }}@endif</p></div></section>
<div class="container pull-up"><div class="card">
    @if($pending->isNotEmpty())
        <h2 style="font-size:22px;margin-bottom:10px">{{ __('دفعات بانتظار تأكيدك') }}</h2>
        <div class="stack" style="margin-bottom:22px">
            @foreach($pending as $r)
                @include('trainer._pending', ['r' => $r])
            @endforeach
        </div>
    @endif
    @if($attendees->isEmpty())
        <p class="muted">{{ __('لا يوجد مسجّلون مؤكَّدون بعد.') }}</p>
    @else
        <a class="btn btn-primary" href="{{ route('trainer.attendees.csv', $training) }}" style="margin-bottom:16px">{{ __('تنزيل القائمة (CSV)') }}</a>
        <div class="stack">
            @foreach($attendees as $u)
                <div class="card" style="padding:14px;background:var(--tint)"><strong>{{ $u->name }}</strong> <span class="muted ltr">{{ $u->email }}</span>
                    @if((float) $u->pivot->amount > 0)
                        <form method="POST" action="{{ route('trainer.payments.reject', $u->pivot->id) }}" style="margin-top:8px" onsubmit="return confirm(@js(__('اضغط فقط بعد إعادة المبلغ للمتدرّب فعلاً.')))">@csrf<input type="hidden" name="reason" value="{{ __('تمّ إرجاع المبلغ للمتدرّب وأُلغي حجزه.') }}"><button class="btn btn-light btn-sm" type="submit">{{ __('استرداد وإلغاء الحجز') }}</button> <a href="{{ route('refunds') }}" target="_blank" class="muted" style="font-size:13px;text-decoration:underline">{{ __('سياسة الاسترداد') }}</a></form>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
    <p class="muted" style="margin-top:16px;font-size:14px">{{ __('البيانات للاستخدام التدريبي فقط، ولا تشاركها مع أي طرف آخر.') }}</p>
</div></div>
@endsection
