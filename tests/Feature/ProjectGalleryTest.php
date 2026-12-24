<?php

use App\Models\Project;
use Illuminate\Support\Facades\Storage;

it('renders optimized project images with descriptions and accessible lightbox states', function (): void {
    Storage::fake('public');

    $project = Project::factory()->create([
        'is_active' => true,
        'title' => 'Kamili ERP',
    ]);

    $sourceImagePath = storage_path('framework/cache/project-gallery-'.$project->getKey().'.png');
    copy(public_path('pwa-192.png'), $sourceImagePath);

    try {
        $image = $project
            ->addMedia($sourceImagePath)
            ->withCustomProperties([
                'title' => 'Tableau de bord Kamili',
                'description' => 'Vue des ventes, du stock et de la caisse.',
                'alt' => 'Tableau de bord Kamili présentant les ventes, le stock et la caisse.',
            ])
            ->toMediaCollection('gallery');
    } finally {
        if (file_exists($sourceImagePath)) {
            unlink($sourceImagePath);
        }
    }

    $response = $this->get(route('projects.show', $project->slug));

    $response->assertOk()
        ->assertSee('Vue des ventes, du stock et de la caisse.')
        ->assertSee('aria-modal="true"', false)
        ->assertSee('dark:bg-zinc-950/95', false)
        ->assertSee('Chargement de l’image…')
        ->assertSee('Impossible de charger cette image.', false)
        ->assertSee('aria-label="Image suivante"', false);

    expect($image->hasGeneratedConversion('webp'))->toBeTrue();
});
