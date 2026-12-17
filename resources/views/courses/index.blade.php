@extends('layouts.app')
@section('full_title', __('دورات أونلاين مجانية بالعربي بشهادة | درب'))
@section('description', __('دورات مجانية بالعربي في البرمجة والذكاء الاصطناعي وPrompt Engineering وتصميم المواقع HTML وCSS، مع شهادة إتمام من درب. ابدأ الآن وتعلّم في الوقت الذي يناسبك.'))
@section('content')
<section class="page-head"><div class="container"><h1>{{ __('الدورات المسجّلة') }}</h1><p>{{ __('تعلّم في الوقت الذي يناسبك: دروس مرتبة بالفيديو والنص والملفات.') }}</p></div></section>
<div class="container pull-up">
    <form method="GET" action="{{ route('courses.index') }}" class="form" style="flex-direction:row;gap:8px;margin-bottom:20px">
        <input class="input" style="flex:1" type="search" name="q" value="{{ $q }}" placeholder="{{ __('ابحث عن دورة...') }}" maxlength="100" aria-label="{{ __('بحث') }}">
        <button class="btn btn-primary" type="submit">{{ __('بحث') }}</button>
    </form>
    @if($courses->isEmpty())
        <div class="empty-state"><span class="ico">🎓</span><strong>{{ __('لا توجد دورات منشورة حالياً.') }}</strong><p>{{ __('ستظهر هنا الدورات المسجّلة فور نشرها.') }}</p><a class="btn btn-primary" href="{{ route('for-trainers') }}">{{ __('أنشئ دورتك') }}</a></div>
    @else
        <div class="grid">
            @foreach($courses as $c)
                @include('partials.course-card', ['c' => $c])
            @endforeach
        </div>
    @endif
</div>
@endsection
