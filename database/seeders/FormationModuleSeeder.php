<?php

namespace Database\Seeders;

use App\Models\Formation;
use App\Models\FormationModule;
use App\Models\ModuleProject;
use Illuminate\Database\Seeder;

class FormationModuleSeeder extends Seeder
{
    /**
     * Seed each course with a sequenced curriculum and a practical deliverable per module.
     */
    public function run(): void
    {
        $curricula = $this->curricula();
        $formations = Formation::query()->whereIn('slug', array_keys($curricula))->get()->keyBy('slug');

        foreach ($curricula as $formationSlug => $modules) {
            $formation = $formations->get($formationSlug);

            if (! $formation) {
                $this->command?->warn("Formation introuvable, modules ignorés : {$formationSlug}.");

                continue;
            }

            $previousModule = null;

            foreach ($modules as $index => $data) {
                $moduleSlug = $formationSlug.'-'.$data['slug'];
                $module = FormationModule::query()->updateOrCreate(
                    ['slug' => $moduleSlug],
                    [
                        'formation_id' => $formation->getKey(),
                        'title' => $data['title'],
                        'description' => $data['description'],
                        'sort_order' => $index + 1,
                        'is_active' => true,
                        'prerequisite_module_id' => $previousModule?->getKey(),
                        'objectives' => $data['objectives'],
                    ],
                );

                ModuleProject::query()->updateOrCreate(
                    ['slug' => $moduleSlug.'-brief'],
                    [
                        'formation_module_id' => $module->getKey(),
                        'title' => $data['project_title'],
                        'description' => $data['project_description'],
                        'deadline_days' => $data['deadline_days'],
                        'points' => $data['points'],
                        'is_mandatory' => true,
                        'is_final_evidence' => $index === array_key_last($modules),
                    ],
                );

                $previousModule = $module;
            }
        }

        $this->command?->info('Les parcours ont reçu leurs modules, prérequis et briefs de projet.');
    }

    /** @return array<string, list<array{slug: string, title: string, description: string, objectives: list<string>, project_title: string, project_description: string, deadline_days: int, points: int}>> */
    private function curricula(): array
    {
        return [
            'laravel-applications-metier' => [
                $this->module('cadrage-domaine', 'Cadrer le besoin et découper le domaine', 'Transformez une demande métier en parcours utilisateur, règles de gestion et périmètre livrable.', ['Identifier les acteurs et leurs permissions', 'Décrire les scénarios nominal et alternatifs', 'Définir les critères d’acceptation'], 'Dossier de cadrage d’un portail de demandes', 'À partir d’un service de support, formalisez les rôles, états de demande, transitions autorisées et critères d’acceptation. Livrez un diagramme de parcours et une liste de règles vérifiables.', 5, 100),
                $this->module('modele-domaine', 'Modéliser les données et les règles métier', 'Construisez un modèle Eloquent cohérent et faites respecter les invariants dans la couche applicative.', ['Relier les entités avec des clés explicites', 'Appliquer contraintes et transactions', 'Séparer validation et règles métier'], 'Modèle de données du portail de demandes', 'Livrez les migrations, modèles, relations et factories pour utilisateurs, demandes, commentaires et pièces jointes. Ajoutez des contraintes qui empêchent les états incohérents.', 7, 150),
                $this->module('interfaces-livewire', 'Construire les interfaces Livewire', 'Développez une expérience réactive avec formulaires validés, états de chargement et retours accessibles.', ['Composer les pages et composants', 'Gérer validation serveur et erreurs', 'Prévoir états vides et chargements'], 'Espace de suivi des demandes', 'Réalisez les écrans de création, liste filtrable et détail d’une demande. Les formulaires doivent afficher les erreurs, protéger les actions et fonctionner au clavier.', 8, 200),
                $this->module('droits-tests', 'Sécuriser les accès et tester les parcours', 'Appliquez policies, scopes et tests de fonctionnalités aux cas sensibles.', ['Refuser l’accès aux données étrangères', 'Tester transitions et rôles', 'Couvrir les principaux parcours avec Pest'], 'Suite de tests d’autorisation', 'Écrivez des tests pour le propriétaire, le responsable et un utilisateur non autorisé. Vérifiez l’isolation des données, la validation et les transitions d’état.', 7, 200),
                $this->module('livraison-application', 'Préparer la livraison et le suivi en production', 'Finalisez la documentation, les journaux utiles et une livraison reproductible.', ['Contrôler configuration et secrets', 'Repérer les requêtes inutiles', 'Documenter installation et exploitation'], 'Version livrable du portail de demandes', 'Préparez un README opérationnel, les commandes d’installation, la configuration de file d’attente et une checklist de mise en production. Présentez les limites et contrôles de sécurité.', 10, 350),
            ],
            'filament-backoffice-metier' => [
                $this->module('ressources-metier', 'Structurer les ressources métier', 'Organisez des ressources Filament autour des opérations réelles et des relations entre données.', ['Définir tables et formulaires utiles', 'Configurer relations et recherche', 'Utiliser des états lisibles'], 'Catalogue d’équipements administrable', 'Créez les ressources d’équipements, catégories et sites. Ajoutez filtres, tri, recherche et indicateurs d’état adaptés aux agents de terrain.', 6, 125),
                $this->module('workflows-acces', 'Appliquer les workflows et les autorisations', 'Formalisez les rôles opérationnels et gardez les règles métier hors des seuls contrôles visuels.', ['Définir rôles et policies', 'Protéger actions et imports', 'Tracer les transitions sensibles'], 'Workflow de demandes d’intervention', 'Ajoutez les statuts brouillon, à planifier, en cours et clôturé. Restreignez les actions selon le rôle et vérifiez chaque cas avec des tests.', 7, 175),
                $this->module('medias-contenu', 'Gérer médias et contenus de façon sûre', 'Validez les fichiers et rendez les formulaires éditoriaux exploitables et prévisibles.', ['Limiter types et tailles de fichiers', 'Configurer disque et conversions', 'Prévisualiser et remplacer un média'], 'Bibliothèque de documents d’intervention', 'Ajoutez des pièces jointes PDF et images avec règles MIME, aperçu, remplacement et suppression contrôlée. Documentez le disque utilisé et le comportement en production.', 6, 175),
                $this->module('indicateurs-equipe', 'Construire un tableau de bord orienté décision', 'Sélectionnez des indicateurs qui aident les responsables à agir sans afficher de données trompeuses.', ['Définir période et dénominateur', 'Calculer des agrégats vérifiables', 'Présenter séries et états vides'], 'Vue de pilotage des interventions', 'Présentez volume par statut, délai moyen de traitement et interventions en retard. Chaque statistique doit préciser sa période et être testée sur une base vide.', 7, 225),
                $this->module('backoffice-production', 'Finaliser le back-office de production', 'Contrôlez performances, permissions et parcours de livraison.', ['Vérifier requêtes et eager loading', 'Tester les actions critiques', 'Préparer les rôles de déploiement'], 'Revue de mise en service', 'Fournissez une checklist de sécurité, un jeu de données de démonstration et une courte documentation pour former les administrateurs.', 8, 300),
            ],
            'api-rest-laravel-securisee' => [
                $this->module('contrats-versioning', 'Définir les ressources et contrats HTTP', 'Établissez des endpoints stables et des réponses cohérentes pour les clients web et mobile.', ['Choisir ressources et verbes HTTP', 'Versionner sans casser les clients', 'Définir erreurs et pagination'], 'Contrat OpenAPI de réservation', 'Documentez les routes de disponibilités, réservations et annulations, avec exemples JSON, codes d’erreur et règles de pagination.', 5, 100),
                $this->module('authentification-policies', 'Authentifier et autoriser les clients', 'Protégez les ressources par propriétaire, rôle et périmètre de token.', ['Configurer Sanctum selon le client', 'Écrire des policies par ressource', 'Limiter les tokens et leur durée'], 'Parcours d’accès sécurisé', 'Implémentez inscription de client, accès à ses réservations, révocation de token et refus d’accès aux réservations appartenant à un autre compte.', 6, 175),
                $this->module('validation-pagination', 'Valider les données et stabiliser les réponses', 'Traitez les entrées comme non fiables et exposez une représentation API explicite.', ['Valider avec Form Requests', 'Utiliser des ressources de réponse', 'Paginer et filtrer de façon bornée'], 'API de disponibilité et de réservation', 'Livrez les endpoints de consultation et création avec validation des dates, fuseau horaire, conflits et réponses de validation documentées.', 7, 200),
                $this->module('limitation-evenements', 'Gérer les limites, webhooks et idempotence', 'Résistez aux répétitions de requêtes et aux notifications externes différées.', ['Limiter les appels coûteux', 'Protéger les webhooks par signature', 'Rendre les commandes idempotentes'], 'Confirmation de réservation fiable', 'Simulez un fournisseur de notification. Traitez une confirmation répétée sans doublon, vérifiez la signature et journalisez les erreurs sans exposer de secret.', 7, 225),
                $this->module('tests-api-documentation', 'Tester et documenter l’API', 'Vérifiez les contrats, erreurs et permissions sur une suite de tests maintenable.', ['Tester succès et validation', 'Couvrir accès anonyme et autorisé', 'Synchroniser documentation et tests'], 'Pack de livraison API', 'Fournissez une collection de requêtes, les tests Pest, la documentation d’installation et un exemple de rotation des secrets.', 8, 300),
            ],
            'mysql-modelisation-performance' => [
                $this->module('modele-relationnel', 'Concevoir un modèle relationnel', 'Décomposez le domaine des commandes en entités, cardinalités et règles d’intégrité.', ['Normaliser les données répétées', 'Choisir clés et cardinalités', 'Documenter les règles de conservation'], 'Schéma de commandes multi-sites', 'Modélisez clients, commandes, lignes, produits, sites et mouvements de stock. Justifiez les relations et les données historiques à conserver.', 4, 100),
                $this->module('integrite-migrations', 'Garantir intégrité et évolutivité du schéma', 'Appliquez clés étrangères, index uniques et migrations compatibles avec des données existantes.', ['Choisir contraintes et valeurs nulles', 'Écrire des migrations réversibles', 'Prévoir les changements progressifs'], 'Migrations du domaine de commandes', 'Implémentez le schéma avec contraintes, index d’unicité et stratégie de migration en deux étapes pour une colonne devenue obligatoire.', 6, 150),
                $this->module('index-plans-execution', 'Analyser les requêtes et choisir les index', 'Mesurez le coût des requêtes et évitez les optimisations sans preuve.', ['Lire EXPLAIN', 'Repérer filtres et tris dominants', 'Comparer les plans avant et après'], 'Optimisation du rapport des ventes', 'Optimisez une requête de ventes par site et période. Remettez le SQL, les index proposés et les plans d’exécution comparés sur un volume de données contrôlé.', 6, 175),
                $this->module('transactions-concurrence', 'Maîtriser transactions et concurrence', 'Préservez le stock et les montants lorsqu’une même ressource est modifiée simultanément.', ['Définir la frontière transactionnelle', 'Empêcher les doubles réservations', 'Traiter les reprises et erreurs'], 'Décrément de stock concurrent', 'Simulez deux commandes sur le dernier article disponible. Prouvez que le stock ne devient pas négatif et que l’opération échouée laisse la base cohérente.', 7, 225),
                $this->module('audit-qualite-donnees', 'Livrer un diagnostic de qualité des données', 'Préparez des contrôles de cohérence et une stratégie d’exploitation.', ['Écrire des contrôles de cohérence', 'Repérer doublons et valeurs orphelines', 'Documenter sauvegarde et restauration'], 'Rapport de fiabilité des données', 'Produisez un rapport de contrôle, un script de détection des anomalies et un plan de sauvegarde/restauration testé.', 7, 250),
            ],
            'interfaces-accessibles-tailwind' => [
                $this->module('tokens-interface', 'Définir les fondations visuelles', 'Créez une échelle de couleurs, d’espacements et de typographie réutilisable.', ['Définir tokens de marque', 'Vérifier contrastes', 'Documenter les variantes clair/sombre'], 'Mini système de design', 'Fournissez les tokens, leurs usages et trois composants de base. Vérifiez les contrastes du texte et des contrôles interactifs.', 4, 100),
                $this->module('grilles-responsive', 'Composer des mises en page adaptatives', 'Construisez une interface qui conserve sa hiérarchie sur mobile, tablette et grand écran.', ['Utiliser grilles et conteneurs', 'Gérer les contenus longs', 'Éviter les débordements horizontaux'], 'Vue de suivi responsive', 'Réalisez une vue de synthèse contenant filtres, indicateurs et liste de dossiers. Remettez des captures aux trois largeurs de référence.', 5, 125),
                $this->module('composants-accessibles', 'Créer des composants accessibles', 'Rendez navigation, formulaires et fenêtres compréhensibles au clavier et aux technologies d’assistance.', ['Associer labels et erreurs', 'Maintenir le focus dans les dialogues', 'Utiliser ARIA lorsque nécessaire'], 'Formulaire accessible de demande', 'Construisez un formulaire multi-étapes avec libellés explicites, erreurs associées, focus visible et ordre clavier vérifié.', 6, 175),
                $this->module('etats-interactifs', 'Gérer les états et interactions', 'Rendez visibles les réponses du système pendant la recherche, le chargement et les erreurs.', ['Prévoir chargement et absence de résultats', 'Donner un retour après action', 'Respecter prefers-reduced-motion'], 'Recherche et filtres de dossiers', 'Ajoutez recherche, filtres, état vide et indicateur de chargement. Les contrôles restent utilisables au clavier et sur écran étroit.', 5, 175),
                $this->module('revue-interface', 'Réaliser une revue qualité d’interface', 'Vérifiez cohérence visuelle, accessibilité et poids de la page avant livraison.', ['Contrôler navigation clavier', 'Examiner images et états', 'Réduire les styles redondants'], 'Dossier de revue UX et accessibilité', 'Remettez une checklist de revue, les corrections apportées et les points qui nécessitent encore une validation métier.', 6, 225),
            ],
            'tests-pest-ci-cd-laravel' => [
                $this->module('strategie-tests', 'Définir une stratégie de tests utile', 'Choisissez les tests selon les risques métier plutôt que de maximiser leur nombre.', ['Identifier les règles critiques', 'Séparer tests unitaires et fonctionnels', 'Utiliser factories et jeux isolés'], 'Matrice de risques et tests', 'Cartographiez les règles d’accès, paiements et transitions d’état. Reliez chaque risque à une preuve de test reproductible.', 4, 100),
                $this->module('tests-feature-livewire', 'Tester les parcours HTTP et Livewire', 'Vérifiez les formulaires, validations, notifications et vues avec Pest.', ['Tester succès et erreurs de validation', 'Simuler services externes', 'Vérifier les effets secondaires'], 'Suite de tests d’inscription', 'Couvrez le parcours d’inscription gratuit et payant, les doublons, l’isolation par utilisateur et l’envoi différé de notifications.', 6, 175),
                $this->module('regressions-securite', 'Prévenir les régressions de sécurité', 'Faites des cas d’accès non autorisé et d’entrées malveillantes des scénarios permanents.', ['Tester propriété des ressources', 'Valider les uploads par type et taille', 'Vérifier rendu des contenus non fiables'], 'Suite de tests de sécurité applicative', 'Ajoutez des tests pour accès croisé, fichier interdit, URL de redirection hostile et contenu riche potentiellement dangereux.', 6, 225),
                $this->module('pipeline-qualite', 'Automatiser les contrôles dans la CI', 'Exécutez formatage, analyse et tests sur chaque changement dans un environnement reproductible.', ['Préparer dépendances de CI', 'Mettre en cache sans masquer les erreurs', 'Publier les rapports utiles'], 'Pipeline de validation Laravel', 'Configurez un pipeline qui installe les dépendances, prépare la base de test et échoue clairement si Pint, analyse statique ou Pest échoue.', 7, 225),
                $this->module('livraison-retour-arriere', 'Préparer une livraison réversible', 'Documentez déploiement, migrations et retour arrière sans perdre de données.', ['Séquencer les migrations', 'Séparer secrets et code', 'Définir critères de santé'], 'Runbook de mise en production', 'Rédigez le runbook de déploiement, les contrôles après mise en ligne et la procédure de rollback pour une migration compatible.', 7, 275),
            ],
        ];
    }

    /** @param list<string> $objectives
     * @return array{slug: string, title: string, description: string, objectives: list<string>, project_title: string, project_description: string, deadline_days: int, points: int}
     */
    private function module(string $slug, string $title, string $description, array $objectives, string $projectTitle, string $projectDescription, int $deadlineDays, int $points): array
    {
        return [
            'slug' => $slug,
            'title' => $title,
            'description' => $description,
            'objectives' => $objectives,
            'project_title' => $projectTitle,
            'project_description' => $projectDescription,
            'deadline_days' => $deadlineDays,
            'points' => $points,
        ];
    }
}
