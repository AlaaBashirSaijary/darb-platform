@php($model = $model ?? null)
<div class="cover-field">
    @if($model && $model->cover_url)
        <div class="field">
            <span class="label">{{ __('الصورة الحالية') }}</span>
            <img class="cover-preview" id="cover-current" src="{{ $model->cover_url }}" alt="">
            <label class="check"><input type="checkbox" name="remove_cover" value="1"> {{ __('حذف الصورة الحالية') }}</label>
        </div>
    @endif
    @include('partials.dropzone', ['name' => 'cover', 'id' => 'cover', 'label' => __('صورة الغلاف (اختياري)'), 'hint' => __('يُفضّل عرضي 1280×640 تقريباً. تُصغَّر الصورة تلقائياً قبل الرفع.'), 'cover' => true])
</div>
