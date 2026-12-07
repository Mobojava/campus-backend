<x-filament-widgets::widget>
    <x-filament::section
        heading="گزارش کلی سامانه"
        description="خلاصه وضعیت تیکت‌ها، رزروها، میهمانی‌ها و گزارش‌های تخلف."
    >
        @if (empty($groups))
            <p class="sys-overview-empty">بخش قابل دسترسی‌ای برای گزارش‌گیری تعریف نشده است.</p>
        @else
            <div class="sys-overview-grid">
                @foreach ($groups as $group)
                    @php($primary = $group['stats'][0])

                    <a
                        href="{{ $group['url'] }}"
                        wire:navigate
                        class="sys-overview-card"
                        style="--sys-accent: var(--{{ $group['accent'] }}-500);"
                    >
                        <div class="sys-overview-card-inner">
                            <div class="sys-overview-card-head">
                                <div class="sys-overview-card-title">
                                    <span class="sys-overview-card-icon">
                                        <x-filament::icon :icon="$group['icon']" />
                                    </span>

                                    <h3>{{ $group['title'] }}</h3>
                                </div>

                                <span class="sys-overview-card-link">مشاهده</span>
                            </div>

                            <div class="sys-overview-primary">
                                <p class="sys-overview-primary-label">{{ $primary['label'] }}</p>
                                <p class="sys-overview-primary-value">{{ number_format($primary['value']) }}</p>
                            </div>

                            <dl class="sys-overview-stats">
                                @foreach (array_slice($group['stats'], 1) as $stat)
                                    <div @class(['sys-overview-stat', 'sys-overview-stat--'.$stat['tone']])>
                                        <dt>{{ $stat['label'] }}</dt>
                                        <dd>{{ number_format($stat['value']) }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
