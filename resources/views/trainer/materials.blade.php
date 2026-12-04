@extends('layouts.app')
@section('title', 'مواد التدريب')
@section('content')
<section class="page-head">
    <div class="container">
        <a href="{{ route('trainer.index') }}" style="color:#bfe3d5;font-weight:700">← لوحة المدرّب</a>
        <h1>مواد: {{ $training->title }}</h1>
        <p>أضف تسجيل الجلسة والملفات والملخص ليصل إليها {{ $attendeesCount }} مسجّل، خصوصاً من فاتتهم الجلسة.</p>
    </div>
</section>
<div class="container pull-up">
    <div class="layout-2">
        <div class="main">
            <div class="card">
                <h2 style="font-size:24px;margin-bottom:6px">إضافة مادة</h2>
                <p class="muted" style="margin-bottom:18px">ارفع الملف على خدمة تخزين (Google Drive أو YouTube بخاصية «غير مدرج» أو تسجيل Zoom السحابي) ثم الصق الرابط هنا. اجعل الرابط متاحاً لمن لديه الرابط.</p>
                <form class="form" method="POST" action="{{ route('trainer.resources.store', $training) }}">
                    @csrf
                    <div class="field">
                        <span class="label">النوع</span>
                        <div class="radio-pills">
                            @foreach(\App\Models\TrainingResource::TYPES as $k => $l)
                                <label><input type="radio" name="type" value="{{ $k }}" @checked(old('type', 'recording') === $k)><span>{{ $l }}</span></label>
                            @endforeach
                        </div>
                        @error('type')<span class="error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field"><label for="title">العنوان</label><input class="input" id="title" name="title" value="{{ old('title') }}" required maxlength="150" placeholder="مثال: تسجيل الجلسة كاملة">@error('title')<span class="error">{{ $message }}</span>@enderror</div>
                    <div class="field"><label for="url">الرابط</label><input class="input ltr" type="url" id="url" name="url" value="{{ old('url') }}" required placeholder="https://...">@error('url')<span class="error">{{ $message }}</span>@enderror</div>
                    <button class="btn btn-primary" type="submit" style="align-self:flex-start">إضافة</button>
                </form>
            </div>

            <div class="card">
                <h2 style="font-size:24px;margin-bottom:6px">ملخص الجلسة</h2>
                <p class="muted" style="margin-bottom:14px">نقاط رئيسية يقرؤها من فاتته الجلسة في دقيقتين.</p>
                <form class="form" method="POST" action="{{ route('trainer.summary', $training) }}">
                    @csrf @method('PUT')
                    <div class="field">
                        <label class="sr-only" for="summary">الملخص</label>
                        <textarea class="input" id="summary" name="summary" rows="8" maxlength="5000">{{ old('summary', $training->summary) }}</textarea>
                        @error('summary')<span class="error">{{ $message }}</span>@enderror
                    </div>
                    <button class="btn btn-dark" type="submit" style="align-self:flex-start">حفظ الملخص</button>
                </form>
            </div>
        </div>

        <div class="side">
            <div class="card">
                <h2 style="font-size:22px;margin-bottom:14px">المواد الحالية</h2>
                @forelse($training->resources as $r)
                    <div class="card" style="background:var(--tint);padding:14px;margin-bottom:10px">
                        <span class="badge zoom" style="margin-bottom:6px">{{ $r->type_label }}</span>
                        <div style="font-weight:800">{{ $r->title }}</div>
                        <div style="display:flex;gap:8px;margin-top:8px;flex-wrap:wrap">
                            <a class="btn btn-light" style="min-height:40px;padding:0 16px" href="{{ $r->url }}" target="_blank" rel="noopener noreferrer nofollow">فتح</a>
                            <form method="POST" action="{{ route('trainer.resources.destroy', [$training, $r]) }}" onsubmit="return confirm('حذف هذه المادة؟')">@csrf @method('DELETE')<button class="btn btn-danger" style="min-height:40px;padding:0 16px" type="submit">حذف</button></form>
                        </div>
                    </div>
                @empty
                    <p class="muted">لم تُضف أي مادة بعد.</p>
                @endforelse
            </div>
            <a class="btn btn-light btn-block" href="{{ route('trainings.show', $training) }}">عرض الصفحة كما يراها المتدرّب</a>
        </div>
    </div>
</div>
@endsection
