<article class="card t-card cat-{{ $training->category }}">
    <div class="t-cover {{ $training->cover_url ? 'has-img' : '' }}" @if($training->cover_url) style="background-image:url('{{ $training->cover_url }}')" @endif>
        <div class="t-date"><b>{{ $training->starts_at->format('j') }}</b><small>{{ $training->starts_at->translatedFormat('M') }}</small></div>
        <span class="t-cat">{{ $training->category_label }}</span>
    </div>
    <div class="t-body">
        <h3><a href="{{ route('trainings.show', $training) }}">{{ $training->title }}</a></h3>
        <div class="t-by">@include('partials.avatar', ['name' => $training->trainer->name]) <span>{{ $training->trainer->name }}</span></div>
        <div class="meta">
            <span>{{ $training->starts_at->format('H:i') }} · {{ $training->duration_minutes }} {{ __('دقيقة') }}</span>
            <span class="badge {{ $training->platform }}">{{ $training->platform_label }}</span>
            @if($training->isPaid())<span class="badge" style="background:#fff3d6;color:#7a4b00">{{ $training->priceLabel() }}</span>@endif
            @if(($training->pivot->status ?? null) === 'pending')<span class="badge" style="background:#fde8e8;color:#8a1c1c">{{ __('بانتظار تأكيد الدفع') }}</span>@endif
            @if($training->capacity)<span>{{ max(0, $training->capacity - ($training->attendees_count ?? 0)) > 0 ? __('متبقي ').max(0, $training->capacity - ($training->attendees_count ?? 0)).__(' مقعد') : __('اكتملت المقاعد') }}</span>@endif
        </div>
    </div>
</article>
