@props([
    'label' => null,
    'description' => null,
    'placeholder' => null,
    'required' => false,
    'name' => null,
    'value' => '',
    'mode' => 'date',
    'withTime' => false,
    'step' => 5,
    'min' => null,
    'max' => null,
    'disabled' => false,
    'clearable' => true,
    'bare' => false,
])

@php
    $wireModel = $attributes->wire('model');
    $wireModelProp = $wireModel?->value();
    $isLive = $wireModel?->hasModifier('live') ?? false;
    $resolvedName = $name ?? $wireModelProp;
    $hasError = $resolvedName && isset($errors) && $errors->has($resolvedName);
    $hasTime = $withTime || $mode === 'datetime' || $mode === 'datetime-local';
    $locale = str_starts_with((string) app()->getLocale(), 'en') ? 'en-US' : 'fr-FR';
    $isEnglish = $locale === 'en-US';
    $placeholderText = $placeholder ?? ($hasTime ? __('Choisir une date et heure') : __('Choisir une date'));
    $safeStep = max(1, min(30, (int) $step));
    $useFieldWrapper = ! $bare && ($label !== null || $description !== null || $resolvedName !== null);
    $triggerId = $attributes->get('id') ?? ($resolvedName ? 'date-picker-'.\Illuminate\Support\Str::slug($resolvedName).'-'.uniqid() : 'date-picker-'.uniqid());
@endphp

@if ($useFieldWrapper)
<flux:field class="min-w-0">
    @if ($label)
        <flux:label :for="$triggerId">{{ $label }}</flux:label>
    @endif
@endif

    <div
        x-data="{
            open: false,
            dropUp: false,
            alignRight: false,
            view: 'days',
            hasTime: @js($hasTime),
            disabled: @js((bool) $disabled),
            clearable: @js((bool) $clearable && ! $required),
            locale: @js($locale),
            step: @js($safeStep),
            minRaw: @js($min),
            maxRaw: @js($max),
            placeholder: @js($placeholderText),
            @if ($wireModelProp)
            value: $wire.entangle('{{ $wireModelProp }}'){{ $isLive ? '.live' : '' }},
            @else
            value: @js((string) ($value ?? '')),
            @endif
            viewYear: new Date().getFullYear(),
            viewMonth: new Date().getMonth(),
            yearPageStart: Math.floor(new Date().getFullYear() / 12) * 12,
            selectedDate: '',
            selectedHour: '09',
            selectedMinute: '00',
            weekdays: @js($isEnglish ? ['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su'] : ['Lu', 'Ma', 'Me', 'Je', 'Ve', 'Sa', 'Di']),
            monthNames: @js($isEnglish
                ? ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December']
                : ['Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre']
            ),
            shortMonths: @js($isEnglish
                ? ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']
                : ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Juin', 'Juil', 'Août', 'Sep', 'Oct', 'Nov', 'Déc']
            ),
            hours: Array.from({ length: 24 }, (_, idx) => String(idx).padStart(2, '0')),
            get minutes() {
                const list = [];
                for (let m = 0; m < 60; m += this.step) {
                    list.push(String(m).padStart(2, '0'));
                }
                if (this.selectedMinute && ! list.includes(this.selectedMinute)) {
                    list.push(this.selectedMinute);
                    list.sort();
                }
                return list;
            },
            init() {
                this.syncFromValue(this.value, true);
                this.$watch('value', (next) => this.syncFromValue(next, false));
            },
            parseParts(raw) {
                if (typeof raw !== 'string') {
                    return null;
                }
                const trimmed = raw.trim();
                const match = trimmed.match(/^(\d{4})-(\d{2})-(\d{2})(?:[T\s](\d{2}):(\d{2})(?::\d{2})?)?$/);
                if (! match) {
                    return null;
                }
                const year = Number(match[1]);
                const month = Number(match[2]);
                const day = Number(match[3]);
                if (month < 1 || month > 12 || day < 1 || day > 31) {
                    return null;
                }
                const dateObj = new Date(year, month - 1, day);
                if (dateObj.getFullYear() !== year || dateObj.getMonth() !== month - 1 || dateObj.getDate() !== day) {
                    return null;
                }
                const hour = match[4] !== undefined ? String(Math.min(23, Math.max(0, Number(match[4])))).padStart(2, '0') : '09';
                const minute = match[5] !== undefined ? String(Math.min(59, Math.max(0, Number(match[5])))).padStart(2, '0') : '00';
                return {
                    isoDate: match[1] + '-' + match[2] + '-' + match[3],
                    year,
                    monthIndex: month - 1,
                    day,
                    hour,
                    minute,
                    hasClock: match[4] !== undefined,
                };
            },
            syncFromValue(raw, resetViewport) {
                const parsed = this.parseParts(raw);
                if (! parsed) {
                    this.selectedDate = '';
                    if (resetViewport) {
                        const today = new Date();
                        this.viewYear = today.getFullYear();
                        this.viewMonth = today.getMonth();
                        this.yearPageStart = Math.floor(this.viewYear / 12) * 12;
                    }
                    return;
                }
                this.selectedDate = parsed.isoDate;
                if (parsed.hasClock) {
                    this.selectedHour = parsed.hour;
                    this.selectedMinute = parsed.minute;
                }
                if (resetViewport || ! this.open) {
                    this.viewYear = parsed.year;
                    this.viewMonth = parsed.monthIndex;
                    this.yearPageStart = Math.floor(this.viewYear / 12) * 12;
                }
            },
            get minParts() {
                return this.parseParts(this.minRaw);
            },
            get maxParts() {
                return this.parseParts(this.maxRaw);
            },
            get todayIso() {
                const now = new Date();
                return [
                    now.getFullYear(),
                    String(now.getMonth() + 1).padStart(2, '0'),
                    String(now.getDate()).padStart(2, '0'),
                ].join('-');
            },
            isDateDisabled(isoDate) {
                if (this.minParts && isoDate < this.minParts.isoDate) {
                    return true;
                }
                if (this.maxParts && isoDate > this.maxParts.isoDate) {
                    return true;
                }
                return false;
            },
            isTimeDisabled(isoDate, hh, mm) {
                if (! isoDate) {
                    return false;
                }
                if (this.isDateDisabled(isoDate)) {
                    return true;
                }
                const hhmm = hh + ':' + mm;
                if (this.minParts && this.minParts.hasClock && isoDate === this.minParts.isoDate) {
                    if (hhmm < (this.minParts.hour + ':' + this.minParts.minute)) {
                        return true;
                    }
                }
                if (this.maxParts && this.maxParts.hasClock && isoDate === this.maxParts.isoDate) {
                    if (hhmm > (this.maxParts.hour + ':' + this.maxParts.minute)) {
                        return true;
                    }
                }
                return false;
            },
            get calendarCells() {
                const firstDay = new Date(this.viewYear, this.viewMonth, 1);
                const startOffset = (firstDay.getDay() + 6) % 7;
                const gridStart = new Date(this.viewYear, this.viewMonth, 1 - startOffset);
                const cells = [];

                for (let i = 0; i < 42; i++) {
                    const current = new Date(gridStart.getFullYear(), gridStart.getMonth(), gridStart.getDate() + i);
                    const y = current.getFullYear();
                    const m = current.getMonth();
                    const d = current.getDate();
                    const iso = [
                        y,
                        String(m + 1).padStart(2, '0'),
                        String(d).padStart(2, '0'),
                    ].join('-');

                    cells.push({
                        iso,
                        day: d,
                        inMonth: m === this.viewMonth && y === this.viewYear,
                        isToday: iso === this.todayIso,
                        isSelected: iso === this.selectedDate,
                        disabled: this.isDateDisabled(iso),
                        year: y,
                        monthIndex: m,
                    });
                }

                return cells;
            },
            get yearsGrid() {
                return Array.from({ length: 12 }, (_, idx) => this.yearPageStart + idx);
            },
            prevStep() {
                if (this.view === 'days') {
                    if (this.viewMonth === 0) {
                        this.viewMonth = 11;
                        this.viewYear -= 1;
                    } else {
                        this.viewMonth -= 1;
                    }
                } else if (this.view === 'months') {
                    this.viewYear -= 1;
                } else {
                    this.yearPageStart -= 12;
                }
            },
            nextStep() {
                if (this.view === 'days') {
                    if (this.viewMonth === 11) {
                        this.viewMonth = 0;
                        this.viewYear += 1;
                    } else {
                        this.viewMonth += 1;
                    }
                } else if (this.view === 'months') {
                    this.viewYear += 1;
                } else {
                    this.yearPageStart += 12;
                }
            },
            cycleView() {
                if (this.view === 'days') {
                    this.view = 'months';
                } else if (this.view === 'months') {
                    this.yearPageStart = Math.floor(this.viewYear / 12) * 12;
                    this.view = 'years';
                } else {
                    this.view = 'days';
                }
            },
            selectMonth(monthIndex) {
                this.viewMonth = monthIndex;
                this.view = 'days';
            },
            selectYear(year) {
                this.viewYear = year;
                this.view = 'months';
            },
            commitValue(isoDate, hh, mm) {
                if (! isoDate) {
                    this.selectedDate = '';
                    this.value = '';
                    return;
                }
                this.selectedDate = isoDate;
                if (! this.hasTime) {
                    this.value = isoDate;
                    return;
                }
                let targetHour = hh ?? this.selectedHour ?? '09';
                let targetMinute = mm ?? this.selectedMinute ?? '00';
                if (this.isTimeDisabled(isoDate, targetHour, targetMinute)) {
                    const fallback = this.findFirstValidTime(isoDate);
                    if (fallback) {
                        targetHour = fallback.hour;
                        targetMinute = fallback.minute;
                    }
                }
                this.selectedHour = targetHour;
                this.selectedMinute = targetMinute;
                this.value = isoDate + 'T' + targetHour + ':' + targetMinute;
            },
            findFirstValidTime(isoDate) {
                for (const hh of this.hours) {
                    for (const mm of this.minutes) {
                        if (! this.isTimeDisabled(isoDate, hh, mm)) {
                            return { hour: hh, minute: mm };
                        }
                    }
                }
                return null;
            },
            selectDay(cell) {
                if (cell.disabled) {
                    return;
                }
                this.viewYear = cell.year;
                this.viewMonth = cell.monthIndex;
                this.commitValue(cell.iso);
                if (! this.hasTime) {
                    this.open = false;
                }
            },
            pickHour(hh, advance = false) {
                const targetDate = this.selectedDate || (! this.isDateDisabled(this.todayIso) ? this.todayIso : (this.minParts?.isoDate || this.todayIso));
                let targetMinute = this.selectedMinute || '00';
                if (this.isTimeDisabled(targetDate, hh, targetMinute)) {
                    const validMin = this.minutes.find((mm) => ! this.isTimeDisabled(targetDate, hh, mm));
                    if (! validMin) {
                        return;
                    }
                    targetMinute = validMin;
                }
                this.commitValue(targetDate, hh, targetMinute);
                if (advance) {
                    this.view = 'minutes';
                }
            },
            pickMinute(mm, closeToDays = false) {
                const targetDate = this.selectedDate || (! this.isDateDisabled(this.todayIso) ? this.todayIso : (this.minParts?.isoDate || this.todayIso));
                const hh = this.selectedHour || '09';
                if (this.isTimeDisabled(targetDate, hh, mm)) {
                    return;
                }
                this.commitValue(targetDate, hh, mm);
                if (closeToDays) {
                    this.view = 'days';
                }
            },
            stepMinute(delta) {
                const targetDate = this.selectedDate || (! this.isDateDisabled(this.todayIso) ? this.todayIso : (this.minParts?.isoDate || this.todayIso));
                const curH = Number(this.selectedHour || '09');
                const curM = Number(this.selectedMinute || '00');
                const nextTotal = ((curH * 60 + curM + delta) % 1440 + 1440) % 1440;
                const hh = String(Math.floor(nextTotal / 60)).padStart(2, '0');
                const mm = String(nextTotal % 60).padStart(2, '0');
                if (! this.isTimeDisabled(targetDate, hh, mm)) {
                    this.commitValue(targetDate, hh, mm);
                }
            },
            pickPresetTime(hh, mm) {
                const targetDate = this.selectedDate || (! this.isDateDisabled(this.todayIso) ? this.todayIso : (this.minParts?.isoDate || this.todayIso));
                if (this.isTimeDisabled(targetDate, hh, mm)) {
                    return;
                }
                this.commitValue(targetDate, hh, mm);
            },
            pickTodayOrNow() {
                const now = new Date();
                const iso = this.todayIso;
                if (this.isDateDisabled(iso)) {
                    return;
                }
                this.viewYear = now.getFullYear();
                this.viewMonth = now.getMonth();
                this.view = 'days';

                if (! this.hasTime) {
                    this.commitValue(iso);
                    this.open = false;
                    return;
                }

                const roundedMin = Math.ceil(now.getMinutes() / this.step) * this.step;
                const normalized = new Date(now.getFullYear(), now.getMonth(), now.getDate(), now.getHours(), roundedMin);
                const targetIso = [
                    normalized.getFullYear(),
                    String(normalized.getMonth() + 1).padStart(2, '0'),
                    String(normalized.getDate()).padStart(2, '0'),
                ].join('-');
                const hh = String(normalized.getHours()).padStart(2, '0');
                const mm = String(normalized.getMinutes()).padStart(2, '0');
                this.commitValue(targetIso, hh, mm);
            },
            clearValue() {
                this.selectedDate = '';
                this.value = '';
                this.open = false;
            },
            positionPopover() {
                this.$nextTick(() => {
                    const trigger = this.$refs.trigger;
                    if (! trigger) {
                        return;
                    }
                    const rect = trigger.getBoundingClientRect();
                    const estimatedHeight = this.hasTime ? 290 : 245;
                    const estimatedWidth = Math.max(rect.width, 256);
                    this.dropUp = (window.innerHeight - rect.bottom) < estimatedHeight && rect.top > estimatedHeight;
                    this.alignRight = (window.innerWidth - rect.left) < estimatedWidth && rect.right > estimatedWidth;
                });
            },
            toggle() {
                if (this.disabled) {
                    return;
                }
                this.open = ! this.open;
                if (this.open) {
                    this.view = 'days';
                    this.syncFromValue(this.value, true);
                    this.positionPopover();
                    if (this.hasTime) {
                        this.$nextTick(() => {
                            this.$refs.hourList?.querySelector('[data-active=true]')?.scrollIntoView({ block: 'nearest' });
                            this.$refs.minuteList?.querySelector('[data-active=true]')?.scrollIntoView({ block: 'nearest' });
                        });
                    }
                }
            },
            get headerTitle() {
                if (this.view === 'days') {
                    return this.monthNames[this.viewMonth] + ' ' + this.viewYear;
                }
                if (this.view === 'months') {
                    return String(this.viewYear);
                }
                return this.yearPageStart + ' – ' + (this.yearPageStart + 11);
            },
            get hasValue() {
                return Boolean(this.parseParts(this.value));
            },
            get displayLabel() {
                const parsed = this.parseParts(this.value);
                if (! parsed) {
                    return this.placeholder;
                }
                const dateObj = new Date(parsed.year, parsed.monthIndex, parsed.day);
                try {
                    const formattedDate = new Intl.DateTimeFormat(this.locale, {
                        weekday: 'short',
                        day: 'numeric',
                        month: 'short',
                        year: 'numeric',
                    }).format(dateObj);

                    if (! this.hasTime) {
                        return formattedDate;
                    }

                    return formattedDate + ' · ' + parsed.hour + ':' + parsed.minute;
                } catch (e) {
                    return this.hasTime ? (parsed.isoDate + ' · ' + parsed.hour + ':' + parsed.minute) : parsed.isoDate;
                }
            }
        }"
        @click.outside="open = false"
        @keydown.escape.window="open = false"
        :class="open ? 'z-[120]' : ''"
        {{ $attributes->except(['class', 'label', 'description', 'placeholder', 'required', 'name', 'value', 'mode', 'withTime', 'with-time', 'step', 'min', 'max', 'disabled', 'clearable', 'bare', 'wire:model', 'wire:model.live', 'wire:model.blur', 'wire:model.defer', 'id'])->class(['relative w-full min-w-0']) }}
    >
        @if ($name && ! $wireModelProp)
            <input type="hidden" name="{{ $name }}" :value="value ?? ''" />
        @endif

        <div class="relative flex min-w-0 items-center">
            <button
                id="{{ $triggerId }}"
                x-ref="trigger"
                data-picker-trigger
                type="button"
                @click="toggle()"
                :disabled="disabled"
                :aria-expanded="open"
                aria-haspopup="dialog"
                class="{{ \Illuminate\Support\Arr::toCssClasses([
                    'flex h-10 !min-h-0 w-full min-w-0 items-center justify-between gap-2 rounded-xs border bg-white px-3 text-left text-sm leading-[1.375rem] transition focus:outline-none focus-visible:outline-none focus:ring-1 disabled:cursor-not-allowed disabled:opacity-60 dark:bg-white/[0.06]',
                    'border-red-500/70 text-emerald-950 focus:border-red-500 focus:ring-red-500/20 dark:border-red-400/70 dark:text-white' => $hasError,
                    'border-emerald-950/[0.09] text-emerald-950 hover:border-emerald-700/30 focus:border-emerald-600/60 focus:ring-emerald-600/15 dark:border-white/[0.09] dark:text-white dark:hover:border-white/20 dark:focus:border-emerald-400/60 dark:focus:ring-emerald-400/15' => ! $hasError,
                ]) }}"
            >
                <span class="flex min-w-0 items-center gap-2">
                    <svg class="size-4 shrink-0 text-emerald-700/75 dark:text-emerald-300/80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="4" width="18" height="18" rx="2" />
                        <path d="M16 2v4M8 2v4M3 10h18" />
                        @if ($hasTime)
                            <circle cx="15.5" cy="16" r="3" />
                        @else
                            <path d="M8 14h.01M12 14h.01M16 14h.01M8 18h.01M12 18h.01" />
                        @endif
                    </svg>
                    <span
                        class="truncate capitalize"
                        :class="hasValue ? 'font-medium text-emerald-950 dark:text-white' : 'normal-case font-normal text-emerald-950/45 dark:text-white/45'"
                        x-text="displayLabel"
                    ></span>
                </span>

                <span class="flex shrink-0 items-center gap-1">
                    <span
                        x-show="hasValue && clearable && ! disabled"
                        x-cloak
                        role="button"
                        tabindex="0"
                        @click.stop="clearValue()"
                        @keydown.enter.stop.prevent="clearValue()"
                        aria-label="{{ __('Effacer la date') }}"
                        class="inline-flex size-5 !min-h-0 items-center justify-center rounded-sm text-emerald-950/45 transition hover:bg-emerald-950/[0.06] hover:text-emerald-950 dark:text-white/45 dark:hover:bg-white/10 dark:hover:text-white"
                    >
                        <svg class="size-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                        </svg>
                    </span>
                    <svg class="size-4 text-emerald-950/45 transition-transform duration-150 dark:text-white/50" :class="open ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.168l3.71-3.938a.75.75 0 1 1 1.08 1.04l-4.25 4.5a.75.75 0 0 1-1.08 0l-4.25-4.5a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" />
                    </svg>
                </span>
            </button>
        </div>

        <div
            x-show="open"
            x-cloak
            x-transition:enter="transition ease-out duration-120"
            x-transition:enter-start="opacity-0 translate-y-1"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-90"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 translate-y-1"
            role="dialog"
            data-picker-popover
            aria-label="{{ $label ?? __('Sélection de la date') }}"
            :class="[dropUp ? 'bottom-full mb-1' : 'top-full mt-1', alignRight ? 'right-0' : 'left-0']"
            class="absolute z-[130] w-full min-w-[min(15.5rem,calc(100vw-2rem))] max-w-[calc(100vw-2rem)] overflow-hidden rounded-xs border border-emerald-950/[0.08] bg-white dark:border-white/[0.09] dark:bg-[#0c1814]"
        >
            {{-- Header (Calendar navigation vs Clock grid header) --}}
            <div x-show="view !== 'hours' && view !== 'minutes'" class="flex items-center justify-between border-b border-emerald-950/[0.06] px-2.5 py-1.5 dark:border-white/[0.06]">
                <button
                    type="button"
                    @click="prevStep()"
                    aria-label="{{ __('Précédent') }}"
                    class="inline-flex size-6 !min-h-0 items-center justify-center rounded-xs text-emerald-950/65 transition hover:bg-emerald-950/[0.05] hover:text-emerald-950 dark:text-white/70 dark:hover:bg-white/[0.07] dark:hover:text-white"
                >
                    <svg class="size-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M11.78 5.22a.75.75 0 0 1 0 1.06L8.06 10l3.72 3.72a.75.75 0 1 1-1.06 1.06l-4.25-4.25a.75.75 0 0 1 0-1.06l4.25-4.25a.75.75 0 0 1 1.06 0Z" clip-rule="evenodd" />
                    </svg>
                </button>

                <button
                    type="button"
                    @click="cycleView()"
                    class="inline-flex h-6 !min-h-0 items-center gap-1 rounded-xs px-2 py-0.5 text-xs font-semibold tracking-wide text-emerald-950 transition hover:bg-emerald-950/[0.04] dark:text-white dark:hover:bg-white/[0.06]"
                >
                    <span x-text="headerTitle"></span>
                    <svg class="size-3 text-emerald-700/70 dark:text-emerald-300/75" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.168l3.71-3.938a.75.75 0 1 1 1.08 1.04l-4.25 4.5a.75.75 0 0 1-1.08 0l-4.25-4.5a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" />
                    </svg>
                </button>

                <button
                    type="button"
                    @click="nextStep()"
                    aria-label="{{ __('Suivant') }}"
                    class="inline-flex size-6 !min-h-0 items-center justify-center rounded-xs text-emerald-950/65 transition hover:bg-emerald-950/[0.05] hover:text-emerald-950 dark:text-white/70 dark:hover:bg-white/[0.07] dark:hover:text-white"
                >
                    <svg class="size-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M8.22 5.22a.75.75 0 0 1 1.06 0l4.25 4.25a.75.75 0 0 1 0 1.06l-4.25 4.25a.75.75 0 0 1-1.06-1.06L11.94 10 8.22 6.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                    </svg>
                </button>
            </div>

            <div x-show="view === 'hours' || view === 'minutes'" x-cloak class="flex items-center justify-between border-b border-emerald-950/[0.06] px-2.5 py-1.5 dark:border-white/[0.06]">
                <button
                    type="button"
                    @click="view = 'days'"
                    class="inline-flex h-6 !min-h-0 items-center gap-1 rounded-xs px-1.5 text-[11px] font-medium text-emerald-700 transition hover:bg-emerald-500/10 dark:text-emerald-300"
                >
                    <svg class="size-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M11.78 5.22a.75.75 0 0 1 0 1.06L8.06 10l3.72 3.72a.75.75 0 1 1-1.06 1.06l-4.25-4.25a.75.75 0 0 1 0-1.06l4.25-4.25a.75.75 0 0 1 1.06 0Z" clip-rule="evenodd" />
                    </svg>
                    <span>{{ __('Calendrier') }}</span>
                </button>
                <span class="text-[11px] font-semibold text-emerald-950/80 dark:text-white/85" x-text="view === 'hours' ? @js(__('Choisir l’heure')) : @js(__('Choisir les minutes'))"></span>
            </div>

            {{-- Days Grid --}}
            <div x-show="view === 'days'" class="p-2">
                <div class="mb-1 grid grid-cols-7 gap-0.5 text-center">
                    <template x-for="dayName in weekdays" :key="dayName">
                        <span class="py-0.5 text-[10px] font-semibold uppercase tracking-wider text-emerald-950/45 dark:text-white/45" x-text="dayName"></span>
                    </template>
                </div>

                <div class="grid grid-cols-7 gap-0.5">
                    <template x-for="cell in calendarCells" :key="cell.iso">
                        <button
                            type="button"
                            :disabled="cell.disabled"
                            @click="selectDay(cell)"
                            class="relative flex h-6.5 !min-h-0 w-full items-center justify-center rounded-xs text-[11px] tabular-nums transition focus:outline-none disabled:pointer-events-none disabled:opacity-25"
                            :class="cell.isSelected
                                ? 'bg-emerald-600 font-semibold text-white dark:bg-emerald-500 dark:text-emerald-950'
                                : (cell.isToday
                                    ? 'bg-emerald-500/10 font-semibold text-emerald-800 hover:bg-emerald-500/15 dark:bg-emerald-400/10 dark:text-emerald-300'
                                    : (cell.inMonth
                                        ? 'font-medium text-emerald-950 hover:bg-emerald-950/[0.05] dark:text-white/90 dark:hover:bg-white/[0.07]'
                                        : 'text-emerald-950/35 hover:bg-emerald-950/[0.03] dark:text-white/30 dark:hover:bg-white/[0.04]'))"
                        >
                            <span x-text="cell.day"></span>
                            <span
                                x-show="cell.isToday && ! cell.isSelected"
                                class="absolute bottom-0.5 left-1/2 size-1 -translate-x-1/2 rounded-full bg-emerald-600 dark:bg-emerald-400"
                            ></span>
                        </button>
                    </template>
                </div>
            </div>

            {{-- Months Grid --}}
            <div x-show="view === 'months'" x-cloak class="grid grid-cols-3 gap-1 p-2">
                <template x-for="(mLabel, idx) in shortMonths" :key="idx">
                    <button
                        type="button"
                        @click="selectMonth(idx)"
                        class="h-7 !min-h-0 rounded-xs px-2 text-[11px] font-medium transition"
                        :class="viewMonth === idx
                            ? 'bg-emerald-600 text-white dark:bg-emerald-500 dark:text-emerald-950 font-semibold'
                            : 'bg-emerald-950/[0.025] text-emerald-950/85 hover:bg-emerald-950/[0.06] dark:bg-white/[0.03] dark:text-white/85 dark:hover:bg-white/[0.07]'"
                        x-text="mLabel"
                    ></button>
                </template>
            </div>

            {{-- Years Grid --}}
            <div x-show="view === 'years'" x-cloak class="grid grid-cols-3 gap-1 p-2">
                <template x-for="yr in yearsGrid" :key="yr">
                    <button
                        type="button"
                        @click="selectYear(yr)"
                        class="h-7 !min-h-0 rounded-xs px-2 text-[11px] font-medium tabular-nums transition"
                        :class="viewYear === yr
                            ? 'bg-emerald-600 text-white dark:bg-emerald-500 dark:text-emerald-950 font-semibold'
                            : 'bg-emerald-950/[0.025] text-emerald-950/85 hover:bg-emerald-950/[0.06] dark:bg-white/[0.03] dark:text-white/85 dark:hover:bg-white/[0.07]'"
                        x-text="yr"
                    ></button>
                </template>
            </div>

            {{-- Hours Grid (all 24 hours, zero scrollbars) --}}
            <div x-show="hasTime && view === 'hours'" x-cloak class="grid grid-cols-6 gap-1 p-2">
                <template x-for="hh in hours" :key="hh">
                    <button
                        type="button"
                        :disabled="! minutes.some((mm) => ! isTimeDisabled(selectedDate || todayIso, hh, mm))"
                        @click="pickHour(hh, true)"
                        class="h-7 !min-h-0 rounded-xs text-[11px] font-medium tabular-nums transition disabled:pointer-events-none disabled:opacity-25"
                        :class="selectedHour === hh && hasValue
                            ? 'bg-emerald-600 font-semibold text-white dark:bg-emerald-500 dark:text-emerald-950'
                            : (selectedHour === hh
                                ? 'bg-emerald-600/12 text-emerald-800 dark:bg-emerald-400/15 dark:text-emerald-300'
                                : 'bg-emerald-950/[0.025] text-emerald-950/85 hover:bg-emerald-950/[0.06] dark:bg-white/[0.03] dark:text-white/85 dark:hover:bg-white/[0.07]')"
                        x-text="hh + 'h'"
                    ></button>
                </template>
            </div>

            {{-- Minutes Grid + fine +/- 1 min controls --}}
            <div x-show="hasTime && view === 'minutes'" x-cloak class="space-y-1.5 p-2">
                <div class="grid grid-cols-4 gap-1">
                    <template x-for="mm in minutes" :key="mm">
                        <button
                            type="button"
                            :disabled="isTimeDisabled(selectedDate || todayIso, selectedHour || '09', mm)"
                            @click="pickMinute(mm, true)"
                            class="h-7 !min-h-0 rounded-xs text-[11px] font-medium tabular-nums transition disabled:pointer-events-none disabled:opacity-25"
                            :class="selectedMinute === mm && hasValue
                                ? 'bg-emerald-600 font-semibold text-white dark:bg-emerald-500 dark:text-emerald-950'
                                : (selectedMinute === mm
                                    ? 'bg-emerald-600/12 text-emerald-800 dark:bg-emerald-400/15 dark:text-emerald-300'
                                    : 'bg-emerald-950/[0.025] text-emerald-950/85 hover:bg-emerald-950/[0.06] dark:bg-white/[0.03] dark:text-white/85 dark:hover:bg-white/[0.07]')"
                            x-text="':' + mm"
                        ></button>
                    </template>
                </div>
                <div class="flex items-center justify-between border-t border-emerald-950/[0.05] pt-1.5 dark:border-white/[0.05]">
                    <span class="text-[10px] font-medium text-emerald-950/55 dark:text-white/55">{{ __('Précision à la minute') }}</span>
                    <div class="flex items-center gap-1">
                        <button type="button" @click="stepMinute(-1)" class="inline-flex h-6 !min-h-0 items-center rounded-xs bg-emerald-950/[0.03] px-2 text-[11px] font-medium text-emerald-950/80 hover:bg-emerald-950/[0.07] dark:bg-white/[0.04] dark:text-white/80">−1m</button>
                        <button type="button" @click="stepMinute(1)" class="inline-flex h-6 !min-h-0 items-center rounded-xs bg-emerald-950/[0.03] px-2 text-[11px] font-medium text-emerald-950/80 hover:bg-emerald-950/[0.07] dark:bg-white/[0.04] dark:text-white/80">+1m</button>
                    </div>
                </div>
            </div>

            {{-- Compact single-row Time Bar --}}
            <div x-show="hasTime" class="flex flex-wrap items-center justify-between gap-1.5 border-t border-emerald-950/[0.06] bg-emerald-950/[0.015] px-2.5 py-1.5 dark:border-white/[0.06] dark:bg-white/[0.015]">
                <div class="flex items-center gap-1">
                    <svg class="size-3.5 shrink-0 text-emerald-700/70 dark:text-emerald-300/75" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="9" />
                        <path d="M12 7v5l3 2" />
                    </svg>
                    <button
                        type="button"
                        @click="view = view === 'hours' ? 'days' : 'hours'"
                        class="inline-flex h-6 !min-h-0 items-center gap-0.5 rounded-xs px-1.5 text-[11px] font-semibold tabular-nums transition"
                        :class="view === 'hours'
                            ? 'bg-emerald-600 text-white dark:bg-emerald-500 dark:text-emerald-950'
                            : 'bg-emerald-950/[0.04] text-emerald-950 hover:bg-emerald-950/[0.08] dark:bg-white/[0.07] dark:text-white dark:hover:bg-white/12'"
                    >
                        <span x-text="(selectedHour || '09') + 'h'"></span>
                    </button>
                    <span class="text-xs font-semibold text-emerald-950/40 dark:text-white/40">:</span>
                    <button
                        type="button"
                        @click="view = view === 'minutes' ? 'days' : 'minutes'"
                        class="inline-flex h-6 !min-h-0 items-center gap-0.5 rounded-xs px-1.5 text-[11px] font-semibold tabular-nums transition"
                        :class="view === 'minutes'
                            ? 'bg-emerald-600 text-white dark:bg-emerald-500 dark:text-emerald-950'
                            : 'bg-emerald-950/[0.04] text-emerald-950 hover:bg-emerald-950/[0.08] dark:bg-white/[0.07] dark:text-white dark:hover:bg-white/12'"
                    >
                        <span x-text="(selectedMinute || '00') + 'm'"></span>
                    </button>
                </div>

                <div class="flex items-center gap-1">
                    @foreach (['09:00', '14:00', '18:00'] as $preset)
                        <button
                            type="button"
                            :disabled="isTimeDisabled(selectedDate || todayIso, '{{ substr($preset, 0, 2) }}', '{{ substr($preset, 3, 2) }}')"
                            @click="pickPresetTime('{{ substr($preset, 0, 2) }}', '{{ substr($preset, 3, 2) }}')"
                            class="h-5.5 !min-h-0 rounded-xs bg-emerald-950/[0.03] px-1.5 text-[10px] font-medium tabular-nums text-emerald-950/75 transition hover:bg-emerald-500/12 hover:text-emerald-900 disabled:pointer-events-none disabled:opacity-30 dark:bg-white/[0.04] dark:text-white/75 dark:hover:text-emerald-200"
                        >
                            {{ $preset }}
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Footer Actions --}}
            <div class="flex items-center justify-between gap-2 border-t border-emerald-950/[0.06] px-2.5 py-1.5 dark:border-white/[0.06]">
                <div class="flex items-center gap-1">
                    <button
                        type="button"
                        :disabled="isDateDisabled(todayIso)"
                        @click="pickTodayOrNow()"
                        class="h-6 !min-h-0 rounded-xs px-1.5 text-[11px] font-medium text-emerald-700 transition hover:bg-emerald-500/10 disabled:pointer-events-none disabled:opacity-35 dark:text-emerald-300"
                    >
                        <span x-text="hasTime ? @js(__('Maintenant')) : @js(__('Aujourd’hui'))"></span>
                    </button>

                    <button
                        type="button"
                        x-show="hasValue && clearable"
                        @click="clearValue()"
                        class="h-6 !min-h-0 rounded-xs px-1.5 text-[11px] font-medium text-emerald-950/60 transition hover:bg-emerald-950/[0.05] dark:text-white/60 dark:hover:bg-white/[0.06]"
                    >
                        {{ __('Effacer') }}
                    </button>
                </div>

                <button
                    type="button"
                    @click="open = false"
                    class="h-6 !min-h-0 rounded-xs bg-emerald-600 px-2.5 text-[11px] font-semibold text-white transition hover:bg-emerald-700 dark:bg-emerald-500 dark:text-emerald-950 dark:hover:bg-emerald-400"
                >
                    {{ __('OK') }}
                </button>
            </div>
        </div>
    </div>

@if ($useFieldWrapper)
    @if ($description)
        <flux:description>{{ $description }}</flux:description>
    @endif

    @if ($resolvedName && isset($errors))
        <flux:error :name="$resolvedName" />
    @endif
</flux:field>
@endif
