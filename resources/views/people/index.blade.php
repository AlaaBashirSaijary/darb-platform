@extends('layouts.app')
@section('title', __('الأعضاء'))
@section('description', __('دليل أعضاء درب: مدرّبون ومتدرّبون يشاركون خبراتهم. تعرّف وتابع وراسل.'))
@section('content')
<section class="page-head"><div class="container"><h1>{{ __('أعضاء درب') }}</h1><p>{{ __('تعرّف على مدرّبين ومتدرّبين يشاركونك الاهتمام، وتابع من يلهمك.') }}</p></div></section>
<div class="container pull-up">
    <form method="GET" action="{{ route('people.index') }}" class="form" style="flex-direction:row;gap:8px;flex-wrap:wrap;margin-bottom:20px">
        <input class="input" style="flex:1 1 220px" type="search" name="q" value="{{ $q }}" placeholder="{{ __('ابحث بالاسم أو المجال أو المدينة...') }}" maxlength="100" aria-label="{{ __('بحث') }}">
        <select class="input" style="flex:0 1 150px" name="role" aria-label="{{ __('النوع') }}"><option value="">{{ __('الكل') }}</option><option value="trainer" @selected($role === 'trainer')>{{ __('مدرّبون') }}</option><option value="trainee" @selected($role === 'trainee')>{{ __('متدرّبون') }}</option></select>
        <button class="btn btn-primary" type="submit">{{ __('بحث') }}</button>
    </form>
    @if($people->isEmpty())
        <div class="empty-state"><span class="ico">👥</span><strong>{{ __('لا يوجد أعضاء مطابقون بعد.') }}</strong><p>{{ __('كن من أوائل الأعضاء الظاهرين: فعّل «أظهر ملفي في دليل الأعضاء» من صفحة ملفي.') }}</p><a class="btn btn-primary" href="{{ route('profile.edit') }}">{{ __('عدّل ملفي') }}</a></div>
    @else
        <div class="grid sm">
            @foreach($people as $p)
                <{{ $p->is_public ? 'a' : 'div' }} class="card person" @if($p->is_public) href="{{ route('people.show', $p) }}" @endif>
                    @include('partials.avatar', ['name' => $p->name, 'size' => 'lg'])
                    <div>
                        <h3>{{ $p->name }}</h3>
                        <p class="muted" style="font-size:14px">{{ $p->role === 'trainer' ? __('مدرّب') : __('متدرّب') }}@if($p->city) · {{ $p->city }}@endif</p>
                        @if($p->headline)<p class="muted">{{ $p->headline }}</p>@endif
                    </div>
                </{{ $p->is_public ? 'a' : 'div' }}>
            @endforeach
        </div>
        <div style="margin-top:20px">{{ $people->links() }}</div>
    @endif
</div>
@endsection
