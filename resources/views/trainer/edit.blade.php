@extends('layouts.app')
@section('title', 'تعديل التدريب')
@section('content')
<section class="page-head"><div class="container"><a href="{{ route('trainer.index') }}" style="color:#d9d3ff;font-weight:700">← لوحة المدرّب</a><h1>تعديل: {{ $training->title }}</h1></div></section>
<div class="container pull-up"><div class="card">
    @include('trainer._form', ['action' => route('trainer.update', $training), 'submit' => 'حفظ التعديلات'])
</div></div>
@endsection
