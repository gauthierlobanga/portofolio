<?php

test('example', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
});

test('public hero pages expose a mouse-follow target', function (string $path) {
    $this->get($path)
        ->assertSuccessful()
        ->assertSee('data-mouse-follow', false)
        ->assertSee('data-hero-animation="alternance"', false);
})->with([
    '/skills',
    '/aide',
    '/about',
    '/gallery',
]);
