<?php

namespace App\Rules;

use App\Models\Image;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

class CoverImage implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! $value->isValid()) {
            $fail(__('تعذّر رفع الصورة.'));

            return;
        }
        if ($value->getSize() > Image::MAX_BYTES) {
            $fail(__('حجم الصورة كبير (الحد 400 كيلوبايت). اختر صورة أصغر.'));

            return;
        }
        $info = @getimagesize($value->getRealPath());
        if (! $info || ! isset(Image::TYPES[$info[2]])) {
            $fail(__('الصورة يجب أن تكون JPG أو PNG أو WebP.'));

            return;
        }
        if ($info[0] < 400 || $info[1] < 200 || $info[0] > 6000 || $info[1] > 6000) {
            $fail(__('أبعاد الصورة غير مناسبة (الحد الأدنى 400×200).'));
        }
    }
}
