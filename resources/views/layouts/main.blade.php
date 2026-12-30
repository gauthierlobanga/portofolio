<x-layouts::app.header :title="$title ?? null" :seoDescription="$seoDescription ?? null" :seoImage="$seoImage ?? null" :seoUrl="$seoUrl ?? null" :seoType="$seoType ?? null"
    :seoKeywords="$seoKeywords ?? null" :schema="$schema ?? null" :robots="$robots ?? null">
    <main id="main-content" tabindex="-1" data-flux-main class="[grid-area:main] p-0! lg:p-0!">
        <x-announcement-banner />
        {{ $slot }}
    </main>
</x-layouts::app.header>
