@extends('layouts.app')
@section('title', $peer->name)
@section('content')
<section class="container dm-wrap">
    <div class="dm-top">
        <div><a class="muted" href="{{ route('messages.index') }}">{{ __('← الرسائل') }}</a>
            <h1>@if($peer->is_public)<a href="{{ route('people.show', $peer) }}">{{ $peer->name }}</a>@else{{ $peer->name }}@endif</h1></div>
        @if($iBlocked)
            <form method="POST" action="{{ route('messages.unblock', $peer) }}">@csrf @method('DELETE')<button class="btn btn-light btn-sm" type="submit">{{ __('إلغاء الحظر') }}</button></form>
        @else
            <form method="POST" action="{{ route('messages.block', $peer) }}" onsubmit="return confirm(@js(__('حظر هذا العضو؟')))">@csrf<button class="btn btn-danger btn-sm" type="submit">{{ __('حظر') }}</button></form>
        @endif
    </div>
    <div class="dm-log card" id="dm-log">
        @foreach($messages as $m)
            <div class="dm-msg {{ (int) $m->sender_id === (int) auth()->id() ? 'mine' : '' }}" data-id="{{ $m->id }}"><div dir="auto">{!! nl2br(e($m->body)) !!}</div><small>{{ $m->created_at->format('H:i') }}</small></div>
        @endforeach
        @if($messages->isEmpty())<p class="muted" id="dm-empty">{{ __('ابدأ المحادثة بأول رسالة.') }}</p>@endif
    </div>
    @if($canSend)
        <form class="dm-form" id="dm-form" method="POST" action="{{ route('messages.store', $peer) }}">@csrf
            <textarea class="input" id="dm-input" name="body" rows="2" maxlength="2000" placeholder="{{ __('اكتب رسالتك…') }}" required></textarea>
            <button class="btn btn-primary" type="submit">{{ __('إرسال') }}</button>
        </form>
        @error('body')<span class="error">{{ $message }}</span>@enderror
    @else
        <p class="muted">{{ $iBlocked ? __('حظرت هذا العضو.') : __('لا يمكن إرسال رسائل في هذه المحادثة.') }}</p>
    @endif
</section>
<script>
(function () {
    var log = document.getElementById('dm-log'), form = document.getElementById('dm-form');
    var csrf = document.querySelector('meta[name=csrf-token]').content;
    var last = Math.max(0, ...Array.from(log.querySelectorAll('[data-id]')).map(function (e) { return +e.dataset.id; }));
    log.scrollTop = log.scrollHeight;
    function add(m) {
        var empty = document.getElementById('dm-empty'); if (empty) empty.remove();
        var d = document.createElement('div'); d.className = 'dm-msg' + (m.mine ? ' mine' : ''); d.dataset.id = m.id;
        var b = document.createElement('div'); b.dir = 'auto'; b.style.whiteSpace = 'pre-wrap'; b.textContent = m.body;
        var t = document.createElement('small'); t.textContent = m.time; d.appendChild(b); d.appendChild(t); log.appendChild(d); last = Math.max(last, m.id);
    }
    function poll() {
        fetch(@js(route('messages.poll', $peer)) + '?after=' + last, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
            .then(function (r) { return r.ok ? r.json() : { messages: [] }; })
            .then(function (d) { var stick = log.scrollTop + log.clientHeight >= log.scrollHeight - 40; d.messages.forEach(add); if (stick && d.messages.length) log.scrollTop = log.scrollHeight; })
            .catch(function () {});
    }
    setInterval(function () { if (!document.hidden) poll(); }, 4000);
    if (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault(); var i = document.getElementById('dm-input'), v = i.value.trim(); if (!v) return; i.value = '';
            fetch(form.action, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify({ body: v }) })
                .then(function (r) { if (!r.ok) { i.value = v; throw 0; } poll(); }).catch(function () {});
        });
        document.getElementById('dm-input').addEventListener('keydown', function (e) { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); form.requestSubmit(); } });
    }
})();
</script>
@endsection
