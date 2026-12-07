<?php

namespace App\Http\Requests\Platform;

use App\Http\Requests\Platform\Concerns\StoreIdentityRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class SignupRequest extends FormRequest
{
    use StoreIdentityRules;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->prepareStoreIdentity();
        $this->merge(['email' => strtolower(trim((string) $this->input('email')))]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email:rfc', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'confirmed', Password::min(8)],
            ...$this->storeIdentityRules(),
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'This email already has an account. Log in to open another store.',
            ...$this->storeIdentityMessages(),
        ];
    }
}
