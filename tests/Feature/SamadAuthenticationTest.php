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

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.samad.enabled' => true]);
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
            ->assertJsonPath('account_created', false)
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

    public function test_a_missing_student_account_is_created_on_first_samad_login(): void
    {
        $this->verifier('proof-123', new SamadIdentity('40123456', '1234567891', 'علی', 'رضایی'));

        $response = $this->postJson('/api/auth/samad', ['samad_token' => 'proof-123'])
            ->assertOk()
            ->assertJsonPath('account_created', true)
            ->assertJsonPath('data.student_number', '40123456')
            ->assertJsonPath('data.capabilities.samad_linked', true);

        $user = User::query()->sole();

        $this->assertSame('علی', $user->first_name);
        $this->assertSame('رضایی', $user->last_name);
        $this->assertSame('40123456', $user->student_number);
        $this->assertSame('1234567891', $user->national_id);
        $this->assertSame('student', $user->role);
        $this->assertSame('active', $user->status);
        $this->assertSame('samad', $user->auth_source);
        $this->assertNull($user->password);
        $this->assertNotNull($user->approved_at);
        $this->assertNotNull($user->samad_verified_at);

        $this->withToken($response->json('token'))->getJson('/api/me')->assertOk();
    }

    public function test_repeated_samad_login_reuses_the_created_account(): void
    {
        $this->verifier('proof-123', new SamadIdentity('40123456', '1234567891', 'علی', 'رضایی'));

        $first = $this->postJson('/api/auth/samad', ['samad_token' => 'proof-123'])->assertOk();

        $this->verifier('proof-456', new SamadIdentity('40123456', '1234567891', 'علی', 'رضایی'));

        $second = $this->postJson('/api/auth/samad', ['samad_token' => 'proof-456'])
            ->assertOk()
            ->assertJsonPath('account_created', false)
            ->assertJsonPath('data.id', $first->json('data.id'));

        $this->assertDatabaseCount('users', 1);
    }

    public function test_conflicting_identity_is_rejected_without_creating_an_account(): void
    {
        $user = $this->student();
        $this->verifier('proof-123', new SamadIdentity('99999999', $user->national_id, 'علی', 'رضایی'));

        $this->postJson('/api/auth/samad', ['samad_token' => 'proof-123'])
            ->assertStatus(409)
            ->assertJsonPath('code', 'samad_identity_conflict');

        $this->assertDatabaseCount('users', 1);
        $this->assertNull($user->fresh()->samad_verified_at);
        $this->assertSame(0, $user->tokens()->count());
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
