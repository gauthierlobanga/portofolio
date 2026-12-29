@props([
    'content' => '',
    'sources' => [],
    'linkCitations' => false,
    'directLinks' => false,
    'compact' => false,
])

@php
    $renderedHtml = \App\Support\AssistantMarkdown::toHtml((string) $content, $sources, $linkCitations, $directLinks);
@endphp

<div
    x-data="{
        handleProseClick(event) {
            const btn = event.target.closest('[data-copy-code]');
            if (!btn) return;
            const block = btn.closest('.assistant-code-block');
            const code = block ? block.querySelector('pre code') : null;
            if (!code || !navigator.clipboard) return;
            navigator.clipboard.writeText(code.innerText).then(() => {
                const prev = btn.textContent;
                btn.textContent = 'Copié';
                btn.classList.add('is-copied');
                window.setTimeout(() => {
                    btn.textContent = prev || 'Copier';
                    btn.classList.remove('is-copied');
                }, 1600);
            });
        }
    }"
    x-on:click="handleProseClick($event)"
    {{ $attributes->class([
        'assistant-prose',
        'assistant-prose-compact' => $compact,
    ]) }}>
    {!! $renderedHtml !!}
</div>
