@extends('layouts.app')
@section('title', __('لوحة المدرّب'))
@section('content')
<section class="page-head"><div class="container"><h1>{{ __('لوحة المدرّب') }}</h1><p>{{ __('أنشئ تدريباً جديداً، والصق رابط Zoom أو Google Meet، وتابع جلساتك.') }}</p></div></section>
<div class="container pull-up">
    <div class="layout-2">
        <div class="main">
            <div class="card">
                <h2 style="font-size:26px;margin-bottom:20px">{{ __('تدريب جديد') }}</h2>
                @include('trainer._form', ['action' => route('trainer.store'), 'submit' => __('نشر التدريب')])
            </div>
        </div>
        <div class="side">
            <div class="card">
                <h2 style="font-size:22px;margin-bottom:14px">{{ __('جلساتي') }}</h2>
                @forelse($trainings as $t)
                    <div class="card" style="background:var(--tint);padding:16px;margin-bottom:12px">
                        <div style="font-weight:800">{{ $t->title }}</div>
                        <div class="muted" style="font-size:14px">{{ $t->starts_at->format('Y-m-d H:i') }} · {{ $t->platform_label }} · {{ $t->attendees_count }}{{ $t->capacity ? ' / '.$t->capacity : '' }} {{ __('مسجّل') }}</div>
                        <div style="display:flex;gap:8px;margin-top:8px;flex-wrap:wrap">
                            <a class="btn btn-light" style="min-height:40px;padding:0 16px" href="{{ route('trainings.show', $t) }}">{{ __('عرض') }}</a>
                            <a class="btn btn-primary" style="min-height:40px;padding:0 16px" href="{{ route('trainer.materials', $t) }}">{{ __('المواد') }}</a>
                            <a class="btn btn-light" style="min-height:40px;padding:0 16px" href="{{ route('trainer.attendees', $t) }}">{{ __('المسجّلون') }}</a>
                            <a class="btn btn-light" style="min-height:40px;padding:0 16px" href="{{ route('trainer.edit', $t) }}">{{ __('تعديل') }}</a>
                            <form method="POST" action="{{ route('trainer.destroy', $t) }}" onsubmit="return confirm(@js(__('حذف هذا التدريب؟')))">@csrf @method('DELETE')<button class="btn btn-danger" style="min-height:40px;padding:0 16px" type="submit">{{ __('حذف') }}</button></form>
                        </div>
                    </div>
                @empty
                    <p class="muted">{{ __('لم تنشر أي تدريب بعد.') }}</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
