@extends('layouts.app')
@section('title', __('تدريب جديد'))
@section('content')
<section class="page-head"><div class="container"><h1>{{ __('تدريب جديد') }}</h1><p>{{ __('أضف غلافاً جذاباً، والصق رابط Zoom أو Google Meet، وانشر.') }}</p></div></section>
<div class="container pull-up"><div class="layout-2">
    <div class="main"><div class="card">
        @include('trainer._form', ['action' => route('trainer.store'), 'submit' => __('نشر التدريب')])
    </div></div>
    <div class="side">
        <div class="card tips-card">
            <h2 style="font-size:20px;margin-bottom:10px">{{ __('نصائح لجلسة ناجحة') }}</h2>
            <ul class="tips">
                <li>{{ __('عنوان واضح يذكر النتيجة التي سيخرج بها المتدرّب.') }}</li>
                <li>{{ __('غلاف جذّاب يرفع نسبة الحجز بوضوح.') }}</li>
                <li>{{ __('بعد الجلسة أضف الملخص والمواد وأرسلها للمسجّلين.') }}</li>
                <li>{{ __('جلسات «درب» المباشرة تُثبت حضور المتدرّبين وتُصدر شهادات موثّقة.') }}</li>
            </ul>
        </div>
    </div>
</div></div>
@endsection
