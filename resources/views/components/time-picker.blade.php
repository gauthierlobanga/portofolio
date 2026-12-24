@props([
    'label' => null,
    'description' => null,
    'placeholder' => null,
    'required' => false,
    'name' => null,
    'value' => '',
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
    $locale = app()->getLocale();
    $placeholderText = $placeholder ?? __('Choisir une heure');
    $safeStep = max(1, min(30, (int) $step));
    $useFieldWrapper = ! $bare && ($label !== null || $description !== null || $resolvedName !== null);
    $triggerId = $attributes->get('id') ?? ($resolvedName ? 'time-picker-'.\Illuminate\Support\Str::slug($resolvedName).'-'.uniqid() : 'time-picker-'.uniqid());
@endphp

@if ($useFieldWrapper)
<flux:field class="min-w-0">
    @if ($label)
        <flux:label :for="$triggerId">
            {{ $label }}
            @if ($required)
                <span class="ms-0.5 text-rose-600 dark:text-rose-400" aria-hidden="true">*</span>
            @endif
        </flux:label>
    @endif
@endif

    <div
        x-data="{
            open: false,
            dropUp: false,
            alignRight: false,
            disabled: @js((bool) $disabled),
            clearable: @js((bool) $clearable && ! $required),
            step: @js($safeStep),
            minTime: @js($min),
            maxTime: @js($max),
            placeholder: @js($placeholderText),
            @if ($wireModelProp)
            value: $wire.entangle('{{ $wireModelProp }}'){{ $isLive ? '.live' : '' }},
            @else
            value: @js((string) ($value ?? '')),
            @endif
            selectedHour: '09',
            selectedMinute: '00',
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
                this.syncFromValue(this.value);
                this.$watch('value', (next) => this.syncFromValue(next));
            },
            normalizeTime(raw) {
                if (typeof raw !== 'string') {
                    return '';
                }
                const trimmed = raw.trim();
                const match = trimmed.match(/^(\d{1,2}):(\d{2})(?::\d{2})?$/);
                if (! match) {
                    return '';
                }
                const hh = Number(match[1]);
                const mm = Number(match[2]);
                if (hh < 0 || hh > 23 || mm < 0 || mm > 59) {
                    return '';
                }
                return String(hh).padStart(2, '0') + ':' + String(mm).padStart(2, '0');
            },
            syncFromValue(raw) {
                const normalized = this.normalizeTime(raw);
                if (! normalized) {
                    return;
                }
                const [hh, mm] = normalized.split(':');
                this.selectedHour = hh;
                this.selectedMinute = mm;
            },
            isTimeAllowed(hh, mm) {
                const candidate = hh + ':' + mm;
                if (this.minTime) {
                    const minNormalized = this.normalizeTime(this.minTime);
                    if (minNormalized && candidate < minNormalized) {
                        return false;
                    }
                }
                if (this.maxTime) {
                    const maxNormalized = this.normalizeTime(this.maxTime);
                    if (maxNormalized && candidate > maxNormalized) {
                        return false;
                    }
                }
                return true;
            },
            isHourAllowed(hh) {
                return this.minutes.some((mm) => this.isTimeAllowed(hh, mm));
            },
            commit(hh, mm) {
                const hour = String(hh).padStart(2, '0');
                const minute = String(mm).padStart(2, '0');
                if (! this.isTimeAllowed(hour, minute)) {
                    return;
                }
                this.selectedHour = hour;
                this.selectedMinute = minute;
                this.value = hour + ':' + minute;
            },
            pickHour(hh) {
                let targetMinute = this.selectedMinute || '00';
                if (! this.isTimeAllowed(hh, targetMinute)) {
                    const fallback = this.minutes.find((mm) => this.isTimeAllowed(hh, mm));
                    if (! fallback) {
                        return;
                    }
                    targetMinute = fallback;
                }
                this.commit(hh, targetMinute);
            },
            pickMinute(mm) {
                this.commit(this.selectedHour || '09', mm);
            },
            pickNow() {
                const now = new Date();
                const roundedMin = Math.round(now.getMinutes() / this.step) * this.step;
                const d = new Date(now.getFullYear(), now.getMonth(), now.getDate(), now.getHours(), roundedMin);
                this.commit(String(d.getHours()).padStart(2, '0'), String(d.getMinutes()).padStart(2, '0'));
                this.open = false;
            },
            clearValue() {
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
                    this.dropUp = (window.innerHeight - rect.bottom) < 250 && rect.top > 250;
                    this.alignRight = (window.innerWidth - rect.left) < Math.max(rect.width, 224) && rect.right > Math.max(rect.width, 224);
                });
            },
            toggle() {
                if (this.disabled) {
                    return;
                }
                this.open = ! this.open;
                if (this.open) {
                    this.positionPopover();
                    this.$nextTick(() => {
                        this.$refs.hourList?.querySelector('[data-active=true]')?.scrollIntoView({ block: 'nearest' });
                        this.$refs.minuteList?.querySelector('[data-active=true]')?.scrollIntoView({ block: 'nearest' });
                    });
                }
            },
            get displayLabel() {
                const normalized = this.normalizeTime(this.value);
                if (! normalized) {
                    return this.placeholder;
                }
                return normalized.replace(':', ' : ');
            },
            get hasValue() {
                return Boolean(this.normalizeTime(this.value));
            }
        }"
        @click.outside="open = false"
        @keydown.escape.window="open = false"
        :class="open ? 'z-[120]' : ''"
        {{ $attributes->except(['class', 'label', 'description', 'placeholder', 'required', 'name', 'value', 'step', 'min', 'max', 'disabled', 'clearable', 'bare', 'wire:model', 'wire:model.live', 'wire:model.blur', 'wire:model.defer', 'id'])->class(['relative w-full min-w-0']) }}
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
                        <circle cx="12" cy="12" r="9" />
                        <path d="M12 7v5l3 2" />
                    </svg>
                    <span
                        class="truncate font-medium tabular-nums"
                        :class="hasValue ? 'text-emerald-950 dark:text-white' : 'font-normal text-emerald-950/45 dark:text-white/45'"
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
                        aria-label="{{ __('Effacer l’heure') }}"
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
            aria-label="{{ $label ?? __('Sélection de l’heure') }}"
            :class="[dropUp ? 'bottom-full mb-1' : 'top-full mt-1', alignRight ? 'right-0' : 'left-0']"
            class="absolute z-[130] w-full min-w-[min(14rem,calc(100vw-2rem))] max-w-[calc(100vw-2rem)] overflow-hidden rounded-xs border border-emerald-950/[0.08] bg-white dark:border-white/[0.09] dark:bg-[#0c1814]"
        >
            <div class="flex items-center justify-between border-b border-emerald-950/[0.06] px-2.5 py-1.5 dark:border-white/[0.06]">
                <span class="text-[10px] font-semibold uppercase tracking-[0.08em] text-emerald-800/75 dark:text-emerald-300/80">{{ __('Heure') }}</span>
                <span class="rounded-xs bg-emerald-950/[0.04] px-1.5 py-0.5 text-[11px] font-semibold tabular-nums text-emerald-950 dark:bg-white/[0.06] dark:text-white" x-text="(selectedHour || '09') + ':' + (selectedMinute || '00')"></span>
            </div>

            <div class="grid grid-cols-2 divide-x divide-emerald-950/[0.06] dark:divide-white/[0.06]">
                <div>
                    <div class="border-b border-emerald-950/[0.05] px-2 py-1 text-center text-[10px] font-medium uppercase tracking-wider text-emerald-950/45 dark:border-white/[0.05] dark:text-white/45">{{ __('H') }}</div>
                    <div x-ref="hourList" class="max-h-36 overflow-y-auto p-1 space-y-0.5">
                        <template x-for="hh in hours" :key="hh">
                            <button
                                type="button"
                                :data-active="selectedHour === hh"
                                :disabled="! isHourAllowed(hh)"
                                @click="pickHour(hh)"
                                class="flex h-6 !min-h-0 w-full items-center justify-center rounded-xs px-1.5 text-[11px] font-medium tabular-nums transition disabled:pointer-events-none disabled:opacity-30"
                                :class="selectedHour === hh && hasValue
                                    ? 'bg-emerald-600 text-white dark:bg-emerald-500 dark:text-emerald-950 font-semibold'
                                    : (selectedHour === hh
                                        ? 'bg-emerald-600/12 text-emerald-900 dark:bg-emerald-400/15 dark:text-emerald-200'
                                        : 'text-emerald-950/85 hover:bg-emerald-950/[0.05] dark:text-white/85 dark:hover:bg-white/[0.07]')"
                                x-text="hh"
                            ></button>
                        </template>
                    </div>
                </div>

                <div>
                    <div class="border-b border-emerald-950/[0.05] px-2 py-1 text-center text-[10px] font-medium uppercase tracking-wider text-emerald-950/45 dark:border-white/[0.05] dark:text-white/45">{{ __('Min') }}</div>
                    <div x-ref="minuteList" class="max-h-36 overflow-y-auto p-1 space-y-0.5">
                        <template x-for="mm in minutes" :key="mm">
                            <button
                                type="button"
                                :data-active="selectedMinute === mm"
                                :disabled="! isTimeAllowed(selectedHour || '09', mm)"
                                @click="pickMinute(mm)"
                                class="flex h-6 !min-h-0 w-full items-center justify-center rounded-xs px-1.5 text-[11px] font-medium tabular-nums transition disabled:pointer-events-none disabled:opacity-30"
                                :class="selectedMinute === mm && hasValue
                                    ? 'bg-emerald-600 text-white dark:bg-emerald-500 dark:text-emerald-950 font-semibold'
                                    : (selectedMinute === mm
                                        ? 'bg-emerald-600/12 text-emerald-900 dark:bg-emerald-400/15 dark:text-emerald-200'
                                        : 'text-emerald-950/85 hover:bg-emerald-950/[0.05] dark:text-white/85 dark:hover:bg-white/[0.07]')"
                                x-text="mm"
                            ></button>
                        </template>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap gap-1 border-t border-emerald-950/[0.06] bg-emerald-950/[0.015] px-2 py-1.5 dark:border-white/[0.06] dark:bg-white/[0.015]">
                @foreach (['09:00', '12:00', '14:00', '18:00'] as $preset)
                    <button
                        type="button"
                        :disabled="! isTimeAllowed('{{ substr($preset, 0, 2) }}', '{{ substr($preset, 3, 2) }}')"
                        @click="commit('{{ substr($preset, 0, 2) }}', '{{ substr($preset, 3, 2) }}')"
                        class="h-5 !min-h-0 rounded-xs bg-emerald-950/[0.03] px-1.5 text-[10px] font-medium tabular-nums text-emerald-950/75 transition hover:bg-emerald-500/12 hover:text-emerald-900 disabled:pointer-events-none disabled:opacity-30 dark:bg-white/[0.04] dark:text-white/75 dark:hover:text-emerald-200"
                    >
                        {{ $preset }}
                    </button>
                @endforeach
            </div>

            <div class="flex items-center justify-between gap-2 border-t border-emerald-950/[0.06] px-2.5 py-1.5 dark:border-white/[0.06]">
                <div class="flex items-center gap-1">
                    <button
                        type="button"
                        @click="pickNow()"
                        class="h-6 !min-h-0 rounded-xs px-1.5 text-[11px] font-medium text-emerald-700 transition hover:bg-emerald-500/10 dark:text-emerald-300"
                    >
                        {{ __('Maintenant') }}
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
