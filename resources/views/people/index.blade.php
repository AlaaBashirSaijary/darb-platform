@extends('layouts.app')
@section('title', 'الأعضاء')
@section('content')
<section class="page-head"><div class="container"><h1>أعضاء درب</h1><p>تعرّف على مدرّبين ومتدرّبين يشاركونك الاهتمام، وتابع من يلهمك.</p></div></section>
<div class="container pull-up">
    <form method="GET" action="{{ route('people.index') }}" class="form" style="flex-direction:row;gap:8px;flex-wrap:wrap;margin-bottom:20px">
        <input class="input" style="flex:1 1 220px" type="search" name="q" value="{{ $q }}" placeholder="ابحث بالاسم أو المجال أو المدينة..." maxlength="100" aria-label="بحث">
        <select class="input" style="flex:0 1 150px" name="role" aria-label="النوع"><option value="">الكل</option><option value="trainer" @selected($role === 'trainer')>مدرّبون</option><option value="trainee" @selected($role === 'trainee')>متدرّبون</option></select>
        <button class="btn btn-primary" type="submit">بحث</button>
    </form>
    @if($people->isEmpty())
        <div class="card empty">لا يوجد أعضاء مطابقون بعد.</div>
    @else
        <div class="grid sm">
            @foreach($people as $p)
                <a class="card" href="{{ route('people.show', $p) }}">
                    <span class="badge {{ $p->role === 'trainer' ? 'meet' : 'recording' }}">{{ $p->role === 'trainer' ? 'مدرّب' : 'متدرّب' }}</span>
                    <h3 style="margin-top:10px">{{ $p->name }}</h3>
                    @if($p->headline)<p class="muted">{{ $p->headline }}</p>@endif
                    @if($p->city)<p class="muted" style="font-size:14px">{{ $p->city }}</p>@endif
                </a>
            @endforeach
        </div>
    @endif
</div>
@endsection
