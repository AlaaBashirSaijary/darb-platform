@extends('layouts.app')
@section('title', 'تحرير الدورة')
@section('content')
<section class="page-head"><div class="container"><a href="{{ route('trainer.courses') }}" style="color:#bfe3d5;font-weight:700">← دوراتي</a><h1>{{ $course->title }}</h1><p><a href="{{ route('courses.show', $course) }}" style="color:#fff;text-decoration:underline">معاينة صفحة الدورة</a></p></div></section>
<div class="container pull-up"><div class="layout-2">
    <div class="main">
        <div class="card">
            <h2 style="font-size:24px;margin-bottom:16px">إضافة درس</h2>
            <form class="form" method="POST" action="{{ route('trainer.lessons.store', $course) }}">
                @csrf
                @include('trainer._lesson-fields', ['lesson' => null])
                <button class="btn btn-primary" type="submit" style="align-self:flex-start">إضافة الدرس</button>
            </form>
        </div>
        @foreach($course->lessons as $l)
            <details class="card">
                <summary style="font-weight:800;cursor:pointer">{{ $l->position }}. {{ $l->title }}</summary>
                <form class="form" method="POST" action="{{ route('trainer.lessons.update', [$course, $l]) }}" style="margin-top:14px">
                    @csrf @method('PUT')
                    @include('trainer._lesson-fields', ['lesson' => $l])
                    <button class="btn btn-primary" type="submit" style="align-self:flex-start">حفظ</button>
                </form>
                <form method="POST" action="{{ route('trainer.lessons.destroy', [$course, $l]) }}" onsubmit="return confirm('حذف هذا الدرس؟')" style="margin-top:10px">@csrf @method('DELETE')<button class="btn btn-danger" type="submit">حذف الدرس</button></form>
            </details>
        @endforeach
    </div>
    <div class="side"><div class="card">
        <h2 style="font-size:22px;margin-bottom:14px">إعدادات الدورة</h2>
        <form class="form" method="POST" action="{{ route('trainer.courses.update', $course) }}">
            @csrf @method('PUT')
            @include('trainer._course-fields', ['course' => $course])
            <button class="btn btn-primary" type="submit" style="align-self:flex-start">حفظ</button>
        </form>
        <form method="POST" action="{{ route('trainer.courses.destroy', $course) }}" onsubmit="return confirm('حذف الدورة بكل دروسها؟')" style="margin-top:12px">@csrf @method('DELETE')<button class="btn btn-danger" type="submit">حذف الدورة</button></form>
    </div></div>
</div></div>
@endsection
