<?php

namespace App\Rules;

use App\Models\Image;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

class ProofImage implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! $value->isValid()) {
            $fail(__('تعذّر رفع الصورة.'));

            return;
        }
        $info = @getimagesize($value->getRealPath());
        if (! $info || ! isset(Image::TYPES[$info[2]])) {
            $fail(__('الصورة يجب أن تكون JPG أو PNG أو WebP.'));

            return;
        }
        if ($value->getSize() > Image::PROOF_MAX_BYTES) {
            $fail(__('حجم الإيصال كبير (الحد 900 كيلوبايت). قصّ الصورة أو صغّرها.'));
        }
    }
}
