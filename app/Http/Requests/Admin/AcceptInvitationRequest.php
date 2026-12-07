<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use App\Services\Admin\StaffService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * New person: name + new password (twice). Existing account: just their current password.
 * (An invalid or expired link is turned into a 404 by the controller.)
 */
class AcceptInvitationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $invitation = app(StaffService::class)->findInvitation((string) $this->route('token'));

        if (! $invitation || User::where('email', $invitation->email)->exists()) {
            return ['password' => ['required', 'string']];
        }

        return [
            'name' => ['required', 'string', 'max:100'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ];
    }
}
