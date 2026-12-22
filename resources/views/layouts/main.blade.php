<x-layouts::app.header :title="$title ?? null" :seoDescription="$seoDescription ?? null" :seoImage="$seoImage ?? null" :seoUrl="$seoUrl ?? null" :seoType="$seoType ?? null"
    :seoKeywords="$seoKeywords ?? null" :schema="$schema ?? null" :robots="$robots ?? null">
    <flux:main id="main-content" tabindex="-1" class="p-0! lg:p-0!">
        <x-announcement-banner />
        {{ $slot }}
    </flux:main>
</x-layouts::app.header>
