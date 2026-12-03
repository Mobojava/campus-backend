<section class="space-y-5" dir="rtl">
    <header class="space-y-1">
        <h2 class="text-lg font-bold">{{ $team->name }}</h2>
        <p class="text-sm text-gray-500">
            {{ $team->tournament?->name }} · {{ \App\Models\Team::statusLabel($team->status) }}
            · سرگروه: {{ trim($team->captain?->first_name.' '.$team->captain?->last_name) }}
        </p>
    </header>

    <dl class="grid grid-cols-1 gap-3 text-sm md:grid-cols-3">
        <div><dt class="text-gray-500">حداقل اعضای فعال</dt><dd>{{ $team->tournament?->min_members }}</dd></div>
        <div><dt class="text-gray-500">حداکثر اعضا</dt><dd>{{ $team->tournament?->max_members }}</dd></div>
        <div><dt class="text-gray-500">اعضای فعال</dt><dd>{{ $team->activeMembersCount() }}</dd></div>
        <div><dt class="text-gray-500">زمان ارسال</dt><dd>{{ \App\Support\JalaliDate::formatInTimezone($team->submitted_at, 'Asia/Tehran') ?? '—' }}</dd></div>
        <div><dt class="text-gray-500">آخرین بررسی</dt><dd>{{ \App\Support\JalaliDate::formatInTimezone($team->reviewed_at, 'Asia/Tehran') ?? '—' }}</dd></div>
    </dl>

    @if ($team->admin_note)
        <p class="rounded-lg bg-gray-50 p-3 text-sm dark:bg-gray-900">یادداشت مدیر: {{ $team->admin_note }}</p>
    @endif

    <section class="space-y-2">
        <h3 class="font-semibold">اعضا</h3>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-right text-gray-500">
                        <th class="p-2">نام</th>
                        <th class="p-2">شمارهٔ دانشجویی</th>
                        <th class="p-2">نقش</th>
                        <th class="p-2">وضعیت</th>
                        <th class="p-2">دلیل حذف</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($team->members as $member)
                        <tr class="border-t">
                            <td class="p-2">{{ trim($member->user?->first_name.' '.$member->user?->last_name) }}</td>
                            <td class="p-2">{{ $member->user?->student_number }}</td>
                            <td class="p-2">{{ \App\Models\TeamMember::roleLabel($member->role) }}</td>
                            <td class="p-2">{{ \App\Models\TeamMember::statusLabel($member->status) }}</td>
                            <td class="p-2">{{ $member->removed_reason ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section class="space-y-2">
        <h3 class="font-semibold">تاریخچهٔ تیم</h3>
        <ul class="space-y-2 text-sm">
            @forelse ($team->events as $event)
                <li class="rounded-lg border p-2">
                    <span class="font-medium">{{ \App\Models\TeamEvent::typeLabel($event->type) }}</span>
                    <span class="text-gray-500">· {{ \App\Support\JalaliDate::formatInTimezone($event->created_at, 'Asia/Tehran') }}</span>
                    @if ($event->actor)
                        <span class="text-gray-500">· {{ trim($event->actor->first_name.' '.$event->actor->last_name) }}</span>
                    @endif
                    @if ($event->note)
                        <p class="mt-1 text-gray-600 dark:text-gray-300">{{ $event->note }}</p>
                    @endif
                </li>
            @empty
                <li class="text-gray-500">رویدادی ثبت نشده است.</li>
            @endforelse
        </ul>
    </section>
</section>
