<?php

use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private const PERMISSIONS = [
        'app_updates.view',
        'app_updates.create',
        'app_updates.update',
        'app_updates.delete',
    ];

    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Permission::query()
            ->whereIn('name', self::PERMISSIONS)
            ->get()
            ->each(fn (Permission $permission) => $permission->delete());

        Schema::dropIfExists('app_updates');

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        if (! Schema::hasTable('app_updates')) {
            Schema::create('app_updates', function (Blueprint $table) {
                $table->id();
                $table->string('version', 30)->unique();
                $table->text('description');
                $table->text('download_url');
                $table->boolean('is_mandatory')->default(false);
                $table->timestamp('published_at')->useCurrent();
                $table->timestamps();
            });
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $name) {
            Permission::findOrCreate($name, 'web');
        }

        $role = Role::query()->where('name', 'system_manager')->where('guard_name', 'web')->first();

        if ($role) {
            $role->givePermissionTo(self::PERMISSIONS);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
