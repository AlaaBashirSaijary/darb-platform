@extends('layouts.app')
@section('title', 'غير مسموح')
@section('content')
<section class="page-head"><div class="container"><h1>غير مسموح بالدخول</h1><p>{{ $exception->getMessage() ?: 'ليست لديك صلاحية لهذه الصفحة.' }}</p></div></section>
<div class="container pull-up"><div class="card">
    @auth
        <p style="margin-bottom:14px">أنت مسجّل الدخول باسم <strong>{{ auth()->user()->name }}</strong> ({{ auth()->user()->isTrainer() ? 'مدرّب' : 'متدرّب' }}). صفحات المدرّب تتطلب حساب مدرّب هو صاحب التدريب.</p>
    @endauth
    <a class="btn btn-primary" href="{{ route('home') }}">العودة للرئيسية</a>
</div></div>
@endsection
