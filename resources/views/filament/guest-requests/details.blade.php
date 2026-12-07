<section class="space-y-5" dir="rtl">
    <header class="space-y-1">
        <h2 class="text-lg font-bold">{{ $guestRequest->guest_first_name }} {{ $guestRequest->guest_last_name }}</h2>
        <p class="text-sm text-gray-500">میزبان: {{ $guestRequest->host_student_number }} · وضعیت: {{ ['pending' => 'در انتظار بررسی', 'assigned' => 'خوابگاه تخصیص‌یافته', 'approved' => 'تأییدشده', 'rejected' => 'ردشده'][$guestRequest->status] ?? 'نامشخص' }}</p>
    </header>

    <dl class="grid grid-cols-1 gap-3 text-sm md:grid-cols-2">
        <div><dt class="text-gray-500">کد ملی مهمان</dt><dd>{{ $guestRequest->guest_national_id }}</dd></div>
        <div><dt class="text-gray-500">تلفن مهمان</dt><dd>{{ $guestRequest->guest_phone }}</dd></div>
        <div><dt class="text-gray-500">دانشگاه</dt><dd>{{ $guestRequest->guest_university ?? '—' }}</dd></div>
        <div><dt class="text-gray-500">تعداد شب</dt><dd>{{ $guestRequest->nights }}</dd></div>
        <div><dt class="text-gray-500">تاریخ ورود</dt><dd>{{ \App\Support\JalaliDate::format($guestRequest->arrival_date, 'Y/m/d') }}</dd></div>
        <div><dt class="text-gray-500">ثبت</dt><dd>{{ \App\Support\JalaliDate::format($guestRequest->created_at) }}</dd></div>
    </dl>

    @if ($guestRequest->admin_note)
        <p class="rounded-lg bg-gray-50 p-3 text-sm dark:bg-gray-900">یادداشت: {{ $guestRequest->admin_note }}</p>
    @endif

    @if ($guestRequest->assignment)
        <section class="space-y-2 rounded-lg border p-3 text-sm">
            <h3 class="font-semibold">تخصیص خوابگاه</h3>
            <p>{{ $guestRequest->assignment->dormitory?->name }} · اتاق {{ $guestRequest->assignment->room_number }} · تخت {{ $guestRequest->assignment->bed_number ?? '—' }}</p>
            <p>تأیید سرپرست: {{ \App\Support\JalaliDate::format($guestRequest->assignment->supervisor_approved_at) ?? '—' }}</p>
            @if ($guestRequest->assignment->attachments->isNotEmpty())
                <div class="flex flex-wrap gap-3">
                    @foreach ($guestRequest->assignment->attachments as $attachment)
                        <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($attachment->path) }}" target="_blank" rel="noreferrer" class="text-primary-600 underline">مشاهده پیوست</a>
                    @endforeach
                </div>
            @endif
        </section>
    @endif
</section>
