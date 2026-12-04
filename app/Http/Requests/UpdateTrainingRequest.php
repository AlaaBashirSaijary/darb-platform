<?php

namespace App\Http\Requests;

use App\Models\Training;

class UpdateTrainingRequest extends StoreTrainingRequest
{
    public function authorize(): bool
    {
        /** @var Training|null $training */
        $training = $this->route('training');

        return (bool) $training?->isOwnedBy($this->user());
    }

    public function rules(): array
    {
        $rules = parent::rules();
        // Editing an existing session must not force a future date (e.g. fixing a typo after it started).
        $rules['starts_at'] = ['required', 'date'];
        /** @var Training $training */
        $training = $this->route('training');
        $rules['capacity'] = ['nullable', 'integer', 'min:'.max(1, $training->attendees()->count()), 'max:1000'];

        return $rules;
    }

    public function messages(): array
    {
        return parent::messages() + [
            'capacity.min' => __('لا يمكن أن يقل عدد المقاعد عن عدد المسجّلين الحاليين.'),
        ];
    }
}
