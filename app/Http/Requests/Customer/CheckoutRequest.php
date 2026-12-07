<?php

namespace App\Http\Requests\Customer;

use App\Enums\DeliveryZone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Begin checkout: customer delivery details */
class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** "+880 1712-345678" → "01712345678" */
    protected function prepareForValidation(): void
    {
        $phone = preg_replace('/[^\d+]/', '', (string) $this->input('phone'));
        $phone = preg_replace('/^(\+?88)(?=01)/', '', $phone);

        $this->merge(['phone' => $phone]);
    }

    public function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'min:2', 'max:100'],
            'phone' => ['required', 'regex:/^01[3-9]\d{8}$/'],
            'delivery_zone' => ['required', Rule::enum(DeliveryZone::class)],
            'city' => ['required', 'string', 'max:100'],
            'address' => ['required', 'string', 'min:5', 'max:500'],
            'note' => ['nullable', 'string', 'max:500'],
            'buy_now' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'Enter a valid Bangladeshi mobile number, e.g. 01712345678.',
            'delivery_zone.required' => 'Please choose your delivery area.',
        ];
    }

    public function attributes(): array
    {
        return ['customer_name' => 'name', 'city' => 'city / area'];
    }
}
