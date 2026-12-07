<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FilamentHelpActionTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_admin_sees_the_dashboard_help_action(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('راهنما')
            ->assertSee('داشبورد');
    }
}
