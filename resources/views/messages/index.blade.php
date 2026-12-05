@extends('layouts.app')
@section('title', __('الرسائل'))
@section('content')
<section class="page-head"><div class="container"><h1>{{ __('الرسائل') }}</h1><p>{{ __('محادثاتك الخاصة مع المدرّبين والأعضاء.') }}</p></div></section>
<div class="container pull-up">
    <div class="stack" style="max-width:720px;margin-inline:auto">
        @forelse($threads as $t)
            <a class="card dm-thread {{ $t['unread'] ? 'is-unread' : '' }}" href="{{ route('messages.show', $t['peer']) }}">
                @include('partials.avatar', ['name' => $t['peer']->name])
                <div class="dm-thread-main">
                    <strong>{{ $t['peer']->name }}</strong>
                    <span class="muted dm-preview">{{ $t['mine'] ? __('أنت:').' ' : '' }}{{ \Illuminate\Support\Str::limit($t['last']->body, 80) }}</span>
                </div>
                <div class="dm-meta"><small class="muted">{{ $t['last']->created_at->diffForHumans() }}</small>@if($t['unread'])<span class="dm-badge">{{ $t['unread'] }}</span>@endif</div>
            </a>
        @empty
            <div class="empty-state"><span class="ico">✉</span><strong>{{ __('لا محادثات بعد.') }}</strong><p>{{ __('زر ملف أي عضو أو مدرّب وأرسل له رسالة.') }}</p><a class="btn btn-primary" href="{{ route('people.index') }}">{{ __('تصفّح الأعضاء') }}</a></div>
        @endforelse
    </div>
</div>
@endsection
