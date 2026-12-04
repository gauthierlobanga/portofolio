<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('about.about_technologies', [
            ['name' => 'Laravel', 'logo_url' => 'https://cdn.simpleicons.org/laravel/FF2D20', 'logo_file' => null],
            ['name' => 'Livewire', 'logo_url' => 'https://cdn.simpleicons.org/livewire/4E56A6', 'logo_file' => null],
            ['name' => 'React', 'logo_url' => 'https://cdn.simpleicons.org/react/61DAFB', 'logo_file' => null],
            ['name' => 'Inertia.js', 'logo_url' => 'https://cdn.simpleicons.org/inertia/9553E9', 'logo_file' => null],
        ]);
        $this->migrator->add('about.career_section_title', 'Les étapes qui m’ont mené ici');
        $this->migrator->add('about.career_timeline', [[
            'year' => 'Aujourd’hui',
            'title' => 'Développeur Web Full-Stack & formateur',
            'description' => 'Développement d’applications Laravel et React, et création d’une plateforme de formation en informatique.',
        ]]);
        $this->migrator->add('about.principles_section_title', 'Trois principes que je garde en tête');
        $this->migrator->add('about.about_principles', [
            [
                'title' => 'Un code propre et durable',
                'description' => 'Des bases solides, lisibles et testables, pour que vos applications restent faciles à faire évoluer.',
            ],
            [
                'title' => 'La pédagogie avant tout',
                'description' => 'Expliquer clairement, avancer pas à pas et pratiquer : la méthode que j’applique dans mes formations.',
            ],
            [
                'title' => 'Du pragmatisme',
                'description' => 'Choisir l’outil adapté au besoin plutôt que la complexité à la mode, pour livrer vite et bien.',
            ],
        ]);
    }
};
