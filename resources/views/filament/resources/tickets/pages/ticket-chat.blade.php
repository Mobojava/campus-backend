<x-filament-panels::page>
    @php
        $ticket = $this->getRecord();
        $statusLabels = [
            'open' => 'در انتظار پاسخ',
            'answered' => 'پاسخ داده شده',
            'closed' => 'بسته شده',
        ];
        $studentName = trim(($ticket->user?->first_name ?? '').' '.($ticket->user?->last_name ?? ''));
    @endphp

    <div dir="rtl" class="ticket-chat mx-auto w-full max-w-7xl text-right">
        <section class="ticket-chat__panel flex min-h-[calc(100dvh-12rem)] flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <header class="ticket-chat__header flex flex-col gap-4 border-b border-gray-200 bg-white px-4 py-4 dark:border-gray-800 dark:bg-gray-900 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div class="ticket-chat__identity flex min-w-0 items-center gap-3">
                    <span class="ticket-chat__avatar grid size-10 shrink-0 place-items-center rounded-full bg-primary-100 text-sm font-bold text-primary-700 dark:bg-primary-950 dark:text-primary-300">
                        {{ mb_substr((string) $ticket->user?->first_name, 0, 1) }}{{ mb_substr((string) $ticket->user?->last_name, 0, 1) }}
                    </span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="truncate text-base font-bold text-gray-950 dark:text-white">{{ $studentName ?: 'کاربر سامانه' }}</h1>
                            <span @class([
                                'rounded-full px-2.5 py-1 text-xs font-semibold',
                                'bg-amber-50 text-amber-700 dark:bg-amber-950 dark:text-amber-300' => $ticket->status === 'open',
                                'bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300' => $ticket->status === 'answered',
                                'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300' => $ticket->status === 'closed',
                            ])>{{ $statusLabels[$ticket->status] ?? $ticket->status }}</span>
                        </div>
                        <p class="ticket-chat__subtitle mt-1 truncate text-sm text-gray-500 dark:text-gray-400">
                            تیکت {{ $ticket->getKey() }} <span class="px-1">·</span> {{ $ticket->category?->name ?? 'بدون دسته‌بندی' }}
                        </p>
                    </div>
                </div>

                <div class="ticket-chat__toolbar flex shrink-0 flex-wrap items-center gap-2">
                    <x-filament::icon-button icon="heroicon-o-identification" color="gray" label="اطلاعات دانشجو" x-on:click="$dispatch('open-modal', { id: 'ticket-student-details' })" />
                </div>
            </header>

            <div class="ticket-chat__subject flex items-center gap-3 border-b border-gray-100 bg-gray-50 px-4 py-3 dark:border-gray-800 dark:bg-gray-950/50 sm:px-6">
                <span class="ticket-chat__subject-icon grid size-8 shrink-0 place-items-center rounded-lg bg-primary-100 text-primary-700 dark:bg-primary-950 dark:text-primary-300">
                    <x-filament::icon icon="heroicon-o-chat-bubble-left-right" class="size-4" />
                </span>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold text-gray-800 dark:text-gray-100">{{ $ticket->title }}</p>
                </div>
                <span class="shrink-0 rounded-full bg-white px-2.5 py-1 text-xs text-gray-500 ring-1 ring-gray-200 dark:bg-gray-900 dark:text-gray-400 dark:ring-gray-700">
                    {{ $ticket->replies->count() + 1 }} پیام
                </span>
            </div>

            <main class="ticket-chat__messages flex-1 space-y-6 overflow-y-auto bg-[#f6f7fb] px-4 py-6 dark:bg-gray-950/70 sm:px-8">
                <div class="flex justify-center">
                    <span class="ticket-chat__day rounded-full bg-white/90 px-3 py-1 text-xs text-gray-500 shadow-sm ring-1 ring-gray-200 dark:bg-gray-900 dark:text-gray-400 dark:ring-gray-800">
                        آغاز گفتگو · {{ \App\Support\JalaliDate::format($ticket->created_at) }}
                    </span>
                </div>

                <article class="ticket-chat__message ticket-chat__message--student flex items-end gap-2 sm:gap-3">
                    <span class="ticket-chat__message-avatar mb-1 grid size-8 shrink-0 place-items-center rounded-full bg-gray-200 text-xs font-bold text-gray-700 dark:bg-gray-800 dark:text-gray-200">{{ mb_substr((string) $ticket->user?->first_name, 0, 1) }}</span>
                    <div class="ticket-chat__content max-w-[88%] space-y-1 sm:max-w-[75%]">
                        <p class="ticket-chat__meta px-1 text-xs text-gray-500 dark:text-gray-400">{{ $studentName ?: 'دانشجو' }} <span class="px-1">·</span> پیام نخست</p>
                        <div class="ticket-chat__bubble ticket-chat__bubble--student rounded-2xl rounded-br-md border border-gray-200 bg-white px-4 py-3 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                            <p class="whitespace-pre-wrap break-words text-sm leading-7 text-gray-800 dark:text-gray-100">{{ $ticket->body }}</p>
                            @if ($ticket->attachments->isNotEmpty())
                                <div class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-3">
                                    @foreach ($ticket->attachments as $attachment)
                                        <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($attachment->path) }}" target="_blank" rel="noreferrer" class="group overflow-hidden rounded-xl border border-gray-200 bg-gray-50 dark:border-gray-700 dark:bg-gray-800">
                                            @if (str_starts_with($attachment->mime_type, 'image/'))
                                                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($attachment->path) }}" alt="پیوست تیکت" class="h-32 w-full object-cover transition group-hover:scale-[1.02]">
                                            @endif
                                            <span class="block truncate px-3 py-2 text-xs text-gray-600 dark:text-gray-300">{{ $attachment->original_name ?? 'پیوست' }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                        <p class="px-1 text-[11px] text-gray-400">{{ \App\Support\JalaliDate::format($ticket->created_at) }}</p>
                    </div>
                </article>

                @foreach ($ticket->replies as $reply)
                    @php($isSupportReply = $reply->user?->role === 'admin')
                    <article @class([
                        'ticket-chat__message flex items-end gap-2 sm:gap-3',
                        'ticket-chat__message--support' => $isSupportReply,
                        'ticket-chat__message--student' => ! $isSupportReply,
                        'flex-row-reverse' => $isSupportReply,
                    ])>
                        <span @class([
                            'ticket-chat__message-avatar mb-1 grid size-8 shrink-0 place-items-center rounded-full text-xs font-bold',
                            'bg-primary-600 text-white' => $isSupportReply,
                            'bg-gray-200 text-gray-700 dark:bg-gray-800 dark:text-gray-200' => ! $isSupportReply,
                        ])>{{ mb_substr((string) $reply->user?->first_name, 0, 1) }}</span>
                        <div @class([
                            'ticket-chat__content max-w-[88%] space-y-1 sm:max-w-[75%]',
                            'text-left' => $isSupportReply,
                        ])>
                            <p @class([
                                'ticket-chat__meta px-1 text-xs text-gray-500 dark:text-gray-400',
                                'text-left' => $isSupportReply,
                            ])>{{ $isSupportReply ? 'پشتیبانی' : ($reply->user?->first_name ?: 'دانشجو') }} <span class="px-1">·</span> {{ \App\Support\JalaliDate::format($reply->created_at) }}</p>
                            <div @class([
                                'ticket-chat__bubble rounded-2xl px-4 py-3 shadow-sm',
                                'ticket-chat__bubble--support rounded-bl-md bg-primary-600 text-white' => $isSupportReply,
                                'ticket-chat__bubble--student rounded-br-md border border-gray-200 bg-white text-gray-800 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-100' => ! $isSupportReply,
                            ])>
                                <p class="whitespace-pre-wrap break-words text-right text-sm leading-7">{{ $reply->body }}</p>
                            </div>
                        </div>
                    </article>
                @endforeach
            </main>

            <footer class="ticket-chat__footer border-t border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900 sm:px-6 sm:py-5">
                @if ($ticket->status === 'closed')
                    <div class="ticket-chat__closed-note flex flex-col gap-3 rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-800 sm:flex-row sm:items-center sm:justify-between">
                        <p>این گفتگو بسته است؛ برای ادامه، از دکمهٔ «بازگشایی تیکت» در بالای صفحه استفاده کنید.</p>
                    </div>
                @elseif (auth()->user()?->can('tickets.reply'))
                    <form wire:submit="sendReply" class="ticket-chat__form rounded-2xl border border-gray-200 bg-gray-50 p-3 focus-within:border-primary-400 focus-within:ring-2 focus-within:ring-primary-100 dark:border-gray-700 dark:bg-gray-950 dark:focus-within:ring-primary-950 sm:p-4">
                        <label for="ticket-reply" class="ticket-chat__visually-hidden">نوشتن پاسخ</label>
                        <textarea id="ticket-reply" wire:model="replyBody" rows="2" maxlength="10000" placeholder="پیام خود را برای دانشجو بنویسید…" class="ticket-chat__input block w-full resize-y border-0 bg-transparent p-1 text-sm leading-7 text-gray-900 outline-none ring-0 placeholder:text-gray-400 focus:border-0 focus:ring-0 dark:text-white dark:placeholder:text-gray-500"></textarea>
                        @error('replyBody')
                            <p class="px-1 pb-2 text-sm text-danger-600">{{ $message }}</p>
                        @enderror
                        <div class="ticket-chat__form-actions flex flex-col gap-3 border-t border-gray-200 pt-3 dark:border-gray-800 sm:flex-row sm:items-center sm:justify-between">
                            <p class="ticket-chat__hint text-xs text-gray-500 dark:text-gray-400">پاسخ شما در برنامهٔ دانشجو نمایش داده می‌شود.</p>
                            <x-filament::button type="submit" icon="heroicon-o-paper-airplane" wire:loading.attr="disabled" wire:target="sendReply">
                                <span wire:loading.remove wire:target="sendReply">ارسال پیام</span>
                                <span wire:loading wire:target="sendReply">در حال ارسال…</span>
                            </x-filament::button>
                        </div>
                    </form>
                @endif
            </footer>
        </section>

        <x-filament::modal id="ticket-student-details" width="md">
            <x-slot name="heading">اطلاعات دانشجو</x-slot>
            <dl class="grid gap-4 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-xs text-gray-500 dark:text-gray-400">نام و نام خانوادگی</dt>
                    <dd class="mt-1 font-semibold text-gray-900 dark:text-white">{{ $studentName ?: 'ثبت نشده' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-gray-500 dark:text-gray-400">شمارهٔ دانشجویی</dt>
                    <dd class="mt-1 font-semibold text-gray-900 dark:text-white" dir="ltr">{{ $ticket->user?->student_number ?: 'ثبت نشده' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-gray-500 dark:text-gray-400">کدملی</dt>
                    <dd class="mt-1 font-semibold text-gray-900 dark:text-white" dir="ltr">{{ $ticket->user?->national_id ?: 'ثبت نشده' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-gray-500 dark:text-gray-400">دسته‌بندی</dt>
                    <dd class="mt-1 font-semibold text-gray-900 dark:text-white">{{ $ticket->category?->name ?? 'بدون دسته‌بندی' }}</dd>
                </div>
            </dl>
        </x-filament::modal>
    </div>
</x-filament-panels::page>
