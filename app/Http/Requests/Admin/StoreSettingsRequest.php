<?php

namespace App\Http\Requests\Admin;

use App\Enums\StoreTemplate;
use App\Enums\StoreTheme;
use App\Tenancy\CurrentStore;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'email' => strtolower(trim((string) $this->input('email'))) ?: null,
        ]);
    }

    public function rules(): array
    {
        return self::fieldRules();
    }

    /** Also used by the setup wizard (OnboardingRequest), a few fields per step */
    public static function fieldRules(): array
    {
        $link = ['nullable', 'url:http,https', 'max:255'];

        return [
            // Business name is unique on the whole platform
            'name' => ['required', 'string', 'min:2', 'max:60', Rule::unique('stores', 'name')->ignore(app(CurrentStore::class)->id())],
            'tagline' => ['nullable', 'string', 'max:160'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_logo' => ['nullable', 'boolean'],
            'theme' => ['required', Rule::enum(StoreTheme::class)],
            'template' => ['nullable', Rule::enum(StoreTemplate::class)],

            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email:rfc', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],

            'delivery_inside_dhaka' => ['required', 'integer', 'min:0', 'max:5000'],
            'delivery_outside_dhaka' => ['required', 'integer', 'min:0', 'max:5000'],

            'facebook' => $link,
            'instagram' => $link,
            'youtube' => $link,

            // Home page "Flash Sale" countdown; empty = no countdown
            'flash_sale_ends_at' => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return ['name.unique' => 'Another shop already uses this name.'];
    }
}
