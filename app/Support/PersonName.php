<?php

namespace App\Support;

use App\Models\User;

class PersonName
{
    public static function masked(?User $user): string
    {
        if ($user === null) {
            return '';
        }

        $lastInitial = mb_substr(trim((string) $user->last_name), 0, 1);

        return trim(trim((string) $user->first_name).' '.($lastInitial !== '' ? $lastInitial.'.' : ''));
    }
}
