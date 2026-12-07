<?php

use App\Models\Announcement;
use App\Models\Faq;
use App\Models\Formation;
use App\Models\FormationModule;
use App\Models\ModuleProject;
use App\Models\Post;
use App\Models\Project;
use App\Models\Service;

return [
    'models' => [
        Announcement::class => [
            'title' => ['label' => 'Titre', 'type' => 'text'],
            'message' => ['label' => 'Message', 'type' => 'textarea'],
            'action_text' => ['label' => 'Libellé du bouton', 'type' => 'text'],
            'event_location' => ['label' => 'Lieu ou lien visio', 'type' => 'text'],
            'payment_instructions' => ['label' => 'Instructions de paiement', 'type' => 'textarea'],
            'competition_rules' => ['label' => 'Règlement et consignes', 'type' => 'textarea'],
            'competition_prize' => ['label' => 'Récompense', 'type' => 'textarea'],
            'competition_judging_criteria' => ['label' => 'Critères d’évaluation', 'type' => 'textarea'],
        ],
        Formation::class => [
            'title' => ['label' => 'Titre', 'type' => 'text'],
            'subtitle' => ['label' => 'Sous-titre', 'type' => 'text'],
            'excerpt' => ['label' => 'Résumé', 'type' => 'rich_json'],
            'content' => ['label' => 'Contenu complet', 'type' => 'rich_json'],
            'location' => ['label' => 'Lieu', 'type' => 'text'],
            'payment_instructions' => ['label' => 'Instructions de paiement', 'type' => 'textarea'],
        ],
        Post::class => [
            'title' => ['label' => 'Titre', 'type' => 'text'],
            'excerpt' => ['label' => 'Extrait', 'type' => 'rich_json'],
            'content' => ['label' => 'Contenu', 'type' => 'rich_json'],
            'meta_title' => ['label' => 'Titre SEO', 'type' => 'text'],
            'meta_description' => ['label' => 'Description SEO', 'type' => 'textarea'],
        ],
        Project::class => [
            'title' => ['label' => 'Titre', 'type' => 'text'],
            'excerpt' => ['label' => 'Résumé', 'type' => 'rich_json'],
            'content' => ['label' => 'Description complète', 'type' => 'rich_json'],
            'problematic' => ['label' => 'Problématique', 'type' => 'rich_json'],
            'solution' => ['label' => 'Solution', 'type' => 'rich_json'],
            'results' => ['label' => 'Résultats', 'type' => 'rich_json'],
            'meta_title' => ['label' => 'Titre SEO', 'type' => 'text'],
            'meta_description' => ['label' => 'Description SEO', 'type' => 'textarea'],
        ],
        Service::class => [
            'title' => ['label' => 'Titre', 'type' => 'text'],
            'excerpt' => ['label' => 'Résumé', 'type' => 'rich_json'],
            'content' => ['label' => 'Contenu', 'type' => 'rich_json'],
        ],
        Faq::class => [
            'question' => ['label' => 'Question', 'type' => 'text'],
            'answer' => ['label' => 'Réponse', 'type' => 'rich_html'],
        ],
        FormationModule::class => [
            'title' => ['label' => 'Titre', 'type' => 'text'],
            'description' => ['label' => 'Description', 'type' => 'textarea'],
            'objectives' => ['label' => 'Objectifs pédagogiques', 'type' => 'tags'],
        ],
        ModuleProject::class => [
            'title' => ['label' => 'Titre du projet', 'type' => 'text'],
            'description' => ['label' => 'Description / Consignes', 'type' => 'textarea'],
        ],
    ],
];
