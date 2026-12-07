<?php

namespace App\Http\Requests\SuperAdmin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Empty limit = unlimited */
class PlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'custom_domain' => $this->boolean('custom_domain'),
            'is_active' => $this->boolean('is_active'),
            'max_products' => $this->filled('max_products') ? $this->input('max_products') : null,
            'max_staff' => $this->filled('max_staff') ? $this->input('max_staff') : null,
            'sort_order' => $this->filled('sort_order') ? $this->input('sort_order') : 0,
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:50', Rule::unique('plans', 'name')->ignore($this->route('plan'))],
            'description' => ['nullable', 'string', 'max:160'],
            'price_monthly' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'max_products' => ['nullable', 'integer', 'min:1'],
            'max_staff' => ['nullable', 'integer', 'min:0'],
            'custom_domain' => ['boolean'],
            'is_active' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ];
    }
}
