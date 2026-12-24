<?php

use App\Models\Formation;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('previews public formation media before moving it to private storage', function () {
    Storage::fake('local');
    Storage::fake('public');

    $formation = Formation::factory()->create();
    $mp4Signature = pack('N', 24).'ftypisom'.pack('N', 512).'isomiso2';
    $media = $formation
        ->addMedia(UploadedFile::fake()->createWithContent('lesson.mp4', $mp4Signature))
        ->toMediaCollection('videos');
    $legacyMedia = $media->move($formation, 'videos', 'public', $media->file_name);
    $publicPath = $legacyMedia->getPathRelativeToRoot();

    Storage::disk('public')->assertExists($publicPath);

    $this->artisan('formations:secure-media')
        ->expectsOutputToContain('Prévisualisation')
        ->assertSuccessful();

    $this->assertDatabaseHas('media', [
        'id' => $legacyMedia->getKey(),
        'disk' => 'public',
    ]);
    Storage::disk('public')->assertExists($publicPath);

    $this->artisan('formations:secure-media', ['--apply' => true])
        ->assertSuccessful();

    $privateMedia = $formation->fresh()->getFirstMedia('videos');

    expect($privateMedia)->not->toBeNull()
        ->and($privateMedia->disk)->toBe('local');

    $this->assertDatabaseMissing('media', ['id' => $legacyMedia->getKey()]);
    Storage::disk('local')->assertExists($privateMedia->getPathRelativeToRoot());
    Storage::disk('public')->assertMissing($publicPath);
});
