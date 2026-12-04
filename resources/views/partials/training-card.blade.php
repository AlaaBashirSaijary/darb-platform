<article class="card t-card">
    <div class="t-top">
        <span class="badge {{ $training->platform }}">{{ $training->platform_label }}</span>
        <span>{{ $training->category_label }}</span>
    </div>
    <h3><a href="{{ route('trainings.show', $training) }}">{{ $training->title }}</a></h3>
    <p class="muted">{{ __('مع') }} {{ $training->trainer->name }}</p>
    <div class="meta">
        <span><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M3 10h18"/></svg>{{ $training->starts_at->translatedFormat('l j F') }}</span>
        <span><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>{{ $training->starts_at->format('H:i') }} · {{ $training->duration_minutes }} {{ __('دقيقة') }}</span>
    </div>
    @if($training->capacity)<p class="muted" style="font-size:14px">{{ max(0, $training->capacity - ($training->attendees_count ?? 0)) > 0 ? __('متبقي ').max(0, $training->capacity - ($training->attendees_count ?? 0)).__(' مقعد') : __('اكتملت المقاعد') }}</p>@endif
    <a href="{{ route('trainings.show', $training) }}" class="btn btn-dark btn-block" style="margin-top:6px">{{ __('التفاصيل والحجز') }}</a>
</article>
