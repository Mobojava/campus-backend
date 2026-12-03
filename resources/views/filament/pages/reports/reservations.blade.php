<x-filament-panels::page>
    <div dir="rtl" class="report-page">
        <form wire:submit="applyFilters" class="report-filters">
            <div class="report-filter">
                <label class="report-filter__label" for="reservations-date-from">از تاریخ (شمسی)</label>
                <input
                    id="reservations-date-from"
                    type="text"
                    dir="ltr"
                    inputmode="numeric"
                    placeholder="1404/01/01"
                    class="report-filter__input"
                    wire:model="dateFrom"
                >
            </div>

            <div class="report-filter">
                <label class="report-filter__label" for="reservations-date-to">تا تاریخ (شمسی)</label>
                <input
                    id="reservations-date-to"
                    type="text"
                    dir="ltr"
                    inputmode="numeric"
                    placeholder="1404/01/31"
                    class="report-filter__input"
                    wire:model="dateTo"
                >
            </div>

            <div class="report-filter">
                <label class="report-filter__label" for="reservations-hall">سالن</label>
                <select id="reservations-hall" class="report-filter__select" wire:model.live="hallId">
                    <option value="">همه</option>
                    @foreach ($halls as $hallId => $hallName)
                        <option value="{{ $hallId }}">{{ $hallName }}</option>
                    @endforeach
                </select>
            </div>

            <div class="report-filter">
                <label class="report-filter__label" for="reservations-sport">ورزش</label>
                <select id="reservations-sport" class="report-filter__select" wire:model.live="sportId">
                    <option value="">همه</option>
                    @foreach ($sports as $sportId => $sportName)
                        <option value="{{ $sportId }}">{{ $sportName }}</option>
                    @endforeach
                </select>
            </div>

            <div class="report-filters__actions">
                <button type="submit" class="report-apply">اعمال بازه</button>
            </div>

            @if ($dateError)
                <p class="report-filters__error">{{ $dateError }}</p>
            @endif
        </form>

        <p class="report-range-note">بازهٔ محاسبه: {{ $rangeLabel }} — تاریخ‌ها شمسی نمایش داده می‌شوند و محاسبه میلادی انجام می‌شود.</p>

        <div class="report-stats">
            <div class="report-stat" style="--report-accent: var(--success-500);">
                <p class="report-stat__label">رزروهای فعال</p>
                <p class="report-stat__value">{{ number_format($activeReservations) }}</p>
                <p class="report-stat__hint">در بازهٔ انتخابی</p>
            </div>

            <div class="report-stat" style="--report-accent: var(--danger-500);">
                <p class="report-stat__label">رزروهای لغوشده</p>
                <p class="report-stat__value">{{ number_format($cancelledReservations) }}</p>
                <p class="report-stat__hint">در بازهٔ انتخابی</p>
            </div>

            <div class="report-stat" style="--report-accent: var(--primary-500);">
                <p class="report-stat__label">نرخ اشغال سانس‌ها</p>
                <p class="report-stat__value report-stat__value--text">{{ $occupancyLabel }}</p>
                <p class="report-stat__hint">{{ number_format($availableSlots) }} سانس قابل رزرو در بازه</p>
            </div>

            <div class="report-stat" style="--report-accent: var(--warning-500);">
                <p class="report-stat__label">سانس‌های بدون استفاده</p>
                <p class="report-stat__value">{{ number_format($emptySlotCount) }}</p>
                <p class="report-stat__hint">بدون هیچ رزرو فعال در بازه</p>
            </div>
        </div>

        @livewire(
            \App\Filament\Reports\Widgets\ReservationsDailyChart::class,
            ['dateFrom' => $dateFrom, 'dateTo' => $dateTo, 'hallId' => $hallId, 'sportId' => $sportId],
            key('reservations-chart-'.$dateFrom.'-'.$dateTo.'-'.$hallId.'-'.$sportId)
        )

        <div class="report-grid">
            <section class="report-panel">
                <h3 class="report-panel__title">استفاده به تفکیک سالن و ورزش</h3>
                <p class="report-panel__desc">تعداد رزروهای فعال هر ترکیب سالن و ورزش</p>
                @if ($usageByHallSport === [])
                    <p class="report-empty">در این بازه رزرو فعالی ثبت نشده است.</p>
                @else
                    <ul class="report-breakdown">
                        @foreach ($usageByHallSport as $item)
                            <li class="report-breakdown__row">
                                <span>{{ $item['label'] }}</span>
                                <span class="report-breakdown__value">{{ number_format($item['total']) }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section class="report-panel">
                <h3 class="report-panel__title">پرتکرارترین روز و ساعت</h3>
                <p class="report-panel__desc">بر اساس رزروهای فعال در بازه</p>
                <ul class="report-breakdown">
                    <li class="report-breakdown__row">
                        <span>روز هفته</span>
                        <span class="report-breakdown__value">
                            {{ $topWeekday }}@if ($topWeekdayCount > 0) ({{ number_format($topWeekdayCount) }} رزرو)@endif
                        </span>
                    </li>
                    <li class="report-breakdown__row">
                        <span>ساعت</span>
                        <span class="report-breakdown__value">
                            {{ $topHour }}@if ($topHourCount > 0) ({{ number_format($topHourCount) }} رزرو)@endif
                        </span>
                    </li>
                </ul>
            </section>
        </div>

        <section class="report-panel">
            <h3 class="report-panel__title">۱۰ سانس همیشه خالی</h3>
            <p class="report-panel__desc">سانس‌های فعالی که در بازهٔ انتخابی هیچ رزرو فعالی نداشته‌اند.</p>
            @if ($emptySlots === [])
                <p class="report-empty">سانس بدون استفاده‌ای پیدا نشد.</p>
            @else
                <ul class="report-breakdown">
                    @foreach ($emptySlots as $slot)
                        <li class="report-breakdown__row">
                            <span>{{ $slot['hall'] }} — {{ $slot['weekday'] }}</span>
                            <span class="report-breakdown__value" dir="ltr">{{ $slot['time'] }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <div class="report-table">
            {{ $this->table }}
        </div>
    </div>
</x-filament-panels::page>
