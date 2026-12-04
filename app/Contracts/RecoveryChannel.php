<?php

namespace App\Contracts;

use App\Models\User;

/**
 * Future password-recovery channel. No implementation is registered yet:
 * recovery-by-OTP/SMS is intentionally out of scope. When added, implement
 * this contract, bind it in a service provider and expose a controller route
 * that verifies the challenge server-side before issuing a reset token.
 */
interface RecoveryChannel
{
    public function send(User $user, string $resetToken): void;
}
