@extends('layouts.app')
@section('title', 'غير متصل')
@section('content')
<div class="container section" style="max-width:560px;text-align:center">
    <div class="card"><h1 style="font-size:30px;margin-bottom:10px">أنت غير متصل بالإنترنت</h1><p class="muted" style="margin-bottom:20px">تحقق من اتصالك ثم أعد المحاولة.</p><a class="btn btn-primary" href="{{ route('home') }}">إعادة المحاولة</a></div>
</div>
@endsection
