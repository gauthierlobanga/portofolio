@props(['meeting', 'includeMeetingLink' => true])

@php($calendarUrls = $meeting->calendarUrls($includeMeetingLink))

@if ($calendarUrls !== null)
    <div class="flex min-w-0 flex-col gap-2 sm:flex-row sm:flex-wrap">
        <flux:button
            :href="$calendarUrls['google']"
            target="_blank"
            rel="noopener noreferrer"
            variant="outline"
            size="sm"
            class="w-full sm:w-44"
        >
            <img
                src="https://commons.wikimedia.org/wiki/Special:Redirect/file/Google_Calendar_icon_(2026).svg"
                alt=""
                aria-hidden="true"
                class="size-5 shrink-0 object-contain"
                loading="eager"
                decoding="async"
                referrerpolicy="no-referrer"
            >
            {{ __('campus.meeting_calendar.google') }}
        </flux:button>

        <flux:button
            :href="$calendarUrls['microsoft']"
            target="_blank"
            rel="noopener noreferrer"
            variant="outline"
            size="sm"
            class="w-full sm:w-44"
        >
            <img
                src="https://commons.wikimedia.org/wiki/Special:Redirect/file/Microsoft_Outlook_Icon_(2025%E2%80%93present).svg"
                alt=""
                aria-hidden="true"
                class="size-5 shrink-0 object-contain"
                loading="eager"
                decoding="async"
                referrerpolicy="no-referrer"
            >
            {{ __('campus.meeting_calendar.microsoft') }}
        </flux:button>
    </div>
@endif
