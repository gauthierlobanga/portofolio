<x-layouts::app.header
    :title="$title ?? null"
    :seoDescription="$seoDescription ?? null"
    :seoImage="$seoImage ?? null"
    :seoUrl="$seoUrl ?? null"
    :seoType="$seoType ?? null"
    :seoKeywords="$seoKeywords ?? null"
    :schema="$schema ?? null"
    :robots="$robots ?? null"
>
    <flux:main>
        <x-announcement-banner />
        {{ $slot }}
    </flux:main>
</x-layouts::app.header>
