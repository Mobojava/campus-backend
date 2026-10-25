<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\TicketIndexRequest;
use App\Http\Requests\Api\TicketReplyStoreRequest;
use App\Http\Requests\Api\TicketStoreRequest;
use App\Http\Resources\Api\TicketReplyResource;
use App\Http\Resources\Api\TicketResource;
use App\Models\Ticket;
use App\Models\TicketReply;
use App\Services\ActivityLogger;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

#[Group('تیکت‌ها', weight: 3)]
class TicketController extends Controller
{
    /** فهرست تیکت‌های کاربر با فیلتر و صفحه‌بندی. */
    public function index(TicketIndexRequest $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Ticket::class);

        $query = $request->user()->tickets()->with('category');
        $filters = $request->validated();

        foreach (['category_id', 'type', 'status'] as $filter) {
            if (isset($filters[$filter])) {
                $query->where($filter, $filters[$filter]);
            }
        }

        if (isset($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        return TicketResource::collection($query->latest()->paginate(15));
    }

    /** ثبت تیکت تازه با حداکثر پنج تصویر پیوست. */
    public function store(TicketStoreRequest $request, ActivityLogger $activityLogger): JsonResponse
    {
        $ticket = DB::transaction(function () use ($request): Ticket {
            $ticket = Ticket::create([
                ...$request->safe()->except('attachments'),
                'user_id' => $request->user()->id,
                'status' => 'open',
            ]);

            foreach ($request->file('attachments', []) as $file) {
                $path = $file->storePublicly('attachments', 'public');
                $ticket->attachments()->create([
                    'path' => $path,
                    'original_name' => $file->getClientOriginalName(),
                    'mime_type' => $file->getMimeType(),
                    'size' => $file->getSize(),
                ]);
            }

            return $ticket;
        });

        $activityLogger->log('ticket.created', $ticket);

        return response()->json(['data' => new TicketResource($ticket->load(['category', 'attachments']))], 201);
    }

    /** نمایش تیکت متعلق به کاربر جاری. */
    public function show(Request $request, Ticket $ticket): TicketResource
    {
        $this->authorize('view', $ticket);

        return new TicketResource($ticket->load(['category', 'attachments', 'replies.user']));
    }

    /** ثبت پاسخ در تیکت باز. */
    public function reply(TicketReplyStoreRequest $request, Ticket $ticket, ActivityLogger $activityLogger): JsonResponse
    {
        $this->authorize('reply', $ticket);

        if ($ticket->status === 'closed') {
            return response()->json(['message' => 'برای تیکت بسته‌شده پاسخ جدید ثبت نمی‌شود.'], 409);
        }

        $reply = DB::transaction(function () use ($request, $ticket): TicketReply {
            $reply = $ticket->replies()->create([
                'user_id' => $request->user()->id,
                'body' => $request->validated('body'),
            ]);

            if ($request->user()->role === 'admin') {
                $ticket->update(['status' => 'answered']);
            }

            return $reply;
        });

        $activityLogger->log('ticket.replied', $ticket, ['reply_id' => $reply->id]);

        return response()->json(['data' => new TicketReplyResource($reply->load('user'))], 201);
    }

    /** بستن تیکت متعلق به کاربر جاری. */
    public function close(Request $request, Ticket $ticket, ActivityLogger $activityLogger): JsonResponse
    {
        $this->authorize('close', $ticket);
        $ticket->update(['status' => 'closed', 'closed_at' => now(), 'closed_by' => $request->user()->id]);
        $activityLogger->log('ticket.closed', $ticket);

        return response()->json(['data' => new TicketResource($ticket->load('category'))]);
    }
}
