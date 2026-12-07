<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;

/**
 * One step of the first-time setup wizard; same rules as the settings page.
 */
class OnboardingRequest extends FormRequest
{
    public const STEPS = [
        1 => ['tagline', 'logo', 'theme'],
        2 => ['phone', 'email', 'address', 'delivery_inside_dhaka', 'delivery_outside_dhaka'],
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('email')) {
            $this->merge(['email' => strtolower(trim((string) $this->input('email'))) ?: null]);
        }
    }

    public function rules(): array
    {
        $fields = self::STEPS[(int) $this->route('step')] ?? [];

        return Arr::only(StoreSettingsRequest::fieldRules(), $fields);
    }
}
