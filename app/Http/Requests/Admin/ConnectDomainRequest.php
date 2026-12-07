<?php

namespace App\Http\Requests\Admin;

use App\Tenancy\CurrentStore;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ConnectDomainRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** "https://www.RahimShop.com/" → "rahimshop.com" */
    protected function prepareForValidation(): void
    {
        $domain = Str::of((string) $this->input('domain'))->trim()->lower()
            ->replaceMatches('#^[a-z]+://#', '')->before('/')->before(':')->rtrim('.');

        $this->merge(['domain' => (string) ($domain->startsWith('www.') ? $domain->after('www.') : $domain)]);
    }

    public function rules(): array
    {
        $platform = preg_quote(Str::lower(config('lavirax.domain')), '/');

        return [
            'domain' => [
                'required', 'string', 'max:253',
                'regex:/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/',
                "not_regex:/(^|\\.){$platform}$/",
                Rule::unique('stores', 'custom_domain')->ignore(app(CurrentStore::class)->id()),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'domain.regex' => 'Enter a domain like yourshop.com',
            'domain.not_regex' => 'This is already your '.config('lavirax.name').' address. Enter a domain you bought.',
            'domain.unique' => 'Another shop already uses this domain.',
        ];
    }
}
