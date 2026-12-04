@extends('layouts.app')
@section('title', __('غير مسموح'))
@section('content')
<section class="page-head"><div class="container"><h1>{{ __('غير مسموح بالدخول') }}</h1><p>{{ $exception->getMessage() ?: __('ليست لديك صلاحية لهذه الصفحة.') }}</p></div></section>
<div class="container pull-up"><div class="card">
    @auth
        <p style="margin-bottom:14px">{{ __('أنت مسجّل الدخول باسم') }} <strong>{{ auth()->user()->name }}</strong> ({{ auth()->user()->isTrainer() ? __('مدرّب') : __('متدرّب') }}{{ __('). صفحات المدرّب تتطلب حساب مدرّب هو صاحب التدريب.') }}</p>
    @endauth
    <a class="btn btn-primary" href="{{ route('home') }}">{{ __('العودة للرئيسية') }}</a>
</div></div>
@endsection
