@php($full = $t->capacity && $t->attendees_count >= $t->capacity)
<div class="session-row">
    <div class="session-thumb cat-{{ $t->category }} {{ $t->cover_url ? 'has-img' : '' }}" @if($t->cover_url) style="background-image:url('{{ $t->cover_url }}')" @endif>
        <b>{{ $t->starts_at->format('j') }}</b><small>{{ $t->starts_at->translatedFormat('M') }}</small>
    </div>
    <div class="session-main">
        <h3><a href="{{ route('trainings.show', $t) }}">{{ $t->title }}</a></h3>
        <div class="meta">
            <span>{{ $t->starts_at->format('H:i') }} · {{ $t->duration_minutes }} {{ __('دقيقة') }}</span>
            <span class="badge {{ $t->platform }}">{{ $t->platform_label }}</span>
            @if($t->hasEnded())<span class="chip chip-muted">{{ __('انتهى') }}</span>
            @elseif($full)<span class="chip chip-warn">{{ __('اكتملت المقاعد') }}</span>
            @else<span class="chip chip-ok">{{ __('مفتوح للحجز') }}</span>@endif
        </div>
        <div class="seat-line"><span>{{ $t->attendees_count }}{{ $t->capacity ? ' / '.$t->capacity : '' }} {{ __('مسجّل') }}@if(($t->pending_count ?? 0) > 0) · <strong style="color:#b3261e">{{ $t->pending_count }} {{ __('بانتظار تأكيد الدفع') }}</strong>@endif</span>
            @if($t->capacity)<div class="progress"><i style="width:{{ min(100, round($t->attendees_count / $t->capacity * 100)) }}%"></i></div>@endif
        </div>
    </div>
    <div class="session-actions">
        @if($t->platform === 'darb' && ! $t->hasEnded())<a class="btn btn-sun btn-sm" href="{{ route('live.room', $t) }}">{{ $t->isLiveNow() ? '🔴 '.__('العودة للبث') : __('ابدأ البث') }}</a>@endif
        <a class="btn btn-primary btn-sm" href="{{ route('trainer.materials', $t) }}">{{ __('المواد') }}</a>
        <a class="btn btn-light btn-sm" href="{{ route('trainer.attendees', $t) }}">{{ __('المسجّلون') }}</a>
        <a class="btn btn-light btn-sm" href="{{ route('trainer.edit', $t) }}">{{ __('تعديل') }}</a>
        <form method="POST" action="{{ route('trainer.destroy', $t) }}" onsubmit="return confirm(@js(__('حذف هذا التدريب؟')))">@csrf @method('DELETE')<button class="btn btn-danger btn-sm" type="submit">{{ __('حذف') }}</button></form>
    </div>
</div>
