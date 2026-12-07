<?php

namespace App\Http\Requests\Platform\Concerns;

use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Business name + subdomain of a new store, shared by signup and "create another store".
 */
trait StoreIdentityRules
{
    protected function prepareStoreIdentity(): void
    {
        $this->merge([
            'store_name' => trim((string) $this->input('store_name')),
            'subdomain' => Str::lower(trim((string) $this->input('subdomain'))),
        ]);
    }

    protected function storeIdentityRules(): array
    {
        return [
            'store_name' => ['required', 'string', 'min:2', 'max:60', Rule::unique('stores', 'name')],
            'subdomain' => self::subdomainRules(),
        ];
    }

    /** rahim-fashion: 3–30 letters, numbers or dashes; not reserved, not taken */
    public static function subdomainRules(): array
    {
        return [
            'required', 'string', 'min:3', 'max:30',
            'regex:/^[a-z0-9](?:[a-z0-9-]*[a-z0-9])?$/',
            'not_regex:/--/',
            Rule::notIn(config('lavirax.reserved_subdomains')),
            Rule::unique('stores', 'subdomain'),
        ];
    }

    protected function storeIdentityMessages(): array
    {
        return [
            'store_name.unique' => 'Another shop already uses this name.',
            'subdomain.regex' => 'Use only small letters, numbers and dashes (not at the start or end).',
            'subdomain.not_regex' => 'Use only small letters, numbers and dashes (not at the start or end).',
            'subdomain.not_in' => 'This address is reserved. Please pick another.',
            'subdomain.unique' => 'This address is already taken.',
        ];
    }
}
