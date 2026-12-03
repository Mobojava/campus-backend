<x-filament-panels::page>
    <div dir="rtl" class="report-page">
        <form wire:submit="applyFilters" class="report-filters">
            <div class="report-filter">
                <label class="report-filter__label" for="tickets-date-from">از تاریخ (شمسی)</label>
                <input
                    id="tickets-date-from"
                    type="text"
                    dir="ltr"
                    inputmode="numeric"
                    placeholder="1404/01/01"
                    class="report-filter__input"
                    wire:model="dateFrom"
                >
            </div>

            <div class="report-filter">
                <label class="report-filter__label" for="tickets-date-to">تا تاریخ (شمسی)</label>
                <input
                    id="tickets-date-to"
                    type="text"
                    dir="ltr"
                    inputmode="numeric"
                    placeholder="1404/01/31"
                    class="report-filter__input"
                    wire:model="dateTo"
                >
            </div>

            <div class="report-filter">
                <label class="report-filter__label" for="tickets-category">دسته‌بندی</label>
                <select id="tickets-category" class="report-filter__select" wire:model.live="categoryId">
                    <option value="">همه</option>
                    @foreach ($categories as $categoryId => $categoryName)
                        <option value="{{ $categoryId }}">{{ $categoryName }}</option>
                    @endforeach
                </select>
            </div>

            <div class="report-filter">
                <label class="report-filter__label" for="tickets-status">وضعیت</label>
                <select id="tickets-status" class="report-filter__select" wire:model.live="status">
                    <option value="">همه</option>
                    <option value="open">باز</option>
                    <option value="answered">پاسخ‌داده‌شده</option>
                    <option value="closed">بسته</option>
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
            <div class="report-stat" style="--report-accent: var(--primary-500);">
                <p class="report-stat__label">کل تیکت‌ها</p>
                <p class="report-stat__value">{{ number_format($totalTickets) }}</p>
                <p class="report-stat__hint">در بازهٔ انتخابی</p>
            </div>

            <div class="report-stat" style="--report-accent: var(--warning-500);">
                <p class="report-stat__label">تیکت‌های باز</p>
                <p class="report-stat__value">{{ number_format($openTickets) }}</p>
                <p class="report-stat__hint">در انتظار پاسخ</p>
            </div>

            <div class="report-stat" style="--report-accent: var(--success-500);">
                <p class="report-stat__label">میانگین زمان اولین پاسخ</p>
                <p class="report-stat__value report-stat__value--text">{{ $averageFirstReplyLabel }}</p>
                <p class="report-stat__hint">فقط پاسخ‌های کارشناسان</p>
            </div>

            <div class="report-stat" style="--report-accent: var(--danger-500);">
                <p class="report-stat__label">تیکت‌های باز قدیمی</p>
                <p class="report-stat__value">{{ number_format($staleOpenTickets) }}</p>
                <p class="report-stat__hint">باز و قدیمی‌تر از ۷ روز</p>
            </div>
        </div>

        @livewire(
            \App\Filament\Reports\Widgets\TicketsDailyChart::class,
            ['dateFrom' => $dateFrom, 'dateTo' => $dateTo, 'categoryId' => $categoryId, 'status' => $status],
            key('tickets-chart-'.$dateFrom.'-'.$dateTo.'-'.$categoryId.'-'.$status)
        )

        <div class="report-grid">
            <section class="report-panel">
                <h3 class="report-panel__title">تعداد بر اساس گونهٔ درخواست</h3>
                <p class="report-panel__desc">گزارش مشکل، انتقاد، پیشنهاد و نظر</p>
                <ul class="report-breakdown">
                    @foreach ($typeBreakdown as $item)
                        <li class="report-breakdown__row">
                            <span>{{ $item['label'] }}</span>
                            <span class="report-breakdown__value">{{ number_format($item['total']) }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section class="report-panel">
                <h3 class="report-panel__title">تعداد بر اساس وضعیت</h3>
                <p class="report-panel__desc">باز، پاسخ‌داده‌شده و بسته</p>
                <ul class="report-breakdown">
                    @foreach ($statusBreakdown as $item)
                        <li class="report-breakdown__row">
                            <span>{{ $item['label'] }}</span>
                            <span class="report-breakdown__value">{{ number_format($item['total']) }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>

        <section class="report-panel">
            <h3 class="report-panel__title">تعداد بر اساس دسته‌بندی و زیردسته‌بندی</h3>
            <p class="report-panel__desc">فقط ۱۲ دستهٔ پرتکرار نمایش داده می‌شود.</p>
            @if ($categoryBreakdown === [])
                <p class="report-empty">در این بازه تیکتی ثبت نشده است.</p>
            @else
                <ul class="report-breakdown">
                    @foreach ($categoryBreakdown as $item)
                        <li class="report-breakdown__row">
                            <span>{{ $item['label'] }}</span>
                            <span class="report-breakdown__value">{{ number_format($item['total']) }}</span>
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
