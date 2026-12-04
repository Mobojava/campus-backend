<?php

namespace App\Services;

use App\Models\User;
use App\Support\AuthSettings;

class InitialPasswordService
{
    public function generate(User $user): string
    {
        if (AuthSettings::initialPasswordMode() === AuthSettings::MODE_NATIONAL_ID && filled($user->national_id)) {
            return (string) $user->national_id;
        }

        return (string) random_int(10000000, 99999999);
    }

    public function apply(User $user, string $plainPassword): void
    {
        $ttlDays = AuthSettings::initialPasswordTtlDays();

        $user->password = $plainPassword;
        $user->must_change_password = true;
        $user->initial_password_expires_at = $ttlDays > 0 ? now()->addDays($ttlDays) : null;
        $user->save();

        $user->tokens()->delete();
    }
}
