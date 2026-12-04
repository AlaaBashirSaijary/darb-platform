@extends('layouts.app')
@section('title', __('أُوقفت إشعارات الرسائل'))
@section('content')
<section class="page-head"><div class="container"><h1>{{ __('أُوقفت إشعارات الرسائل') }}</h1><p>{{ __('لن نرسل لك بريداً عند وصول رسائل جديدة. يمكنك إعادة تفعيلها من صفحة «ملفي».') }}</p></div></section>
<div class="container pull-up"><div class="card"><a class="btn btn-primary" href="{{ route('home') }}">{{ __('العودة للرئيسية') }}</a></div></div>
@endsection
