<article class="card t-card cat-{{ $c->category }}">
    <div class="t-cover {{ $c->cover_url ? 'has-img' : '' }}" @if($c->cover_url) style="background-image:url('{{ $c->cover_url }}')" @endif>
        <div class="t-date"><b>{{ $c->lessons_count }}</b><small>{{ __('درس') }}</small></div>
        <span class="t-cat">{{ $c->category_label }}</span>
    </div>
    <div class="t-body">
        <h3><a href="{{ route('courses.show', $c) }}">{{ $c->title }}</a></h3>
        <div class="t-by">@include('partials.avatar', ['name' => $c->trainer->name]) <span>{{ $c->trainer->name }}</span></div>
        <div class="meta"><span>{{ $c->students_count }} {{ __('مسجّل') }}</span></div>
    </div>
</article>
