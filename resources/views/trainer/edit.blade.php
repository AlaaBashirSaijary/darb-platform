@extends('layouts.app')
@section('title', __('تعديل التدريب'))
@section('content')
<section class="page-head"><div class="container"><a href="{{ route('trainer.index') }}" style="color:#bfe3d5;font-weight:700">{{ __('← لوحة المدرّب') }}</a><h1>{{ __('تعديل:') }} {{ $training->title }}</h1></div></section>
<div class="container pull-up"><div class="card">
    @include('trainer._form', ['action' => route('trainer.update', $training), 'submit' => __('حفظ التعديلات')])
</div></div>
@endsection
