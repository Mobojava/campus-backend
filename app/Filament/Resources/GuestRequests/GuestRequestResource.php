<?php

namespace App\Filament\Resources\GuestRequests;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\GuestRequests\Pages\ManageGuestRequests;
use App\Models\Dormitory;
use App\Models\GuestRequest;
use App\Services\ActivityLogger as ActivityLoggerService;
use App\Services\GuestAvailabilityService;
use App\Services\NotificationService;
use App\Support\JalaliDate;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;

class GuestRequestResource extends BaseResource
{
    protected static ?string $model = GuestRequest::class;

    protected static ?string $permissionPrefix = 'guest_requests';

    protected static string $modelLabelCode = '062F0631062E064806270633062A0020064506CC064706450627064606CC';

    protected static string $pluralModelLabelCode = '062F0631062E064806270633062A0020064506CC064706450627064606CC';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice;

    protected static string|\UnitEnum|null $navigationGroup = "\u{062E}\u{062F}\u{0645}\u{0627}\u{062A} \u{062F}\u{0627}\u{0646}\u{0634}\u{062C}\u{0648}\u{06CC}\u{06CC}";

    protected static ?string $navigationParentItem = "\u{062E}\u{0648}\u{0627}\u{0628}\u{06AF}\u{0627}\u{0647} \u{0648} \u{0645}\u{06CC}\u{0647}\u{0645}\u{0627}\u{0646}\u{06CC}";

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('host_student_number')->label('شمارهٔ دانشجویی میزبان')->searchable(),
                TextColumn::make('guest_first_name')->label('نام مهمان')->searchable(),
                TextColumn::make('guest_last_name')->label('نام خانوادگی مهمان')->searchable(),
                TextColumn::make('guest_national_id')->label('کد ملی مهمان')->formatStateUsing(fn (?string $state): string => $state ? str_repeat('*', max(0, strlen($state) - 4)).substr($state, -4) : ''),
                TextColumn::make('guest_phone')->label('شمارهٔ همراه مهمان')->searchable(),
                TextColumn::make('guest_university')->label('دانشگاه مهمان'),
                TextColumn::make('nights')->label('تعداد شب')->numeric(),
                TextColumn::make('arrival_date')->label('تاریخ ورود')->formatStateUsing(fn ($state): ?string => JalaliDate::format($state, 'Y/m/d'))->sortable(),
                TextColumn::make('status')->label('وضعیت')->formatStateUsing(fn (string $state): string => ['pending' => 'در انتظار بررسی', 'assigned' => 'خوابگاه تخصیص‌یافته', 'approved' => 'تأییدشده', 'rejected' => 'ردشده'][$state] ?? $state)->badge(),
                TextColumn::make('admin_note')->label('یادداشت مدیر')->limit(40),
            ])
            ->filters([
                SelectFilter::make('status')->label('وضعیت')->options(['pending' => 'در انتظار بررسی', 'assigned' => 'خوابگاه تخصیص‌یافته', 'approved' => 'تأییدشده', 'rejected' => 'ردشده']),
            ])
            ->recordActions([
                Action::make('view')->label('نمایش جزئیات')->modalContent(fn (GuestRequest $record) => view('filament.guest-requests.details', [
                    'guestRequest' => $record->load(['host', 'assignment.dormitory', 'assignment.attachments']),
                ]))->modalWidth('3xl')->modalSubmitAction(false)->modalCancelActionLabel('بستن'),
                Action::make('assign')->label('تخصیص خوابگاه')->authorize('guest_requests.assign')->form([
                    Select::make('dormitory_id')->label('خوابگاه')->options(fn (): array => Dormitory::where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())->searchable()->required(),
                    TextInput::make('room_number')->label('شمارهٔ اتاق')->required()->maxLength(10),
                    TextInput::make('bed_number')->label('شمارهٔ تخت')->maxLength(10),
                    TextInput::make('note')->label('یادداشت')->maxLength(255),
                    FileUpload::make('photos')->label('تصویرها')->multiple()->image()->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(5120)->disk('public')->directory('attachments'),
                    FileUpload::make('signature')->label('تصویر امضا')->image()->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(5120)->disk('public')->directory('attachments'),
                ])->action(function (GuestRequest $record, array $data): void {
                    $assignment = $record->assignment()->updateOrCreate([], [
                        'dormitory_id' => $data['dormitory_id'],
                        'room_number' => $data['room_number'],
                        'bed_number' => $data['bed_number'] ?? null,
                        'assigned_by' => auth()->id(),
                        'note' => $data['note'] ?? null,
                    ]);
                    $record->update(['status' => 'assigned']);

                    $files = [...($data['photos'] ?? []), ...array_filter([$data['signature'] ?? null])];
                    $disk = Storage::disk('public');
                    foreach ($files as $path) {
                        $assignment->attachments()->create([
                            'path' => $path,
                            'mime_type' => $disk->mimeType($path) ?: 'application/octet-stream',
                            'size' => $disk->size($path),
                        ]);
                    }

                    app(ActivityLoggerService::class)->log('guest_request.assigned', $record, [
                        'assignment_id' => $assignment->id,
                        'dormitory_id' => $assignment->dormitory_id,
                    ]);
                    app(NotificationService::class)->notifyGuestRequestUpdated($record);
                }),
                Action::make('approve')->label('تأیید درخواست')->authorize('guest_requests.approve')->visible(fn (GuestRequest $record): bool => $record->status === 'assigned' && $record->assignment()->exists())->requiresConfirmation()->modalDescription(function (GuestRequest $record): string {
                    $dormitory = $record->assignment?->dormitory;

                    if (! $dormitory) {
                        return 'با تأیید، وضعیت درخواست به «تأییدشده» تغییر می‌کند.';
                    }

                    $warnings = app(GuestAvailabilityService::class)->capacityWarnings(
                        $dormitory,
                        $record->arrival_date->copy(),
                        $record->nights,
                        $record->id,
                    );
                    $label = app(GuestAvailabilityService::class)->dormitoryLabel($dormitory);

                    if ($warnings === []) {
                        return 'با تأیید، وضعیت درخواست به «تأییدشده» تغییر می‌کند و ظرفیت '.$label.' کافی است.';
                    }

                    return 'هشدار: با تأیید این درخواست، ظرفیت '.$label.' در تاریخ '.implode('، ', $warnings).' تکمیل یا بیش از ظرفیت می‌شود. در صورت اطمینان می‌توانید تأیید کنید.';
                })->action(function (GuestRequest $record): void {
                    $record->assignment->update(['supervisor_approved_at' => now()]);
                    $record->update(['status' => 'approved']);
                    app(ActivityLoggerService::class)->log('guest_request.approved', $record);
                    app(NotificationService::class)->notifyGuestRequestUpdated($record);
                }),
                Action::make('reject')->label('رد درخواست')->authorize('guest_requests.reject')->color('danger')->form([Textarea::make('admin_note')->label('دلیل رد')->required()])->visible(fn (GuestRequest $record): bool => in_array($record->status, ['pending', 'assigned'], true))->action(function (GuestRequest $record, array $data): void {
                    $record->update(['status' => 'rejected', 'admin_note' => $data['admin_note']]);
                    app(ActivityLoggerService::class)->log('guest_request.rejected', $record);
                    app(NotificationService::class)->notifyGuestRequestUpdated($record);
                }),
            ])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageGuestRequests::route('/')];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
