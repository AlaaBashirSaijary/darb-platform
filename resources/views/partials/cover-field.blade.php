@php($model = $model ?? null)
<div class="field cover-field">
    <label for="cover">{{ __('صورة الغلاف (اختياري)') }}</label>
    @if($model && $model->cover_url)
        <img class="cover-preview" id="cover-current" src="{{ $model->cover_url }}" alt="">
        <label class="check"><input type="checkbox" name="remove_cover" value="1"> {{ __('حذف الصورة الحالية') }}</label>
    @endif
    <input class="input" type="file" id="cover" name="cover" accept="image/jpeg,image/png,image/webp" data-cover>
    <span class="hint">{{ __('يُفضّل عرضي 1280×640 تقريباً. تُصغَّر الصورة تلقائياً قبل الرفع.') }}</span>
    @error('cover')<span class="error">{{ $message }}</span>@enderror
</div>
