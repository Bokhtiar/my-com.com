<?php

namespace App\Http\Requests\Admin;

use App\Enums\StoreRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStaffRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'role' => ['required', Rule::in(array_map(fn (StoreRole $r) => $r->value, StoreRole::assignable()))],
        ];
    }
}
