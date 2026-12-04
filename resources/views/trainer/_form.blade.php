<form class="form" method="POST" action="{{ $action }}">
    @csrf
    @isset($training) @method('PUT') @endisset
    <div class="field"><label for="title">عنوان التدريب</label><input class="input" id="title" name="title" value="{{ old('title', $training->title ?? '') }}" required maxlength="150">@error('title')<span class="error">{{ $message }}</span>@enderror</div>
    <div class="field"><label for="description">وصف مختصر</label><textarea class="input" id="description" name="description" rows="3" maxlength="2000">{{ old('description', $training->description ?? '') }}</textarea>@error('description')<span class="error">{{ $message }}</span>@enderror</div>
    <div class="field">
        <label for="category">المجال</label>
        <select class="input" id="category" name="category">
            @foreach(\App\Models\Training::CATEGORIES as $k => $l)<option value="{{ $k }}" @selected(old('category', $training->category ?? 'skills') === $k)>{{ $l }}</option>@endforeach
        </select>
    </div>
    <div class="row">
        <div class="field"><label for="starts_at">التاريخ والوقت</label><input class="input" type="datetime-local" id="starts_at" name="starts_at" value="{{ old('starts_at', isset($training) ? $training->starts_at->format('Y-m-d\\TH:i') : '') }}" required>@error('starts_at')<span class="error">{{ $message }}</span>@enderror</div>
        <div class="field"><label for="duration_minutes">المدة (دقيقة)</label><input class="input" type="number" id="duration_minutes" name="duration_minutes" value="{{ old('duration_minutes', $training->duration_minutes ?? 60) }}" min="15" max="480" required>@error('duration_minutes')<span class="error">{{ $message }}</span>@enderror</div>
    </div>
    <div class="field"><label for="capacity">عدد المقاعد (اختياري)</label><input class="input" type="number" id="capacity" name="capacity" value="{{ old('capacity', $training->capacity ?? '') }}" min="1" max="1000" placeholder="اتركه فارغاً لعدد غير محدود"><span class="hint">عند اكتمال المقاعد يتوقف الحجز تلقائياً.</span>@error('capacity')<span class="error">{{ $message }}</span>@enderror</div>
    <div class="field">
        <span class="label">منصة اللقاء</span>
        <div class="radio-pills">
            @foreach(\App\Models\Training::PLATFORMS as $k => $l)
                <label><input type="radio" name="platform" value="{{ $k }}" @checked(old('platform', $training->platform ?? 'zoom') === $k)><span>{{ $l }}</span></label>
            @endforeach
        </div>
        @error('platform')<span class="error">{{ $message }}</span>@enderror
    </div>
    <div class="field">
        <label for="meeting_url">رابط الاجتماع</label>
        <input class="input ltr" type="url" id="meeting_url" name="meeting_url" value="{{ old('meeting_url', $training->meeting_url ?? '') }}" placeholder="https://zoom.us/j/... أو https://meet.google.com/..." required>
        <span class="hint">أنشئ الاجتماع من حسابك على المنصة ثم الصق رابطه؛ لا يراه إلا المسجّلون.</span>
        @error('meeting_url')<span class="error">{{ $message }}</span>@enderror
    </div>
    <button class="btn btn-primary" type="submit" style="align-self:flex-start">{{ $submit }}</button>
</form>