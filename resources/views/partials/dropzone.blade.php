{{-- Drag & drop file field. Vars: name, id, label, hint?, cover? (resize to 1280px), model? (existing cover) --}}
@php($cover = $cover ?? false)
<div class="field">
    <span class="label">{{ $label }}</span>
    <div class="dz" data-dz>
        <input type="file" id="{{ $id }}" name="{{ $name }}" accept="image/jpeg,image/png,image/webp" @if($cover) data-cover @endif aria-label="{{ $label }}">
        <div class="dz-empty">
            <span class="dz-ico" aria-hidden="true">⬆</span>
            <strong>{{ __('اسحب الصورة هنا أو اضغط للاختيار') }}</strong>
            <small>{{ __('JPG أو PNG أو WebP') }}</small>
        </div>
        <div class="dz-file" hidden>
            <img alt="" class="dz-thumb">
            <span class="dz-meta"><b class="dz-name"></b><small class="dz-size"></small></span>
            <button type="button" class="dz-clear" aria-label="{{ __('إزالة') }}">✕</button>
        </div>
    </div>
    @if(!empty($hint))<span class="hint">{{ $hint }}</span>@endif
    @error($name)<span class="error">{{ $message }}</span>@enderror
</div>
