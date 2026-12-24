@php
    $currentLocale = in_array(app()->getLocale(), \App\ValueObjects\UserPreferences::AVAILABLE_LANGUAGES, true)
        ? app()->getLocale()
        : 'fr';
    $targetLocale = $currentLocale === 'fr' ? 'en' : 'fr';
@endphp

@if ($settings->filament_language_switcher_enabled)
    <form method="POST" action="{{ route('locale.update') }}" class="inline-flex shrink-0">
        @csrf
        <input type="hidden" name="locale" value="{{ $targetLocale }}">
        <flux:tooltip content="{{ $targetLocale === 'en' ? __('Switch to English') : __('Switch to French') }}">
            <button type="submit"
                aria-label="{{ $targetLocale === 'en' ? __('Switch to English') : __('Switch to French') }}"
                class="inline-flex min-h-10 min-w-10 items-center justify-center gap-2 rounded-lg border border-[#cfe3dc] bg-white px-2.5 text-xs font-bold tracking-wide text-[#20362f] hover:border-emerald-700 hover:text-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:border-[#1a332c] dark:bg-[#0c1815] dark:text-[#d5e1dc] dark:hover:border-emerald-500 dark:hover:text-emerald-300 dark:focus-visible:ring-emerald-400">
                <flux:flag :country="$targetLocale === 'en' ? 'GB' : 'FR'" size="xs" />
                {{ strtoupper($targetLocale) }}
            </button>
        </flux:tooltip>
    </form>
@endif
