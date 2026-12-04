<?php

namespace Tests\Feature;

use App\Contracts\SamadIdentityVerifier;
use App\Models\ActivityLog;
use App\Models\User;
use App\Support\SamadIdentity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class SamadAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function createApplication()
    {
        putenv('SAMAD_LOGIN_ENABLED=true');
        $_ENV['SAMAD_LOGIN_ENABLED'] = 'true';
        $_SERVER['SAMAD_LOGIN_ENABLED'] = 'true';

        return parent::createApplication();
    }

    protected function tearDown(): void
    {
        putenv('SAMAD_LOGIN_ENABLED');
        unset($_ENV['SAMAD_LOGIN_ENABLED'], $_SERVER['SAMAD_LOGIN_ENABLED']);

        parent::tearDown();
    }

    public function test_verified_identity_links_to_the_existing_student_account(): void
    {
        $user = $this->student();
        $this->verifier('proof-123', new SamadIdentity($user->student_number, $user->national_id));

        $response = $this->postJson('/api/auth/samad', [
            'samad_token' => 'proof-123',
            'national_id' => '9999999999',
            'student_number' => 'ignored',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.capabilities.samad_linked', true)
            ->assertJsonPath('token_type', 'Bearer');

        $user->refresh();
        $this->assertNotNull($user->samad_verified_at);
        $this->assertSame('samad', $user->auth_source);
        $this->withToken($response->json('token'))->getJson('/api/me')->assertOk();

        $this->assertNull($user->TOKEN);
        $this->assertStringNotContainsString('proof-123', json_encode($user->getAttributes()));
        $this->assertStringNotContainsString('proof-123', json_encode(ActivityLog::all()->toArray()));
    }

    public function test_rejected_proof_returns_a_generic_error_without_a_token(): void
    {
        $user = $this->student();
        $this->verifier('bad-proof', null);

        $this->postJson('/api/auth/samad', ['samad_token' => 'bad-proof'])
            ->assertUnauthorized()
            ->assertJsonPath('code', 'samad_verification_failed');

        $this->assertNull($user->fresh()->samad_verified_at);
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_samad_never_creates_an_account(): void
    {
        $this->verifier('proof-123', new SamadIdentity('40123456', '1234567891'));

        $this->postJson('/api/auth/samad', ['samad_token' => 'proof-123'])
            ->assertForbidden()
            ->assertJsonPath('code', 'samad_account_not_found');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_inactive_student_cannot_log_in_through_samad(): void
    {
        $user = $this->student(['status' => 'disabled']);
        $this->verifier('proof-123', new SamadIdentity($user->student_number, $user->national_id));

        $this->postJson('/api/auth/samad', ['samad_token' => 'proof-123'])
            ->assertForbidden()
            ->assertJsonPath('code', 'account_inactive');

        $this->assertSame(0, $user->tokens()->count());
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function student(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'student_number' => '40123456',
            'national_id' => '1234567891',
            'status' => 'active',
        ], $overrides));
    }

    private function verifier(string $proof, ?SamadIdentity $identity): void
    {
        $verifier = Mockery::mock(SamadIdentityVerifier::class);
        $verifier->shouldReceive('verify')->once()->with($proof)->andReturn($identity);

        $this->app->instance(SamadIdentityVerifier::class, $verifier);
    }
}
