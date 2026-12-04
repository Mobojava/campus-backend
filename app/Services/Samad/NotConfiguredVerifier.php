<?php

namespace App\Services\Samad;

use App\Contracts\SamadIdentityVerifier;
use App\Support\SamadIdentity;

/**
 * Default verifier used until an official Samad verification endpoint or SDK
 * is configured. It always rejects, so Samad login cannot succeed by
 * accident. Replace it through services.samad.verifier once the official
 * server-side verification is available.
 */
class NotConfiguredVerifier implements SamadIdentityVerifier
{
    public function verify(string $proof): ?SamadIdentity
    {
        return null;
    }
}
