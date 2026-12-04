<?php

namespace App\Http\Requests;

use App\Models\Training;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isTrainer();
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'category' => ['required', Rule::in(array_keys(Training::CATEGORIES))],
            'is_published' => ['sometimes', 'boolean'],
            'cover' => ['nullable', new \App\Rules\CoverImage],
            'remove_cover' => ['sometimes', 'boolean'],
        ];
    }
}
