@extends('layouts.app')
@section('title', __('حجوزاتي'))
@section('content')
<section class="page-head"><div class="container"><h1>{{ __('حجوزاتي') }}</h1><p>{{ __('تدريباتك المحجوزة وروابط الانضمام إليها.') }}</p></div></section>
<div class="container pull-up">
    @if($trainings->isEmpty())
        <div class="card empty">{{ __('لم تحجز أي تدريب بعد.') }} <a href="{{ route('home') }}#trainings" style="color:var(--link);font-weight:800">{{ __('تصفّح التدريبات') }}</a></div>
    @else
        <div class="grid">
            @foreach($trainings as $training)
                @include('partials.training-card', ['training' => $training])
            @endforeach
        </div>
    @endif
</div>
@endsection
