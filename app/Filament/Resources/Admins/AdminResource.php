<?php

namespace App\Filament\Resources\Admins;

use App\Filament\Resources\Admins\Pages\ManageAdmins;
use App\Filament\Resources\BaseResource;
use App\Filament\Support\HelpActions;
use App\Models\Role;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Support\JalaliDate;
use App\Support\PermissionCatalog;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class AdminResource extends BaseResource
{
    protected static ?string $model = User::class;

    protected static ?string $permissionPrefix = 'admins';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-shield-check';

    protected static string|\UnitEnum|null $navigationGroup = "\u{0645}\u{062F}\u{06CC}\u{0631}\u{06CC}\u{062A} \u{0633}\u{0627}\u{0645}\u{0627}\u{0646}\u{0647}";

    protected static ?int $navigationSort = 4;

    public static function getModelLabel(): string
    {
        return 'مدیر';
    }

    public static function getPluralModelLabel(): string
    {
        return 'مدیران';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('first_name')->label('نام')->required()->maxLength(60),
            TextInput::make('last_name')->label('نام خانوادگی')->required()->maxLength(60),
            TextInput::make('national_id')->label('کد ملی')->required()->length(10)->unique(ignoreRecord: true),
            TextInput::make('student_number')->label('شمارهٔ شناسایی')->required()->maxLength(20)->unique(ignoreRecord: true),
            TextInput::make('phone')->label('شمارهٔ همراه')->tel()->maxLength(15),
            TextInput::make('password')
                ->label('گذرواژه')
                ->password()
                ->required(fn (string $operation): bool => $operation === 'create')
                ->minLength(8)
                ->dehydrated(fn (?string $state): bool => filled($state)),
            Select::make('gender')->label('جنسیت')->options(['male' => 'مرد', 'female' => 'زن'])->default('male')->required(),
            Select::make('roles')
                ->label('نقش و سطح دسترسی')
                ->multiple()
                ->required()
                ->searchable()
                ->options(fn (): array => self::roleOptions())
                ->disabled(fn (?User $record = null): bool => $record?->id === auth()->id())
                ->dehydrated(fn (?User $record = null): bool => $record?->id !== auth()->id())
                ->helperText('نقش مدیر جاری را فقط یک مدیر کل دیگر می‌تواند تغییر دهد.')
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('first_name')->label('نام')->searchable(),
                TextColumn::make('last_name')->label('نام خانوادگی')->searchable(),
                TextColumn::make('national_id')->label('کد ملی')->formatStateUsing(fn (?string $state): string => $state ? str_repeat('*', max(0, strlen($state) - 4)).substr($state, -4) : '')->searchable(),
                TextColumn::make('student_number')->label('شمارهٔ شناسایی')->searchable(),
                TextColumn::make('phone')->label('شمارهٔ همراه')->searchable(),
                TextColumn::make('access_roles')
                    ->label('نقش‌ها')
                    ->state(fn (User $record): array => $record->roles->map(fn (Role $role): string => $role->displayName())->all())
                    ->badge()
                    ->color('success'),
                TextColumn::make('status')->label('وضعیت')->formatStateUsing(fn (string $state): string => ['active' => 'فعال', 'disabled' => 'مسدود'][$state] ?? $state)->badge(),
                TextColumn::make('approved_at')->label('زمان ایجاد')->formatStateUsing(fn ($state): ?string => JalaliDate::format($state, 'Y/m/d H:i'))->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')->label('وضعیت')->options(['active' => 'فعال', 'disabled' => 'مسدود']),
                SelectFilter::make('roles')->label('نقش')->relationship('roles', 'label'),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('ویرایش')
                    ->authorize('admins.update')
                    ->fillForm(fn (User $record): array => [
                        'first_name' => $record->first_name,
                        'last_name' => $record->last_name,
                        'national_id' => $record->national_id,
                        'student_number' => $record->student_number,
                        'phone' => $record->phone,
                        'gender' => $record->gender,
                        'roles' => $record->roles->pluck('id')->all(),
                    ])
                    ->using(function (User $record, array $data): User {
                        $roleIds = $data['roles'] ?? null;
                        unset($data['roles']);

                        if ($record->id !== auth()->id() && $roleIds !== null) {
                            $record->syncRoles(self::assignableRoles($roleIds));
                        }

                        $record->update($data);

                        app(ActivityLogger::class)->log('admin.updated', $record, [
                            'roles' => $record->roles()->pluck('name')->all(),
                        ]);

                        return $record;
                    })
                    ->extraModalFooterActions([HelpActions::make('راهنمای مدیران', 'filament.help.admins', 'editHelp')]),
                Action::make('toggleStatus')
                    ->label(fn (User $record): string => $record->status === 'active' ? 'مسدود کردن حساب' : 'رفع مسدودی حساب')
                    ->authorize('admins.block')
                    ->color(fn (User $record): string => $record->status === 'active' ? 'danger' : 'success')
                    ->requiresConfirmation()
                    ->modalHeading(fn (User $record): string => $record->status === 'active' ? 'مسدودسازی حساب مدیر' : 'رفع مسدودی حساب مدیر')
                    ->modalDescription(fn (User $record): string => $record->status === 'active'
                        ? 'پس از مسدودسازی، این مدیر نمی‌تواند وارد پنل شود. هر زمان می‌توانید حساب را دوباره فعال کنید.'
                        : 'با رفع مسدودی، دسترسی این مدیر به پنل دوباره برقرار می‌شود.')
                    ->modalSubmitActionLabel(fn (User $record): string => $record->status === 'active' ? 'مسدودسازی حساب' : 'رفع مسدودی')
                    ->visible(fn (User $record): bool => $record->id !== auth()->id() && in_array($record->status, ['active', 'disabled'], true))
                    ->action(fn (User $record) => self::setStatus($record, $record->status === 'active' ? 'disabled' : 'active')),
                Action::make('resetPassword')
                    ->label('تغییر گذرواژه')
                    ->authorize('admins.reset_password')
                    ->form([TextInput::make('password')->label('گذرواژهٔ تازه')->password()->required()->minLength(8)])
                    ->action(function (User $record, array $data): void {
                        $record->update(['password' => $data['password']]);

                        app(ActivityLogger::class)->log('admin.password_reset', $record);
                    }),
            ])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageAdmins::route('/')];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('role', 'admin');
    }

    public static function canEdit(Model $record): bool
    {
        return parent::canEdit($record)
            && (! $record->hasRole(PermissionCatalog::SUPER_ADMIN) || (auth()->user()?->isSuperAdmin() ?? false));
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    /**
     * @param  array<int, int|string>  $roleIds
     * @return Collection<int, Role>
     */
    public static function assignableRoles(array $roleIds): Collection
    {
        $roleIds = array_values(array_unique(array_map('intval', $roleIds)));

        $query = Role::query()->whereIn('id', $roleIds);

        if (! (auth()->user()?->isSuperAdmin() ?? false)) {
            $query->where('name', '!=', PermissionCatalog::SUPER_ADMIN);
        }

        $roles = $query->get();

        abort_unless($roles->isNotEmpty() && $roles->count() === count($roleIds), 403);

        return $roles;
    }

    /**
     * @return array<int, string>
     */
    public static function roleOptions(): array
    {
        return Role::query()
            ->when(! (auth()->user()?->isSuperAdmin() ?? false), fn (Builder $query): Builder => $query->where('name', '!=', PermissionCatalog::SUPER_ADMIN))
            ->orderByDesc('is_preset')
            ->orderBy('label')
            ->get()
            ->mapWithKeys(fn (Role $role): array => [$role->id => $role->displayName()])
            ->all();
    }

    private static function setStatus(User $admin, string $status): void
    {
        $admin->forceFill([
            'status' => $status,
            'approved_at' => $admin->approved_at ?? now(),
            'approved_by' => $admin->approved_by ?? auth()->id(),
        ])->save();

        app(ActivityLogger::class)->log(
            $status === 'active' ? 'admin.unblocked' : 'admin.blocked',
            $admin,
            ['status' => $status],
        );
    }
}
