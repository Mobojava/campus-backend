<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\PermissionCatalog;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_local_seeding_uses_the_fixed_password_and_forces_a_password_change(): void
    {
        $this->app['env'] = 'local';

        $this->seed(DatabaseSeeder::class);

        $superAdmin = User::query()->where('national_id', '0000000000')->sole();

        $this->assertTrue($superAdmin->hasRole(PermissionCatalog::SUPER_ADMIN));
        $this->assertTrue($superAdmin->must_change_password);
        $this->assertTrue(Hash::check('ChangeMe@123', $superAdmin->password));
    }

    public function test_seeding_outside_local_fails_when_the_initial_password_is_missing(): void
    {
        config(['app.superadmin_initial_password' => null]);

        try {
            $this->seed(DatabaseSeeder::class);
            $this->fail('Seeding must fail when SUPERADMIN_INITIAL_PASSWORD is not set.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('SUPERADMIN_INITIAL_PASSWORD', $exception->getMessage());
        }

        $this->assertDatabaseCount('users', 0);
    }

    public function test_seeding_outside_local_uses_the_configured_initial_password(): void
    {
        config(['app.superadmin_initial_password' => 'Prod-Admin-Pass-1!']);

        $this->seed(DatabaseSeeder::class);

        $superAdmin = User::query()->where('national_id', '0000000000')->sole();

        $this->assertTrue($superAdmin->hasRole(PermissionCatalog::SUPER_ADMIN));
        $this->assertTrue($superAdmin->must_change_password);
        $this->assertTrue(Hash::check('Prod-Admin-Pass-1!', $superAdmin->password));
    }
}
