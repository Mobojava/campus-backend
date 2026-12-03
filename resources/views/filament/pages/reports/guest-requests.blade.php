<x-filament-panels::page>
    <div dir="rtl" class="report-page">
        <form wire:submit="applyFilters" class="report-filters">
            <div class="report-filter">
                <label class="report-filter__label" for="guest-requests-date-from">از تاریخ (شمسی)</label>
                <input
                    id="guest-requests-date-from"
                    type="text"
                    dir="ltr"
                    inputmode="numeric"
                    placeholder="1404/01/01"
                    class="report-filter__input"
                    wire:model="dateFrom"
                >
            </div>

            <div class="report-filter">
                <label class="report-filter__label" for="guest-requests-date-to">تا تاریخ (شمسی)</label>
                <input
                    id="guest-requests-date-to"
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

        <p class="report-range-note">بازهٔ محاسبه: {{ $rangeLabel }} — بر اساس زمان ثبت درخواست. تاریخ‌ها شمسی نمایش داده می‌شوند و محاسبه میلادی انجام می‌شود.</p>

        <div class="report-stats">
            <div class="report-stat" style="--report-accent: var(--primary-500);">
                <p class="report-stat__label">کل درخواست‌ها</p>
                <p class="report-stat__value">{{ number_format($totalRequests) }}</p>
                <p class="report-stat__hint">در بازهٔ انتخابی</p>
            </div>

            <div class="report-stat" style="--report-accent: var(--success-500);">
                <p class="report-stat__label">مجموع شب‌ها</p>
                <p class="report-stat__value">{{ number_format($totalNights) }}</p>
                <p class="report-stat__hint">شب اقامت درخواست‌شده</p>
            </div>

            <div class="report-stat" style="--report-accent: var(--warning-500);">
                <p class="report-stat__label">در انتظار بررسی</p>
                <p class="report-stat__value">{{ number_format($pendingRequests) }}</p>
                <p class="report-stat__hint">بدون تصمیم نهایی</p>
            </div>

            <div class="report-stat" style="--report-accent: var(--success-500);">
                <p class="report-stat__label">تأییدشده</p>
                <p class="report-stat__value">{{ number_format($approvedRequests) }}</p>
                <p class="report-stat__hint">در بازهٔ انتخابی</p>
            </div>
        </div>

        @livewire(
            \App\Filament\Reports\Widgets\GuestRequestsDailyChart::class,
            ['dateFrom' => $dateFrom, 'dateTo' => $dateTo],
            key('guest-requests-chart-'.$dateFrom.'-'.$dateTo)
        )

        <div class="report-grid">
            <section class="report-panel">
                <h3 class="report-panel__title">تعداد بر اساس وضعیت</h3>
                <p class="report-panel__desc">در انتظار بررسی، تخصیص‌یافته، تأییدشده و ردشده</p>
                <ul class="report-breakdown">
                    @foreach ($statusBreakdown as $item)
                        <li class="report-breakdown__row">
                            <span>{{ $item['label'] }}</span>
                            <span class="report-breakdown__value">{{ number_format($item['total']) }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section class="report-panel">
                <h3 class="report-panel__title">تعداد بر اساس خوابگاه</h3>
                <p class="report-panel__desc">درخواست‌های بدون تخصیص نیز جداگانه شمرده می‌شوند.</p>
                @if ($dormitoryBreakdown === [])
                    <p class="report-empty">در این بازه درخواستی ثبت نشده است.</p>
                @else
                    <ul class="report-breakdown">
                        @foreach ($dormitoryBreakdown as $item)
                            <li class="report-breakdown__row">
                                <span>{{ $item['label'] }}</span>
                                <span class="report-breakdown__value">{{ number_format($item['total']) }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>

        <div class="report-table">
            {{ $this->table }}
        </div>
    </div>
</x-filament-panels::page>
