@extends('layouts.app')
@section('title', __('ملفي'))
@section('content')
<section class="page-head"><div class="container"><h1>{{ __('ملفي') }}</h1><p>{{ __('عرّف الآخرين بخبرتك. بريدك لا يظهر لأحد أبداً.') }}</p></div></section>
<div class="container pull-up"><div class="layout-2"><div class="main"><div class="card">
    <form class="form" method="POST" action="{{ route('profile.update') }}">
        @csrf @method('PUT')
        <div class="field"><label for="name">{{ __('الاسم') }}</label><input class="input" id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="100">@error('name')<span class="error">{{ $message }}</span>@enderror</div>
        <div class="field"><label for="headline">{{ __('عنوانك المهني') }}</label><input class="input" id="headline" name="headline" value="{{ old('headline', $user->headline) }}" maxlength="120" placeholder="{{ __('مثال: مطوّرة ويب تحب التعليم') }}"></div>
        <div class="field"><label for="city">{{ __('المدينة') }}</label><input class="input" id="city" name="city" value="{{ old('city', $user->city) }}" maxlength="60"></div>
        <div class="field"><label for="bio">{{ __('نبذة') }}</label><textarea class="input" id="bio" name="bio" rows="4" maxlength="600">{{ old('bio', $user->bio) }}</textarea></div>
        <div class="field"><label style="font-weight:600"><input type="checkbox" name="is_public" value="1" @checked(old('is_public', $user->is_public))> {{ __('أظهر ملفي في دليل الأعضاء') }}</label><span class="hint">{{ __('يظهر الاسم والعنوان والمدينة والنبذة فقط.') }}</span></div>
        <div class="field"><label style="font-weight:600"><input type="checkbox" name="show_certificates" value="1" @checked(old('show_certificates', $user->show_certificates))> {{ __('اعرض شهاداتي الموثّقة في ملفي العام') }}</label><span class="hint">{{ __('تظهر عناوين الشهادات وتواريخها ورابط التحقق منها، فيمكنك مشاركة ملفك مع أصحاب العمل.') }}</span></div>
        <div class="field"><label style="font-weight:600"><input type="checkbox" name="accepts_messages" value="1" @checked(old('accepts_messages', $user->accepts_messages))> {{ __('اسمح للأعضاء بمراسلتي') }}</label><span class="hint">{{ __('يمكنك حظر أي عضو من صفحة المحادثة.') }}</span></div>
        <div class="field"><label style="font-weight:600"><input type="checkbox" name="notify_messages" value="1" @checked(old('notify_messages', $user->notify_messages))> {{ __('أرسل لي بريداً عند وصول رسالة جديدة') }}</label></div>
        <div style="display:flex;gap:8px;flex-wrap:wrap"><button class="btn btn-primary" type="submit">{{ __('حفظ') }}</button>@if($user->is_public)<a class="btn btn-light" href="{{ route('people.show', $user) }}">{{ __('عرض ملفي') }}</a>@endif</div>
    </form>
</div></div>
<div class="side">
    <div class="card trainer-card">
        <span class="avatar lg">{{ mb_substr($user->name, 0, 1) }}</span>
        <div><strong style="font-size:20px">{{ $user->name }}</strong><div class="muted" style="font-size:14px">{{ $user->role === 'trainer' ? __('مدرّب') : __('متدرّب') }}</div></div>
    </div>
    <div class="card tips-card">
        <h2 style="font-size:20px;margin-bottom:10px">{{ __('ملف مكتمل يزيد الثقة') }}</h2>
        <ul class="tips"><li>{{ __('أضف عنواناً مهنياً ونبذة قصيرة.') }}</li><li>{{ __('اعرض شهاداتك الموثّقة ليراها أصحاب العمل.') }}</li><li>{{ __('بريدك لا يظهر لأحد أبداً.') }}</li></ul>
    </div>
    <a class="btn btn-light btn-block" href="{{ route('mine') }}">{{ __('حجوزاتي') }}</a>
    <a class="btn btn-light btn-block" href="{{ route('security') }}">{{ __('الأمان والتحقق بخطوتين') }}</a>
</div></div></div>
@endsection
