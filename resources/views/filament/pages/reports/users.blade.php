<x-filament-panels::page>
    <div dir="rtl" class="report-page">
        <form wire:submit="applyFilters" class="report-filters">
            <div class="report-filter">
                <label class="report-filter__label" for="users-date-from">از تاریخ (شمسی)</label>
                <input
                    id="users-date-from"
                    type="text"
                    dir="ltr"
                    inputmode="numeric"
                    placeholder="1404/01/01"
                    class="report-filter__input"
                    wire:model="dateFrom"
                >
            </div>

            <div class="report-filter">
                <label class="report-filter__label" for="users-date-to">تا تاریخ (شمسی)</label>
                <input
                    id="users-date-to"
                    type="text"
                    dir="ltr"
                    inputmode="numeric"
                    placeholder="1404/01/31"
                    class="report-filter__input"
                    wire:model="dateTo"
                >
            </div>

            <div class="report-filters__actions">
                <button type="submit" class="report-apply">اعمال بازه</button>
            </div>

            @if ($dateError)
                <p class="report-filters__error">{{ $dateError }}</p>
            @endif
        </form>

        <p class="report-range-note">بازهٔ محاسبه: {{ $rangeLabel }} — بر اساس زمان ثبت‌نام دانشجویان. تاریخ‌ها شمسی نمایش داده می‌شوند و محاسبه میلادی انجام می‌شود.</p>

        <div class="report-stats">
            <div class="report-stat" style="--report-accent: var(--primary-500);">
                <p class="report-stat__label">کل ثبت‌نام‌ها</p>
                <p class="report-stat__value">{{ number_format($totalSignups) }}</p>
                <p class="report-stat__hint">در بازهٔ انتخابی</p>
            </div>

            <div class="report-stat" style="--report-accent: var(--warning-500);">
                <p class="report-stat__label">در انتظار تأیید</p>
                <p class="report-stat__value">{{ number_format($pendingUsers) }}</p>
                <p class="report-stat__hint">بدون تصمیم نهایی</p>
            </div>

            <div class="report-stat" style="--report-accent: var(--success-500);">
                <p class="report-stat__label">کاربران فعال</p>
                <p class="report-stat__value">{{ number_format($activeUsers) }}</p>
                <p class="report-stat__hint">در بازهٔ انتخابی</p>
            </div>

            <div class="report-stat" style="--report-accent: var(--cyan-500, var(--primary-500));">
                <p class="report-stat__label">میانگین زمان تأیید</p>
                <p class="report-stat__value report-stat__value--text">{{ $averageApprovalLabel }}</p>
                <p class="report-stat__hint">از ثبت‌نام تا تأیید</p>
            </div>
        </div>

        @livewire(
            \App\Filament\Reports\Widgets\UsersDailyChart::class,
            ['dateFrom' => $dateFrom, 'dateTo' => $dateTo],
            key('users-chart-'.$dateFrom.'-'.$dateTo)
        )

        <section class="report-panel">
            <h3 class="report-panel__title">تعداد بر اساس وضعیت</h3>
            <p class="report-panel__desc">در انتظار تأیید، فعال، ردشده و غیرفعال</p>
            <ul class="report-breakdown">
                @foreach ($statusBreakdown as $item)
                    <li class="report-breakdown__row">
                        <span>{{ $item['label'] }}</span>
                        <span class="report-breakdown__value">{{ number_format($item['total']) }}</span>
                    </li>
                @endforeach
            </ul>
        </section>

        <div class="report-table">
            {{ $this->table }}
        </div>
    </div>
</x-filament-panels::page>
