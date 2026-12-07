<?php

namespace App\Filament\Resources\Admins\Pages;

use App\Filament\Resources\Admins\AdminResource;
use App\Filament\Support\HelpActionPage;
use App\Models\User;
use App\Services\ActivityLogger;
use Filament\Actions\CreateAction;

class ManageAdmins extends HelpActionPage
{
    protected static string $resource = AdminResource::class;

    protected function pageActions(): array
    {
        return [
            CreateAction::make()
                ->label('افزودن مدیر')
                ->modalHeading('افزودن مدیر تازه')
                ->modalSubmitActionLabel('افزودن مدیر')
                ->using(function (array $data): User {
                    $roles = AdminResource::assignableRoles($data['roles'] ?? []);
                    unset($data['roles']);

                    $admin = User::create([
                        ...$data,
                        'role' => 'admin',
                        'status' => 'active',
                        'approved_at' => now(),
                        'approved_by' => auth()->id(),
                    ]);

                    $admin->syncRoles($roles);

                    app(ActivityLogger::class)->log('admin.created', $admin, [
                        'roles' => $admin->roles()->pluck('name')->all(),
                    ]);

                    return $admin;
                }),
        ];
    }

    protected function helpContent(): array
    {
        return ['title' => 'راهنمای مدیران', 'view' => 'filament.help.admins'];
    }
}
