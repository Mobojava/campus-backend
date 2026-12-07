<?php

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Support\HelpActionPage;
use App\Models\Role;
use App\Services\ActivityLogger;
use App\Support\PermissionCatalog;
use Filament\Actions\CreateAction;

class ManageRoles extends HelpActionPage
{
    protected static string $resource = RoleResource::class;

    protected function pageActions(): array
    {
        return [
            CreateAction::make()
                ->label('ایجاد نقش')
                ->modalHeading('ایجاد نقش دسترسی تازه')
                ->modalSubmitActionLabel('ایجاد نقش')
                ->using(function (array $data): Role {
                    $permissions = array_values(array_intersect(
                        $data['permissions'] ?? [],
                        array_keys(PermissionCatalog::permissions()),
                    ));

                    unset($data['permissions']);

                    $role = Role::create([
                        ...$data,
                        'is_preset' => false,
                    ]);

                    $role->syncPermissions($permissions);

                    app(ActivityLogger::class)->log('role.created', $role, [
                        'permissions_count' => count($permissions),
                    ]);

                    return $role;
                }),
        ];
    }

    protected function helpContent(): array
    {
        return ['title' => 'راهنمای نقش‌ها و دسترسی‌ها', 'view' => 'filament.help.roles'];
    }
}
