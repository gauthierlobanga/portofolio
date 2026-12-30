<?php

use App\Filament\Resources\Categories\Pages\EditCategory;
use App\Filament\Resources\Formations\Pages\EditFormation;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Filament\Resources\Projects\Pages\EditProject;
use App\Filament\Resources\Services\Pages\EditService;
use App\Models\Formation;
use App\Models\Permission;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Project;
use App\Models\Role;
use App\Models\Service;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

it('refreshes generated SEO values for content resources while preserving manual overrides', function (): void {
    Filament::setCurrentPanel('admin');

    $admin = User::factory()->create(['is_active' => true]);
    $superAdmin = Role::findOrCreate('super_admin', 'web');
    $superAdmin->givePermissionTo(
        Permission::findOrCreate('Update:Post', 'web'),
        Permission::findOrCreate('Update:Project', 'web'),
        Permission::findOrCreate('Update:Formation', 'web'),
        Permission::findOrCreate('Update:Service', 'web'),
    );
    $admin->assignRole($superAdmin);

    $richText = fn (string $text): array => [
        'type' => 'doc',
        'content' => [
            [
                'type' => 'paragraph',
                'content' => [
                    ['type' => 'text', 'text' => $text],
                ],
            ],
        ],
    ];

    $resources = [
        [
            EditPost::class,
            Post::factory()->draft()->create([
                'title' => 'Ancien article',
                'excerpt' => 'Ancien résumé',
                'meta_title' => 'Ancien article | GauDev',
                'meta_description' => 'Ancien résumé',
            ]),
            'Ancien article',
            'Ancien article',
            'excerpt',
            'Ancien résumé',
        ],
        [
            EditProject::class,
            Project::factory()->create([
                'title' => 'Ancien projet',
                'excerpt' => $richText('Ancien résumé'),
                'meta_title' => 'Ancien projet',
                'meta_description' => 'Ancien résumé',
            ]),
            'Ancien projet',
            'Ancien projet',
            'excerpt',
            'Ancien résumé',
        ],
        [
            EditFormation::class,
            Formation::factory()->create([
                'title' => 'Ancienne formation',
                'excerpt' => 'Ancien résumé',
                'meta_title' => null,
                'meta_description' => null,
                'start_date' => now()->addDays(10)->toDateString(),
                'end_date' => now()->addDays(20)->toDateString(),
            ]),
            'Ancienne formation',
            'Ancienne formation',
            'excerpt',
            'Ancien résumé',
        ],
        [
            EditService::class,
            Service::factory()->create([
                'title' => 'Ancien service',
                'excerpt' => $richText('Ancien résumé'),
                'meta_title' => null,
                'meta_description' => null,
            ]),
            'Ancien service',
            'Ancien service',
            'excerpt',
            'Ancien résumé',
        ],
    ];

    foreach ($resources as [$page, $record, $initialSeoTitle, $title, $sourceField, $summary]) {
        $component = Livewire::actingAs($admin)
            ->test($page, ['record' => $record->getRouteKey()]);

        $component
            ->assertStatus(200)
            ->assertNoRedirect()
            ->assertFormSet([
                'title' => $title,
                'meta_title' => $initialSeoTitle,
                'meta_description' => $summary,
                'seo_meta_description_generated' => $summary,
            ])
            ->set('data.title', 'Nouveau '.$title)
            ->set('data.'.$sourceField, $richText('Résumé actualisé'))
            ->assertFormSet([
                'meta_title' => 'Nouveau '.$title,
                'meta_description' => 'Résumé actualisé',
                'seo_meta_description_generated' => 'Résumé actualisé',
            ])
            ->set('data.meta_title', 'Titre SEO personnalisé')
            ->set('data.meta_description', 'Description SEO personnalisée')
            ->set('data.title', 'Titre suivant '.$title)
            ->set('data.'.$sourceField, $richText('Résumé suivant'))
            ->assertFormSet([
                'meta_title' => 'Titre SEO personnalisé',
                'meta_description' => 'Description SEO personnalisée',
            ]);
    }
});

it('refreshes generated category SEO values while preserving manual overrides', function (): void {
    Filament::setCurrentPanel('admin');

    $admin = User::factory()->create(['is_active' => true]);
    $superAdmin = Role::findOrCreate('super_admin', 'web');
    $superAdmin->givePermissionTo(Permission::findOrCreate('Update:PostCategory', 'web'));
    $admin->assignRole($superAdmin);

    $category = PostCategory::query()->create([
        'nom' => 'Ancienne catégorie',
        'slug' => 'ancienne-categorie-seo-test',
        'description' => 'Description initiale',
        'meta_title' => 'Ancienne catégorie | Gauthier Lobanga',
        'meta_description' => 'Articles sur ancienne catégorie : tutoriels, conseils, actualités.',
    ]);

    Livewire::actingAs($admin)
        ->test(EditCategory::class, ['record' => $category->getRouteKey()])
        ->assertStatus(200)
        ->assertFormSet([
            'meta_title' => 'Ancienne catégorie',
            'meta_description' => 'Description initiale',
        ])
        ->set('data.nom', 'Nouvelle catégorie')
        ->set('data.description', 'Résumé actualisé')
        ->assertFormSet([
            'meta_title' => 'Nouvelle catégorie',
            'meta_description' => 'Résumé actualisé',
        ])
        ->set('data.meta_title', 'Titre SEO personnalisé')
        ->set('data.meta_description', 'Description SEO personnalisée')
        ->set('data.nom', 'Catégorie suivante')
        ->set('data.description', 'Résumé suivant')
        ->assertFormSet([
            'meta_title' => 'Titre SEO personnalisé',
            'meta_description' => 'Description SEO personnalisée',
        ]);
});
