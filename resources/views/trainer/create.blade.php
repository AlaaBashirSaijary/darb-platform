@extends('layouts.app')
@section('title', __('تدريب جديد'))
@section('content')
<section class="page-head"><div class="container"><h1>{{ __('تدريب جديد') }}</h1><p>{{ __('أضف غلافاً جذاباً، والصق رابط Zoom أو Google Meet، وانشر.') }}</p></div></section>
<div class="container pull-up">
    <div class="card" style="max-width:760px;margin-inline:auto">
        @include('trainer._form', ['action' => route('trainer.store'), 'submit' => __('نشر التدريب')])
    </div>
</div>
@endsection
