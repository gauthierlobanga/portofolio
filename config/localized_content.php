<?php

use App\Models\Announcement;
use App\Models\Assessment;
use App\Models\AssessmentOption;
use App\Models\AssessmentQuestion;
use App\Models\Faq;
use App\Models\Formation;
use App\Models\FormationCategory;
use App\Models\FormationModule;
use App\Models\ModuleProject;
use App\Models\PlanAbonnement;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Project;
use App\Models\RewardCatalogItem;
use App\Models\Service;
use App\Models\Skill;
use App\Models\SkillCategory;
use App\Models\TeamMember;
use App\Models\Testimonial;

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
            'excerpt' => ['label' => 'Résumé', 'type' => 'rich_json', 'attachments_disk' => 'media'],
            'content' => ['label' => 'Contenu complet', 'type' => 'rich_json', 'attachments_disk' => 'media'],
            'location' => ['label' => 'Lieu', 'type' => 'text'],
            'payment_instructions' => ['label' => 'Instructions de paiement', 'type' => 'textarea'],
        ],
        Post::class => [
            'title' => ['label' => 'Titre', 'type' => 'text'],
            'excerpt' => ['label' => 'Extrait', 'type' => 'rich_json', 'attachments_disk' => 'media'],
            'content' => ['label' => 'Contenu', 'type' => 'rich_json', 'attachments_disk' => 'media'],
            'meta_title' => ['label' => 'Titre SEO', 'type' => 'text'],
            'meta_description' => ['label' => 'Description SEO', 'type' => 'textarea'],
        ],
        Project::class => [
            'title' => ['label' => 'Titre', 'type' => 'text'],
            'excerpt' => ['label' => 'Résumé', 'type' => 'rich_json', 'attachments_disk' => 'media'],
            'content' => ['label' => 'Description complète', 'type' => 'rich_json', 'attachments_disk' => 'media'],
            'problematic' => ['label' => 'Problématique', 'type' => 'rich_json', 'attachments_disk' => 'media'],
            'solution' => ['label' => 'Solution', 'type' => 'rich_json', 'attachments_disk' => 'media'],
            'results' => ['label' => 'Résultats', 'type' => 'rich_json', 'attachments_disk' => 'media'],
            'meta_title' => ['label' => 'Titre SEO', 'type' => 'text'],
            'meta_description' => ['label' => 'Description SEO', 'type' => 'textarea'],
        ],
        Service::class => [
            'title' => ['label' => 'Titre', 'type' => 'text'],
            'excerpt' => ['label' => 'Résumé', 'type' => 'rich_json', 'attachments_disk' => 'media'],
            'content' => ['label' => 'Contenu', 'type' => 'rich_json', 'attachments_disk' => 'media'],
        ],
        Faq::class => [
            'question' => ['label' => 'Question', 'type' => 'text'],
            'answer' => ['label' => 'Réponse', 'type' => 'rich_html', 'attachments_disk' => 'public', 'attachments_directory' => 'faqs'],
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
        Assessment::class => [
            'title' => ['label' => 'Titre', 'type' => 'text'],
            'description' => ['label' => 'Description', 'type' => 'rich_html', 'attachments_disk' => 'public', 'attachments_directory' => 'assessments'],
        ],
        AssessmentQuestion::class => [
            'question_text' => ['label' => 'Question', 'type' => 'textarea'],
        ],
        AssessmentOption::class => [
            'option_text' => ['label' => 'Option de réponse', 'type' => 'text'],
        ],
        FormationCategory::class => [
            'name' => ['label' => 'Nom', 'type' => 'text'],
        ],
        SkillCategory::class => [
            'name' => ['label' => 'Nom', 'type' => 'text'],
        ],
        Skill::class => [
            'name' => ['label' => 'Nom', 'type' => 'text'],
        ],
        PlanAbonnement::class => [
            'name' => ['label' => 'Nom du plan', 'type' => 'text'],
            'tagline' => ['label' => 'Sous-titre', 'type' => 'text'],
            'description' => ['label' => 'Description', 'type' => 'textarea'],
            'badge_label' => ['label' => 'Badge marketing', 'type' => 'text'],
            'features' => ['label' => 'Avantages inclus', 'type' => 'tags'],
        ],
        RewardCatalogItem::class => [
            'title' => ['label' => 'Titre', 'type' => 'text'],
            'description' => ['label' => 'Description', 'type' => 'textarea'],
            'badge_label' => ['label' => 'Badge', 'type' => 'text'],
        ],
        TeamMember::class => [
            'role' => ['label' => 'Rôle', 'type' => 'text'],
            'bio' => ['label' => 'Biographie', 'type' => 'rich_html', 'attachments_disk' => 'public', 'attachments_directory' => 'team/bios'],
        ],
        Testimonial::class => [
            'role' => ['label' => 'Rôle / Fonction', 'type' => 'text'],
            'content' => ['label' => 'Contenu du témoignage', 'type' => 'rich_html', 'attachments_disk' => 'public', 'attachments_directory' => 'testimonials'],
            'impact_metric' => ['label' => 'Résultat chiffré obtenu', 'type' => 'text'],
        ],
        PostCategory::class => [
            'nom' => ['label' => 'Nom', 'type' => 'text'],
            'description' => ['label' => 'Description', 'type' => 'textarea'],
            'meta_title' => ['label' => 'Titre SEO', 'type' => 'text'],
            'meta_description' => ['label' => 'Description SEO', 'type' => 'textarea'],
        ],
    ],
];
