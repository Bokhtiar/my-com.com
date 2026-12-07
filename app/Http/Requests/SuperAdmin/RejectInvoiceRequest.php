<?php

namespace App\Http\Requests\SuperAdmin;

use Illuminate\Foundation\Http\FormRequest;

class RejectInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['note' => ['required', 'string', 'max:255']];
    }

    public function messages(): array
    {
        return ['note.required' => 'Tell the owner what was wrong (they will see it).'];
    }
}
