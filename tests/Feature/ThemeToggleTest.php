<?php

beforeEach(function (): void {
    $this->withoutVite();
});

it('shows the icon matching the active Flux color scheme', function (): void {
    $this->get('/gallery')
        ->assertSuccessful()
        ->assertSeeHtml('x-on:click="$flux.dark = !$flux.dark"')
        ->assertSeeHtml('x-cloak="x-cloak"')
        ->assertSeeHtml('size-4.5 dark:hidden')
        ->assertSeeHtml('hidden size-4.5 dark:block');
});
