<?php

namespace App\Filament\Resources\Tickets\Pages;

use App\Filament\Resources\Tickets\TicketResource;
use App\Models\Ticket;
use App\Models\TicketReply;
use App\Services\ActivityLogger;
use App\Services\NotificationService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\DB;

class TicketChat extends ViewRecord
{
    protected static string $resource = TicketResource::class;

    protected string $view = 'filament.resources.tickets.pages.ticket-chat';

    public string $replyBody = '';

    public function mount(int|string $record): void
    {
        parent::mount($record);

        $this->getRecord()->load(['user', 'category', 'replies.user', 'attachments']);
    }

    protected function hasInfolist(): bool
    {
        return true;
    }

    public function getTitle(): string|Htmlable
    {
        return 'گفت‌وگوی تیکت شمارهٔ '.$this->getRecord()->getKey();
    }

    public function getHeading(): ?string
    {
        return null;
    }

    public function getMaxContentWidth(): Width|string|null
    {
        return Width::Full;
    }

    public function getBreadcrumb(): string
    {
        return 'گفت‌وگو';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label('بازگشت به فهرست تیکت‌ها')
                ->url(TicketResource::getUrl('index'))
                ->color('gray'),
            Action::make('closeTicket')
                ->label('بستن تیکت')
                ->authorize('tickets.close')
                ->color('danger')
                ->requiresConfirmation()
                ->visible(fn (): bool => $this->getRecord()->status !== 'closed')
                ->action(fn (): mixed => $this->closeTicket()),
            Action::make('reopenTicket')
                ->label('بازگشایی تیکت')
                ->authorize('tickets.reopen')
                ->visible(fn (): bool => $this->getRecord()->status === 'closed')
                ->action(fn (): mixed => $this->reopenTicket()),
        ];
    }

    public function sendReply(): void
    {
        abort_unless(auth()->user()?->can('tickets.reply'), 403);

        $data = $this->validate([
            'replyBody' => ['required', 'string', 'max:10000'],
        ]);

        /** @var Ticket $ticket */
        $ticket = $this->getRecord();

        if ($ticket->status === 'closed') {
            Notification::make()
                ->title('تیکت بسته است')
                ->body('برای ادامهٔ گفت‌وگو ابتدا تیکت را بازگشایی کنید.')
                ->warning()
                ->send();

            return;
        }

        $reply = DB::transaction(function () use ($data, $ticket): TicketReply {
            $reply = $ticket->replies()->create([
                'user_id' => auth()->id(),
                'body' => $data['replyBody'],
            ]);

            $ticket->update(['status' => 'answered']);

            return $reply;
        });

        app(ActivityLogger::class)->log('ticket.replied', $ticket, ['reply_id' => $reply->id]);
        app(NotificationService::class)->notifyTicketReplied($ticket);
        $this->replyBody = '';
        $ticket->refresh()->load(['user', 'category', 'replies.user', 'attachments']);

        Notification::make()
            ->title('پاسخ برای دانشجو ارسال شد')
            ->success()
            ->send();
    }

    public function closeTicket(): void
    {
        abort_unless(auth()->user()?->can('tickets.close'), 403);

        /** @var Ticket $ticket */
        $ticket = $this->getRecord();
        $ticket->update(['status' => 'closed', 'closed_at' => now(), 'closed_by' => auth()->id()]);
        app(ActivityLogger::class)->log('ticket.closed', $ticket);
        app(NotificationService::class)->notifyTicketClosed($ticket);
        $ticket->refresh()->load(['user', 'category', 'replies.user', 'attachments']);

        Notification::make()
            ->title('تیکت بسته شد')
            ->success()
            ->send();
    }

    public function reopenTicket(): void
    {
        abort_unless(auth()->user()?->can('tickets.reopen'), 403);

        /** @var Ticket $ticket */
        $ticket = $this->getRecord();
        $ticket->update(['status' => 'open', 'closed_at' => null, 'closed_by' => null]);
        app(ActivityLogger::class)->log('ticket.reopened', $ticket);
        $ticket->refresh()->load(['user', 'category', 'replies.user', 'attachments']);

        Notification::make()
            ->title('تیکت دوباره باز شد')
            ->success()
            ->send();
    }
}
