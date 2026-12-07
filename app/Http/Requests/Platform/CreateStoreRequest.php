<?php

namespace App\Http\Requests\Platform;

use App\Http\Requests\Platform\Concerns\StoreIdentityRules;
use Illuminate\Foundation\Http\FormRequest;

class CreateStoreRequest extends FormRequest
{
    use StoreIdentityRules;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->prepareStoreIdentity();
    }

    public function rules(): array
    {
        return $this->storeIdentityRules();
    }

    public function messages(): array
    {
        return $this->storeIdentityMessages();
    }
}
