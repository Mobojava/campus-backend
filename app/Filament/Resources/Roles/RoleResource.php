<?php

namespace App\Filament\Resources\Roles;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\Roles\Pages\ManageRoles;
use App\Filament\Support\HelpActions;
use App\Models\Role;
use App\Services\ActivityLogger;
use App\Support\JalaliDate;
use App\Support\PermissionCatalog;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class RoleResource extends BaseResource
{
    protected static ?string $model = Role::class;

    protected static ?string $permissionPrefix = 'roles';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-key';

    protected static string|\UnitEnum|null $navigationGroup = "\u{0645}\u{062F}\u{06CC}\u{0631}\u{06CC}\u{062A} \u{0633}\u{0627}\u{0645}\u{0627}\u{0646}\u{0647}";

    protected static ?int $navigationSort = 5;

    public static function getModelLabel(): string
    {
        return 'نقش دسترسی';
    }

    public static function getPluralModelLabel(): string
    {
        return 'نقش‌ها و دسترسی‌ها';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label('شناسهٔ نقش')
                ->required()
                ->alphaDash()
                ->maxLength(50)
                ->unique(ignoreRecord: true)
                ->disabled(fn (?Role $record = null): bool => $record !== null)
                ->dehydrated(fn (?Role $record = null): bool => $record === null)
                ->helperText('شناسه فقط در زمان ایجاد نقش تعیین می‌شود و پس از آن قابل تغییر نیست.'),
            TextInput::make('label')->label('نام نمایشی')->required()->maxLength(60),
            Textarea::make('description')->label('توضیح نقش')->maxLength(255)->rows(3)->columnSpanFull(),
            CheckboxList::make('permissions')
                ->label('دسترسی‌ها')
                ->options(PermissionCatalog::options())
                ->searchable()
                ->bulkToggleable()
                ->columns(2)
                ->required()
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('label')->label('نام نقش')->formatStateUsing(fn (?string $state, Role $record): string => $state ?: $record->name)->searchable()->weight('bold'),
                TextColumn::make('name')->label('شناسه')->searchable(),
                TextColumn::make('users_count')->label('تعداد مدیران')->numeric(),
                TextColumn::make('permissions_count')->label('تعداد دسترسی')->numeric(),
                TextColumn::make('is_preset')
                    ->label('نوع')
                    ->formatStateUsing(fn (bool $state): string => $state ? 'پیش‌فرض سامانه' : 'سفارشی')
                    ->badge(),
                TextColumn::make('updated_at')->label('آخرین تغییر')->formatStateUsing(fn ($state): ?string => JalaliDate::format($state, 'Y/m/d H:i'))->sortable(),
            ])
            ->defaultSort('is_preset', 'desc')
            ->recordActions([
                EditAction::make()
                    ->label('ویرایش')
                    ->authorize('roles.update')
                    ->fillForm(fn (Role $record): array => [
                        'name' => $record->name,
                        'label' => $record->label,
                        'description' => $record->description,
                        'permissions' => $record->permissions->pluck('name')->all(),
                    ])
                    ->using(function (Role $record, array $data): Role {
                        $permissions = array_values(array_intersect(
                            $data['permissions'] ?? [],
                            array_keys(PermissionCatalog::permissions()),
                        ));

                        unset($data['permissions'], $data['name']);

                        $record->update($data);
                        $record->syncPermissions($permissions);

                        app(ActivityLogger::class)->log('role.updated', $record, [
                            'permissions_count' => count($permissions),
                        ]);

                        return $record;
                    })
                    ->extraModalFooterActions([HelpActions::make('راهنمای نقش‌ها', 'filament.help.roles', 'editHelp')]),
                DeleteAction::make()
                    ->label('حذف')
                    ->authorize('roles.delete')
                    ->visible(fn (Role $record): bool => ! $record->is_preset && ! (auth()->user()?->hasRole($record) ?? false))
                    ->before(function (Role $record): void {
                        app(ActivityLogger::class)->log('role.deleted', $record, ['name' => $record->name]);
                    }),
            ])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageRoles::route('/')];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withCount(['users', 'permissions']);
    }

    public static function canEdit(Model $record): bool
    {
        return parent::canEdit($record) && ! $record->isSuperAdmin();
    }

    public static function canDelete(Model $record): bool
    {
        return parent::canDelete($record)
            && ! $record->is_preset
            && ! (auth()->user()?->hasRole($record) ?? false);
    }
}
