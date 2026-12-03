@extends('layouts.app')
@section('title', 'لوحة المدرّب')
@section('content')
<section class="page-head"><div class="container"><h1>لوحة المدرّب</h1><p>أنشئ تدريباً جديداً، والصق رابط Zoom أو Google Meet، وتابع جلساتك.</p></div></section>
<div class="container pull-up">
    <div class="layout-2">
        <div class="main">
            <div class="card">
                <h2 style="font-size:26px;margin-bottom:20px">تدريب جديد</h2>
                <form class="form" method="POST" action="{{ route('trainer.store') }}">
                    @csrf
                    <div class="field"><label for="title">عنوان التدريب</label><input class="input" id="title" name="title" value="{{ old('title') }}" required maxlength="150">@error('title')<span class="error">{{ $message }}</span>@enderror</div>
                    <div class="field"><label for="description">وصف مختصر</label><textarea class="input" id="description" name="description" rows="3" maxlength="2000">{{ old('description') }}</textarea>@error('description')<span class="error">{{ $message }}</span>@enderror</div>
                    <div class="field">
                        <label for="category">المجال</label>
                        <select class="input" id="category" name="category">
                            @foreach(\App\Models\Training::CATEGORIES as $k => $l)<option value="{{ $k }}" @selected(old('category') === $k)>{{ $l }}</option>@endforeach
                        </select>
                    </div>
                    <div class="row">
                        <div class="field"><label for="starts_at">التاريخ والوقت</label><input class="input" type="datetime-local" id="starts_at" name="starts_at" value="{{ old('starts_at') }}" required>@error('starts_at')<span class="error">{{ $message }}</span>@enderror</div>
                        <div class="field"><label for="duration_minutes">المدة (دقيقة)</label><input class="input" type="number" id="duration_minutes" name="duration_minutes" value="{{ old('duration_minutes', 60) }}" min="15" max="480" required>@error('duration_minutes')<span class="error">{{ $message }}</span>@enderror</div>
                    </div>
                    <div class="field">
                        <span class="label">منصة اللقاء</span>
                        <div class="radio-pills">
                            @foreach(\App\Models\Training::PLATFORMS as $k => $l)
                                <label><input type="radio" name="platform" value="{{ $k }}" @checked(old('platform', 'zoom') === $k)><span>{{ $l }}</span></label>
                            @endforeach
                        </div>
                        @error('platform')<span class="error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field">
                        <label for="meeting_url">رابط الاجتماع</label>
                        <input class="input ltr" type="url" id="meeting_url" name="meeting_url" value="{{ old('meeting_url') }}" placeholder="https://zoom.us/j/... أو https://meet.google.com/..." required>
                        <span class="hint">أنشئ الاجتماع من حسابك على المنصة ثم الصق رابطه؛ لا يراه إلا المسجّلون.</span>
                        @error('meeting_url')<span class="error">{{ $message }}</span>@enderror
                    </div>
                    <button class="btn btn-primary" type="submit" style="align-self:flex-start">نشر التدريب</button>
                </form>
            </div>
        </div>
        <div class="side">
            <div class="card">
                <h2 style="font-size:22px;margin-bottom:14px">جلساتي</h2>
                @forelse($trainings as $t)
                    <div class="card" style="background:#f8f7ff;padding:16px;margin-bottom:12px">
                        <div style="font-weight:800">{{ $t->title }}</div>
                        <div class="muted" style="font-size:14px">{{ $t->starts_at->format('Y-m-d H:i') }} · {{ $t->platform_label }} · {{ $t->attendees_count }} مسجّل</div>
                        <div style="display:flex;gap:8px;margin-top:8px;flex-wrap:wrap">
                            <a class="btn btn-light" style="min-height:40px;padding:0 16px" href="{{ route('trainings.show', $t) }}">عرض</a>
                            <a class="btn btn-primary" style="min-height:40px;padding:0 16px" href="{{ route('trainer.materials', $t) }}">المواد</a>
                            <form method="POST" action="{{ route('trainer.destroy', $t) }}" onsubmit="return confirm('حذف هذا التدريب؟')">@csrf @method('DELETE')<button class="btn btn-danger" style="min-height:40px;padding:0 16px" type="submit">حذف</button></form>
                        </div>
                    </div>
                @empty
                    <p class="muted">لم تنشر أي تدريب بعد.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
