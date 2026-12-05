<?php

namespace App\Http\Requests;

use App\Models\Training;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTrainingRequest extends FormRequest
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
            'platform' => ['required', Rule::in(array_keys(Training::PLATFORMS))],
            'meeting_url' => [
                Rule::requiredIf(fn () => $this->input('platform') !== 'darb'), 'nullable', 'url:https', 'max:500',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if ($this->input('platform') !== 'darb' && ! self::urlMatchesPlatform((string) $value, (string) $this->input('platform'))) {
                        $fail(__('الرابط لا يطابق المنصة المختارة (Zoom أو Google Meet).'));
                    }
                },
            ],
            'starts_at' => ['required', 'date', 'after:now'],
            'duration_minutes' => ['required', 'integer', 'between:15,480'],
            'capacity' => ['nullable', 'integer', 'between:1,1000'],
            'price' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'currency' => ['required_with:price', Rule::in(config('app.currencies'))],
            'pay_instructions' => [Rule::requiredIf(fn () => (float) $this->input('price') > 0), 'nullable', 'string', 'max:1000'],
            'track_id' => ['nullable', Rule::exists('tracks', 'id')->where('trainer_id', $this->user()?->id)],
            'cover' => ['nullable', new \App\Rules\CoverImage],
            'remove_cover' => ['sometimes', 'boolean'],
        ];
    }

    /** Darb Live rooms have no external link. */
    public function validated($key = null, $default = null)
    {
        $data = parent::validated();
        if (($data['platform'] ?? null) === 'darb') {
            $data['meeting_url'] = null;
        }

        $data['price'] = round((float) ($data['price'] ?? 0), 2);
        $data['currency'] = $data['currency'] ?? 'USD';
        $data['track_id'] = $data['track_id'] ?? null;
        if ($data['track_id']) {
            $data['price'] = 0; // sessions of a track are paid through the track itself
        }
        if ($data['price'] <= 0) {
            $data['pay_instructions'] = null;
        }

        return $key ? data_get($data, $key, $default) : $data;
    }

    public function messages(): array
    {
        return [
            'meeting_url.url' => __('أدخل رابطاً صحيحاً يبدأ بـ https://'),
            'pay_instructions.required' => __('اكتب طريقة الدفع (رقم المحفظة أو الحساب) ليعرف المتدرّب أين يحوّل.'),
            'starts_at.after' => __('يجب أن يكون الموعد في المستقبل.'),
        ];
    }

    /** Accept only real Zoom / Google Meet hosts so the link can't point elsewhere. */
    public static function urlMatchesPlatform(string $url, string $platform): bool
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        return match ($platform) {
            'zoom' => $host === 'zoom.us' || str_ends_with($host, '.zoom.us'),
            'meet' => $host === 'meet.google.com',
            default => false,
        };
    }
}
