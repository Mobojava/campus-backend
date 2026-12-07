<?php

namespace App\Filament\Resources\Tickets;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\Tickets\Pages\ManageTickets;
use App\Filament\Resources\Tickets\Pages\TicketChat;
use App\Filament\Support\HelpActions;
use App\Models\Ticket;
use App\Services\ActivityLogger;
use App\Services\NotificationService;
use App\Support\JalaliDate;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class TicketResource extends BaseResource
{
    protected static ?string $model = Ticket::class;

    protected static ?string $permissionPrefix = 'tickets';

    protected static string $modelLabelCode = '062A06CC06A9062A';

    protected static string $pluralModelLabelCode = '062A06CC06A9062A200C06470627';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|\UnitEnum|null $navigationGroup = "\u{062E}\u{062F}\u{0645}\u{0627}\u{062A} \u{062F}\u{0627}\u{0646}\u{0634}\u{062C}\u{0648}\u{06CC}\u{06CC}";

    protected static ?string $navigationParentItem = "\u{067E}\u{0634}\u{062A}\u{06CC}\u{0628}\u{0627}\u{0646}\u{06CC}";

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('category_id')
                    ->label('دسته‌بندی')
                    ->relationship('category', 'name')
                    ->required(),
                Select::make('type')
                    ->label('گونهٔ درخواست')
                    ->options([
                        'problem' => 'گزارش مشکل',
                        'criticism' => 'انتقاد',
                        'suggestion' => 'پیشنهاد',
                        'comment' => 'نظر',
                    ])
                    ->required(),
                TextInput::make('title')
                    ->label('عنوان')
                    ->required(),
                Textarea::make('body')
                    ->label('شرح درخواست')
                    ->required()
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordUrl(fn (Ticket $record): string => static::getUrl('chat', ['record' => $record]))
            ->columns([
                TextColumn::make('user.student_number')
                    ->label('شمارهٔ دانشجویی')
                    ->searchable(),
                TextColumn::make('category.name')
                    ->label('دسته‌بندی')
                    ->searchable(),
                TextColumn::make('type')
                    ->label('گونهٔ درخواست')
                    ->formatStateUsing(fn (string $state): string => ['problem' => 'گزارش مشکل', 'criticism' => 'انتقاد', 'suggestion' => 'پیشنهاد', 'comment' => 'نظر'][$state] ?? $state)
                    ->badge(),
                TextColumn::make('title')
                    ->label('عنوان')
                    ->searchable(),
                TextColumn::make('status')
                    ->label('وضعیت')
                    ->formatStateUsing(fn (string $state): string => ['open' => 'باز', 'answered' => 'پاسخ‌داده‌شده', 'closed' => 'بسته'][$state] ?? $state)
                    ->badge(),
                TextColumn::make('created_at')
                    ->label('زمان ثبت')
                    ->formatStateUsing(fn ($state): ?string => JalaliDate::format($state))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('آخرین تغییر')
                    ->formatStateUsing(fn ($state): ?string => JalaliDate::format($state))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->label('وضعیت')->options(['open' => 'باز', 'answered' => 'پاسخ‌داده‌شده', 'closed' => 'بسته']),
                SelectFilter::make('category_id')->label('دسته‌بندی')->relationship('category', 'name'),
            ])
            ->recordActions([
                Action::make('chat')
                    ->label('گفت‌وگو')
                    ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                    ->url(fn (Ticket $record): string => static::getUrl('chat', ['record' => $record])),
                Action::make('view')->label('نمایش جزئیات')->modalContent(fn (Ticket $record) => view('filament.tickets.details', [
                    'ticket' => $record->load(['user', 'category', 'replies.user', 'attachments']),
                ]))->modalWidth('3xl')->modalSubmitAction(false)->modalCancelActionLabel('بستن'),
                EditAction::make()->label('ویرایش')->authorize('tickets.update')->extraModalFooterActions([HelpActions::make('راهنمای تیکت‌ها', 'filament.help.tickets', 'editHelp')]),
                Action::make('reply')->label('ثبت پاسخ')->authorize('tickets.reply')->form([Textarea::make('body')->label('متن پاسخ')->required()->maxLength(10000)])->visible(fn (Ticket $record): bool => $record->status !== 'closed')->action(function (Ticket $record, array $data): void {
                    $reply = $record->replies()->create(['user_id' => auth()->id(), 'body' => $data['body']]);
                    $record->update(['status' => 'answered']);
                    app(ActivityLogger::class)->log('ticket.replied', $record, ['reply_id' => $reply->id]);
                    app(NotificationService::class)->notifyTicketReplied($record);
                }),
                Action::make('close')->label('بستن درخواست')->authorize('tickets.close')->color('danger')->requiresConfirmation()->visible(fn (Ticket $record): bool => $record->status !== 'closed')->action(function (Ticket $record): void {
                    $record->update(['status' => 'closed', 'closed_at' => now(), 'closed_by' => auth()->id()]);
                    app(ActivityLogger::class)->log('ticket.closed', $record);
                    app(NotificationService::class)->notifyTicketClosed($record);
                }),
                Action::make('reopen')->label('بازگشایی درخواست')->authorize('tickets.reopen')->visible(fn (Ticket $record): bool => $record->status === 'closed')->action(function (Ticket $record): void {
                    $record->update(['status' => 'open', 'closed_at' => null, 'closed_by' => null]);
                    app(ActivityLogger::class)->log('ticket.reopened', $record);
                }),
            ])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageTickets::route('/'),
            'chat' => TicketChat::route('/{record}/chat'),
        ];
    }
}
