<?php

namespace App\Filament\Resources\AppReleases;

use App\Filament\Resources\AppReleases\Pages\ManageAppReleases;
use App\Filament\Resources\BaseResource;
use App\Filament\Support\HelpActions;
use App\Models\AppRelease;
use App\Rules\NewerAppVersionCode;
use App\Rules\ValidApkFile;
use App\Services\ApkInspector;
use App\Services\AppReleaseService;
use App\Support\JalaliDate;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;

class AppReleaseResource extends BaseResource
{
    protected static ?string $model = AppRelease::class;

    protected static ?string $permissionPrefix = 'app_releases';

    protected static string $modelLabelCode = '';

    protected static string $pluralModelLabelCode = '';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDevicePhoneMobile;

    protected static string|\UnitEnum|null $navigationGroup = 'مدیریت سامانه';

    protected static ?int $navigationSort = 4;

    public static function getModelLabel(): string
    {
        return 'نسخهٔ اپ';
    }

    public static function getPluralModelLabel(): string
    {
        return 'نسخه‌های اپ';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            FileUpload::make('apk')
                ->label('فایل APK')
                ->helperText('فقط فایل apk ساخته‌شده از پروژهٔ همین سامانه؛ حداکثر '.config('app_releases.max_size_mb', 150).' مگابایت. پس از انتخاب فایل، نام و شمارهٔ نسخه خودکار از داخل APK خوانده و پر می‌شود و قابل ویرایش است.')
                ->live()
                ->afterStateUpdated(function (mixed $state, Set $set): void {
                    $file = is_array($state) ? reset($state) : $state;

                    if (! $file instanceof UploadedFile) {
                        return;
                    }

                    $path = $file->getRealPath();

                    if ($path === false) {
                        return;
                    }

                    $meta = app(ApkInspector::class)->inspect($path);

                    if (filled($meta['version_name'] ?? null)) {
                        $set('version_name', $meta['version_name']);
                    }

                    if (filled($meta['version_code'] ?? null)) {
                        $set('version_code', $meta['version_code']);
                    }
                })
                ->disk((string) config('app_releases.disk', 'local'))
                ->directory((string) config('app_releases.directory', 'apk'))
                ->visibility('private')
                ->acceptedFileTypes([
                    'application/vnd.android.package-archive',
                    'application/zip',
                    'application/x-zip-compressed',
                    'application/octet-stream',
                ])
                ->maxSize((int) config('app_releases.max_size_mb', 150) * 1024)
                ->rule(new ValidApkFile)
                ->required(fn (string $operation): bool => $operation === 'create')
                ->dehydrated(fn (string $operation): bool => $operation === 'create')
                ->disabled(fn (string $operation): bool => $operation === 'edit')
                ->columnSpanFull(),
            Placeholder::make('apk_info')
                ->label('فایل ثبت‌شده')
                ->content(fn (?AppRelease $record): string => $record === null
                    ? ''
                    : self::humanSize($record->apk_size).' — SHA-256: '.$record->sha256)
                ->visible(fn (string $operation): bool => $operation === 'edit')
                ->columnSpanFull(),
            TextInput::make('version_name')
                ->label('نام نسخه')
                ->placeholder('1.4.0')
                ->helperText('همان versionName داخل APK؛ قالب پیشنهادی: 1.4.0')
                ->required(fn (string $operation): bool => $operation === 'create')
                ->dehydrated(fn (string $operation): bool => $operation === 'create')
                ->disabled(fn (string $operation): bool => $operation === 'edit')
                ->maxLength(20)
                ->rules(['regex:/\A\d+\.\d+\.\d+(?:[-+][0-9A-Za-z.-]+)?\z/']),
            TextInput::make('version_code')
                ->label('شمارهٔ نسخه (versionCode)')
                ->helperText('همین عدد باید با versionCode داخل APK یکی باشد و از versionCode نسخهٔ نصب‌شده روی گوشی بزرگ‌تر باشد؛ برای 1.0.1 عدد 2 ثبت کنید.')
                ->numeric()
                ->integer()
                ->minValue(1)
                ->required(fn (string $operation): bool => $operation === 'create')
                ->dehydrated(fn (string $operation): bool => $operation === 'create')
                ->disabled(fn (string $operation): bool => $operation === 'edit')
                ->unique(ignoreRecord: true)
                ->rule(new NewerAppVersionCode, fn (string $operation): bool => $operation === 'create'),
            Textarea::make('release_notes')
                ->label('یادداشت نسخه')
                ->rows(4)
                ->maxLength(10000)
                ->columnSpanFull(),
            TextInput::make('external_download_url')
                ->label('نشانی دانلود جایگزین (اختیاری)')
                ->helperText('اگر کاربر بخواهد اپ را از نشانی دیگری (مثل کافه‌بازار، مایکت یا سایت دانشگاه) بگیرد، نشانی مستقیم فایل را با https اینجا وارد کنید. دانلود از سرور همین سامانه هم همیشه در دسترس است.')
                ->url()
                ->rules(['starts_with:https://'])
                ->maxLength(2048)
                ->columnSpanFull(),
            Toggle::make('is_mandatory')
                ->label('به‌روزرسانی اجباری')
                ->helperText('اگر روشن باشد، نسخه‌های قدیمی‌تر باید پیش از ادامهٔ کار به‌روزرسانی شوند.')
                ->default(false),
            Toggle::make('is_active')
                ->label('فعال')
                ->helperText('فقط نسخه‌های فعال در API و دانلود عمومی دیده می‌شوند. نسخه‌ها حذف نمی‌شوند؛ فقط غیرفعال می‌شوند.')
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('version_name')
                    ->label('نام نسخه')
                    ->badge()
                    ->sortable(),
                TextColumn::make('version_code')
                    ->label('versionCode')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('apk_size')
                    ->label('حجم فایل')
                    ->formatStateUsing(fn (int $state): string => self::humanSize($state))
                    ->sortable(),
                TextColumn::make('sha256')
                    ->label('SHA-256')
                    ->limit(16)
                    ->tooltip(fn (AppRelease $record): string => $record->sha256),
                TextColumn::make('external_download_url')
                    ->label('نشانی جایگزین')
                    ->placeholder('—')
                    ->limit(30)
                    ->tooltip(fn (AppRelease $record): ?string => $record->external_download_url),
                TextColumn::make('is_mandatory')
                    ->label('اجباری')
                    ->formatStateUsing(fn (bool $state): string => $state ? 'اجباری' : 'اختیاری')
                    ->color(fn (bool $state): string => $state ? 'danger' : 'gray')
                    ->badge(),
                TextColumn::make('is_active')
                    ->label('وضعیت')
                    ->formatStateUsing(fn (bool $state): string => $state ? 'فعال' : 'غیرفعال')
                    ->color(fn (bool $state): string => $state ? 'success' : 'gray')
                    ->badge(),
                TextColumn::make('uploader_name')
                    ->label('بارگذار')
                    ->state(fn (AppRelease $record): string => trim(($record->uploader?->first_name ?? '').' '.($record->uploader?->last_name ?? ''))),
                TextColumn::make('created_at')
                    ->label('زمان بارگذاری')
                    ->formatStateUsing(fn ($state): ?string => JalaliDate::format($state, 'Y/m/d H:i'))
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('is_active')
                    ->label('وضعیت')
                    ->options([1 => 'فعال', 0 => 'غیرفعال']),
                SelectFilter::make('is_mandatory')
                    ->label('نوع به‌روزرسانی')
                    ->options([1 => 'اجباری', 0 => 'اختیاری']),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('ویرایش / تغییر وضعیت')
                    ->using(fn (AppRelease $record, array $data): AppRelease => app(AppReleaseService::class)->update($record, $data))
                    ->extraModalFooterActions([
                        HelpActions::make('راهنمای نسخه‌های اپ', 'filament.help.app-releases', 'editHelp'),
                    ]),
            ])
            ->toolbarActions([]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('uploader');
    }

    public static function getPages(): array
    {
        return ['index' => ManageAppReleases::route('/')];
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    private static function humanSize(int $bytes): string
    {
        if ($bytes >= 1024 * 1024) {
            return number_format($bytes / (1024 * 1024), 2).' مگابایت';
        }

        return number_format($bytes / 1024, 1).' کیلوبایت';
    }
}
