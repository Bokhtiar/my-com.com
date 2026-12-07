<?php

namespace App\Http\Requests\Platform;

use App\Http\Requests\Platform\Concerns\StoreIdentityRules;
use Illuminate\Foundation\Http\FormRequest;

/** Live "is this address free?" check on the signup form (JSON) */
class CheckSubdomainRequest extends FormRequest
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
        return ['subdomain' => self::subdomainRules()];
    }

    public function messages(): array
    {
        return $this->storeIdentityMessages();
    }
}
