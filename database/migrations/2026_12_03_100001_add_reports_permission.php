<?php

use App\Models\Role;
use App\Support\PermissionCatalog;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $newPermissions = [
            'reports.view' => 'مشاهدهٔ گزارش‌ها و خروجی اکسل',
        ];

        foreach ($newPermissions as $name => $label) {
            Permission::findOrCreate($name, 'web');
        }

        foreach (PermissionCatalog::presets() as $roleName => $preset) {
            $role = Role::query()->where('name', $roleName)->where('guard_name', 'web')->first();

            if (! $role) {
                continue;
            }

            $granted = array_values(array_intersect($preset['permissions'], array_keys($newPermissions)));

            if ($granted !== []) {
                $role->givePermissionTo($granted);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Permission::query()->whereIn('name', ['reports.view'])->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
