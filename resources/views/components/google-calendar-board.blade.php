@props([
    'events' => [],
    'calendarSettings' => [],
    'emptyMessage' => 'Aucun événement planifié sur cette période.',
])

@php
    $cfg = is_array($calendarSettings) ? $calendarSettings : [];
    $defaultView = in_array($cfg['default_view'] ?? null, ['day', 'fourDay', 'week', 'month', 'year', 'agenda', 'planning'], true)
        ? $cfg['default_view']
        : 'month';
    $weekStartsOn = in_array((int) ($cfg['week_starts_on'] ?? 1), [0, 1], true)
        ? (int) ($cfg['week_starts_on'] ?? 1)
        : 1;
    $dayStartHour = max(6, min(12, (int) ($cfg['day_start_hour'] ?? 8)));
    $dayEndHour = max($dayStartHour + 4, min(23, (int) ($cfg['day_end_hour'] ?? 20)));
    $accentColor = in_array($cfg['accent_color'] ?? null, ['emerald', 'sky', 'amber', 'violet'], true)
        ? $cfg['accent_color']
        : 'emerald';

    $accentRing = match ($accentColor) {
        'sky' => 'bg-sky-600 text-white',
        'amber' => 'bg-amber-600 text-white',
        'violet' => 'bg-violet-600 text-white',
        default => 'bg-emerald-600 text-white',
    };

    $normalizedEvents = collect($events)->values()->all();
@endphp

@php
    $calendarConfig = [
        'events' => $normalizedEvents,
        'initialView' => $defaultView,
        'weekStartsOn' => $weekStartsOn,
        'dayStartHour' => $dayStartHour,
        'dayEndHour' => $dayEndHour,
        'showWeekends' => (bool) ($cfg['show_weekends'] ?? true),
    ];
@endphp

<section
    wire:key="google-calendar-{{ md5(json_encode($calendarConfig)) }}"
    x-data="googleAgendaBoard"
    data-calendar-config="{{ json_encode($calendarConfig, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}"
    class="min-w-0 rounded-sm border border-emerald-950/[0.07] bg-white dark:border-white/[0.07] dark:bg-[#0c1815]"
    aria-label="{{ __('Calendrier interactif des événements') }}"
>
    {{-- Barre d’outils du calendrier --}}
    <header class="space-y-3 border-b border-emerald-950/[0.06] p-3 dark:border-white/[0.06] sm:p-4 lg:p-5">
        <div class="grid min-w-0 gap-3 xl:grid-cols-[minmax(0,1fr)_minmax(0,32rem)] xl:items-center">
            <div class="flex min-w-0 flex-wrap items-center gap-2">
                <button type="button" @click="goToday()" class="inline-flex min-h-9 shrink-0 items-center rounded-xs border border-emerald-950/[0.08] bg-white px-3 text-xs font-semibold text-[#0b1a16] hover:border-emerald-600/35 dark:border-white/[0.08] dark:bg-[#09120f] dark:text-[#e8f2ef] sm:text-sm">
                    <flux:icon.calendar class="mr-1.5 size-4 text-emerald-700 dark:text-emerald-300" aria-hidden="true" />{{ __('Aujourd’hui') }}
                </button>
                <div class="inline-flex shrink-0 items-center rounded-xs border border-emerald-950/[0.08] bg-[#f7fbf9] p-0.5 dark:border-white/[0.08] dark:bg-[#09120f]">
                    <button type="button" @click="navigate(-1)" aria-label="{{ __('Période précédente') }}" class="grid size-8 place-items-center rounded-xs text-[#587068] hover:bg-white dark:text-[#a6b9b1] dark:hover:bg-[#10231c]"><flux:icon.chevron-left class="size-4" /></button>
                    <button type="button" @click="navigate(1)" aria-label="{{ __('Période suivante') }}" class="grid size-8 place-items-center rounded-xs text-[#587068] hover:bg-white dark:text-[#a6b9b1] dark:hover:bg-[#10231c]"><flux:icon.chevron-right class="size-4" /></button>
                </div>
                <h2 class="min-w-0 flex-1 truncate px-1 text-base font-semibold capitalize tracking-tight text-[#0b1a16] dark:text-[#e8f2ef] sm:text-lg xl:text-xl" x-text="periodTitle"></h2>
            </div>

            <div class="grid min-w-0 grid-cols-[minmax(0,1fr)_auto_auto] items-center gap-2">
                <div class="relative min-w-0">
                    <flux:icon.magnifying-glass class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-[#71877f]" aria-hidden="true" />
                    <input x-model="searchQuery" type="search" placeholder="{{ __('Rechercher un événement') }}" aria-label="{{ __('Rechercher un événement') }}" class="h-9 w-full min-w-0 appearance-none rounded-xs border border-[var(--app-control-border)] bg-[var(--app-control-background)] pl-9 pr-3 text-sm text-[var(--app-control-text)] outline-none placeholder:text-[#82968e] focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/15 dark:focus:border-emerald-400 dark:focus:ring-emerald-300/15" />
                </div>
                <label class="sr-only" for="calendar-view-{{ md5(json_encode($calendarConfig)) }}">{{ __('Mode d’affichage') }}</label>
                <select id="calendar-view-{{ md5(json_encode($calendarConfig)) }}" x-model="view" @change="setView($event.target.value)" style="width: auto; max-width: 9.5rem" class="h-9 min-w-28 shrink-0 rounded-xs border border-[var(--app-control-border)] bg-[var(--app-control-background)] px-2.5 text-sm font-semibold text-[var(--app-control-text)] outline-none focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/15 dark:focus:border-emerald-400 dark:focus:ring-emerald-300/15 sm:px-3">
                    <option value="day">{{ __('Jour') }}</option>
                    <option value="fourDay">{{ __('4 jours') }}</option>
                    <option value="week">{{ __('Semaine') }}</option>
                    <option value="month">{{ __('Mois') }}</option>
                    <option value="year">{{ __('Année') }}</option>
                    <option value="planning">{{ __('Planning') }}</option>
                </select>
                <button type="button" @click="showWeekends = !showWeekends" :aria-pressed="showWeekends" :title="showWeekends ? '{{ __('Masquer les week-ends dans les vues horaires') }}' : '{{ __('Afficher les week-ends dans les vues horaires') }}'" :aria-label="showWeekends ? '{{ __('Masquer les week-ends dans les vues horaires') }}' : '{{ __('Afficher les week-ends dans les vues horaires') }}'" :class="showWeekends ? 'border-emerald-600/40 bg-emerald-50 text-emerald-900 dark:border-emerald-500/40 dark:bg-emerald-950/45 dark:text-emerald-200' : 'border-[var(--app-control-border)] bg-[var(--app-control-background)] text-[#587068] dark:text-[#a6b9b1]'" class="inline-flex h-9 shrink-0 items-center justify-center gap-1.5 rounded-xs border px-2.5 text-xs font-semibold transition hover:border-emerald-600/45 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500/25 sm:px-3">
                    <flux:icon.calendar-days class="size-4" aria-hidden="true" />
                    <span class="hidden sm:inline">{{ __('Week-ends') }}</span>
                </button>
            </div>
        </div>

        <div class="flex min-w-0 items-center gap-2 overflow-x-auto pb-1" role="group" aria-label="{{ __('Filtrer par catégorie') }}">
            <button type="button" @click="activeType = 'all'" :aria-pressed="activeType === 'all'" :class="activeType === 'all' ? 'border-emerald-600/50 bg-emerald-50 text-emerald-900 dark:border-emerald-500/45 dark:bg-emerald-950/50 dark:text-emerald-200' : 'border-emerald-950/[0.07] text-[#587068] dark:border-white/[0.07] dark:text-[#8aa39c]'" class="inline-flex min-h-8 shrink-0 items-center gap-1.5 whitespace-nowrap rounded-xs border px-2.5 text-xs font-semibold">{{ __('Tous') }} <span class="opacity-70" x-text="filteredEvents.length"></span></button>
            <template x-for="cat in categories" :key="cat.key">
            <button type="button" @click="activeType = cat.key" :aria-pressed="activeType === cat.key" :class="activeType === cat.key ? 'border-emerald-600/50 bg-emerald-50 text-emerald-900 dark:border-emerald-500/45 dark:bg-emerald-950/50 dark:text-emerald-200' : 'border-emerald-950/[0.07] text-[#587068] dark:border-white/[0.07] dark:text-[#8aa39c]'" class="inline-flex min-h-8 shrink-0 items-center gap-1.5 whitespace-nowrap rounded-xs border px-2.5 text-xs font-semibold">
                    <flux:icon.academic-cap x-show="cat.key === 'mentorat'" class="size-3.5" x-bind:class="cat.iconClass" aria-hidden="true" />
                    <flux:icon.wrench-screwdriver x-show="cat.key === 'atelier'" class="size-3.5" x-bind:class="cat.iconClass" aria-hidden="true" />
                    <flux:icon.video-camera x-show="cat.key === 'visioconference'" class="size-3.5" x-bind:class="cat.iconClass" aria-hidden="true" />
                    <flux:icon.presentation-chart-line x-show="cat.key === 'presentation'" class="size-3.5" x-bind:class="cat.iconClass" aria-hidden="true" />
                    <flux:icon.book-open x-show="cat.key === 'formation'" class="size-3.5" x-bind:class="cat.iconClass" aria-hidden="true" />
                    <flux:icon.calendar-days x-show="!['mentorat', 'atelier', 'visioconference', 'presentation', 'formation'].includes(cat.key)" class="size-3.5" x-bind:class="cat.iconClass" aria-hidden="true" />
                    <span x-text="cat.label"></span>
                    <span class="opacity-70" x-text="events.filter(event => event.type === cat.key).length"></span>
                </button>
            </template>
        </div>
    </header>

    <div class="grid min-w-0 xl:grid-cols-[14rem_minmax(0,1fr)] 2xl:grid-cols-[14rem_minmax(0,1fr)_19rem]">
        {{-- Mini-calendrier et légende --}}
        <aside class="hidden border-r border-emerald-950/[0.06] bg-[#fbfdfc] p-4 dark:border-white/[0.06] dark:bg-[#09120f] xl:block">
            <div class="flex items-center justify-between gap-2">
                <h3 class="text-sm font-semibold capitalize text-[#0b1a16] dark:text-[#e8f2ef]" x-text="miniMonthTitle"></h3>
                <div class="flex items-center gap-1">
                    <button type="button" @click="navigateMiniMonth(-1)" aria-label="{{ __('Mois précédent') }}" class="grid size-7 place-items-center rounded-xs text-[#71877f] hover:bg-emerald-50 dark:hover:bg-[#10231c]"><flux:icon.chevron-left class="size-3.5" /></button>
                    <button type="button" @click="navigateMiniMonth(1)" aria-label="{{ __('Mois suivant') }}" class="grid size-7 place-items-center rounded-xs text-[#71877f] hover:bg-emerald-50 dark:hover:bg-[#10231c]"><flux:icon.chevron-right class="size-3.5" /></button>
                </div>
            </div>
            <div class="mt-3 grid grid-cols-7 gap-y-1 text-center text-[10px] font-semibold uppercase text-[#82968e]">
                <template x-for="dayName in weekdayHeaders" :key="'mini-' + dayName"><span x-text="dayName.slice(0, 1)"></span></template>
            </div>
            <div class="mt-1 grid grid-cols-7 gap-y-1 text-center">
                <template x-for="cell in miniMonthCells" :key="'mini-' + cell.iso">
                    <button type="button" @click="selectDate(cell.iso)" :aria-label="cell.iso" :aria-pressed="selectedIso === cell.iso" :class="[
                        cell.isToday ? '{{ $accentRing }}' : '',
                        selectedIso === cell.iso ? 'ring-2 ring-emerald-500/40' : '',
                        cell.inMonth ? 'text-[#294039] dark:text-[#dce9e4]' : 'text-[#a9b9b3] dark:text-[#526760]'
                    ]" class="mx-auto grid size-7 place-items-center rounded-full text-[11px] tabular-nums hover:bg-emerald-100 dark:hover:bg-[#173329]" x-text="cell.day"></button>
                </template>
            </div>

            <div class="mt-6 border-t border-emerald-950/[0.06] pt-4 dark:border-white/[0.06]">
                <p class="text-xs font-semibold uppercase tracking-wide text-[#82968e]">{{ __('Mes calendriers') }}</p>
                <button type="button" @click="activeType = 'all'" class="mt-3 flex w-full items-center gap-2 text-left text-xs font-medium text-[#294039] dark:text-[#dce9e4]"><flux:icon.calendar-days class="size-4 shrink-0 text-emerald-700 dark:text-emerald-300" aria-hidden="true" />{{ __('Tous les événements') }}</button>
                <template x-for="cat in categories" :key="'legend-' + cat.key">
                    <button type="button" @click="activeType = activeType === cat.key ? 'all' : cat.key" class="mt-3 flex w-full items-center gap-2 text-left text-xs font-medium text-[#587068] hover:text-emerald-800 dark:text-[#a6b9b1] dark:hover:text-emerald-300">
                        <flux:icon.academic-cap x-show="cat.key === 'mentorat'" class="size-4 shrink-0" x-bind:class="cat.iconClass" aria-hidden="true" />
                        <flux:icon.wrench-screwdriver x-show="cat.key === 'atelier'" class="size-4 shrink-0" x-bind:class="cat.iconClass" aria-hidden="true" />
                        <flux:icon.video-camera x-show="cat.key === 'visioconference'" class="size-4 shrink-0" x-bind:class="cat.iconClass" aria-hidden="true" />
                        <flux:icon.presentation-chart-line x-show="cat.key === 'presentation'" class="size-4 shrink-0" x-bind:class="cat.iconClass" aria-hidden="true" />
                        <flux:icon.book-open x-show="cat.key === 'formation'" class="size-4 shrink-0" x-bind:class="cat.iconClass" aria-hidden="true" />
                        <flux:icon.calendar-days x-show="!['mentorat', 'atelier', 'visioconference', 'presentation', 'formation'].includes(cat.key)" class="size-4 shrink-0" x-bind:class="cat.iconClass" aria-hidden="true" />
                        <span class="min-w-0 flex-1 truncate" x-text="cat.label"></span>
                    </button>
                </template>
            </div>
        </aside>

        {{-- Surface du calendrier --}}
        <div class="min-w-0 p-3 sm:p-5">
            {{-- VUE MOIS --}}
            <template x-if="view === 'month'">
            <div class="space-y-2">
                <div class="grid grid-cols-7 gap-1 text-center text-xs font-semibold uppercase tracking-wider text-[#71877f] dark:text-[#8aa39c]">
                    <template x-for="dayName in weekdayHeaders" :key="dayName">
                        <div class="py-1.5" x-text="dayName"></div>
                    </template>
                </div>

                <div class="grid grid-cols-7 gap-1 sm:gap-1.5">
                    <template x-for="cell in monthCells" :key="cell.iso">
                        <div
                            @click="selectDate(cell.iso)"
                            :class="[
                                cell.inMonth ? 'bg-white dark:bg-[#09120f]' : 'bg-[#f6faf8]/60 text-[#8aa39c] dark:bg-[#070f0c] dark:text-[#5c726b]',
                                selectedIso === cell.iso ? 'ring-1 ring-emerald-500/70 border border-emerald-500/40' : 'border border-emerald-950/[0.06] dark:border-white/[0.06]'
                            ]"
                            class="min-h-20 cursor-pointer rounded-xs p-1.5 transition hover:border-emerald-500/35 sm:min-h-26 sm:p-2"
                        >
                            <div class="flex items-center justify-between">
                                <span
                                    :class="cell.isToday ? '{{ $accentRing }}' : ''"
                                    class="inline-flex size-6 items-center justify-center rounded-full text-xs font-semibold tabular-nums"
                                    x-text="cell.day"
                                ></span>
                                <span x-show="eventsForDate(cell.iso).length > 2" class="text-[10px] font-semibold text-emerald-700 dark:text-emerald-400" x-text="'+' + (eventsForDate(cell.iso).length - 2)"></span>
                            </div>

                            <div class="mt-1 space-y-1">
                                <template x-for="ev in eventsForDate(cell.iso).slice(0, 2)" :key="ev.id">
                                    <flux:tooltip position="right" class="block min-w-0">
                                        <button type="button" @click.stop="openEvent(ev)"
                                            :class="ev.pillClass"
                                            :aria-label="ev.time + ' · ' + ev.title"
                                            class="flex min-w-0 w-full items-center justify-center gap-1 truncate rounded-xs px-1 py-0.5 text-left text-[9px] font-medium transition hover:opacity-85 sm:justify-start sm:px-1.5 sm:text-[11px]">
                                            <span class="hidden shrink-0 sm:inline-flex"><x-calendar-event-icon event="ev" size="size-3" /></span>
                                            <span class="min-w-0 truncate tabular-nums opacity-80" x-text="ev.time"></span>
                                            <span class="hidden min-w-0 truncate sm:inline" x-text="ev.title"></span>
                                        </button>
                                        <x-calendar-event-tooltip event="ev" />
                                    </flux:tooltip>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
            </template>

            {{-- VUES JOUR, 4 JOURS ET SEMAINE --}}
            <template x-if="['day', 'fourDay', 'week'].includes(view)">
            <div class="overflow-x-auto">
                <div :class="view === 'day' ? 'min-w-[20rem]' : (view === 'fourDay' ? 'min-w-[40rem]' : 'min-w-[58rem]')">
                    <div class="grid border-b border-emerald-950/[0.06] pb-2 text-center dark:border-white/[0.06]" :style="'grid-template-columns: 3.5rem repeat(' + visibleWeekDays.length + ', minmax(0, 1fr))'">
                        <div class="self-end pb-2 text-[10px] font-semibold uppercase tracking-wide text-[#82968e]">{{ __('Heure') }}</div>
                        <template x-for="wDay in visibleWeekDays" :key="wDay.iso">
                            <button type="button" @click="selectDate(wDay.iso)" class="flex flex-col items-center gap-1 rounded-xs py-1 hover:bg-[#f4faf8] dark:hover:bg-[#10231c]">
                                <span class="text-[11px] font-semibold uppercase text-[#71877f] dark:text-[#8aa39c]" x-text="wDay.shortName"></span>
                                <span :class="wDay.isToday ? '{{ $accentRing }}' : ''" class="grid size-8 place-items-center rounded-full text-sm font-semibold tabular-nums" x-text="wDay.day"></span>
                            </button>
                        </template>
                    </div>

                    <div class="max-h-[34rem] overflow-y-auto divide-y divide-emerald-950/[0.05] dark:divide-white/[0.05]">
                        <template x-for="hour in hourSlots" :key="hour">
                            <div class="grid min-h-16" :style="'grid-template-columns: 3.5rem repeat(' + visibleWeekDays.length + ', minmax(0, 1fr))'">
                                <div class="sticky left-0 z-[1] bg-white pr-2 pt-1 text-right font-mono text-[11px] text-[#71877f] dark:bg-[#0c1815] dark:text-[#8aa39c]" x-text="String(hour).padStart(2, '0') + ':00'"></div>
                                <template x-for="wDay in visibleWeekDays" :key="wDay.iso + '-' + hour">
                                    <div class="min-w-0 border-l border-emerald-950/[0.05] p-1 dark:border-white/[0.05]">
                                        <template x-for="ev in eventsForDateAndHour(wDay.iso, hour)" :key="ev.id">
                                            <flux:tooltip position="right" class="block min-w-0">
                                                <button type="button" @click="openEvent(ev)" :class="ev.pillClass" class="mb-1 flex w-full min-w-0 items-center gap-1.5 truncate rounded-xs px-2 py-1.5 text-left text-[11px] font-semibold">
                                                    <x-calendar-event-icon event="ev" size="size-3.5" />
                                                    <span class="truncate" x-text="ev.time + ' · ' + ev.title"></span>
                                                </button>
                                                <x-calendar-event-tooltip event="ev" />
                                            </flux:tooltip>
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
            </template>

            {{-- VUE ANNÉE --}}
            <template x-if="view === 'year'">
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                <template x-for="month in yearMonths" :key="month.iso">
                    <button type="button" @click="selectMonth(month.iso)" class="min-h-28 rounded-xs border border-emerald-950/[0.07] bg-white p-4 text-left hover:border-emerald-600/40 hover:bg-emerald-50/40 dark:border-white/[0.07] dark:bg-[#09120f] dark:hover:bg-[#10231c]">
                        <span class="block text-sm font-semibold capitalize text-[#0b1a16] dark:text-[#e8f2ef]" x-text="month.label"></span>
                        <span class="mt-2 inline-flex items-center gap-1.5 text-xs text-[#71877f] dark:text-[#a6b9b1]"><flux:icon.calendar-days class="size-3.5" aria-hidden="true" /><span x-text="month.count"></span><span x-text="month.count === 1 ? '{{ __('événement') }}' : '{{ __('événements') }}'"></span></span>
                    </button>
                </template>
            </div>
            </template>

            {{-- VUE PLANNING --}}
            <template x-if="view === 'planning' || view === 'agenda'">
            <div class="space-y-3">
                <template x-if="filteredEvents.length === 0">
                    <div class="rounded-xs border border-dashed border-emerald-950/[0.08] px-5 py-12 text-center text-sm text-[#587068] dark:border-white/[0.08] dark:text-[#8aa39c]">
                        <flux:icon.calendar-days class="mx-auto size-8 text-emerald-700/60 dark:text-emerald-300/60" />
                        <p class="mt-3">{{ $emptyMessage }}</p>
                    </div>
                </template>
                <template x-for="ev in visibleEvents" :key="ev.id">
                    <flux:tooltip position="right" class="block min-w-0">
                        <button type="button" @click="openEvent(ev)"
                            class="flex w-full items-center justify-between gap-4 rounded-xs border border-emerald-950/[0.07] bg-[#f8fbf9] p-3 text-left transition hover:border-emerald-600/35 dark:border-white/[0.07] dark:bg-[#09120f] sm:p-4">
                            <div class="flex min-w-0 items-center gap-3.5">
                                    <x-calendar-event-icon event="ev" size="size-5" />
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-xs font-semibold uppercase tracking-wide text-emerald-700 dark:text-emerald-400" x-text="ev.typeLabel"></span>
                                        <span class="text-xs text-[#71877f] dark:text-[#8aa39c]" x-text="ev.dateLabel + ' · ' + ev.timeRange"></span>
                                    </div>
                                    <h3 class="mt-0.5 truncate font-semibold text-[#0b1a16] dark:text-[#e8f2ef]" x-text="ev.title"></h3>
                                    <p x-show="ev.formation" class="truncate text-xs text-[#587068] dark:text-[#a6b9b1]" x-text="ev.formation"></p>
                                </div>
                            </div>
                            <flux:icon.chevron-right class="size-4 shrink-0 text-[#71877f]" />
                        </button>
                        <x-calendar-event-tooltip event="ev" />
                    </flux:tooltip>
                </template>
            </div>
            </template>
        </div>

        {{-- Panneau latéral de détail d'événement (style Google Agenda) --}}
        <aside class="border-t border-emerald-950/[0.06] bg-[#f8fbf9] p-4 dark:border-white/[0.06] dark:bg-[#09120f] xl:col-span-2 2xl:col-span-1 2xl:border-l 2xl:border-t-0 sm:p-5">
            <template x-if="selectedEvent">
                <div class="space-y-4">
                    <div class="flex items-start justify-between gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-xs px-2.5 py-0.5 text-xs font-semibold" :class="selectedEvent.pillClass">
                            <x-calendar-event-icon event="selectedEvent" size="size-4" />
                            <span x-text="selectedEvent.typeLabel"></span>
                        </span>
                        <button type="button" @click="selectedEvent = null" class="text-xs text-[#71877f] hover:text-[#0b1a16] dark:hover:text-white">✕</button>
                    </div>

                    <div>
                        <h3 class="text-lg font-semibold leading-snug text-[#0b1a16] dark:text-[#e8f2ef]" x-text="selectedEvent.title"></h3>
                        <p class="mt-1 text-xs font-medium text-emerald-700 dark:text-emerald-400" x-show="selectedEvent.formation" x-text="selectedEvent.formation"></p>
                    </div>

                    <dl class="space-y-2.5 border-y border-emerald-950/[0.06] py-3 text-xs dark:border-white/[0.06]">
                        <div class="flex items-center gap-2">
                            <flux:icon.calendar-days class="size-4 shrink-0 text-emerald-700 dark:text-emerald-400" />
                            <span x-text="selectedEvent.dateLabel"></span>
                        </div>
                        <div class="flex items-center gap-2">
                            <flux:icon.clock class="size-4 shrink-0 text-emerald-700 dark:text-emerald-400" />
                            <span x-text="selectedEvent.timeRange"></span>
                        </div>
                        <div class="flex items-center gap-2" x-show="selectedEvent.location">
                            <flux:icon.map-pin class="size-4 shrink-0 text-emerald-700 dark:text-emerald-400" />
                            <span class="break-words" x-text="selectedEvent.location"></span>
                        </div>
                        <div class="flex items-center gap-2" x-show="selectedEvent.statusLabel">
                            <flux:icon.ticket class="size-4 shrink-0 text-emerald-700 dark:text-emerald-400" />
                            <span x-text="selectedEvent.statusLabel"></span>
                        </div>
                    </dl>

                    <template x-if="selectedEvent.accessUnavailable">
                        <flux:callout class="w-full" variant="warning" icon="clock" :heading="__('Accès à l’événement fermé')">
                            <flux:callout.text x-text="selectedEvent.accessMessage"></flux:callout.text>
                        </flux:callout>
                    </template>

                    <p x-show="selectedEvent.description" class="whitespace-pre-line text-xs leading-5 text-[#587068] dark:text-[#a6b9b1]" x-text="selectedEvent.description"></p>

                    <div class="flex flex-col gap-2">
                        <template x-if="selectedEvent.actionUrl">
                            <a :href="selectedEvent.actionUrl" class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-xs bg-emerald-700 px-3 text-xs font-semibold text-white hover:bg-emerald-800 dark:bg-emerald-500 dark:text-[#050d0b]">
                                <span x-text="selectedEvent.actionLabel || 'Ouvrir l’événement'"></span>
                                <flux:icon.arrow-up-right class="size-3.5" />
                            </a>
                        </template>
                        <template x-if="selectedEvent.icsUrl">
                            <a :href="selectedEvent.icsUrl" class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-xs border border-emerald-950/[0.08] bg-white px-3 text-xs font-semibold text-[#0b1a16] hover:border-emerald-600/35 dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-[#e8f2ef]">
                                <flux:icon.arrow-down-tray class="size-3.5" />
                                {{ __('Télécharger (.ics)') }}
                            </a>
                        </template>
                        <template x-if="selectedEvent.googleCalendarUrl">
                            <a :href="selectedEvent.googleCalendarUrl" target="_blank" rel="noopener noreferrer"
                                class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-xs border border-emerald-950/[0.08] bg-white px-3 text-xs font-semibold text-[#587068] hover:border-emerald-600/35 dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-[#a6b9b1]">
                                <flux:icon.calendar class="size-3.5" />
                                {{ __('Ajouter à Google Agenda') }}
                            </a>
                        </template>
                    </div>
                </div>
            </template>

            <template x-if="!selectedEvent">
                <div class="space-y-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">{{ __('Journée sélectionnée') }}</p>
                        <h3 class="mt-1 text-base font-semibold capitalize" x-text="selectedDateFormatted"></h3>
                    </div>

                    <div class="space-y-2">
                        <template x-for="ev in eventsForDate(selectedIso)" :key="'side-' + ev.id">
                            <button type="button" @click="openEvent(ev)"
                                class="block w-full rounded-xs border border-emerald-950/[0.07] bg-white p-3 text-left transition hover:border-emerald-600/35 dark:border-white/[0.07] dark:bg-[#0c1815]">
                                <div class="flex items-center gap-2 text-xs font-semibold" :class="ev.textClass">
                                    <x-calendar-event-icon event="ev" size="size-4" />
                                    <span x-text="ev.timeRange"></span>
                                </div>
                                <p class="mt-1 text-sm font-semibold text-[#0b1a16] dark:text-[#e8f2ef]" x-text="ev.title"></p>
                            </button>
                        </template>
                        <p x-show="eventsForDate(selectedIso).length === 0" class="rounded-xs border border-dashed border-emerald-950/[0.08] px-3 py-6 text-center text-xs text-[#71877f] dark:border-white/[0.08] dark:text-[#8aa39c]">
                            {{ __('Aucun événement ce jour-là. Cliquez sur un événement du calendrier pour voir ses détails.') }}
                        </p>
                    </div>
                </div>
            </template>
        </aside>
    </div>
</section>
