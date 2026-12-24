@php
    $lightLogoUrl ??= null;
    $darkLogoUrl ??= null;
    $name ??= config('app.name');
@endphp

<a href="{{ filament()->getUrl() }}" class="flex items-center gap-3 outline-none">
    @if ($lightLogoUrl || $darkLogoUrl)
        @if ($lightLogoUrl !== $darkLogoUrl)
            <img src="{{ $lightLogoUrl ?? $darkLogoUrl }}" alt="{{ $name }}" class="h-10 w-auto dark:hidden"
                loading="eager">
            <img src="{{ $darkLogoUrl ?? $lightLogoUrl }}" alt="{{ $name }}" class="hidden h-10 w-auto dark:block"
                loading="eager">
        @else
            <img src="{{ $lightLogoUrl ?? $darkLogoUrl }}" alt="{{ $name }}" class="h-10 w-auto"
                loading="eager">
        @endif
    @else
        <div class="flex h-10 w-10 items-center justify-center rounded-full bg-primary-600 text-white font-bold">
            {{ strtoupper(substr($name, 0, 2)) }}
        </div>
    @endif
</a>
