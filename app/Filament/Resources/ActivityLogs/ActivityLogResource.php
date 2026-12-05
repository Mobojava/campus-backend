<?php

namespace App\Filament\Resources\ActivityLogs;

use App\Filament\Resources\ActivityLogs\Pages\ManageActivityLogs;
use App\Filament\Resources\BaseResource;
use App\Models\ActivityLog;
use App\Support\JalaliDate;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ActivityLogResource extends BaseResource
{
    protected static ?string $model = ActivityLog::class;

    protected static string $modelLabelCode = '06440627062706AF0020064106390627064406CC062A';

    protected static string $pluralModelLabelCode = '06440627062706AF0020064106390627064406CC062A';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.student_number')->label('شمارهٔ کاربری')->searchable(),
                TextColumn::make('action')->label('رویداد')->formatStateUsing(fn (string $state): string => self::translateAction($state))->searchable(),
                TextColumn::make('subject_type')->label('گونهٔ موضوع')->formatStateUsing(fn (?string $state): string => self::translateSubject($state))->toggleable(),
                TextColumn::make('subject_id')->label('شناسهٔ موضوع')->sortable(),
                TextColumn::make('properties')->label('جزئیات')->state(fn (ActivityLog $record): string => self::translateProperties($record->properties)),
                TextColumn::make('created_at')->label('زمان رویداد')->formatStateUsing(fn ($state): ?string => JalaliDate::format($state, 'Y/m/d H:i'))->sortable(),
            ])
            ->filters([
                SelectFilter::make('user_id')->label('کاربر')->relationship('user', 'student_number'),
                SelectFilter::make('action')->label('رویداد')->options(fn (): array => ActivityLog::query()->distinct()->orderBy('action')->pluck('action', 'action')->mapWithKeys(fn (string $action): array => [$action => self::translateAction($action)])->all()),
            ])
            ->recordActions([])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageActivityLogs::route('/')];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    private static function translateAction(string $action): string
    {
        return [
            'register' => 'ثبت‌نام کاربر',
            'login' => 'ورود کاربر',
            'login.failed' => 'تلاش ناموفق برای ورود',
            'ticket.created' => 'ثبت درخواست',
            'ticket.replied' => 'پاسخ به درخواست',
            'ticket.closed' => 'بستن درخواست',
            'ticket.reopened' => 'بازگشایی درخواست',
            'reservation.created' => 'ثبت رزرو',
            'reservation.cancelled' => 'لغو رزرو',
            'guest_request.created' => 'ثبت درخواست مهمان',
            'guest_request.assigned' => 'تخصیص خوابگاه',
            'guest_request.approved' => 'تأیید درخواست مهمان',
            'guest_request.rejected' => 'رد درخواست مهمان',
            'user.approved' => 'تأیید کاربر',
            'user.rejected' => 'رد کاربر',
            'user.disabled' => 'مسدودسازی کاربر',
            'user.unblocked' => 'رفع مسدودی کاربر',
            'user.password_reset' => 'تغییر گذرواژهٔ کاربر',
            'student.import' => 'ایمپورت دانشجویان از اکسل',
            'app.update_requested' => 'ثبت نسخهٔ تازهٔ برنامه',
            'notification.sent' => 'ارسال اعلان',
        ][$action] ?? 'رویداد دیگر';
    }

    private static function translateSubject(?string $subject): string
    {
        return match ($subject) {
            'App\\Models\\User' => 'کاربر',
            'App\\Models\\Ticket' => 'درخواست',
            'App\\Models\\Reservation' => 'رزرو',
            'App\\Models\\GuestRequest' => 'درخواست مهمان',
            'App\\Models\\Notification' => 'اعلان',
            'App\\Models\\Announcement' => 'اطلاعیه',
            default => $subject ? 'موضوع دیگر' : '—',
        };
    }

    private static function translateProperties(?array $properties): string
    {
        if (! $properties) {
            return '—';
        }

        $labels = [
            'status' => 'وضعیت',
            'national_id_hash' => 'شناسهٔ رمزنگاری‌شده',
            'reply_id' => 'شناسهٔ پاسخ',
            'assignment_id' => 'شناسهٔ تخصیص',
            'dormitory_id' => 'شناسهٔ خوابگاه',
            'type' => 'گونهٔ اعلان',
            'recipient_id' => 'شناسهٔ گیرنده',
            'file_name' => 'نام فایل',
            'new_count' => 'تعداد حساب جدید',
            'updated_count' => 'تعداد به‌روزرسانی',
            'error_count' => 'تعداد ردیف خطادار',
        ];
        $values = [
            'pending' => 'در انتظار بررسی',
            'active' => 'فعال',
            'answered' => 'پاسخ‌داده‌شده',
            'closed' => 'بسته',
            'assigned' => 'تخصیص‌یافته',
            'approved' => 'تأییدشده',
            'rejected' => 'ردشده',
            'disabled' => 'مسدود',
        ];

        return collect($properties)
            ->map(fn (mixed $value, string $key): string => ($labels[$key] ?? 'جزئیات').': '.(is_string($value) ? ($values[$value] ?? 'ثبت‌شده') : (is_scalar($value) ? (string) $value : 'ثبت‌شده')))
            ->implode('، ');
    }
}
