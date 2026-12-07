<section class="space-y-6" dir="rtl">
    <header class="space-y-2">
        <h2 class="text-lg font-bold">{{ $ticket->title }}</h2>
        <p class="text-sm text-gray-500">
            {{ $ticket->user?->first_name }} {{ $ticket->user?->last_name }}
            · {{ $ticket->user?->student_number }}
            · {{ $ticket->category?->name }}
            · {{ ['problem' => 'گزارش مشکل', 'criticism' => 'انتقاد', 'suggestion' => 'پیشنهاد', 'comment' => 'نظر'][$ticket->type] ?? 'درخواست' }}
            · {{ ['open' => 'باز', 'answered' => 'پاسخ‌داده‌شده', 'closed' => 'بسته'][$ticket->status] ?? 'نامشخص' }}
        </p>
        <p class="text-xs text-gray-500">ثبت: {{ \App\Support\JalaliDate::format($ticket->created_at) }}</p>
    </header>

    <div class="whitespace-pre-wrap rounded-lg bg-gray-50 p-4 text-sm dark:bg-gray-900">{{ $ticket->body }}</div>

    @if ($ticket->attachments->isNotEmpty())
        <section class="space-y-3">
            <h3 class="font-semibold">پیوست‌ها</h3>
            <div class="grid grid-cols-2 gap-3 md:grid-cols-3">
                @foreach ($ticket->attachments as $attachment)
                    <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($attachment->path) }}" target="_blank" rel="noreferrer" class="space-y-2 rounded-lg border p-2">
                        @if (str_starts_with($attachment->mime_type, 'image/'))
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($attachment->path) }}" alt="پیوست تیکت" class="max-h-40 w-full rounded object-cover">
                        @endif
                        <span class="block truncate text-xs">{{ $attachment->original_name ?? 'پیوست' }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <section class="space-y-3">
        <h3 class="font-semibold">پاسخ‌ها</h3>
        @forelse ($ticket->replies as $reply)
            <article class="rounded-lg border p-3">
                <p class="mb-2 text-xs text-gray-500">
                    {{ $reply->user?->first_name }} {{ $reply->user?->last_name }}
                    · {{ ['student' => 'دانشجو', 'admin' => 'مدیر'][$reply->user?->role] ?? 'کاربر' }}
                    · {{ \App\Support\JalaliDate::format($reply->created_at) }}
                </p>
                <p class="whitespace-pre-wrap text-sm">{{ $reply->body }}</p>
            </article>
        @empty
            <p class="text-sm text-gray-500">هنوز پاسخی ثبت نشده است.</p>
        @endforelse
    </section>

    <footer class="border-t pt-3 text-xs text-gray-500">
        بسته‌شدن: {{ \App\Support\JalaliDate::format($ticket->closed_at) ?? '—' }}
    </footer>
</section>
