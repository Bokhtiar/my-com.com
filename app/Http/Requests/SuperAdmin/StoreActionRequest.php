<?php

namespace App\Http\Requests\SuperAdmin;

use Illuminate\Foundation\Http\FormRequest;

/** Suspend (with an optional reason) or extend the trial (days) */
class StoreActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'reason' => ['nullable', 'string', 'max:255'],
            'days' => ['sometimes', 'required', 'integer', 'min:1', 'max:365'],
        ];
    }
}
