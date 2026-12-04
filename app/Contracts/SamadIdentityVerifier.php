<?php

namespace App\Contracts;

use App\Support\SamadIdentity;

interface SamadIdentityVerifier
{
    /**
     * Verify a Samad proof (token/cookie) on the server side and return the
     * verified identity. Returning null means the proof is invalid or could
     * not be verified. Implementations must never trust client-supplied
     * identity fields and must not persist the proof.
     */
    public function verify(string $proof): ?SamadIdentity;
}
