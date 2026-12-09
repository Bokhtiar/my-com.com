<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdjustStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'direction' => ['required', 'in:add,remove'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'note' => ['nullable', 'string', 'max:255'],
            // Required for a product with variants; must be one of its own (checked in StockController)
            'variant_id' => [Rule::requiredIf((bool) $this->route('product')?->has_variants), 'nullable', 'integer'],
        ];
    }

    public function messages(): array
    {
        return ['variant_id.required' => 'Choose which variant to change.'];
    }
}
