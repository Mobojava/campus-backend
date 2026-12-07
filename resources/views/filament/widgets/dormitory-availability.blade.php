<x-filament-widgets::widget>
    <x-filament::section
        heading="ظرفیت خوابگاه‌ها در روزهای آینده"
        description="اشغال هر شب شامل درخواست‌های در انتظار، تخصیص‌یافته و تأییدشده است؛ درخواست ردشده آزاد می‌شود."
    >
        @if (empty($dormitories))
            <p>خوابگاه فعالی ثبت نشده است.</p>
        @else
            <div dir="rtl" style="display: grid; gap: 1.5rem;">
                @foreach ($dormitories as $dormitory)
                    <div>
                        <h3 style="margin-bottom: .5rem; font-weight: 700;">{{ $dormitory['name'] }} — ظرفیت {{ $dormitory['capacity'] }} نفر</h3>
                        <div style="overflow-x: auto;">
                            <table style="width: 100%; border-collapse: collapse; font-size: .875rem;">
                                <thead>
                                    <tr>
                                        <th style="padding: .4rem; border-bottom: 1px solid rgba(128, 128, 128, .35); text-align: right;">روز</th>
                                        <th style="padding: .4rem; border-bottom: 1px solid rgba(128, 128, 128, .35); text-align: right;">تاریخ</th>
                                        <th style="padding: .4rem; border-bottom: 1px solid rgba(128, 128, 128, .35); text-align: right;">اشغال</th>
                                        <th style="padding: .4rem; border-bottom: 1px solid rgba(128, 128, 128, .35); text-align: right;">ظرفیت</th>
                                        <th style="padding: .4rem; border-bottom: 1px solid rgba(128, 128, 128, .35); text-align: right;">باقی‌مانده</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($dormitory['days'] as $day)
                                        <tr>
                                            <td style="padding: .4rem; border-bottom: 1px solid rgba(128, 128, 128, .15);">{{ $day['weekday_label'] }}</td>
                                            <td style="padding: .4rem; border-bottom: 1px solid rgba(128, 128, 128, .15);">{{ $day['date'] }}</td>
                                            <td style="padding: .4rem; border-bottom: 1px solid rgba(128, 128, 128, .15);">{{ $day['occupied'] }}</td>
                                            <td style="padding: .4rem; border-bottom: 1px solid rgba(128, 128, 128, .15);">{{ $dormitory['capacity'] }}</td>
                                            <td style="padding: .4rem; border-bottom: 1px solid rgba(128, 128, 128, .15); color: {{ $day['is_full'] ? 'var(--danger-600)' : 'var(--success-600)' }};">
                                                {{ $day['is_full'] ? 'تکمیل' : $day['remaining'].' نفر' }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
