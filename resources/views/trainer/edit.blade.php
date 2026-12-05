@extends('layouts.app')
@section('title', __('تعديل التدريب'))
@section('content')
<section class="page-head"><div class="container"><a href="{{ route('trainer.index') }}" style="color:#bfe3d5;font-weight:700">{{ __('← لوحة المدرّب') }}</a><h1>{{ __('تعديل:') }} {{ $training->title }}</h1></div></section>
<div class="container pull-up"><div class="layout-2">
    <div class="main"><div class="card">
        @include('trainer._form', ['action' => route('trainer.update', $training), 'submit' => __('حفظ التعديلات')])
    </div></div>
    <div class="side">
        <div class="card"><h2 style="font-size:20px;margin-bottom:12px">{{ __('إجراءات سريعة') }}</h2>
            <div class="stack">
                <a class="btn btn-light btn-block" href="{{ route('trainer.materials', $training) }}">{{ __('المواد والملخص') }}</a>
                <a class="btn btn-light btn-block" href="{{ route('trainer.attendees', $training) }}">{{ __('المسجّلون') }}</a>
                <a class="btn btn-light btn-block" href="{{ route('trainings.show', $training) }}">{{ __('عرض الصفحة كما يراها المتدرّب') }}</a>
            </div>
        </div>
        <div class="card tips-card"><h2 style="font-size:20px;margin-bottom:10px">{{ __('نصائح لجلسة ناجحة') }}</h2>
            <ul class="tips"><li>{{ __('عنوان واضح يذكر النتيجة التي سيخرج بها المتدرّب.') }}</li><li>{{ __('بعد الجلسة أضف الملخص والمواد وأرسلها للمسجّلين.') }}</li></ul></div>
    </div>
</div></div>
@endsection
