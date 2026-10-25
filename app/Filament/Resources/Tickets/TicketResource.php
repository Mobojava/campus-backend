<?php

namespace App\Filament\Resources\Tickets;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\Tickets\Pages\ManageTickets;
use App\Filament\Support\HelpActions;
use App\Models\Ticket;
use App\Services\ActivityLogger;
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

    protected static string $modelLabelCode = '062A06CC06A9062A';

    protected static string $pluralModelLabelCode = '062A06CC06A9062A200C06470627';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('category_id')
                    ->label('ط¯ط³طھظ‡â€Œط¨ظ†ط¯غŒ')
                    ->relationship('category', 'name')
                    ->required(),
                Select::make('type')
                    ->label('ع¯ظˆظ†ظ‡ظ” ط¯ط±ط®ظˆط§ط³طھ')
                    ->options([
                        'problem' => 'ع¯ط²ط§ط±ط´ ظ…ط´ع©ظ„',
                        'criticism' => 'ط§ظ†طھظ‚ط§ط¯',
                        'suggestion' => 'ظ¾غŒط´ظ†ظ‡ط§ط¯',
                        'comment' => 'ظ†ط¸ط±',
                    ])
                    ->required(),
                TextInput::make('title')
                    ->label('ط¹ظ†ظˆط§ظ†')
                    ->required(),
                Textarea::make('body')
                    ->label('ط´ط±ط­ ط¯ط±ط®ظˆط§ط³طھ')
                    ->required()
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.student_number')
                    ->label('ط´ظ…ط§ط±ظ‡ظ” ط¯ط§ظ†ط´ط¬ظˆغŒغŒ')
                    ->searchable(),
                TextColumn::make('category.name')
                    ->label('ط¯ط³طھظ‡â€Œط¨ظ†ط¯غŒ')
                    ->searchable(),
                TextColumn::make('type')
                    ->label('ع¯ظˆظ†ظ‡ظ” ط¯ط±ط®ظˆط§ط³طھ')
                    ->formatStateUsing(fn (string $state): string => ['problem' => 'ع¯ط²ط§ط±ط´ ظ…ط´ع©ظ„', 'criticism' => 'ط§ظ†طھظ‚ط§ط¯', 'suggestion' => 'ظ¾غŒط´ظ†ظ‡ط§ط¯', 'comment' => 'ظ†ط¸ط±'][$state] ?? $state)
                    ->badge(),
                TextColumn::make('title')
                    ->label('ط¹ظ†ظˆط§ظ†')
                    ->searchable(),
                TextColumn::make('status')
                    ->label('ظˆط¶ط¹غŒطھ')
                    ->formatStateUsing(fn (string $state): string => ['open' => 'ط¨ط§ط²', 'answered' => 'ظ¾ط§ط³ط®â€Œط¯ط§ط¯ظ‡â€Œط´ط¯ظ‡', 'closed' => 'ط¨ط³طھظ‡'][$state] ?? $state)
                    ->badge(),
                TextColumn::make('created_at')
                    ->label('ط²ظ…ط§ظ† ط«ط¨طھ')
                    ->formatStateUsing(fn ($state): ?string => JalaliDate::format($state))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('ط¢ط®ط±غŒظ† طھط؛غŒغŒط±')
                    ->formatStateUsing(fn ($state): ?string => JalaliDate::format($state))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->label('ظˆط¶ط¹غŒطھ')->options(['open' => 'ط¨ط§ط²', 'answered' => 'ظ¾ط§ط³ط®â€Œط¯ط§ط¯ظ‡â€Œط´ط¯ظ‡', 'closed' => 'ط¨ط³طھظ‡']),
                SelectFilter::make('category_id')->label('ط¯ط³طھظ‡â€Œط¨ظ†ط¯غŒ')->relationship('category', 'name'),
            ])
            ->recordActions([
                Action::make('view')->label('ظ†ظ…ط§غŒط´ ط¬ط²ط¦غŒط§طھ')->modalContent(fn (Ticket $record) => view('filament.tickets.details', [
                    'ticket' => $record->load(['user', 'category', 'replies.user', 'attachments']),
                ]))->modalWidth('3xl')->modalSubmitAction(false)->modalCancelActionLabel('ط¨ط³طھظ†'),
                EditAction::make()->label('ظˆغŒط±ط§غŒط´')->extraModalFooterActions([HelpActions::make('راهنمای تیکت‌ها', 'filament.help.tickets', 'editHelp')]),
                Action::make('reply')->label('ط«ط¨طھ ظ¾ط§ط³ط®')->form([Textarea::make('body')->label('ظ…طھظ† ظ¾ط§ط³ط®')->required()->maxLength(10000)])->visible(fn (Ticket $record): bool => $record->status !== 'closed')->action(function (Ticket $record, array $data): void {
                    $reply = $record->replies()->create(['user_id' => auth()->id(), 'body' => $data['body']]);
                    $record->update(['status' => 'answered']);
                    app(ActivityLogger::class)->log('ticket.replied', $record, ['reply_id' => $reply->id]);
                }),
                Action::make('close')->label('ط¨ط³طھظ† ط¯ط±ط®ظˆط§ط³طھ')->color('danger')->requiresConfirmation()->visible(fn (Ticket $record): bool => $record->status !== 'closed')->action(function (Ticket $record): void {
                    $record->update(['status' => 'closed', 'closed_at' => now(), 'closed_by' => auth()->id()]);
                    app(ActivityLogger::class)->log('ticket.closed', $record);
                }),
                Action::make('reopen')->label('ط¨ط§ط²ع¯ط´ط§غŒغŒ ط¯ط±ط®ظˆط§ط³طھ')->visible(fn (Ticket $record): bool => $record->status === 'closed')->action(function (Ticket $record): void {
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
        ];
    }
}
