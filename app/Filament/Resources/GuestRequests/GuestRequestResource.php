<?php

namespace App\Filament\Resources\GuestRequests;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\GuestRequests\Pages\ManageGuestRequests;
use App\Models\Dormitory;
use App\Models\GuestRequest;
use App\Services\ActivityLogger as ActivityLoggerService;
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

    protected static string $modelLabelCode = '062F0631062E064806270633062A0020064506CC064706450627064606CC';

    protected static string $pluralModelLabelCode = '062F0631062E064806270633062A0020064506CC064706450627064606CC';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('host_student_number')->searchable(),
                TextColumn::make('guest_first_name')->searchable(),
                TextColumn::make('guest_last_name')->searchable(),
                TextColumn::make('guest_national_id')->formatStateUsing(fn (?string $state): string => $state ? str_repeat('*', max(0, strlen($state) - 4)).substr($state, -4) : ''),
                TextColumn::make('guest_phone')->searchable(),
                TextColumn::make('guest_university'),
                TextColumn::make('nights')->numeric(),
                TextColumn::make('arrival_date')->formatStateUsing(fn ($state): ?string => JalaliDate::format($state))->sortable(),
                TextColumn::make('status')->badge(),
                TextColumn::make('admin_note')->limit(40),
            ])
            ->filters([
                SelectFilter::make('status')->options(['pending' => 'Pending', 'assigned' => 'Assigned', 'approved' => 'Approved', 'rejected' => 'Rejected']),
            ])
            ->recordActions([
                Action::make('view')->label('View details')->modalContent(fn (GuestRequest $record) => view('filament.guest-requests.details', [
                    'guestRequest' => $record->load(['host', 'assignment.dormitory', 'assignment.attachments']),
                ]))->modalWidth('3xl')->modalSubmitAction(false)->modalCancelActionLabel('Close'),
                Action::make('assign')->label('Assign dormitory')->form([
                    Select::make('dormitory_id')->options(fn (): array => Dormitory::where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())->searchable()->required(),
                    TextInput::make('room_number')->required()->maxLength(10),
                    TextInput::make('bed_number')->maxLength(10),
                    TextInput::make('note')->maxLength(255),
                    FileUpload::make('photos')->multiple()->image()->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(5120)->disk('public')->directory('attachments'),
                    FileUpload::make('signature')->image()->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(5120)->disk('public')->directory('attachments'),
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
                }),
                Action::make('approve')->label('Approve')->visible(fn (GuestRequest $record): bool => $record->status === 'assigned' && $record->assignment()->exists())->requiresConfirmation()->action(function (GuestRequest $record): void {
                    $record->assignment->update(['supervisor_approved_at' => now()]);
                    $record->update(['status' => 'approved']);
                    app(ActivityLoggerService::class)->log('guest_request.approved', $record);
                }),
                Action::make('reject')->label('Reject')->color('danger')->form([Textarea::make('admin_note')->required()])->visible(fn (GuestRequest $record): bool => in_array($record->status, ['pending', 'assigned'], true))->action(function (GuestRequest $record, array $data): void {
                    $record->update(['status' => 'rejected', 'admin_note' => $data['admin_note']]);
                    app(ActivityLoggerService::class)->log('guest_request.rejected', $record);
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
