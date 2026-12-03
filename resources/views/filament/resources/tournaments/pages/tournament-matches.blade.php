<x-filament-panels::page>
    @php
        $tournament = $this->getRecord();
        $isLeague = $tournament->format === \App\Models\Tournament::FORMAT_LEAGUE;
        $teamsCount = $tournament->teams()->where('status', \App\Models\Team::STATUS_APPROVED)->count();
        $matchesCount = $tournament->matches()->count();
    @endphp

    <div dir="rtl" class="space-y-6 text-right">
        <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-800 dark:bg-gray-900 sm:p-6">
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">قالب مسابقه</p>
                    <p class="mt-1 font-semibold text-gray-900 dark:text-white">{{ \App\Models\Tournament::formatLabel($tournament->format) }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">تیم‌های تأییدشده</p>
                    <p class="mt-1 font-semibold text-gray-900 dark:text-white">{{ $teamsCount }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">تعداد بازی‌ها</p>
                    <p class="mt-1 font-semibold text-gray-900 dark:text-white">{{ $matchesCount }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">امتیازها</p>
                    <p class="mt-1 font-semibold text-gray-900 dark:text-white">
                        برد {{ $tournament->points_win }} · مساوی {{ $tournament->points_draw }} · باخت {{ $tournament->points_loss }}
                    </p>
                </div>
            </div>
            <p class="mt-4 text-xs text-gray-500 dark:text-gray-400">
                برنامه فقط با تیم‌های تأییدشده ساخته می‌شود. تغییر زمان و ثبت نتیجه از ستون «عملیات» هر بازی انجام می‌شود.
            </p>
        </section>

        @if ($schedulePreview !== null)
            <section class="space-y-4 rounded-2xl border border-amber-300 bg-amber-50 p-4 dark:border-amber-700 dark:bg-amber-950/40 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-lg font-bold text-amber-900 dark:text-amber-200">پیش‌نمایش برنامهٔ بازی‌ها</h2>
                    <span class="rounded-full bg-white px-3 py-1 text-xs font-semibold text-amber-800 dark:bg-amber-900 dark:text-amber-100">
                        {{ \App\Models\Tournament::formatLabel($schedulePreview['format']) }} · {{ $schedulePreview['teams_count'] }} تیم
                    </span>
                </div>

                @if ($schedulePreview['has_existing'])
                    <p class="rounded-xl bg-red-50 px-3 py-2 text-sm text-red-700 dark:bg-red-950 dark:text-red-300">
                        توجه: برنامهٔ فعلی این مسابقه وجود دارد. با تأیید، برنامهٔ قبلی حذف و با این برنامه جایگزین می‌شود.
                    </p>
                @endif

                <div class="space-y-4">
                    @foreach ($schedulePreview['rounds'] as $round)
                        <div>
                            <h3 class="mb-2 text-sm font-bold text-amber-900 dark:text-amber-200">{{ $round['round_label'] }}</h3>
                            <div class="grid gap-2 sm:grid-cols-2 xl:grid-cols-3">
                                @foreach ($round['matches'] as $previewMatch)
                                    <div class="rounded-xl border border-amber-200 bg-white px-3 py-2 text-sm dark:border-amber-800 dark:bg-gray-900">
                                        <span class="font-medium text-gray-900 dark:text-white">{{ $previewMatch['team_a_name'] ?? 'نامشخص' }}</span>
                                        <span class="px-2 text-gray-400">×</span>
                                        @if (! empty($previewMatch['bye']))
                                            <span class="text-amber-700 dark:text-amber-300">استراحت</span>
                                        @else
                                            <span class="font-medium text-gray-900 dark:text-white">{{ $previewMatch['team_b_name'] ?? 'نامشخص' }}</span>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="flex flex-wrap gap-3">
                    <x-filament::button wire:click="confirmSchedule" icon="heroicon-o-check">
                        تأیید و ساخت برنامه
                    </x-filament::button>
                    <x-filament::button wire:click="cancelSchedulePreview" color="gray">
                        انصراف
                    </x-filament::button>
                </div>
            </section>
        @endif

        <div x-data="{ tab: 'matches' }" class="space-y-4">
            <div class="flex flex-wrap gap-2">
                <button
                    type="button"
                    x-on:click="tab = 'matches'"
                    :class="tab === 'matches' ? 'bg-primary-600 text-white' : 'bg-white text-gray-700 dark:bg-gray-900 dark:text-gray-200'"
                    class="rounded-lg border border-gray-200 px-4 py-2 text-sm font-semibold transition dark:border-gray-700"
                >بازی‌ها</button>

                @if ($isLeague)
                    <button
                        type="button"
                        x-on:click="tab = 'standings'"
                        :class="tab === 'standings' ? 'bg-primary-600 text-white' : 'bg-white text-gray-700 dark:bg-gray-900 dark:text-gray-200'"
                        class="rounded-lg border border-gray-200 px-4 py-2 text-sm font-semibold transition dark:border-gray-700"
                    >رده‌بندی</button>
                @else
                    <button
                        type="button"
                        x-on:click="tab = 'bracket'"
                        :class="tab === 'bracket' ? 'bg-primary-600 text-white' : 'bg-white text-gray-700 dark:bg-gray-900 dark:text-gray-200'"
                        class="rounded-lg border border-gray-200 px-4 py-2 text-sm font-semibold transition dark:border-gray-700"
                    >جدول حذفی</button>
                @endif
            </div>

            <div x-show="tab === 'matches'">
                {{ $this->table }}
            </div>

            @if ($isLeague)
                <div x-show="tab === 'standings'" x-cloak>
                    @include('filament.tournaments.standings-table', ['rows' => $this->standingsRows()])
                </div>
            @else
                <div x-show="tab === 'bracket'" x-cloak class="space-y-4">
                    @forelse ($this->bracketRounds() as $round)
                        <section class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
                            <h3 class="mb-3 text-sm font-bold text-gray-900 dark:text-white">{{ $round['round_label'] }}</h3>
                            <div class="grid gap-2 sm:grid-cols-2 xl:grid-cols-3">
                                @foreach ($round['matches'] as $match)
                                    <article class="rounded-xl border border-gray-200 bg-gray-50 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-950/60">
                                        <div @class(['flex items-center justify-between gap-2', 'font-bold text-primary-700 dark:text-primary-300' => $match->winner_team_id === $match->team_a_id && $match->winner_team_id !== null])>
                                            <span>{{ $match->teamA?->name ?? 'نامشخص' }}</span>
                                            <span dir="ltr">{{ $match->score_a ?? '—' }}</span>
                                        </div>
                                        <div @class(['mt-1 flex items-center justify-between gap-2', 'font-bold text-primary-700 dark:text-primary-300' => $match->winner_team_id === $match->team_b_id && $match->winner_team_id !== null])>
                                            <span>{{ $match->teamB?->name ?? ($match->team_a_id !== null ? 'استراحت' : 'نامشخص') }}</span>
                                            <span dir="ltr">{{ $match->score_b ?? '—' }}</span>
                                        </div>
                                        <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                                            {{ \App\Models\TournamentMatch::statusLabel($match->status) }}
                                            @if ($match->scheduled_at !== null)
                                                · {{ \App\Support\JalaliDate::formatInTimezone($match->scheduled_at, \App\Models\Tournament::TIMEZONE) }}
                                            @endif
                                        </p>
                                    </article>
                                @endforeach
                            </div>
                        </section>
                    @empty
                        <p class="rounded-xl border border-gray-200 bg-white px-4 py-6 text-center text-sm text-gray-500 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-400">
                            جدول حذفی هنوز ساخته نشده است.
                        </p>
                    @endforelse
                </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>
