@extends('layouts.app')
@section('title', 'دوراتي')
@section('content')
<section class="page-head"><div class="container"><a href="{{ route('trainer.index') }}" style="color:#bfe3d5;font-weight:700">← لوحة المدرّب</a><h1>دوراتي</h1><p>أنشئ دورة وأضف دروسك بالفيديو والنص داخل المنصة.</p></div></section>
<div class="container pull-up"><div class="layout-2">
    <div class="main"><div class="card">
        <h2 style="font-size:24px;margin-bottom:16px">دورة جديدة</h2>
        <form class="form" method="POST" action="{{ route('trainer.courses.store') }}">
            @csrf
            @include('trainer._course-fields', ['course' => null])
            <button class="btn btn-primary" type="submit" style="align-self:flex-start">إنشاء الدورة</button>
        </form>
    </div></div>
    <div class="side"><div class="card">
        <h2 style="font-size:22px;margin-bottom:14px">دوراتي</h2>
        @forelse($courses as $c)
            <div class="card" style="background:var(--tint);padding:16px;margin-bottom:12px">
                <div style="font-weight:800">{{ $c->title }}</div>
                <div class="muted" style="font-size:14px">{{ $c->is_published ? 'منشورة' : 'مسودة' }} · {{ $c->lessons_count }} درس · {{ $c->students_count }} مسجّل</div>
                <a class="btn btn-primary" style="min-height:40px;padding:0 16px;margin-top:8px" href="{{ route('trainer.courses.edit', $c) }}">تحرير</a>
            </div>
        @empty
            <p class="muted">لا توجد دورات بعد.</p>
        @endforelse
    </div></div>
</div></div>
@endsection
