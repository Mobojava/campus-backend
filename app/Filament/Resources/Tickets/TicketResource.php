<?php

namespace App\Filament\Resources\Tickets;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\Tickets\Pages\ManageTickets;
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
                    ->relationship('category', 'name')
                    ->required(),
                Select::make('type')
                    ->options([
                        'problem' => 'Problem',
                        'criticism' => 'Criticism',
                        'suggestion' => 'Suggestion',
                        'comment' => 'Comment',
                    ])
                    ->required(),
                TextInput::make('title')
                    ->required(),
                Textarea::make('body')
                    ->required()
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.student_number')
                    ->searchable(),
                TextColumn::make('category.name')
                    ->searchable(),
                TextColumn::make('type')
                    ->badge(),
                TextColumn::make('title')
                    ->searchable(),
                TextColumn::make('status')
                    ->badge(),
                TextColumn::make('created_at')
                    ->formatStateUsing(fn ($state): ?string => JalaliDate::format($state))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->options(['open' => 'Open', 'answered' => 'Answered', 'closed' => 'Closed']),
                SelectFilter::make('category_id')->relationship('category', 'name'),
            ])
            ->recordActions([
                Action::make('view')->label('View details')->modalContent(fn (Ticket $record) => view('filament.tickets.details', [
                    'ticket' => $record->load(['user', 'category', 'replies.user', 'attachments']),
                ]))->modalWidth('3xl')->modalSubmitAction(false)->modalCancelActionLabel('Close'),
                EditAction::make(),
                Action::make('reply')->label('Reply')->form([Textarea::make('body')->required()->maxLength(10000)])->visible(fn (Ticket $record): bool => $record->status !== 'closed')->action(function (Ticket $record, array $data): void {
                    $reply = $record->replies()->create(['user_id' => auth()->id(), 'body' => $data['body']]);
                    $record->update(['status' => 'answered']);
                    app(ActivityLogger::class)->log('ticket.replied', $record, ['reply_id' => $reply->id]);
                }),
                Action::make('close')->label('Close')->color('danger')->requiresConfirmation()->visible(fn (Ticket $record): bool => $record->status !== 'closed')->action(function (Ticket $record): void {
                    $record->update(['status' => 'closed', 'closed_at' => now(), 'closed_by' => auth()->id()]);
                    app(ActivityLogger::class)->log('ticket.closed', $record);
                }),
                Action::make('reopen')->label('Reopen')->visible(fn (Ticket $record): bool => $record->status === 'closed')->action(function (Ticket $record): void {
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
