<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FilamentAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_active_admins_can_access_the_panel(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'student']))
            ->get('/admin')->assertForbidden();

        auth()->logout();

        $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'pending']))
            ->get('/admin')->assertForbidden();

        auth()->logout();

        $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active']))
            ->get('/admin')->assertOk();
    }
}
