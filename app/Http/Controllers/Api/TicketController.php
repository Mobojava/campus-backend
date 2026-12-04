<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\TicketIdentityRequest;
use App\Http\Requests\Api\TicketIndexRequest;
use App\Http\Requests\Api\TicketReplyStoreRequest;
use App\Http\Requests\Api\TicketStoreRequest;
use App\Http\Resources\Api\TicketReplyResource;
use App\Http\Resources\Api\TicketResource;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use App\Services\ActivityLogger;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

#[Group('تیکت‌ها', description: 'ثبت و پیگیری تیکت بدون توکن؛ برای شناسایی مالک، کدملی و شمارهٔ دانشجویی ارسال می‌شود.', weight: 3)]
class TicketController extends Controller
{
    /** فهرست تیکت‌های دانشجو با کدملی و شمارهٔ دانشجویی و فیلترهای اختیاری. */
    public function index(TicketIndexRequest $request): AnonymousResourceCollection
    {
        $user = $this->resolveStudent($request);
        $query = $user->tickets()->with('category');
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

    /** ثبت تیکت برای دانشجوی فعال؛ این مسیر توکن نمی‌خواهد. */
    public function store(TicketStoreRequest $request, ActivityLogger $activityLogger): JsonResponse
    {
        $user = User::query()
            ->where('national_id', $request->validated('national_id'))
            ->where('student_number', $request->validated('student_number'))
            ->where('role', 'student')
            ->where('status', 'active')
            ->firstOrFail();

        $category = Category::query()->findOrFail($request->validated('category_id'));

        if ($category->effectiveRequiresSamad() && ! $user->samadLinked()) {
            return response()->json([
                'message' => 'این بخش فقط برای ورود از طریق سماد فعال است.',
                'code' => 'samad_required',
            ], 403);
        }

        $ticket = DB::transaction(function () use ($request, $user): Ticket {
            $ticket = Ticket::create([
                ...$request->safe()->except(['attachments', 'national_id', 'student_number']),
                'user_id' => $user->id,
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

        $activityLogger->log('ticket.created', $ticket, userId: $user->id);

        return response()->json(['data' => new TicketResource($ticket->load(['category', 'attachments']))], 201);
    }

    /** دریافت جزئیات و گفت‌وگوی تیکت متعلق به دانشجو. */
    public function show(TicketIdentityRequest $request, Ticket $ticket): TicketResource
    {
        $user = $this->resolveStudent($request);
        abort_unless($ticket->user_id === $user->id, 404);

        return new TicketResource($ticket->load(['category', 'attachments', 'replies.user']));
    }

    /** افزودن پیام به گفت‌وگوی تیکت متعلق به دانشجو. */
    public function reply(TicketReplyStoreRequest $request, Ticket $ticket, ActivityLogger $activityLogger): JsonResponse
    {
        $user = $this->resolveStudent($request);
        abort_unless($ticket->user_id === $user->id, 404);

        if ($ticket->status === 'closed') {
            return response()->json(['message' => 'برای تیکت بسته‌شده پاسخ جدید ثبت نمی‌شود.'], 409);
        }

        $reply = $ticket->replies()->create([
            'user_id' => $user->id,
            'body' => $request->validated('body'),
        ]);

        $activityLogger->log('ticket.replied', $ticket, ['reply_id' => $reply->id], $user->id);

        return response()->json(['data' => new TicketReplyResource($reply->load('user'))], 201);
    }

    /** بستن تیکت متعلق به دانشجو. */
    public function close(TicketIdentityRequest $request, Ticket $ticket, ActivityLogger $activityLogger): JsonResponse
    {
        $user = $this->resolveStudent($request);
        abort_unless($ticket->user_id === $user->id, 404);

        if ($ticket->status === 'closed') {
            return response()->json(['message' => 'تیکت از قبل بسته شده است.'], 409);
        }

        $ticket->update(['status' => 'closed', 'closed_at' => now(), 'closed_by' => $user->id]);
        $activityLogger->log('ticket.closed', $ticket, userId: $user->id);

        return response()->json(['data' => new TicketResource($ticket->load('category'))]);
    }

    private function resolveStudent(TicketIdentityRequest $request): User
    {
        return User::query()
            ->where('national_id', $request->validated('national_id'))
            ->where('student_number', $request->validated('student_number'))
            ->where('role', 'student')
            ->where('status', 'active')
            ->firstOrFail();
    }
}
