<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiDocumentationAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_documentation_is_public_in_local_environment(): void
    {
        $this->app->detectEnvironment(fn (): string => 'local');

        $this->get('/docs/api')->assertOk();
        $this->get('/docs/api.json')->assertOk()
            ->assertJsonStructure(['openapi', 'info', 'paths']);
    }

    public function test_production_documentation_requires_an_active_admin(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');

        $this->get('/docs/api')->assertForbidden();
        $this->get('/docs/api.json')->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'student', 'status' => 'active']))
            ->get('/docs/api')->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'pending']))
            ->get('/docs/api')->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active']))
            ->get('/docs/api')->assertOk();
    }
}
