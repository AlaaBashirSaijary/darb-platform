<?php

namespace App\Http\Requests;

use App\Models\Lesson;
use Illuminate\Foundation\Http\FormRequest;

class LessonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isTrainer();
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'body' => ['nullable', 'string', 'max:20000'],
            'position' => ['nullable', 'integer', 'between:1,500'],
            'video_url' => [
                'nullable', 'url:https', 'max:500',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if ($value && Lesson::embedUrl((string) $value) === null) {
                        $fail(__('أدخل رابط فيديو من YouTube أو Google Drive (رابط ملف).'));
                    }
                },
            ],
        ];
    }
}
