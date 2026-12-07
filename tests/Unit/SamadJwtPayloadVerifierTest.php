<?php

namespace Tests\Unit;

use App\Services\Samad\JwtPayloadVerifier;
use PHPUnit\Framework\TestCase;

class SamadJwtPayloadVerifierTest extends TestCase
{
    private JwtPayloadVerifier $verifier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->verifier = new JwtPayloadVerifier;
    }

    public function test_claims_are_read_from_the_token_payload(): void
    {
        $identity = $this->verifier->verify($this->token([
            'national_code' => '0012345678',
            'user_name' => '40123456',
            'first_name' => 'علی',
            'last_name' => 'رضایی',
        ]));

        $this->assertNotNull($identity);
        $this->assertSame('40123456', $identity->studentNumber);
        $this->assertSame('0012345678', $identity->nationalId);
        $this->assertSame('علی', $identity->firstName);
        $this->assertSame('رضایی', $identity->lastName);
    }

    public function test_persian_digits_are_normalized(): void
    {
        $identity = $this->verifier->verify($this->token([
            'national_code' => '۰۰۱۲۳۴۵۶۷۸',
            'user_name' => '۴۰۱۲۳۴۵۶',
            'first_name' => 'علی',
            'last_name' => 'رضایی',
        ]));

        $this->assertNotNull($identity);
        $this->assertSame('0012345678', $identity->nationalId);
        $this->assertSame('40123456', $identity->studentNumber);
    }

    public function test_malformed_or_invalid_tokens_are_rejected(): void
    {
        $this->assertNull($this->verifier->verify('not-a-jwt'));
        $this->assertNull($this->verifier->verify('aaa.bbb.ccc'));
        $this->assertNull($this->verifier->verify($this->token([
            'national_code' => '123',
            'user_name' => '40123456',
            'first_name' => 'علی',
            'last_name' => 'رضایی',
        ])));
        $this->assertNull($this->verifier->verify($this->token([
            'national_code' => '1234567891',
            'user_name' => '',
            'first_name' => 'علی',
            'last_name' => 'رضایی',
        ])));
        $this->assertNull($this->verifier->verify($this->token([
            'national_code' => '1234567891',
            'user_name' => '40123456',
            'first_name' => '',
            'last_name' => 'رضایی',
        ])));
    }

    public function test_expired_tokens_are_rejected(): void
    {
        $this->assertNull($this->verifier->verify($this->token([
            'national_code' => '1234567891',
            'user_name' => '40123456',
            'first_name' => 'علی',
            'last_name' => 'رضایی',
            'exp' => time() - 60,
        ])));
    }

    /**
     * @param  array<string, mixed>  $claims
     */
    private function token(array $claims): string
    {
        $encode = fn (array $part): string => rtrim(strtr(base64_encode((string) json_encode($part)), '+/', '-_'), '=');

        return $encode(['alg' => 'HS256', 'typ' => 'JWT'])
            .'.'.$encode($claims)
            .'.'.str_repeat('a', 32);
    }
}