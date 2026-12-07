<?php

namespace App\Services\Samad;

use App\Contracts\SamadIdentityVerifier;
use App\Support\PersianDigits;
use App\Support\SamadIdentity;

/**
 * Reads the Samad identity from the JWT that the Samad web app stores.
 *
 * Samad signs its tokens with a key we do not receive, so the signature cannot
 * be validated here; the claims are decoded from the payload the same way the
 * Android client did before login moved to the server. The proof is never
 * persisted. Deployments that receive an official server-side verifier should
 * override services.samad.verifier with it.
 */
class JwtPayloadVerifier implements SamadIdentityVerifier
{
    public function verify(string $proof): ?SamadIdentity
    {
        $segments = explode('.', trim($proof));

        if (count($segments) !== 3 || $segments[1] === '') {
            return null;
        }

        $payload = $segments[1];
        $json = base64_decode(
            strtr($payload, '-_', '+/').str_repeat('=', (4 - strlen($payload) % 4) % 4),
            true,
        );

        if ($json === false || $json === '') {
            return null;
        }

        $claims = json_decode($json, true);

        if (! is_array($claims)) {
            return null;
        }

        $expiresAt = $claims['exp'] ?? null;

        if (is_numeric($expiresAt) && (int) $expiresAt <= time()) {
            return null;
        }

        $nationalId = PersianDigits::toEnglish(trim((string) ($claims['national_code'] ?? '')));
        $studentNumber = PersianDigits::toEnglish(trim((string) ($claims['user_name'] ?? '')));
        $firstName = trim((string) ($claims['first_name'] ?? ''));
        $lastName = trim((string) ($claims['last_name'] ?? ''));

        if (! preg_match('/^\d{10}$/', $nationalId)) {
            return null;
        }

        if ($studentNumber === '' || mb_strlen($studentNumber) > 20) {
            return null;
        }

        if ($firstName === '' || mb_strlen($firstName) > 60) {
            return null;
        }

        if ($lastName === '' || mb_strlen($lastName) > 60) {
            return null;
        }

        return new SamadIdentity($studentNumber, $nationalId, $firstName, $lastName);
    }
}