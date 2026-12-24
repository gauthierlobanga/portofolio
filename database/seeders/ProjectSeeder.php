<?php

namespace Database\Seeders;

use App\Models\Project;
use App\Models\Tag;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProjectSeeder extends Seeder
{
    public function run(): void
    {
        $projects = [
            [
                'slug' => 'gaudev-portfolio-plateforme-apprentissage',
                'title' => 'GauDev — Plateforme de projets et de formation',
                'excerpt' => 'GauDev réunit projets, contenus éditoriaux, parcours de formation, évaluations et suivi apprenant.',
                'location' => 'Projet personnel · RDC',
                'status' => 'ongoing',
                'start_date' => '2025-01-10',
                'end_date' => null,
                'problematic' => ['Contexte' => ['Une vitrine classique présente des réalisations mais ne montre ni leur processus de construction ni les parcours de formation associés.'], 'Contraintes' => ['Garder une expérience rapide et accessible', 'Permettre la gestion des contenus sans déploiement', 'Protéger les espaces apprenants et les fichiers']],
                'solution' => ['Architecture' => ['Laravel 13, Livewire 4 et Tailwind CSS 4', 'Filament 5 pour l’administration éditoriale', 'Laravel Scout pour la recherche et notifications temps réel selon configuration']],
                'results' => ['Fonctionnalités livrées' => ['Catalogue de projets, compétences et formations', 'Parcours avec modules, évaluations et soumissions', 'Workflow éditorial, assistant de recherche et certificats vérifiables', 'Suivi des apprenants avec notifications et indicateurs']],
                'tags' => ['Laravel', 'Livewire', 'Filament', 'Tailwind CSS', 'MySQL', 'Pest', 'Full-stack'],
            ],
            [
                'slug' => 'etude-de-cas-gestion-interventions-techniques',
                'title' => 'Étude de cas — Gestion des interventions techniques',
                'excerpt' => 'Un outil métier pour planifier les interventions, suivre les équipements et donner aux équipes une vue fiable de leur charge.',
                'location' => 'Étude de cas · Projet de démonstration',
                'status' => 'completed',
                'start_date' => '2026-02-02',
                'end_date' => '2026-05-22',
                'problematic' => ['Situation' => ['Les demandes arrivent par plusieurs canaux et les responsables ne disposent pas d’un historique homogène des interventions.'], 'Risques à traiter' => ['Doublons de dossiers', 'Affectations non traçables', 'Pièces et équipements dont le statut est inconnu']],
                'solution' => ['Périmètre' => ['Dossiers de demande avec priorité et site', 'Affectation d’un technicien et suivi des statuts', 'Historique des actions et pièces jointes', 'Vue de pilotage filtrable par équipe et période']],
                'results' => ['Livrables' => ['Modèle de données et workflow documentés', 'Back-office avec permissions par rôle', 'Tests couvrant l’isolation des dossiers et les transitions', 'Indicateurs calculés avec une période clairement définie']],
                'tags' => ['Laravel', 'Filament', 'MySQL', 'Pest', 'Architecture logicielle'],
            ],
            [
                'slug' => 'etude-de-cas-api-reservation-services',
                'title' => 'Étude de cas — API de réservation de services',
                'excerpt' => 'Une API versionnée pour consulter des créneaux, réserver une prestation et gérer annulations et confirmations sans doublons.',
                'location' => 'Étude de cas · API REST',
                'status' => 'completed',
                'start_date' => '2026-01-12',
                'end_date' => '2026-03-18',
                'problematic' => ['Situation' => ['Un client mobile doit connaître les disponibilités et réserver un créneau sans accéder aux données d’autres clients.'], 'Contraintes' => ['Éviter les doubles réservations', 'Conserver un contrat compatible avec les clients existants', 'Traiter les retries réseau et callbacks externes']],
                'solution' => ['Conception' => ['Endpoints REST versionnés et réponses par ressources', 'Authentification Sanctum et policies par réservation', 'Validation des dates et transaction sur le créneau', 'Clé d’idempotence, limitation de débit et journal d’événements']],
                'results' => ['Livrables' => ['Contrat OpenAPI et collection de requêtes', 'Tests couvrant droits, conflits et retries', 'Documentation de révocation des tokens et de gestion des erreurs']],
                'tags' => ['Laravel', 'API REST', 'Laravel Sanctum', 'OpenAPI', 'MySQL', 'Pest'],
            ],
            [
                'slug' => 'etude-de-cas-stock-commandes-multisites',
                'title' => 'Étude de cas — Stocks et commandes multi-sites',
                'excerpt' => 'Un domaine de gestion qui relie produits, mouvements de stock, commandes et transferts entre plusieurs dépôts.',
                'location' => 'Étude de cas · Application métier',
                'status' => 'completed',
                'start_date' => '2025-10-06',
                'end_date' => '2026-01-30',
                'problematic' => ['Situation' => ['Les quantités sont suivies dans des fichiers séparés, ce qui rend les transferts et la préparation des commandes difficiles à auditer.'], 'Règles métier' => ['Le stock ne peut pas devenir négatif', 'Un transfert possède un dépôt source et une destination', 'Chaque correction conserve un motif et un auteur']],
                'solution' => ['Périmètre' => ['Catalogue avec unités et seuils d’alerte', 'Journal immuable des mouvements', 'Commandes avec lignes et statuts', 'Transactions et verrouillage pour les opérations concurrentes']],
                'results' => ['Livrables' => ['Schéma relationnel avec contraintes', 'Écrans opérationnels pour les agents et superviseurs', 'Scénarios Pest pour mouvements concurrents et annulation', 'Requêtes de synthèse documentées et contrôlées']],
                'tags' => ['Laravel', 'Filament', 'MySQL', 'SQL', 'Pest'],
            ],
            [
                'slug' => 'etude-de-cas-workflow-editorial',
                'title' => 'Étude de cas — Workflow éditorial et publication',
                'excerpt' => 'Un espace de rédaction où chaque article passe par brouillon, relecture, aperçu et publication planifiée.',
                'location' => 'Étude de cas · Produit éditorial',
                'status' => 'completed',
                'start_date' => '2025-08-04',
                'end_date' => '2025-10-17',
                'problematic' => ['Situation' => ['Les équipes éditoriales ont besoin de relire les contenus et de préparer une publication sans exposer un brouillon au public.'], 'Contraintes' => ['Historique de versions consultable', 'Accès d’aperçu limité et révocable', 'Date de publication respectée par les pages publiques']],
                'solution' => ['Périmètre' => ['États éditoriaux et transitions autorisées', 'Révisions enregistrées à chaque mise à jour', 'Aperçus signés avec expiration', 'Métadonnées SEO et liens vers des contenus associés']],
                'results' => ['Livrables' => ['Workflow testé avec rôles rédacteur et relecteur', 'Historique permettant de comparer les versions', 'Pages publiques filtrées sur le contenu effectivement publié']],
                'tags' => ['Laravel', 'Livewire', 'Filament', 'MySQL', 'Architecture logicielle'],
            ],
            [
                'slug' => 'pipeline-livraison-laravel-docker',
                'title' => 'Pipeline de livraison pour une application Laravel',
                'excerpt' => 'Un flux CI qui prépare l’environnement, vérifie le code, exécute les tests et documente le déploiement réversible.',
                'location' => 'Projet de démonstration · DevOps',
                'status' => 'completed',
                'start_date' => '2026-06-08',
                'end_date' => '2026-08-14',
                'problematic' => ['Situation' => ['Les validations faites uniquement sur le poste de développement ne garantissent pas un résultat reproductible sur le serveur.'], 'Risques à traiter' => ['Tests non exécutés avant fusion', 'Secrets enregistrés dans le dépôt', 'Migration qui rend un retour arrière impossible']],
                'solution' => ['Pipeline' => ['Environnement de test conteneurisé', 'Contrôles de format et analyse statique', 'Suite Pest et rapports de résultat', 'Étapes de déploiement séparées des secrets']],
                'results' => ['Livrables' => ['Configuration versionnée du pipeline', 'Instructions de développement local', 'Checklist de santé après mise en ligne', 'Runbook de déploiement et de retour arrière']],
                'tags' => ['Laravel', 'Docker', 'GitHub Actions', 'Pest', 'Git'],
            ],
        ];

        $allTags = collect($projects)->flatMap(fn (array $project): array => $project['tags'])->unique()->values();

        foreach ($allTags as $name) {
            $slug = Str::slug($name);
            $nameJson = json_encode(['fr' => $name], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            $slugJson = json_encode(['fr' => $slug], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

            Tag::query()->firstOrCreate(
                ['slug' => $slugJson],
                ['name' => $nameJson, 'type' => 'project', 'is_active' => true, 'order_column' => 0],
            );
        }

        foreach ($projects as $data) {
            $project = Project::query()->updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'title' => $data['title'],
                    'slug' => $data['slug'],
                    'excerpt' => $this->document(['Résumé' => [$data['excerpt']]]),
                    'content' => $this->document([
                        'Contexte' => $data['problematic']['Situation'] ?? $data['problematic']['Contexte'],
                        'Périmètre et conception' => collect($data['solution'])->flatten()->all(),
                        'Livrables et critères de réception' => collect($data['results'])->flatten()->all(),
                    ]),
                    'problematic' => $this->document($data['problematic']),
                    'solution' => $this->document($data['solution']),
                    'results' => $this->document($data['results']),
                    'location' => $data['location'],
                    'status' => $data['status'],
                    'start_date' => $data['start_date'],
                    'end_date' => $data['end_date'],
                    'is_active' => true,
                    'website_url' => null,
                    'repository_url' => null,
                    'meta_title' => Str::limit($data['title'], 60, ''),
                    'meta_description' => Str::limit($data['excerpt'], 155),
                ],
            );

            $project->attachTags($data['tags']);
        }

        $this->command?->info('6 études de cas détaillées ont été créées ou actualisées.');
    }

    /** @param array<string, list<string>> $sections
     * @return array<string, mixed>
     */
    private function document(array $sections): array
    {
        $content = [];

        foreach ($sections as $heading => $paragraphs) {
            $content[] = [
                'type' => 'heading',
                'attrs' => ['level' => 2],
                'content' => [['type' => 'text', 'text' => $heading]],
            ];
            $content[] = [
                'type' => count($paragraphs) === 1 ? 'paragraph' : 'bulletList',
                'content' => count($paragraphs) === 1
                    ? [['type' => 'text', 'text' => $paragraphs[0]]]
                    : array_map(fn (string $paragraph): array => [
                        'type' => 'listItem',
                        'content' => [[
                            'type' => 'paragraph',
                            'content' => [['type' => 'text', 'text' => $paragraph]],
                        ]],
                    ], $paragraphs),
            ];
        }

        return ['type' => 'doc', 'content' => $content];
    }
}
