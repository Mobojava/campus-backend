<?php

use App\Models\Role;
use App\Models\User;
use App\Support\PermissionCatalog;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (PermissionCatalog::permissions() as $name => $label) {
            Permission::findOrCreate($name, 'web');
        }

        foreach (PermissionCatalog::presets() as $name => $preset) {
            $role = Role::findOrCreate($name, 'web');

            $role->forceFill([
                'label' => $preset['label'],
                'description' => $preset['description'],
                'is_preset' => true,
            ])->save();

            $role->syncPermissions($preset['permissions']);
        }

        User::query()
            ->where('role', 'admin')
            ->whereDoesntHave('roles')
            ->each(fn (User $user) => $user->assignRole(PermissionCatalog::SUPER_ADMIN));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Role::query()->whereIn('name', array_keys(PermissionCatalog::presets()))->delete();
        Permission::query()->whereIn('name', array_keys(PermissionCatalog::permissions()))->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
