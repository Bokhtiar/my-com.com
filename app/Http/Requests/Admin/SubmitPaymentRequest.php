<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubmitPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'payment_method' => ['required', Rule::in(array_keys(config('lavirax.payment_methods')))],
            'transaction_id' => ['required', 'string', 'max:100'],
            'sender' => ['required', 'string', 'max:100'],
        ];
    }

    public function attributes(): array
    {
        return ['transaction_id' => 'transaction ID', 'sender' => 'sender number or account'];
    }
}
