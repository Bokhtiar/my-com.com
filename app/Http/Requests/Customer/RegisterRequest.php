<?php

namespace App\Http\Requests\Customer;

use App\Http\Requests\Customer\Concerns\BangladeshiPhone;
use App\Tenancy\CurrentStore;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    use BangladeshiPhone;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizePhone();
        $this->merge(['name' => trim((string) $this->input('name')), 'email' => strtolower(trim((string) $this->input('email'))) ?: null]);
    }

    public function rules(): array
    {
        $storeId = app(CurrentStore::class)->id();

        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'phone' => ['required', self::PHONE_RULE, Rule::unique('customers')->where('store_id', $storeId)],
            'email' => ['nullable', 'email:rfc', 'max:255', Rule::unique('customers')->where('store_id', $storeId)],
            'password' => ['required', 'confirmed', Password::min(8)],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => self::PHONE_MESSAGE,
            'phone.unique' => 'This number already has an account. Please log in.',
            'email.unique' => 'This email already has an account. Please log in.',
        ];
    }
}
