<form class="form" method="POST" action="{{ $action }}" enctype="multipart/form-data">
    @csrf
    @isset($training) @method('PUT') @endisset
    @include('partials.cover-field', ['model' => $training ?? null])
    <div class="field"><label for="title">{{ __('عنوان التدريب') }}</label><input class="input" id="title" name="title" value="{{ old('title', $training->title ?? '') }}" required maxlength="150">@error('title')<span class="error">{{ $message }}</span>@enderror</div>
    <div class="field"><label for="description">{{ __('وصف مختصر') }}</label><textarea class="input" id="description" name="description" rows="3" maxlength="2000">{{ old('description', $training->description ?? '') }}</textarea>@error('description')<span class="error">{{ $message }}</span>@enderror</div>
    <div class="field">
        <label for="category">{{ __('المجال') }}</label>
        <select class="input" id="category" name="category">
            @foreach(\App\Models\Training::CATEGORIES as $k => $l)<option value="{{ $k }}" @selected(old('category', $training->category ?? 'skills') === $k)>{{ __($l) }}</option>@endforeach
        </select>
    </div>
    <div class="row">
        <div class="field"><label for="starts_at">{{ __('التاريخ والوقت') }}</label><input class="input" type="datetime-local" id="starts_at" name="starts_at" value="{{ old('starts_at', isset($training) ? $training->starts_at->format('Y-m-d\\TH:i') : '') }}" required>@error('starts_at')<span class="error">{{ $message }}</span>@enderror</div>
        <div class="field"><label for="duration_minutes">{{ __('المدة (دقيقة)') }}</label><input class="input" type="number" id="duration_minutes" name="duration_minutes" value="{{ old('duration_minutes', $training->duration_minutes ?? 60) }}" min="15" max="480" required>@error('duration_minutes')<span class="error">{{ $message }}</span>@enderror</div>
    </div>
    <div class="field"><label for="capacity">{{ __('عدد المقاعد (اختياري)') }}</label><input class="input" type="number" id="capacity" name="capacity" value="{{ old('capacity', $training->capacity ?? '') }}" min="1" max="1000" placeholder="{{ __('اتركه فارغاً لعدد غير محدود') }}"><span class="hint">{{ __('عند اكتمال المقاعد يتوقف الحجز تلقائياً.') }}</span>@error('capacity')<span class="error">{{ $message }}</span>@enderror</div>
    @php($myTracks = auth()->user()->tracks()->orderBy('title')->get(['id', 'title']))
    @if($myTracks->isNotEmpty())
        <div class="field"><label for="track_id">{{ __('ضمن مسار (اختياري)') }}</label>
            <select class="input" id="track_id" name="track_id"><option value="">{{ __('جلسة مستقلة') }}</option>@foreach($myTracks as $mt)<option value="{{ $mt->id }}" @selected((string) old('track_id', $training->track_id ?? ($preTrack ?? '')) === (string) $mt->id)>{{ $mt->title }}</option>@endforeach</select>
            <span class="hint">{{ __('جلسات المسار تُحجز وتُدفع مع المسار كله، ولا سعر مستقل لها.') }}</span></div>
    @endif
    <div class="field" id="price-field">
        <span class="label">{{ __('السعر') }}</span>
        <div class="row">
            <div class="field"><input class="input" type="number" step="0.01" min="0" name="price" id="price" value="{{ old('price', isset($training) && $training->isPaid() ? (float) $training->price : 0) }}" aria-label="{{ __('السعر') }}"></div>
            <div class="field"><select class="input" name="currency" aria-label="{{ __('العملة') }}">@foreach(config('app.currencies') as $c)<option value="{{ $c }}" @selected(old('currency', $training->currency ?? 'USD') === $c)>{{ $c }}</option>@endforeach</select></div>
        </div>
        <span class="hint">{{ __('اتركه 0 لتدريب مجاني. للتدريب المدفوع يحوّل المتدرّب إليك مباشرة ثم ترفع المنصة حجزه عندما تؤكد وصول المبلغ، وتُقتطع عمولة المنصة') }} ({{ rtrim(rtrim(number_format(config('app.commission_percent'), 2), '0'), '.') }}%).</span>
        @error('price')<span class="error">{{ $message }}</span>@enderror
    </div>
    <div class="field" id="pay-field">
        <label for="pay_instructions">{{ __('طريقة الدفع (تظهر للمتدرّب)') }}</label>
        <textarea class="input" id="pay_instructions" name="pay_instructions" rows="3" maxlength="1000" placeholder="{{ __('مثال: سيرياتيل كاش 09xxxxxxxx باسم ... أو حوالة / USDT على الشبكة ...') }}">{{ old('pay_instructions', $training->pay_instructions ?? '') }}</textarea>
        @error('pay_instructions')<span class="error">{{ $message }}</span>@enderror
    </div>
    <div class="field">
        <span class="label">{{ __('منصة اللقاء') }}</span>
        <div class="radio-pills">
            @foreach(\App\Models\Training::PLATFORMS as $k => $l)
                <label><input type="radio" name="platform" value="{{ $k }}" @checked(old('platform', $training->platform ?? 'darb') === $k)><span>{{ __($l) }}</span></label>
            @endforeach
        </div>
        @error('platform')<span class="error">{{ $message }}</span>@enderror
    </div>
    <div class="field" id="meeting-url-field">
        <label for="meeting_url">{{ __('رابط الاجتماع') }}</label>
        <input class="input ltr" type="url" id="meeting_url" name="meeting_url" value="{{ old('meeting_url', $training->meeting_url ?? '') }}" placeholder="{{ __('https://zoom.us/j/... أو https://meet.google.com/...') }}">
        <span class="hint">{{ __('أنشئ الاجتماع من حسابك على المنصة ثم الصق رابطه؛ لا يراه إلا المسجّلون.') }}</span>
        @error('meeting_url')<span class="error">{{ $message }}</span>@enderror
    </div>
    <button class="btn btn-primary" type="submit" style="align-self:flex-start">{{ $submit }}</button>
</form>
<script>
(function () {
    var radios = document.querySelectorAll('input[name=platform]'), box = document.getElementById('meeting-url-field'), url = document.getElementById('meeting_url');
    function sync() { var darb = document.querySelector('input[name=platform]:checked').value === 'darb'; box.style.display = darb ? 'none' : ''; url.required = !darb; }
    radios.forEach(function (r) { r.addEventListener('change', sync); }); sync();
    var price = document.getElementById('price'), pay = document.getElementById('pay-field'), payText = document.getElementById('pay_instructions');
    var trk = document.getElementById('track_id'), priceBox = document.getElementById('price-field');
    function syncPay() {
        var inTrack = trk && trk.value !== '', paid = !inTrack && parseFloat(price.value) > 0;
        priceBox.style.display = inTrack ? 'none' : ''; pay.style.display = paid ? '' : 'none'; payText.required = paid;
        if (inTrack) price.value = 0;
    }
    price.addEventListener('input', syncPay); if (trk) trk.addEventListener('change', syncPay); syncPay();
})();
</script>
