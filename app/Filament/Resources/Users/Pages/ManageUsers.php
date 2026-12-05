<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Filament\Support\HelpActionPage;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\AnnouncementService;
use App\Services\InitialPasswordService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

class ManageUsers extends HelpActionPage
{
    protected static string $resource = UserResource::class;

    protected function pageActions(): array
    {
        return [
            Action::make('importStudents')
                ->label('ایمپورت از اکسل')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->color('gray')
                ->url(UserResource::getUrl('import'))
                ->authorize(fn (): bool => UserResource::canCreate()),
            CreateAction::make()->using(function (array $data): User {
                $user = User::query()->create([
                    ...$data,
                    'role' => 'student',
                    'status' => 'active',
                    'approved_at' => now(),
                    'approved_by' => auth()->id(),
                    'auth_source' => 'direct',
                    'password' => Str::random(32),
                ]);

                $service = app(InitialPasswordService::class);
                $plainPassword = $service->generate($user);
                $service->apply($user, $plainPassword);

                app(ActivityLogger::class)->log('user.created', $user, [
                    'must_change_password' => true,
                    'initial_password_expires_at' => $user->initial_password_expires_at?->toDateTimeString(),
                ]);
                app(AnnouncementService::class)->deliverBacklogTo($user);

                Notification::make()
                    ->title('حساب دانشجو ساخته شد')
                    ->body('رمز اولیه: '.$plainPassword.' — این رمز فقط یک‌بار نمایش داده می‌شود و ذخیره نمی‌شود.')
                    ->persistent()
                    ->send();

                return $user;
            }),
        ];
    }

    protected function helpContent(): array
    {
        return ['title' => 'راهنمای کاربران', 'view' => 'filament.help.users'];
    }
}
