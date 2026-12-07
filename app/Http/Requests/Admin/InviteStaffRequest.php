<?php

namespace App\Http\Requests\Admin;

use App\Enums\StoreRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InviteStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email:rfc', 'max:255'],
            'role' => ['required', Rule::in(array_map(fn (StoreRole $r) => $r->value, StoreRole::assignable()))],
        ];
    }
}
