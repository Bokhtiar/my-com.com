<?php

namespace App\Services\Admin;

use App\Models\User;

class ProfileService
{
    /** @param  array{name: string, email: string, password?: ?string}  $data */
    public function update(User $user, array $data): void
    {
        $user->fill(['name' => $data['name'], 'email' => $data['email']]);

        if (filled($data['password'] ?? null)) {
            $user->password = $data['password'];
        }

        $user->save();
    }
}
