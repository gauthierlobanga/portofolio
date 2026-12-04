<?php

use App\Models\User;

test('Filament user telephone updates persist alongside preferences', function () {
    $user = User::factory()->create();
    $telephone = '+243 123 456 789';

    $user->update([
        'preferences' => [],
        'telephone' => $telephone,
    ]);

    expect($user->fresh()->telephone)->toBe($telephone);
});
