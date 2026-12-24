@props([
    'label' => null,
    'description' => null,
    'placeholder' => __('Choisir'),
    'options' => [],
    'required' => false,
    'searchable' => false,
    'name' => null,
    'value' => '',
])

@php
    $wireModel = $attributes->wire('model');
    $wireModelProp = $wireModel?->value();
    $isLive = $wireModel?->hasModifier('live') ?? false;
    $resolvedName = $name ?? $wireModelProp;
    $hasError = $resolvedName && $errors->has($resolvedName);

    $normalizedOptions = collect($options)
        ->map(function ($item, $key): array {
            if (is_array($item)) {
                return [
                    'value' => (string) ($item['value'] ?? $key),
                    'label' => (string) ($item['label'] ?? ''),
                    'description' => $item['description'] ?? null,
                    'image' => $item['image'] ?? null,
                    'image_fit' => $item['image_fit'] ?? 'cover',
                    'icon' => $item['icon'] ?? null,
                    'initials' => $item['initials'] ?? null,
                ];
            }

            return [
                'value' => (string) $key,
                'label' => (string) $item,
                'description' => null,
                'image' => null,
                'image_fit' => 'cover',
                'icon' => null,
                'initials' => null,
            ];
        })
        ->values()
        ->all();
@endphp

<flux:field class="min-w-0">
    @if ($label)
        <flux:label>
            {{ $label }}
            @if ($required)
                <span class="text-rose-500" aria-hidden="true">*</span>
            @endif
        </flux:label>
    @endif

    @if ($description)
        <flux:description>{{ $description }}</flux:description>
    @endif

    <div
        x-data="{
            open: false,
            search: '',
            @if ($wireModelProp)
                selected: $wire.entangle(@js($wireModelProp)){{ $isLive ? '.live' : '' }},
            @else
                selected: @js((string) $value),
            @endif
            options: @js($normalizedOptions),
            placeholder: @js($placeholder),
            get filteredOptions() {
                const q = this.search.trim().toLowerCase();
                if (! q) {
                    return this.options;
                }
                return this.options.filter(o =>
                    o.label.toLowerCase().includes(q) ||
                    (o.description && o.description.toLowerCase().includes(q))
                );
            },
            get selectedOption() {
                return this.options.find(o => o.value === String(this.selected ?? '')) ?? null;
            },
            choose(val) {
                this.selected = val;
                this.open = false;
                this.search = '';
            }
        }"
        {{ $attributes->except(['wire:model', 'wire:model.live', 'wire:model.defer', 'wire:model.blur', 'aria-label'])->class(['relative w-full min-w-0']) }}
        :class="open ? 'z-[120]' : ''"
        x-on:keydown.escape.window="open = false"
        x-on:click.outside="open = false"
    >
        @if (! $wireModelProp && $resolvedName)
            <input type="hidden" name="{{ $resolvedName }}" :value="selected ?? ''" />
        @endif

        <button
            type="button"
            x-on:click="open = !open"
            :aria-expanded="open.toString()"
            aria-haspopup="listbox"
            @if ($attributes->has('aria-label'))
                aria-label="{{ $attributes->get('aria-label') }}"
            @endif
            class="flex h-10 !min-h-0 w-full min-w-0 items-center justify-between gap-2 rounded-xs border bg-white px-3.5 text-left text-sm transition focus:outline-none focus:ring-1 dark:bg-white/[0.06] dark:hover:bg-white/[0.09] {{ $hasError ? 'border-rose-500/70 focus:border-rose-500 focus:ring-rose-500/20' : 'border-emerald-950/[0.09] hover:border-emerald-600/35 focus:border-emerald-600/60 focus:ring-emerald-500/15 dark:border-white/[0.09] dark:hover:border-white/20 dark:focus:border-emerald-400/60' }}"
        >
            <span class="flex min-w-0 flex-1 items-center gap-2.5">
                <template x-if="selectedOption?.image">
                    <img :src="selectedOption.image" :alt="''" class="size-6 shrink-0 border border-emerald-950/10 dark:border-white/10" :class="selectedOption.image_fit === 'contain' ? 'rounded-md bg-white object-contain p-0.5 dark:bg-white/5' : 'rounded-full object-cover'" />
                </template>
                <template x-if="!selectedOption?.image && selectedOption?.icon === 'building-library'">
                    <span class="grid size-6 shrink-0 place-items-center rounded-md bg-emerald-50 text-emerald-700 dark:bg-emerald-400/10 dark:text-emerald-300">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path d="m3 9 9-6 9 6M4 10h16M5 10v9m4-9v9m6-9v9m4-9v9M3 20h18" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" /></svg>
                    </span>
                </template>
                <template x-if="!selectedOption?.image && selectedOption?.initials">
                    <span x-text="selectedOption.initials" class="grid size-6 shrink-0 place-items-center rounded-full border border-emerald-950/10 bg-emerald-50 text-[0.6rem] font-bold text-emerald-800 dark:border-white/10 dark:bg-emerald-400/10 dark:text-emerald-200"></span>
                </template>
                <span
                    class="min-w-0 flex-1 truncate"
                    :class="selectedOption ? 'font-medium text-[#14251d] dark:text-[#e8f2ef]' : 'text-zinc-400 dark:text-zinc-500'"
                    x-text="selectedOption ? selectedOption.label : placeholder"
                ></span>
            </span>
            <flux:icon.chevron-up-down class="size-4 shrink-0 text-[#71877f] transition dark:text-[#8aa39c]" />
        </button>

        <div
            x-show="open"
            x-cloak
            x-transition.origin.top.duration.120ms
            role="listbox"
            class="absolute inset-x-0 top-full z-[120] mt-1 w-full min-w-0 overflow-hidden rounded-xs border border-emerald-950/[0.08] bg-white dark:border-white/[0.09] dark:bg-[#0c1814]"
        >
            @if ($searchable || count($normalizedOptions) > 6)
                <div class="border-b border-emerald-950/[0.08] p-2 dark:border-white/[0.08]">
                    <input
                        data-gaudev-select-search
                        type="search"
                        x-model="search"
                        placeholder="{{ __('Rechercher...') }}"
                        class="w-full rounded-xs border border-emerald-950/[0.08] !bg-[#f7faf9] px-3 py-1.5 text-xs text-[#14251d] outline-none placeholder:text-zinc-400 focus:!border-emerald-600/55 focus:!bg-white focus:outline-none dark:border-white/[0.08] dark:!bg-[#07110d] dark:text-[#e8f2ef] dark:placeholder:text-zinc-500 dark:focus:!border-emerald-400/50 dark:focus:!bg-[#0a1612]"
                    />
                </div>
            @endif

            <div class="max-h-60 overflow-y-auto p-1.5">
                <template x-for="opt in filteredOptions" :key="opt.value">
                    <button
                        type="button"
                        role="option"
                        :aria-selected="(String(selected ?? '') === opt.value).toString()"
                        x-on:click="choose(opt.value)"
                        class="flex w-full min-w-0 items-center justify-between gap-2.5 rounded-lg px-3 py-2 text-left text-sm transition"
                        :class="String(selected ?? '') === opt.value
                            ? 'bg-emerald-500/15 font-semibold text-emerald-700 dark:text-emerald-300'
                            : 'text-[#20362f] hover:bg-emerald-50/70 dark:text-[#d5e1dc] dark:hover:bg-white/[5%]'"
                    >
                        <span class="min-w-0 flex-1">
                            <span class="flex min-w-0 items-center gap-2.5">
                                <template x-if="opt.image">
                                    <img :src="opt.image" :alt="''" class="size-7 shrink-0 border border-emerald-950/10 dark:border-white/10" :class="opt.image_fit === 'contain' ? 'rounded-md bg-white object-contain p-0.5 dark:bg-white/5' : 'rounded-full object-cover'" />
                                </template>
                                <template x-if="!opt.image && opt.icon === 'building-library'">
                                    <span class="grid size-7 shrink-0 place-items-center rounded-md bg-emerald-50 text-emerald-700 dark:bg-emerald-400/10 dark:text-emerald-300">
                                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path d="m3 9 9-6 9 6M4 10h16M5 10v9m4-9v9m6-9v9m4-9v9M3 20h18" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" /></svg>
                                    </span>
                                </template>
                                <template x-if="!opt.image && opt.initials">
                                    <span x-text="opt.initials" class="grid size-7 shrink-0 place-items-center rounded-full border border-emerald-950/10 bg-emerald-50 text-[0.65rem] font-bold text-emerald-800 dark:border-white/10 dark:bg-emerald-400/10 dark:text-emerald-200"></span>
                                </template>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate" x-text="opt.label"></span>
                                    <template x-if="opt.description">
                                        <span class="mt-0.5 block truncate text-xs font-normal text-zinc-500 dark:text-zinc-400" x-text="opt.description"></span>
                                    </template>
                                </span>
                            </span>
                        </span>
                        <flux:icon.check
                            x-show="String(selected ?? '') === opt.value"
                            class="size-4 shrink-0 text-emerald-600 dark:text-emerald-400"
                        />
                    </button>
                </template>

                <div
                    x-show="filteredOptions.length === 0"
                    class="px-3 py-4 text-center text-xs text-zinc-500 dark:text-zinc-400"
                >
                    {{ __('Aucun résultat.') }}
                </div>
            </div>
        </div>
    </div>

    @if ($resolvedName)
        <flux:error :name="$resolvedName" />
    @endif
</flux:field>
