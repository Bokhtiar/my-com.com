<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

class PlaceOrderRequest extends FormRequest
{
    /** Only Cash on Delivery for now; bKash / SSLCommerz can be added here later */
    public const PAYMENT_METHODS = ['cod' => 'Cash on Delivery'];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'payment_method' => ['required', 'in:'.implode(',', array_keys(self::PAYMENT_METHODS))],
        ];
    }
}
