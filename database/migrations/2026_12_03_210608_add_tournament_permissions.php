<?php

use App\Models\Role;
use App\Support\PermissionCatalog;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private const NEW_PERMISSIONS = [
        'tournaments.view' => 'مشاهدهٔ مسابقات',
        'tournaments.create' => 'افزودن مسابقه',
        'tournaments.update' => 'ویرایش مسابقه',
        'tournaments.delete' => 'حذف مسابقه',
        'teams.view' => 'مشاهدهٔ تیم‌ها و صف بررسی',
        'teams.review' => 'تأیید، رد یا درخواست اصلاح تیم',
        'teams.update' => 'ویرایش نام و اعضای تیم',
    ];

    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::NEW_PERMISSIONS as $name => $label) {
            Permission::findOrCreate($name, 'web');
        }

        foreach (PermissionCatalog::presets() as $roleName => $preset) {
            $role = Role::query()->where('name', $roleName)->where('guard_name', 'web')->first();

            if (! $role) {
                continue;
            }

            $granted = array_values(array_intersect($preset['permissions'], array_keys(self::NEW_PERMISSIONS)));

            if ($granted !== []) {
                $role->givePermissionTo($granted);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Permission::query()->whereIn('name', array_keys(self::NEW_PERMISSIONS))->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
