<?php

beforeEach(function (): void {
    $this->withoutVite();
});

it('shows the icon matching the active Flux color scheme', function (): void {
    $this->get('/gallery')
        ->assertSuccessful()
        ->assertSeeHtml('x-on:click="$flux.dark = !$flux.dark"')
        ->assertSeeHtml('x-show="! $flux.dark"')
        ->assertSeeHtml('x-show="$flux.dark"')
        ->assertSeeHtml('dark:hidden')
        ->assertSeeHtml('hidden size-4.5 dark:block');
});
