@extends('layouts.app')
@section('title', 'المسجّلون')
@section('content')
<section class="page-head"><div class="container"><a href="{{ route('trainer.index') }}" style="color:#bfe3d5;font-weight:700">← لوحة المدرّب</a><h1>المسجّلون: {{ $training->title }}</h1><p>{{ $attendees->count() }}{{ $training->capacity ? ' من '.$training->capacity : '' }} مسجّل.</p></div></section>
<div class="container pull-up"><div class="card">
    @if($attendees->isEmpty())
        <p class="muted">لا يوجد مسجّلون بعد.</p>
    @else
        <a class="btn btn-primary" href="{{ route('trainer.attendees.csv', $training) }}" style="margin-bottom:16px">تنزيل القائمة (CSV)</a>
        <div class="stack">
            @foreach($attendees as $u)
                <div class="card" style="padding:14px;background:var(--tint)"><strong>{{ $u->name }}</strong> <span class="muted ltr">{{ $u->email }}</span></div>
            @endforeach
        </div>
    @endif
    <p class="muted" style="margin-top:16px;font-size:14px">البيانات للاستخدام التدريبي فقط، ولا تشاركها مع أي طرف آخر.</p>
</div></div>
@endsection
