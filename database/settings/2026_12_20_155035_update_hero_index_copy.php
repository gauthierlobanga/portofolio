<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $updates = [
            'about.service_title' => [
                'old' => 'Des solutions durables pour chaque besoin',
                'new' => 'Vos idées web, du concept à la mise en ligne.',
            ],
            'about.service_subtitle' => [
                'old' => 'À travers notre approche 4B (Bonne cuisson, Bonne alimentation, Bonne planification familiale pour la Bonne santé), nous développons des solutions durables.',
                'new' => 'Conception de sites et d’applications web, développement sur mesure et accompagnement technique adaptés à vos objectifs.',
            ],
            'about.project_hero_badge' => [
                'old' => 'Projets',
                'new' => 'Projets GauDev',
            ],
            'about.project_hero_title' => [
                'old' => 'Des projets qui parlent d’eux-mêmes',
                'new' => 'Des projets qui donnent vie aux idées.',
            ],
            'about.project_hero_subtitle' => [
                'old' => 'De la conception à la mise en ligne, chaque réalisation illustre mon expertise en développement web full‑stack.',
                'new' => 'Explorez les réalisations de la communauté GauDev, des interfaces web aux applications complètes.',
            ],
            'about.blog_hero_badge' => [
                'old' => 'Blog & Actualités',
                'new' => 'Blog GauDev',
            ],
            'about.blog_hero_title' => [
                'old' => 'Le pouls de GauDev',
                'new' => 'Apprenez, explorez, construisez.',
            ],
            'about.blog_hero_subtitle' => [
                'old' => 'Retrouvez des articles, des nouvelles et des ressources pour mieux comprendre nos actions et nos engagements.',
                'new' => 'Des articles et tutoriels pratiques pour progresser en développement web, découvrir les outils et transformer vos idées en projets.',
            ],
            'about.formation_banner_title' => [
                'old' => '',
                'new' => 'Apprenez à créer avec le numérique.',
            ],
            'about.formation_banner_subtitle' => [
                'old' => '',
                'new' => 'Des formations progressives pour acquérir les compétences web et construire des projets concrets, à votre rythme.',
            ],
        ];

        foreach ($updates as $property => $copy) {
            if ($this->migrator->exists($property)) {
                $this->migrator->update($property, static fn (mixed $value): mixed => $value === $copy['old'] ? $copy['new'] : $value);
            }
        }
    }
};
