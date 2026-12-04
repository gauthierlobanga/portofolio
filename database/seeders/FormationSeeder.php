<?php

namespace Database\Seeders;

use App\Models\Formation;
use App\Models\FormationCategory;
use App\Models\User;
use Illuminate\Database\Seeder;

class FormationSeeder extends Seeder
{
    /**
     * Run the application's curated professional learning paths.
     */
    public function run(): void
    {
        $categories = FormationCategory::query()->pluck('id', 'slug');
        $author = User::query()->first();

        if ($categories->isEmpty() || ! $author) {
            $this->command?->warn('Les catégories de formations et un utilisateur doivent être créés avant les formations.');

            return;
        }

        $now = now();
        $formations = [
            [
                'slug' => 'laravel-applications-metier',
                'category' => 'developpement-web',
                'title' => 'Laravel : construire une application métier complète',
                'subtitle' => 'Du besoin fonctionnel à une application testée, sécurisée et prête à évoluer.',
                'excerpt' => 'Concevez une application de gestion de bout en bout : architecture Laravel, données, interfaces Livewire, droits d’accès, tests et mise en production.',
                'level' => 'Intermédiaire',
                'hours' => 42,
                'price' => 189,
                'capacity' => 24,
                'status' => 'ongoing',
                'start_date' => $now->copy()->subWeeks(5)->toDateString(),
                'end_date' => $now->copy()->addWeeks(7)->toDateString(),
                'prerequisites' => ['Bases de PHP orienté objet', 'Utilisation de Git et de la ligne de commande'],
                'outcomes' => ['Modéliser un domaine métier et ses contraintes', 'Construire des écrans Livewire accessibles', 'Protéger les actions par validation et autorisation', 'Livrer une application couverte par des tests'],
                'capstone' => 'Livrer un portail de gestion de demandes avec rôles, historique, notifications, tableau de bord et tests de parcours.',
            ],
            [
                'slug' => 'filament-backoffice-metier',
                'category' => 'frameworks-librairies',
                'title' => 'Filament 5 : créer un back-office métier maintenable',
                'subtitle' => 'Ressources, workflows, médias, tableaux de bord et contrôle d’accès.',
                'excerpt' => 'Transformez un schéma métier en espace d’administration cohérent, sécurisé et exploitable par une équipe opérationnelle.',
                'level' => 'Intermédiaire',
                'hours' => 28,
                'price' => 149,
                'capacity' => 20,
                'status' => 'planned',
                'start_date' => $now->copy()->addWeeks(5)->toDateString(),
                'end_date' => $now->copy()->addWeeks(11)->toDateString(),
                'prerequisites' => ['Bases de Laravel et Eloquent', 'Compréhension des formulaires HTML'],
                'outcomes' => ['Organiser des ressources Filament par domaine', 'Créer des formulaires avec règles métier', 'Gérer des médias et leurs conversions', 'Construire des indicateurs utiles aux équipes'],
                'capstone' => 'Construire le back-office d’un service de maintenance avec clients, équipements, interventions, pièces et indicateurs de suivi.',
            ],
            [
                'slug' => 'api-rest-laravel-securisee',
                'category' => 'api-integrations',
                'title' => 'API REST sécurisée avec Laravel',
                'subtitle' => 'Des contrats HTTP prévisibles, documentés et testés pour le web et le mobile.',
                'excerpt' => 'Concevez une API versionnée avec authentification, policies, validation, pagination, limitation de débit et documentation OpenAPI.',
                'level' => 'Intermédiaire',
                'hours' => 24,
                'price' => 129,
                'capacity' => 24,
                'status' => 'planned',
                'start_date' => $now->copy()->addMonths(2)->toDateString(),
                'end_date' => $now->copy()->addMonths(3)->toDateString(),
                'prerequisites' => ['Bases de Laravel et des requêtes HTTP', 'Notions de JSON et de SQL'],
                'outcomes' => ['Définir des ressources et contrats d’API cohérents', 'Appliquer authentification et autorisation', 'Gérer les erreurs et la compatibilité', 'Documenter et tester les endpoints'],
                'capstone' => 'Livrer une API de réservation avec disponibilités, clients, confirmations, annulations et journal d’événements.',
            ],
            [
                'slug' => 'mysql-modelisation-performance',
                'category' => 'bases-de-donnees',
                'title' => 'MySQL : modélisation et performance des données',
                'subtitle' => 'Des schémas fiables, des migrations sûres et des requêtes mesurées.',
                'excerpt' => 'Apprenez à structurer un domaine relationnel, préserver l’intégrité des données et diagnostiquer les requêtes lentes.',
                'level' => 'Débutant à intermédiaire',
                'hours' => 20,
                'price' => 99,
                'capacity' => 28,
                'status' => 'planned',
                'start_date' => $now->copy()->addMonths(3)->toDateString(),
                'end_date' => $now->copy()->addMonths(4)->toDateString(),
                'prerequisites' => ['Savoir lire des requêtes SQL simples'],
                'outcomes' => ['Dessiner un modèle relationnel normalisé', 'Appliquer contraintes et index pertinents', 'Lire un plan d’exécution et réduire les accès inutiles', 'Sécuriser les changements de schéma'],
                'capstone' => 'Modéliser une gestion de commandes et justifier les index à partir de scénarios de recherche réalistes.',
            ],
            [
                'slug' => 'interfaces-accessibles-tailwind',
                'category' => 'developpement-web',
                'title' => 'Interfaces web accessibles avec Tailwind CSS',
                'subtitle' => 'Un système visuel responsive, lisible et cohérent sur tous les écrans.',
                'excerpt' => 'Construisez une interface d’application avec tokens, composants réutilisables, formulaires accessibles et états interactifs clairs.',
                'level' => 'Tous niveaux',
                'hours' => 18,
                'price' => 89,
                'capacity' => 28,
                'status' => 'planned',
                'start_date' => $now->copy()->addMonths(4)->toDateString(),
                'end_date' => $now->copy()->addMonths(5)->toDateString(),
                'prerequisites' => ['Bases de HTML et CSS'],
                'outcomes' => ['Définir une échelle de couleurs et de typographie', 'Composer des grilles adaptatives', 'Rendre formulaires et navigation accessibles', 'Gérer les états de chargement, erreur et vide'],
                'capstone' => 'Réaliser une interface de suivi d’activité responsive avec navigation, filtres, graphiques et états accessibles.',
            ],
            [
                'slug' => 'tests-pest-ci-cd-laravel',
                'category' => 'securite-tests',
                'title' => 'Pest et CI/CD : fiabiliser les livraisons Laravel',
                'subtitle' => 'Des tests utiles, des contrôles automatisés et des déploiements reproductibles.',
                'excerpt' => 'Structurez une stratégie de tests Laravel et automatisez les contrôles qualité avant chaque livraison.',
                'level' => 'Intermédiaire',
                'hours' => 22,
                'price' => 119,
                'capacity' => 20,
                'status' => 'planned',
                'start_date' => $now->copy()->addMonths(5)->toDateString(),
                'end_date' => $now->copy()->addMonths(6)->toDateString(),
                'prerequisites' => ['Avoir une application Laravel fonctionnelle', 'Connaître Git et les branches'],
                'outcomes' => ['Choisir les bons niveaux de tests', 'Tester les règles d’accès et les workflows', 'Automatiser lint, analyse et tests en CI', 'Préparer une procédure de livraison avec retour arrière'],
                'capstone' => 'Mettre en place un pipeline pour une application métier avec tests Pest, vérification de style et procédure de déploiement documentée.',
            ],
        ];

        foreach ($formations as $data) {
            $categoryId = $categories->get($data['category']);

            if (! $categoryId) {
                $this->command?->warn("Catégorie de formation manquante : {$data['category']}.");

                continue;
            }

            $meta = [
                'duree_heures' => $data['hours'],
                'niveau' => $data['level'],
                'langue' => 'Français',
                'format' => 'Distanciel',
                'prerequis' => implode(' · ', $data['prerequisites']),
                'public_cible' => 'Développeurs et développeuses souhaitant livrer des applications métier en production.',
                'certification' => true,
                'certification_label' => 'Certificat de complétion Gaudev',
                'tags' => [$data['category'], 'projet pratique', 'évaluation'],
                'prix' => $data['price'],
                'places_limit' => $data['capacity'],
            ];

            Formation::query()->updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'user_id' => $author->getKey(),
                    'formation_category_id' => $categoryId,
                    'title' => $data['title'],
                    'slug' => $data['slug'],
                    'subtitle' => $data['subtitle'],
                    'excerpt' => $data['excerpt'],
                    'content' => $this->contentDocument([
                        'Compétences visées' => $data['outcomes'],
                        'Prérequis' => $data['prerequisites'],
                        'Projet de synthèse' => [$data['capstone']],
                        'Modalités' => ["{$data['hours']} heures de pratique guidée", 'Exercices corrigés et projet de portfolio', 'Évaluation selon une grille de critères communiquée à l’avance'],
                    ]),
                    'location' => 'En ligne',
                    'delivery_mode' => 'online',
                    'status' => $data['status'],
                    'niveau' => $data['level'],
                    'is_active' => true,
                    'start_date' => $data['start_date'],
                    'end_date' => $data['end_date'],
                    'published_at' => $now->copy()->subMonths(2),
                    'meta' => $meta,
                    'sort_order' => array_search($data['slug'], array_column($formations, 'slug'), true) + 1,
                    'price' => $data['price'],
                    'currency' => 'EUR',
                    'capacity' => $data['capacity'],
                ],
            );
        }

        $this->command?->info('6 parcours professionnels ont été créés ou actualisés.');
    }

    /** @param array<string, list<string>> $sections
     * @return array<string, mixed>
     */
    private function contentDocument(array $sections): array
    {
        $content = [];

        foreach ($sections as $heading => $items) {
            $content[] = [
                'type' => 'heading',
                'attrs' => ['level' => 2],
                'content' => [['type' => 'text', 'text' => $heading]],
            ];

            $content[] = [
                'type' => 'bulletList',
                'content' => array_map(fn (string $item): array => [
                    'type' => 'listItem',
                    'content' => [[
                        'type' => 'paragraph',
                        'content' => [['type' => 'text', 'text' => $item]],
                    ]],
                ], $items),
            ];
        }

        return ['type' => 'doc', 'content' => $content];
    }
}
