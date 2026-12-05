@extends('layouts.app')
@section('title', __('ملفي'))
@section('content')
<section class="page-head"><div class="container"><h1>{{ __('ملفي') }}</h1><p>{{ __('عرّف الآخرين بخبرتك. بريدك لا يظهر لأحد أبداً.') }}</p></div></section>
<div class="container pull-up"><div class="card" style="max-width:640px">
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
@endsection
