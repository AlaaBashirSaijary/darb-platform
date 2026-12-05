@php($isTrack = $r instanceof \App\Models\TrackEnrollment)
<div class="card" style="padding:14px;background:#fff8e6">
    <strong>{{ $r->user->name }}</strong> <span class="muted ltr">{{ $r->user->email }}</span>
    @if($isTrack)<div class="muted" style="font-size:14px">{{ __('مسار:') }} {{ $r->track->title }}</div>@elseif(isset($showTraining))<div class="muted" style="font-size:14px">{{ $r->training->title }}</div>@endif
    <div style="margin-top:6px">{{ __('المبلغ:') }} <strong>{{ rtrim(rtrim(number_format((float) $r->amount, 2, '.', ''), '0'), '.') }} {{ $r->currency }}</strong>
        @if($r->payment_ref) · {{ __('رقم العملية:') }} <span class="ltr">{{ $r->payment_ref }}</span>@endif
        @if($r->proof_key) · <a href="{{ route($isTrack ? 'enrollments.proof' : 'registrations.proof', $r) }}" target="_blank" rel="noopener" style="color:var(--blue);text-decoration:underline">{{ __('عرض الإيصال') }}</a>@endif</div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:10px;align-items:center">
        <form method="POST" action="{{ route($isTrack ? 'trainer.enrollments.confirm' : 'trainer.payments.confirm', $r) }}">@csrf<button class="btn btn-primary btn-sm" type="submit">{{ __('وصل المبلغ — أكّد') }}</button></form>
        <form method="POST" action="{{ route($isTrack ? 'trainer.enrollments.reject' : 'trainer.payments.reject', $r) }}" style="display:flex;gap:6px;flex-wrap:wrap">@csrf<input class="input" name="reason" maxlength="200" placeholder="{{ __('سبب الرفض (اختياري)') }}" style="min-width:180px"><button class="btn btn-danger btn-sm" type="submit">{{ __('لم يصل — ارفض') }}</button></form>
    </div>
</div>
