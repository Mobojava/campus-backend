<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Filament\Support\HelpActions;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Support\JalaliDate;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class UserResource extends BaseResource
{
    protected static ?string $model = User::class;

    protected static string $modelLabelCode = '06A90627063106280631';

    protected static string $pluralModelLabelCode = '06A9062706310628063106270646';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('first_name')->label("\u{0646}\u{0627}\u{0645}")->required()->maxLength(60),
            TextInput::make('last_name')->label("\u{0646}\u{0627}\u{0645} \u{062E}\u{0627}\u{0646}\u{0648}\u{0627}\u{062F}\u{06AF}\u{06CC}")->required()->maxLength(60),
            TextInput::make('national_id')->label("\u{06A9}\u{062F} \u{0645}\u{0644}\u{06CC}")->required()->length(10)->unique(ignoreRecord: true),
            TextInput::make('student_number')->label("\u{0634}\u{0645}\u{0627}\u{0631}\u{0647} \u{062F}\u{0627}\u{0646}\u{0634}\u{062C}\u{0648}\u{06CC}\u{06CC}")->required()->maxLength(20)->unique(ignoreRecord: true),
            TextInput::make('phone')->label('ط´ظ…ط§ط±ظ‡ظ” ظ‡ظ…ط±ط§ظ‡')->tel()->maxLength(15),
            TextInput::make('password')->label('ع¯ط°ط±ظˆط§عکظ‡')->password()->required(fn (string $operation): bool => $operation === 'create')->dehydrated(fn (?string $state): bool => filled($state)),
            Select::make('gender')->label('ط¬ظ†ط³غŒطھ')->options(['male' => 'ظ…ط±ط¯', 'female' => 'ط²ظ†'])->default('male')->required(),
            Select::make('role')->label('ظ†ظ‚ط´ ع©ط§ط±ط¨ط±غŒ')->options(['student' => 'ط¯ط§ظ†ط´ط¬ظˆ', 'admin' => 'ظ…ط¯غŒط±'])->default('student')->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('first_name')->label('ظ†ط§ظ…')->searchable(),
                TextColumn::make('last_name')->label('ظ†ط§ظ… ط®ط§ظ†ظˆط§ط¯ع¯غŒ')->searchable(),
                TextColumn::make('national_id')->label('ع©ط¯ ظ…ظ„غŒ')->formatStateUsing(fn (?string $state): string => $state ? str_repeat('*', max(0, strlen($state) - 4)).substr($state, -4) : '')->searchable(),
                TextColumn::make('student_number')->label('ط´ظ…ط§ط±ظ‡ظ” ط¯ط§ظ†ط´ط¬ظˆغŒغŒ')->searchable(),
                TextColumn::make('phone')->label('ط´ظ…ط§ط±ظ‡ظ” ظ‡ظ…ط±ط§ظ‡')->searchable(),
                TextColumn::make('gender')->label('ط¬ظ†ط³غŒطھ')->formatStateUsing(fn (string $state): string => ['male' => 'ظ…ط±ط¯', 'female' => 'ط²ظ†'][$state] ?? $state)->badge(),
                TextColumn::make('role')->label('ظ†ظ‚ط´ ع©ط§ط±ط¨ط±غŒ')->formatStateUsing(fn (string $state): string => ['student' => 'ط¯ط§ظ†ط´ط¬ظˆ', 'admin' => 'ظ…ط¯غŒط±'][$state] ?? $state)->badge(),
                TextColumn::make('status')->label('ظˆط¶ط¹غŒطھ')->formatStateUsing(fn (string $state): string => ['pending' => 'ط¯ط± ط§ظ†طھط¸ط§ط± ط¨ط±ط±ط³غŒ', 'active' => 'ظپط¹ط§ظ„', 'rejected' => 'ط±ط¯ط´ط¯ظ‡', 'disabled' => 'ط؛غŒط±ظپط¹ط§ظ„'][$state] ?? $state)->badge(),
                TextColumn::make('approved_at')->label('ط²ظ…ط§ظ† طھط£غŒغŒط¯')->formatStateUsing(fn ($state): ?string => JalaliDate::format($state, 'Y/m/d H:i'))->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label('ظˆط¶ط¹غŒطھ')->options(['pending' => 'ط¯ط± ط§ظ†طھط¸ط§ط± ط¨ط±ط±ط³غŒ', 'active' => 'ظپط¹ط§ظ„', 'rejected' => 'ط±ط¯ط´ط¯ظ‡', 'disabled' => 'ط؛غŒط±ظپط¹ط§ظ„']),
                SelectFilter::make('gender')->label('ط¬ظ†ط³غŒطھ')->options(['male' => 'ظ…ط±ط¯', 'female' => 'ط²ظ†']),
            ])
            ->recordActions([
                EditAction::make()->label('ظˆغŒط±ط§غŒط´')->extraModalFooterActions([HelpActions::make('راهنمای کاربران', 'filament.help.users', 'editHelp')]),
                Action::make('approve')->label('طھط£غŒغŒط¯')->visible(fn (User $record): bool => $record->status === 'pending')->action(fn (User $record) => self::setStatus($record, 'active')),
                Action::make('reject')->label('ط±ط¯ ط¯ط±ط®ظˆط§ط³طھ')->visible(fn (User $record): bool => $record->status === 'pending')->action(fn (User $record) => self::setStatus($record, 'rejected')),
                Action::make('toggleStatus')->label(fn (User $record): string => $record->status === 'active' ? 'ط؛غŒط±ظپط¹ط§ظ„â€Œط³ط§ط²غŒ' : 'ظپط¹ط§ظ„â€Œط³ط§ط²غŒ')->visible(fn (User $record): bool => in_array($record->status, ['active', 'disabled'], true))->action(fn (User $record) => self::setStatus($record, $record->status === 'active' ? 'disabled' : 'active')),
                Action::make('resetPassword')->label('طھط؛غŒغŒط± ع¯ط°ط±ظˆط§عکظ‡')->form([TextInput::make('password')->label('ع¯ط°ط±ظˆط§عکظ‡ظ” طھط§ط²ظ‡')->password()->required()->minLength(8)])->action(function (User $record, array $data): void {
                    $record->update(['password' => $data['password']]);
                    app(ActivityLogger::class)->log('user.password_reset', $record);
                }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('approve')->label('طھط£غŒغŒط¯ ظ…ظˆط§ط±ط¯ ط¨ط±ع¯ط²غŒط¯ظ‡')->action(function (Collection $records): void {
                        $records->each(fn (User $user) => self::setStatus($user, 'active'));
                    }),
                    BulkAction::make('reject')->label('ط±ط¯ ظ…ظˆط§ط±ط¯ ط¨ط±ع¯ط²غŒط¯ظ‡')->action(function (Collection $records): void {
                        $records->each(fn (User $user) => self::setStatus($user, 'rejected'));
                    }),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageUsers::route('/')];
    }

    private static function setStatus(User $user, string $status): void
    {
        $user->forceFill([
            'status' => $status,
            'approved_at' => in_array($status, ['active', 'disabled'], true) ? ($user->approved_at ?? now()) : null,
            'approved_by' => $status === 'active' ? auth()->id() : ($status === 'disabled' ? $user->approved_by : null),
        ])->save();

        ActivityLog::create([
            'user_id' => auth()->id(),
            'action' => match ($status) {
                'active' => 'user.approved',
                'rejected' => 'user.rejected',
                default => 'user.disabled',
            },
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'properties' => ['status' => $status],
            'ip_address' => request()->ip(),
            'user_agent' => substr((string) request()->userAgent(), 0, 255),
        ]);
    }
}
