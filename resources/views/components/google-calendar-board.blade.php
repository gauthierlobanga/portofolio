@props([
    'events' => [],
    'calendarSettings' => [],
    'emptyMessage' => 'Aucun événement planifié sur cette période.',
])

@php
    $cfg = is_array($calendarSettings) ? $calendarSettings : [];
    $defaultView = in_array($cfg['default_view'] ?? null, ['month', 'week', 'agenda'], true)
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
    ];
@endphp

<section
    wire:key="google-calendar-{{ md5(json_encode($calendarConfig)) }}"
    x-data="googleAgendaBoard"
    data-calendar-config="{{ json_encode($calendarConfig, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}"
    class="rounded-3xl border border-[#cfe3dc] bg-white dark:border-[#1a332c] dark:bg-[#0c1815]"
    aria-label="{{ __('Calendrier interactif des événements') }}"
>
    {{-- Barre d'outils Google Agenda --}}
    <header class="flex flex-col gap-4 border-b border-[#e3eee9] p-4 dark:border-[#1a332c] sm:p-5 lg:flex-row lg:items-center lg:justify-between">
        <div class="flex flex-wrap items-center gap-2.5">
            <button type="button" @click="goToday()"
                class="inline-flex min-h-9 items-center rounded-xl border border-[#cfe3dc] bg-white px-3.5 text-sm font-semibold text-[#0b1a16] transition hover:border-emerald-500 dark:border-[#1a332c] dark:bg-[#09120f] dark:text-[#e8f2ef]">
                {{ __('Aujourd’hui') }}
            </button>
            <div class="inline-flex items-center rounded-xl border border-[#cfe3dc] bg-[#f7fbf9] p-0.5 dark:border-[#1a332c] dark:bg-[#09120f]">
                <button type="button" @click="navigate(-1)" aria-label="{{ __('Période précédente') }}"
                    class="grid size-8 place-items-center rounded-lg text-[#587068] hover:bg-white hover:text-[#0b1a16] dark:text-[#a6b9b1] dark:hover:bg-[#10231c]">
                    <flux:icon.chevron-left class="size-4" />
                </button>
                <button type="button" @click="navigate(1)" aria-label="{{ __('Période suivante') }}"
                    class="grid size-8 place-items-center rounded-lg text-[#587068] hover:bg-white hover:text-[#0b1a16] dark:text-[#a6b9b1] dark:hover:bg-[#10231c]">
                    <flux:icon.chevron-right class="size-4" />
                </button>
            </div>
            <h2 class="ml-1 text-lg font-semibold capitalize tracking-tight sm:text-xl" x-text="periodTitle"></h2>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            {{-- Filtres par type --}}
            <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="{{ __('Filtrer par catégorie') }}">
                <button type="button" @click="activeType = 'all'"
                    :class="activeType === 'all' ? 'border-emerald-600 bg-emerald-50 text-emerald-900 dark:border-emerald-500 dark:bg-emerald-950/50 dark:text-emerald-200' : 'border-[#cfe3dc] text-[#587068] dark:border-[#1a332c] dark:text-[#8aa39c]'"
                    class="rounded-full border px-2.5 py-1 text-xs font-semibold transition">
                    {{ __('Tous') }}
                </button>
                <template x-for="cat in categories" :key="cat.key">
                    <button type="button" @click="activeType = cat.key"
                        :class="activeType === cat.key ? 'border-emerald-600 bg-emerald-50 text-emerald-900 dark:border-emerald-500 dark:bg-emerald-950/50 dark:text-emerald-200' : 'border-[#cfe3dc] text-[#587068] dark:border-[#1a332c] dark:text-[#8aa39c]'"
                        class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-semibold transition">
                        <flux:icon.tag class="size-3.5" aria-hidden="true" />
                        <span x-text="cat.label"></span>
                    </button>
                </template>
            </div>

            {{-- Sélecteur de vue Mois / Semaine / Agenda --}}
            <div class="inline-flex rounded-xl border border-[#cfe3dc] bg-[#f7fbf9] p-1 dark:border-[#1a332c] dark:bg-[#09120f]" role="tablist" aria-label="{{ __('Mode d’affichage du calendrier') }}">
                <template x-for="mode in [{id: 'month', label: 'Mois'}, {id: 'week', label: 'Semaine'}, {id: 'agenda', label: 'Agenda'}]" :key="mode.id">
                    <button type="button" role="tab" :aria-selected="view === mode.id" @click="view = mode.id"
                        :class="view === mode.id ? 'bg-white text-emerald-800 shadow-xs dark:bg-[#132922] dark:text-emerald-300' : 'text-[#587068] hover:text-[#0b1a16] dark:text-[#8aa39c] dark:hover:text-white'"
                        class="rounded-lg px-3 py-1 text-xs font-semibold transition" x-text="mode.label">
                    </button>
                </template>
            </div>
        </div>
    </header>

    <div class="grid lg:grid-cols-[minmax(0,1fr)_20rem]">
        {{-- Surface du calendrier --}}
        <div class="min-w-0 p-3 sm:p-5">
            {{-- VUE MOIS --}}
            <div x-show="view === 'month'" class="space-y-2">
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
                                selectedIso === cell.iso ? 'ring-2 ring-emerald-500/70' : 'border border-[#e3eee9] dark:border-[#162d26]'
                            ]"
                            class="min-h-20 cursor-pointer rounded-xl p-1.5 transition hover:border-emerald-400 sm:min-h-26 sm:p-2"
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
                                            class="flex w-full items-center gap-1 truncate rounded-md px-1.5 py-0.5 text-left text-[11px] font-medium transition hover:opacity-85">
                                            <flux:icon.calendar-days class="size-3 shrink-0" aria-hidden="true" />
                                            <span class="shrink-0 tabular-nums opacity-80" x-text="ev.time"></span>
                                            <span class="truncate" x-text="ev.title"></span>
                                        </button>
                                        <x-calendar-event-tooltip event="ev" />
                                    </flux:tooltip>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            {{-- VUE SEMAINE --}}
            <div x-show="view === 'week'" x-cloak class="overflow-x-auto">
                <div class="min-w-[44rem]">
                    <div class="grid grid-cols-[3.5rem_repeat(7,minmax(0,1fr))] border-b border-[#e3eee9] pb-2 text-center dark:border-[#1a332c]">
                        <div class="text-xs text-[#71877f]"></div>
                        <template x-for="wDay in weekDays" :key="wDay.iso">
                            <button type="button" @click="selectDate(wDay.iso)" class="flex flex-col items-center gap-1 rounded-xl py-1 hover:bg-[#f4faf8] dark:hover:bg-[#10231c]">
                                <span class="text-[11px] font-semibold uppercase text-[#71877f] dark:text-[#8aa39c]" x-text="wDay.shortName"></span>
                                <span :class="wDay.isToday ? '{{ $accentRing }}' : ''" class="grid size-7 place-items-center rounded-full text-sm font-semibold tabular-nums" x-text="wDay.day"></span>
                            </button>
                        </template>
                    </div>

                    <div class="max-h-[30rem] overflow-y-auto divide-y divide-[#eef5f2] dark:divide-[#132620]">
                        <template x-for="hour in hourSlots" :key="hour">
                            <div class="grid min-h-14 grid-cols-[3.5rem_repeat(7,minmax(0,1fr))]">
                                <div class="pr-2 pt-1 text-right font-mono text-[11px] text-[#71877f] dark:text-[#8aa39c]" x-text="String(hour).padStart(2, '0') + ':00'"></div>
                                <template x-for="wDay in weekDays" :key="wDay.iso + '-' + hour">
                                    <div class="border-l border-[#eef5f2] p-1 dark:border-[#132620]">
                                        <template x-for="ev in eventsForDateAndHour(wDay.iso, hour)" :key="ev.id">
                                            <flux:tooltip position="right" class="block min-w-0">
                                                <button type="button" @click="openEvent(ev)" :class="ev.pillClass"
                                                    class="mb-1 block w-full truncate rounded-lg px-2 py-1 text-left text-[11px] font-semibold">
                                                    <span x-text="ev.time + ' · ' + ev.title"></span>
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

            {{-- VUE AGENDA --}}
            <div x-show="view === 'agenda'" x-cloak class="space-y-3">
                <template x-if="filteredEvents.length === 0">
                    <div class="rounded-2xl border border-dashed border-[#cfe3dc] px-5 py-12 text-center text-sm text-[#587068] dark:border-[#1a332c] dark:text-[#8aa39c]">
                        {{ $emptyMessage }}
                    </div>
                </template>
                <template x-for="ev in filteredEvents" :key="ev.id">
                    <flux:tooltip position="right" class="block min-w-0">
                        <button type="button" @click="openEvent(ev)"
                            class="flex w-full items-center justify-between gap-4 rounded-2xl border border-[#e3eee9] bg-[#f8fbf9] p-4 text-left transition hover:border-emerald-500 dark:border-[#1a332c] dark:bg-[#09120f]">
                            <div class="flex min-w-0 items-center gap-3.5">
                                    <flux:icon.calendar-days class="size-5 shrink-0" x-bind:class="ev.textClass" aria-hidden="true" />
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
        </div>

        {{-- Panneau latéral de détail d'événement (style Google Agenda) --}}
        <aside class="border-t border-[#e3eee9] bg-[#f8fbf9] p-4 dark:border-[#1a332c] dark:bg-[#09120f] lg:border-l lg:border-t-0 sm:p-5">
            <template x-if="selectedEvent">
                <div class="space-y-4">
                    <div class="flex items-start justify-between gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="selectedEvent.pillClass">
                            <flux:icon.calendar-days class="size-4 shrink-0" x-bind:class="selectedEvent.textClass" aria-hidden="true" />
                            <span x-text="selectedEvent.typeLabel"></span>
                        </span>
                        <button type="button" @click="selectedEvent = null" class="text-xs text-[#71877f] hover:text-[#0b1a16] dark:hover:text-white">✕</button>
                    </div>

                    <div>
                        <h3 class="text-lg font-semibold leading-snug text-[#0b1a16] dark:text-[#e8f2ef]" x-text="selectedEvent.title"></h3>
                        <p class="mt-1 text-xs font-medium text-emerald-700 dark:text-emerald-400" x-show="selectedEvent.formation" x-text="selectedEvent.formation"></p>
                    </div>

                    <dl class="space-y-2.5 border-y border-[#e3eee9] py-3 text-xs dark:border-[#1a332c]">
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

                    <p x-show="selectedEvent.description" class="whitespace-pre-line text-xs leading-5 text-[#587068] dark:text-[#a6b9b1]" x-text="selectedEvent.description"></p>

                    <div class="flex flex-col gap-2">
                        <template x-if="selectedEvent.actionUrl">
                            <a :href="selectedEvent.actionUrl" class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-xl bg-emerald-700 px-3 text-xs font-semibold text-white hover:bg-emerald-800 dark:bg-emerald-500 dark:text-[#050d0b]">
                                <span x-text="selectedEvent.actionLabel || 'Ouvrir l’événement'"></span>
                                <flux:icon.arrow-up-right class="size-3.5" />
                            </a>
                        </template>
                        <template x-if="selectedEvent.icsUrl">
                            <a :href="selectedEvent.icsUrl" class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-xl border border-[#cfe3dc] bg-white px-3 text-xs font-semibold text-[#0b1a16] hover:border-emerald-500 dark:border-[#1a332c] dark:bg-[#0c1815] dark:text-[#e8f2ef]">
                                <flux:icon.arrow-down-tray class="size-3.5" />
                                {{ __('Télécharger (.ics)') }}
                            </a>
                        </template>
                        <template x-if="selectedEvent.googleCalendarUrl">
                            <a :href="selectedEvent.googleCalendarUrl" target="_blank" rel="noopener noreferrer"
                                class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-xl border border-[#cfe3dc] bg-white px-3 text-xs font-semibold text-[#587068] hover:border-emerald-500 dark:border-[#1a332c] dark:bg-[#0c1815] dark:text-[#a6b9b1]">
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
                                class="block w-full rounded-xl border border-[#e3eee9] bg-white p-3 text-left transition hover:border-emerald-500 dark:border-[#1a332c] dark:bg-[#0c1815]">
                                <div class="flex items-center gap-2 text-xs font-semibold" :class="ev.textClass">
                                    <flux:icon.calendar-days class="size-4 shrink-0" x-bind:class="ev.textClass" aria-hidden="true" />
                                    <span x-text="ev.timeRange"></span>
                                </div>
                                <p class="mt-1 text-sm font-semibold text-[#0b1a16] dark:text-[#e8f2ef]" x-text="ev.title"></p>
                            </button>
                        </template>
                        <p x-show="eventsForDate(selectedIso).length === 0" class="rounded-xl border border-dashed border-[#cfe3dc] px-3 py-6 text-center text-xs text-[#71877f] dark:border-[#1a332c] dark:text-[#8aa39c]">
                            {{ __('Aucun événement ce jour-là. Cliquez sur un événement du calendrier pour voir ses détails.') }}
                        </p>
                    </div>
                </div>
            </template>
        </aside>
    </div>
</section>
