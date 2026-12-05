@extends('layouts.app')
@section('title', __('مساراتي'))
@section('content')
<section class="page-head"><div class="container"><a href="{{ route('trainer.index') }}" style="color:#bfe3d5;font-weight:700">{{ __('← لوحة المدرّب') }}</a><h1>{{ __('مساراتي') }}</h1><p>{{ __('مسار = عدة جلسات مباشرة بحجز ودفع واحد وشهادة واحدة.') }}</p>
    <div style="margin-top:12px"><a class="btn btn-sun" href="{{ route('trainer.tracks.create') }}">＋ {{ __('مسار جديد') }}</a></div></div></section>
<div class="container pull-up"><div class="stack">
    @forelse($tracks as $t)
        <div class="card" style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:center">
            <div><strong>{{ $t->title }}</strong>
                <div class="meta"><span class="chip {{ $t->is_published ? 'chip-ok' : 'chip-muted' }}">{{ $t->is_published ? __('منشور') : __('مسودة') }}</span><span>{{ $t->sessions_count }} {{ __('جلسات') }}</span><span>{{ $t->members_count }} {{ __('مسجّل') }}</span>@if($t->pending_count)<strong style="color:#b3261e">{{ $t->pending_count }} {{ __('بانتظار تأكيد الدفع') }}</strong>@endif<span>{{ $t->priceLabel() }}</span></div></div>
            <div style="display:flex;gap:8px;flex-wrap:wrap"><a class="btn btn-light btn-sm" href="{{ route('trainer.tracks.edit', $t) }}">{{ __('إدارة') }}</a><a class="btn btn-light btn-sm" href="{{ route('tracks.show', $t) }}">{{ __('عرض') }}</a></div>
        </div>
    @empty
        <div class="empty-state"><span class="ico">🧭</span><strong>{{ __('لا مسارات بعد.') }}</strong><p>{{ __('اجمع عدة جلسات في مسار واحد بسعر واحد وشهادة واحدة.') }}</p><a class="btn btn-primary" href="{{ route('trainer.tracks.create') }}">＋ {{ __('مسار جديد') }}</a></div>
    @endforelse
</div></div>
@endsection
