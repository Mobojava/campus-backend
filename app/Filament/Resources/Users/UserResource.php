<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Admins\AdminResource;
use App\Filament\Resources\BaseResource;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Filament\Resources\Users\Pages\StudentImport;
use App\Filament\Support\HelpActions;
use App\Models\ActivityLog;
use App\Models\User;
use App\Rules\IranianNationalId;
use App\Services\ActivityLogger;
use App\Services\InitialPasswordService;
use App\Support\JalaliDate;
use App\Support\PersianDigits;
use App\Support\Reports\Masker;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class UserResource extends BaseResource
{
    protected static ?string $model = User::class;

    protected static ?string $permissionPrefix = 'users';

    protected static string $modelLabelCode = '06A90627063106280631';

    protected static string $pluralModelLabelCode = '06A9062706310628063106270646';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('first_name')->label('نام')->required()->maxLength(60),
            TextInput::make('last_name')->label('نام خانوادگی')->required()->maxLength(60),
            TextInput::make('national_id')
                ->label('کد ملی')
                ->required()
                ->length(10)
                ->rule(new IranianNationalId)
                ->unique(ignoreRecord: true)
                ->mutateStateForValidationUsing(fn (?string $state): ?string => $state === null ? null : PersianDigits::toEnglish($state))
                ->dehydrateStateUsing(fn (?string $state): ?string => $state === null ? null : PersianDigits::toEnglish($state))
                ->validationMessages([
                    'required' => 'کد ملی الزامی است.',
                    'length' => 'کد ملی باید ۱۰ رقم باشد.',
                    'unique' => 'این کد ملی قبلاً برای حساب دیگری ثبت شده است.',
                ]),
            TextInput::make('student_number')
                ->label('شمارهٔ دانشجویی')
                ->required()
                ->maxLength(20)
                ->unique(ignoreRecord: true)
                ->mutateStateForValidationUsing(fn (?string $state): ?string => $state === null ? null : PersianDigits::toEnglish($state))
                ->dehydrateStateUsing(fn (?string $state): ?string => $state === null ? null : PersianDigits::toEnglish($state))
                ->validationMessages([
                    'required' => 'شمارهٔ دانشجویی الزامی است.',
                    'unique' => 'این شمارهٔ دانشجویی قبلاً ثبت شده است.',
                ]),
            TextInput::make('phone')->label('شمارهٔ همراه')->tel()->maxLength(15),
            Select::make('gender')->label('جنسیت')->options(['male' => 'مرد', 'female' => 'زن'])->default('male')->required(),
            Select::make('course_type')->label('نوع دوره')->options(['daily' => 'روزانه', 'evening' => 'نوبت دوم'])->default('evening')->required(fn (string $operation): bool => $operation === 'create'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('first_name')->label('نام')->searchable(),
                TextColumn::make('last_name')->label('نام خانوادگی')->searchable(),
                TextColumn::make('national_id')->label('کد ملی')->formatStateUsing(fn (?string $state): string => Masker::nationalId($state))->searchable(),
                TextColumn::make('student_number')->label('شمارهٔ دانشجویی')->searchable(),
                TextColumn::make('phone')->label('شمارهٔ همراه')->searchable(),
                TextColumn::make('course_type')->label('نوع دوره')->formatStateUsing(fn (?string $state): string => ['daily' => 'روزانه', 'evening' => 'نوبت دوم'][$state] ?? '—')->badge(),
                TextColumn::make('gender')->label('جنسیت')->formatStateUsing(fn (string $state): string => ['male' => 'مرد', 'female' => 'زن'][$state] ?? $state)->badge(),
                TextColumn::make('status')->label('وضعیت')->formatStateUsing(fn (string $state): string => ['pending' => 'در انتظار بررسی', 'active' => 'فعال', 'rejected' => 'ردشده', 'disabled' => 'مسدود'][$state] ?? $state)->badge(),
                TextColumn::make('initial_password_expires_at')
                    ->label('وضعیت رمز اولیه')
                    ->formatStateUsing(fn ($state, User $record): string => self::initialPasswordStatus($record, $state))
                    ->description(fn (User $record): ?string => $record->must_change_password ? 'رمز اولیه هنوز تغییر نکرده است.' : null),
                TextColumn::make('samad_verified_at')
                    ->label('اتصال سماد')
                    ->formatStateUsing(fn ($state): string => $state ? (JalaliDate::format($state, 'Y/m/d H:i') ?? '') : 'متصل نشده'),
                TextColumn::make('approved_at')->label('زمان تأیید')->formatStateUsing(fn ($state): ?string => JalaliDate::format($state, 'Y/m/d H:i'))->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label('وضعیت')->options(['pending' => 'در انتظار بررسی', 'active' => 'فعال', 'rejected' => 'ردشده', 'disabled' => 'مسدود']),
                SelectFilter::make('gender')->label('جنسیت')->options(['male' => 'مرد', 'female' => 'زن']),
                SelectFilter::make('course_type')->label('نوع دوره')->options(['daily' => 'روزانه', 'evening' => 'نوبت دوم']),
                SelectFilter::make('must_change_password')
                    ->label('رمز اولیه تغییر نکرده')
                    ->options(['1' => 'بله', '0' => 'خیر'])
                    ->query(fn (Builder $query, array $data): Builder => match ((string) ($data['value'] ?? '')) {
                        '1' => $query->where('must_change_password', true),
                        '0' => $query->where('must_change_password', false),
                        default => $query,
                    }),
                SelectFilter::make('auth_source')
                    ->label('منبع احراز هویت')
                    ->options(['direct' => 'ورود مستقیم', 'samad' => 'سماد']),
                SelectFilter::make('samad')
                    ->label('اتصال سماد')
                    ->options(['1' => 'متصل', '0' => 'متصل نشده'])
                    ->query(fn (Builder $query, array $data): Builder => match ((string) ($data['value'] ?? '')) {
                        '1' => $query->whereNotNull('samad_verified_at'),
                        '0' => $query->whereNull('samad_verified_at'),
                        default => $query,
                    }),
            ])
            ->recordActions([
                EditAction::make()->label('ویرایش')->extraModalFooterActions([HelpActions::make('راهنمای کاربران', 'filament.help.users', 'editHelp')]),
                Action::make('promoteToAdmin')
                    ->label('ارتقا به مدیر')
                    ->icon(Heroicon::OutlinedShieldCheck)
                    ->authorize('admins.create')
                    ->modalHeading(fn (User $record): string => 'ارتقای «'.$record->getFilamentName().'» به مدیر')
                    ->modalDescription('این حساب از فهرست دانشجویان خارج و به بخش «مدیران» منتقل می‌شود و بر اساس نقش‌های انتخابی می‌تواند وارد پنل شود.')
                    ->modalSubmitActionLabel('ارتقا به مدیر')
                    ->form([
                        Select::make('roles')
                            ->label('نقش و سطح دسترسی')
                            ->multiple()
                            ->required()
                            ->searchable()
                            ->options(fn (): array => AdminResource::roleOptions())
                            ->helperText('دسترسی این حساب در پنل بر اساس نقش‌های انتخاب‌شده تعیین می‌شود.')
                            ->columnSpanFull(),
                    ])
                    ->action(function (User $record, array $data): void {
                        $roles = AdminResource::assignableRoles($data['roles'] ?? []);

                        $record->forceFill([
                            'role' => 'admin',
                            'status' => 'active',
                            'approved_at' => $record->approved_at ?? now(),
                            'approved_by' => auth()->id(),
                        ])->save();

                        $record->syncRoles($roles);

                        app(ActivityLogger::class)->log('admin.promoted', $record, [
                            'roles' => $record->roles()->pluck('name')->all(),
                        ]);
                    }),
                Action::make('approve')->label('تأیید')->authorize('users.approve')->visible(fn (User $record): bool => $record->status === 'pending')->action(fn (User $record) => self::setStatus($record, 'active')),
                Action::make('reject')->label('رد درخواست')->authorize('users.approve')->visible(fn (User $record): bool => $record->status === 'pending')->action(fn (User $record) => self::setStatus($record, 'rejected')),
                Action::make('resetPassword')
                    ->label('بازنشانی گذرواژه')
                    ->authorize('users.reset_password')
                    ->requiresConfirmation()
                    ->modalHeading('بازنشانی گذرواژهٔ دانشجو')
                    ->modalDescription('گذرواژهٔ فعلی باطل می‌شود و رمز اولیهٔ تازه ساخته می‌شود. رمز تازه فقط یک‌بار نمایش داده خواهد شد.')
                    ->modalSubmitActionLabel('بازنشانی')
                    ->form([
                        Toggle::make('identity_verified')
                            ->label('هویت دانشجو حضوری بررسی شد')
                            ->required()
                            ->rule('accepted')
                            ->validationMessages(['accepted' => 'پیش از بازنشانی، بررسی حضوری هویت دانشجو را تأیید کنید.']),
                    ])
                    ->action(function (User $record): void {
                        $service = app(InitialPasswordService::class);
                        $plainPassword = $service->generate($record);
                        $service->apply($record, $plainPassword);

                        app(ActivityLogger::class)->log('user.password_reset', $record, [
                            'must_change_password' => true,
                            'initial_password_expires_at' => $record->initial_password_expires_at?->toDateTimeString(),
                        ]);

                        Notification::make()
                            ->title('گذرواژهٔ اولیهٔ تازه ساخته شد')
                            ->body('رمز اولیه: '.$plainPassword.' — این رمز فقط یک‌بار نمایش داده می‌شود و ذخیره نمی‌شود.')
                            ->persistent()
                            ->send();
                    }),
                Action::make('toggleStatus')
                    ->label(fn (User $record): string => $record->status === 'active' ? 'مسدود کردن حساب' : 'رفع مسدودی حساب')
                    ->authorize('users.block')
                    ->color(fn (User $record): string => $record->status === 'active' ? 'danger' : 'success')
                    ->requiresConfirmation()
                    ->modalHeading(fn (User $record): string => $record->status === 'active' ? 'مسدودسازی حساب کاربری' : 'رفع مسدودی حساب کاربری')
                    ->modalDescription(fn (User $record): string => $record->status === 'active'
                        ? 'پس از مسدودسازی، این کاربر نمی‌تواند وارد برنامه یا از خدمات آن استفاده کند. هر زمان می‌توانید حساب را دوباره فعال کنید.'
                        : 'با رفع مسدودی، دسترسی این کاربر به ورود و خدمات سامانه دوباره برقرار می‌شود.')
                    ->modalSubmitActionLabel(fn (User $record): string => $record->status === 'active' ? 'مسدودسازی حساب' : 'رفع مسدودی')
                    ->visible(fn (User $record): bool => $record->id !== auth()->id() && in_array($record->status, ['active', 'disabled'], true))
                    ->action(fn (User $record) => self::setStatus($record, $record->status === 'active' ? 'disabled' : 'active')),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('approve')->label('تأیید موارد برگزیده')->authorize('users.approve')->action(function (Collection $records): void {
                        $records->each(fn (User $user) => self::setStatus($user, 'active'));
                    }),
                    BulkAction::make('reject')->label('رد موارد برگزیده')->authorize('users.approve')->action(function (Collection $records): void {
                        $records->each(fn (User $user) => self::setStatus($user, 'rejected'));
                    }),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageUsers::route('/'),
            'import' => StudentImport::route('/import'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('role', 'student');
    }

    public static function getModelLabel(): string
    {
        return 'دانشجو';
    }

    public static function getPluralModelLabel(): string
    {
        return 'دانشجویان';
    }

    private static function initialPasswordStatus(User $user, mixed $state): string
    {
        if (! $user->must_change_password) {
            return 'تغییر کرده';
        }

        if ($state === null) {
            return 'بدون انقضا';
        }

        if ($state->isPast()) {
            return 'منقضی شده';
        }

        $days = (int) now()->startOfDay()->diffInDays($state->copy()->startOfDay());

        return (JalaliDate::format($state, 'Y/m/d') ?? '').' — '.$days.' روز مانده';
    }

    private static function setStatus(User $user, string $status): void
    {
        $previousStatus = $user->status;

        $user->forceFill([
            'status' => $status,
            'approved_at' => in_array($status, ['active', 'disabled'], true) ? ($user->approved_at ?? now()) : null,
            'approved_by' => $status === 'active' ? auth()->id() : ($status === 'disabled' ? $user->approved_by : null),
        ])->save();

        ActivityLog::create([
            'user_id' => auth()->id(),
            'action' => match ($status) {
                'active' => $previousStatus === 'disabled' ? 'user.unblocked' : 'user.approved',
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
