<?php

namespace App\Http\Requests\Customer;

use App\Enums\DeliveryZone;
use App\Http\Requests\Customer\Concerns\BangladeshiPhone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Begin checkout: customer delivery details */
class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    use BangladeshiPhone;

    protected function prepareForValidation(): void
    {
        $this->normalizePhone();
    }

    public function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'min:2', 'max:100'],
            'phone' => ['required', self::PHONE_RULE],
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
            'phone.regex' => self::PHONE_MESSAGE,
            'delivery_zone.required' => 'Please choose your delivery area.',
        ];
    }

    public function attributes(): array
    {
        return ['customer_name' => 'name', 'city' => 'city / area'];
    }
}
