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
                $pricing = $this->modulePricing($formationSlug, $data['slug']);
                $module = FormationModule::query()->updateOrCreate(
                    ['slug' => $moduleSlug],
                    [
                        'formation_id' => $formation->getKey(),
                        'title' => $data['title'],
                        'description' => $data['description'],
                        'sort_order' => $index + 1,
                        'is_active' => true,
                        'is_paid' => $pricing['is_paid'],
                        'price' => $pricing['is_paid'] ? $pricing['price'] : null,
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
            'livewire-applications-reactives' => [
                $this->module('composants-etat', 'Composer des composants et maîtriser leur état', 'Construisez un composant Livewire lisible, avec un état minimal et des propriétés publiques contrôlées.', ['Délimiter les responsabilités d’un composant', 'Choisir les propriétés à exposer', 'Rendre les états vides et chargements visibles'], 'Exercice : composant de liste filtrable', 'Créez un composant de catalogue avec recherche, filtres et état vide. Remettez le code, les cas vérifiés et un court projet d’intégration dans une page Laravel.', 5, 100),
                $this->module('actions-validation', 'Valider les actions et sécuriser les mutations', 'Traitez chaque action comme une entrée non fiable et validez les données côté serveur avant toute écriture.', ['Valider dans les actions Livewire', 'Autoriser chaque mutation avec une policy', 'Protéger les identifiants et propriétés sensibles'], 'Projet : formulaire de demande réactif', 'Livrez un formulaire de demande avec règles serveur, autorisation par propriétaire, messages d’erreur accessibles et tests de refus d’accès.', 6, 150),
                $this->module('navigation-evenements', 'Coordonner événements, pagination et navigation', 'Reliez plusieurs composants sans état redondant et conservez une navigation compréhensible.', ['Émettre et écouter des événements ciblés', 'Paginer et préserver les filtres', 'Synchroniser recherche et URL lorsque pertinent'], 'Exercice : tableau de bord Livewire', 'Réalisez une liste paginée qui garde ses filtres, met à jour un compteur par événement et permet de partager un état de recherche.', 6, 150),
                $this->module('tests-securite-livewire', 'Tester les composants et leurs autorisations', 'Vérifiez le rendu, les actions, les erreurs et les effets de bord dans les parcours importants.', ['Tester actions et validations', 'Couvrir les états autorisés et refusés', 'Éviter les requêtes répétées et effets involontaires'], 'Projet final : espace de suivi Livewire', 'Assemblez l’espace de suivi, ses filtres et son formulaire. Ajoutez des tests de fonctionnalité pour les rôles, les données invalides et les retours après action.', 7, 200),
            ],
            'excel-analyse-automatisation' => [
                $this->module('tables-formules', 'Structurer les tableaux et les formules', 'Préparez des plages tabulaires propres et construisez des calculs vérifiables.', ['Convertir les données en tableau structuré', 'Utiliser références relatives et absolues', 'Contrôler les erreurs et valeurs manquantes'], 'Exercice : suivi de dépenses', 'Nettoyez un petit registre de dépenses, construisez des totaux par catégorie et remettez une feuille avec formules lisibles et contrôles de cohérence.', 4, 100),
                $this->module('fonctions-recherche', 'Combiner fonctions conditionnelles et recherches', 'Choisissez des fonctions adaptées pour agréger et rapprocher plusieurs tables.', ['Employer SI et fonctions conditionnelles', 'Rechercher une valeur avec une clé stable', 'Gérer les résultats absents sans erreur masquée'], 'Projet : rapprochement de commandes', 'Rapprochez commandes et catalogue produits, signalez les références inconnues et expliquez les formules utilisées dans une feuille dédiée.', 5, 125),
                $this->module('nettoyage-tableaux-croises', 'Nettoyer les données et créer des tableaux croisés', 'Repérez doublons et formats incohérents avant de résumer les données.', ['Uniformiser dates et catégories', 'Repérer doublons et anomalies', 'Construire et actualiser un tableau croisé dynamique'], 'Exercice : ventes par période et région', 'À partir d’un fichier de ventes fourni, nettoyez les colonnes, créez une synthèse croisée par période et région, puis remettez la source nettoyée.', 5, 150),
                $this->module('tableau-bord-excel', 'Présenter un tableau de bord exploitable', 'Transformez des résultats en indicateurs lisibles sans masquer les limites des données.', ['Choisir des indicateurs mesurables', 'Sélectionner un graphique adapté', 'Documenter la période et les filtres'], 'Projet final : tableau de bord commercial', 'Livrez une page de synthèse avec indicateurs, graphiques, filtres et notes de méthode. Vérifiez que les totaux restent cohérents après actualisation.', 6, 200),
            ],
            'word-documents-professionnels' => [
                $this->module('styles-structure-document', 'Structurer un document avec les styles', 'Utilisez les styles intégrés pour organiser titres, paragraphes et navigation du document.', ['Appliquer les styles de titre', 'Créer une hiérarchie cohérente', 'Générer une table des matières automatique'], 'Exercice : rapport structuré', 'Transformez un texte brut en rapport avec niveaux de titres, table des matières automatique et navigation vérifiée.', 4, 100),
                $this->module('sections-mise-en-page', 'Maîtriser sections et mise en page', 'Contrôlez marges, en-têtes, pieds de page, orientation et pagination par section.', ['Créer des sauts de section utiles', 'Gérer en-têtes et numérotation', 'Vérifier le rendu à l’export PDF'], 'Projet : rapport institutionnel', 'Mettez en page un rapport avec page de garde, sections, pagination différenciée, tableaux et export PDF fidèle.', 5, 125),
                $this->module('references-formulaires', 'Créer des références et des formulaires fiables', 'Ajoutez des références automatiques et des champs de saisie avec consignes explicites.', ['Insérer légendes et renvois', 'Créer des contrôles de formulaire', 'Protéger les zones qui ne doivent pas être modifiées'], 'Exercice : formulaire de demande', 'Construisez un formulaire Word avec champs nommés, choix contrôlés et instructions. Testez sa saisie et son impression.', 5, 125),
                $this->module('publipostage-export', 'Automatiser les courriers et finaliser la livraison', 'Reliez un modèle à une source de données puis vérifiez chaque document généré.', ['Préparer une source de données propre', 'Insérer et vérifier les champs de fusion', 'Exporter et contrôler le lot final'], 'Projet final : kit de documents', 'Remettez un modèle réutilisable, une source de contacts nettoyée, un publipostage de test et des versions DOCX et PDF contrôlées.', 6, 150),
            ],
            'analyse-donnees-pratique' => [
                $this->module('question-qualite-donnees', 'Formuler la question et contrôler les données', 'Définissez une question métier précise avant de calculer et documentez la qualité de la source.', ['Définir population et période', 'Repérer manquants, doublons et valeurs impossibles', 'Préserver la provenance de la source'], 'Exercice : audit d’un jeu de données', 'Écrivez une question mesurable, profilez les colonnes, repérez les anomalies et remettez un journal des transformations réalisées.', 5, 100),
                $this->module('statistiques-indicateurs', 'Choisir des statistiques et des indicateurs', 'Utilisez des résumés adaptés à la distribution et distinguez moyenne, médiane et taux.', ['Calculer des mesures descriptives', 'Choisir un dénominateur explicite', 'Comparer des périodes comparables'], 'Projet : indicateurs de service', 'Calculez volume, taux et délais à partir d’un jeu fourni. Décrivez le dénominateur, les exclusions et les limites de comparaison.', 6, 150),
                $this->module('visualisations-donnees', 'Créer des visualisations qui répondent à la question', 'Choisissez le graphique selon la comparaison attendue et rendez les unités et axes lisibles.', ['Comparer catégories et séries temporelles', 'Éviter les axes trompeurs', 'Ajouter titres, unités et sources'], 'Exercice : galerie de graphiques commentés', 'Présentez trois graphiques à partir des mêmes données, justifiez le choix final et corrigez une visualisation qui exagérait une différence.', 6, 150),
                $this->module('rapport-recommandations', 'Présenter les résultats et les recommandations', 'Séparez constat, interprétation et action proposée dans un rapport reproductible.', ['Raconter les résultats sans surinterpréter', 'Associer chaque recommandation à une preuve', 'Déclarer incertitudes et limites'], 'Projet final : rapport décisionnel', 'Remettez un rapport d’analyse avec question, méthode, résultats, visualisations, limites et recommandations hiérarchisées.', 7, 200),
            ],
            'developpement-web-fondations' => [
                $this->module('architecture-http', 'Comprendre le navigateur, le serveur et HTTP', 'Suivez une requête depuis le navigateur jusqu’au serveur et interprétez les réponses.', ['Identifier client, serveur et ressource', 'Lire méthodes et statuts HTTP', 'Comprendre URL, en-têtes et corps de requête'], 'Exercice : cartographie d’un parcours web', 'Décrivez les échanges HTTP lors de l’ouverture et de l’envoi d’un formulaire, avec URLs, méthodes et réponses attendues.', 4, 100),
                $this->module('interfaces-html-css', 'Construire une interface avec HTML et CSS', 'Structurez une page lisible, responsive et navigable avec les fondations du Web.', ['Créer une structure sémantique', 'Séparer contenu et présentation', 'Adapter une grille à la largeur disponible'], 'Projet : site vitrine de trois pages', 'Réalisez accueil, présentation et contact avec navigation cohérente, mise en page responsive et libellés accessibles.', 6, 150),
                $this->module('interactions-donnees', 'Ajouter des interactions et manipuler des données', 'Reliez les actions utilisateur à une réponse visible et maîtrisez les états de chargement et d’erreur.', ['Valider les saisies', 'Présenter les résultats de façon compréhensible', 'Gérer les erreurs sans perdre le contexte'], 'Exercice : formulaire de contact interactif', 'Créez un formulaire avec validations, confirmation et état d’erreur. Documentez les données collectées et leur traitement.', 6, 150),
                $this->module('qualite-publication-web', 'Tester et publier un projet web', 'Préparez les contrôles essentiels, les métadonnées et les fichiers nécessaires à une livraison.', ['Vérifier liens et affichage mobile', 'Contrôler accessibilité et médias', 'Documenter les étapes de publication'], 'Projet final : mini-site prêt à publier', 'Remettez un mini-site, une checklist de qualité, les métadonnées de partage et un guide de publication et de mise à jour.', 7, 200),
            ],
            'react-inertia-applications-modernes' => [
                $this->module('composants-props-etat', 'Construire des composants React réutilisables', 'Décomposez les pages en composants et faites circuler les données avec props et état local.', ['Découper une interface par responsabilité', 'Distinguer props et état', 'Rendre les listes avec des clés stables'], 'Exercice : tableau React filtrable', 'Construisez une liste filtrable composée de composants réutilisables et vérifiez les états vide et chargé.', 5, 100),
                $this->module('formulaires-react', 'Gérer les formulaires et leurs erreurs', 'Reliez les valeurs de formulaire à un état explicite et présentez les erreurs au bon endroit.', ['Gérer les champs contrôlés', 'Afficher et effacer les erreurs', 'Empêcher les doubles soumissions'], 'Projet : formulaire de création', 'Créez un formulaire React avec validation visuelle, soumission verrouillée, reprise après erreur et retour accessible.', 6, 150),
                $this->module('navigation-inertia', 'Relier pages et contrôleurs avec Inertia', 'Utilisez les routes serveur et les réponses Inertia sans dupliquer inutilement les données.', ['Partager des props minimales', 'Naviguer et préserver le contexte', 'Traiter redirections et flash messages'], 'Exercice : parcours index-détail', 'Reliez une liste Laravel à une page de détail Inertia et conservez les filtres lors du retour à la liste.', 6, 150),
                $this->module('autorisations-tests-react-inertia', 'Protéger et tester une application complète', 'Vérifiez policies, validations et parcours côté serveur autant que le comportement de l’interface.', ['Appliquer les policies Laravel', 'Tester accès propriétaire et refus', 'Garder les composants prévisibles'], 'Projet final : gestionnaire de projets full-stack', 'Livrez un gestionnaire de projets React/Inertia avec création, filtres, autorisations, validations et tests de parcours.', 7, 200),
            ],
            'git-collaboration-versionnement' => [
                $this->module('historique-commits', 'Créer un historique de commits lisible', 'Enregistrez des changements petits, cohérents et faciles à comprendre.', ['Initialiser et cloner un dépôt', 'Examiner statut et diff avant commit', 'Rédiger des messages précis'], 'Exercice : nettoyer un historique brouillon', 'À partir d’un dépôt d’exercice, séparez les changements en commits logiques et expliquez les messages retenus.', 3, 100),
                $this->module('branches-remotes', 'Travailler avec branches et dépôts distants', 'Synchronisez votre travail avec un dépôt partagé en comprenant suivi et divergence.', ['Créer et basculer de branche', 'Publier et récupérer les changements', 'Repérer les commits en avance ou en retard'], 'Projet : livraison par branche', 'Créez une branche de fonctionnalité, publiez-la, ouvrez une demande de revue et synchronisez-la sans inclure de fichiers temporaires.', 4, 125),
                $this->module('conflits-fusion', 'Résoudre les conflits et fusionner proprement', 'Comparez les versions concurrentes et vérifiez le résultat avant de terminer une fusion.', ['Lire les marqueurs de conflit', 'Choisir et réunir les changements utiles', 'Relancer les vérifications après fusion'], 'Exercice : résolution documentée', 'Résolvez deux conflits préparés, vérifiez le diff final et remettez une note expliquant les décisions de fusion.', 4, 125),
                $this->module('revue-version-release', 'Collaborer par revue et préparer une version', 'Utilisez la revue de code et les tags pour rendre une livraison traçable.', ['Décrire le contexte d’une demande de revue', 'Répondre aux commentaires avec un diff ciblé', 'Créer un tag et retrouver son contenu'], 'Projet final : dépôt collaboratif versionné', 'Livrez une évolution revue et fusionnée, un tag de version, un changelog court et les consignes pour récupérer le dépôt.', 5, 150),
            ],
            'deploiement-applications-web' => [
                $this->module('environnements-configuration', 'Préparer les environnements et protéger les secrets', 'Séparez code, configuration et secrets pour éviter les écarts dangereux entre local et production.', ['Définir variables par environnement', 'Éviter les secrets dans le dépôt', 'Préparer les caches et tâches nécessaires'], 'Exercice : configuration reproductible', 'Établissez les variables nécessaires, un exemple sans secret et une checklist de préparation qui fonctionne sur un environnement vierge.', 5, 100),
                $this->module('serveur-domaine-https', 'Configurer serveur, domaine et HTTPS', 'Reliez DNS, serveur web et certificat en conservant une configuration minimale et vérifiable.', ['Comprendre les enregistrements DNS', 'Configurer le routage web et les permissions', 'Vérifier le certificat et la redirection HTTPS'], 'Projet : dossier de mise en ligne', 'Préparez le dossier de configuration d’un site de démonstration avec domaine, HTTPS, permissions et contrôles après activation.', 6, 150),
                $this->module('pipeline-livraison', 'Automatiser les livraisons et les migrations', 'Livrez un artefact identifié avec migrations compatibles et contrôles avant et après mise en ligne.', ['Automatiser installation et compilation', 'Séquencer migrations et changements de code', 'Prévoir une procédure de retour arrière'], 'Exercice : pipeline de déploiement', 'Décrivez et configurez les étapes de validation, sauvegarde, migration, publication et retour arrière pour une évolution compatible.', 7, 175),
                $this->module('surveillance-restauration', 'Surveiller le service et restaurer une sauvegarde', 'Détectez les erreurs et prouvez qu’une sauvegarde permet une récupération contrôlée.', ['Lire journaux et indicateurs de santé', 'Définir la fréquence des sauvegardes', 'Tester la restauration et documenter le résultat'], 'Projet final : runbook de production', 'Remettez un runbook de déploiement et incident, des critères d’alerte, une sauvegarde restaurée en environnement de contrôle et les limites connues.', 7, 200),
            ],
            'html5-structure-accessibilite' => [
                $this->module('structure-semantique', 'Choisir les éléments sémantiques HTML', 'Organisez chaque page avec des repères qui décrivent sa structure et sa hiérarchie.', ['Utiliser en-tête, navigation, principal et pied de page', 'Respecter l’ordre des titres', 'Associer les liens à une destination compréhensible'], 'Exercice : structurer une page d’article', 'Transformez un contenu brut en page sémantique avec titres hiérarchisés, navigation et liens explicites.', 4, 100),
                $this->module('formulaires-validation-html', 'Construire des formulaires HTML robustes', 'Associez chaque contrôle à un libellé et utilisez les types et contraintes adaptés.', ['Lier label et champ', 'Choisir type et attributs de validation', 'Présenter des groupes de champs clairement'], 'Projet : formulaire d’inscription accessible', 'Réalisez un formulaire avec champs adaptés, regroupements, contraintes natives et messages clairs en cas de saisie invalide.', 5, 125),
                $this->module('accessibilite-medias', 'Décrire les médias et faciliter la navigation', 'Fournissez des alternatives et vérifiez que le contenu reste utilisable sans souris.', ['Rédiger les textes alternatifs pertinents', 'Sous-titrer ou décrire les médias nécessaires', 'Tester focus et ordre clavier'], 'Exercice : audit HTML au clavier', 'Auditez une page d’exercice, corrigez les alternatives de médias et remettez une liste de problèmes clavier résolus.', 5, 125),
                $this->module('metadata-seo-validation', 'Finaliser une page et vérifier son HTML', 'Contrôlez métadonnées, liens, images et structure avant publication.', ['Renseigner titre et description adaptés', 'Vérifier les liens et ressources', 'Utiliser un validateur et corriger les erreurs'], 'Projet final : mini-site HTML5', 'Livrez trois pages reliées, sémantiques et accessibles avec métadonnées, formulaire et rapport de validation.', 6, 150),
            ],
            'css3-layout-design-responsive' => [
                $this->module('cascade-selecteurs-box-model', 'Comprendre cascade, sélecteurs et box model', 'Préparez des règles prévisibles en contrôlant héritage, spécificité et dimensions.', ['Choisir des sélecteurs limités', 'Lire héritage et spécificité', 'Contrôler marges, bordures et dimensions'], 'Exercice : corriger une feuille de styles', 'Diagnostiquez les règles conflictuelles d’une page, simplifiez la cascade et expliquez les changements de boîte obtenus.', 4, 100),
                $this->module('flexbox-grid', 'Mettre en page avec Flexbox et Grid', 'Choisissez l’outil adapté pour aligner des éléments ou construire une grille en deux dimensions.', ['Aligner une barre de navigation avec Flexbox', 'Définir une grille de contenu avec Grid', 'Éviter les largeurs rigides inutiles'], 'Projet : galerie de cartes responsive', 'Composez une galerie qui s’adapte du mobile au bureau et documentez les choix de grille et d’alignement.', 5, 125),
                $this->module('points-rupture-responsive', 'Adapter les interfaces aux différentes largeurs', 'Construisez un responsive design progressif qui garde contenu et actions accessibles.', ['Définir les ruptures selon le contenu', 'Traiter images et textes longs', 'Éliminer le défilement horizontal imprévu'], 'Exercice : revue mobile-tablette-bureau', 'Corrigez une page aux trois tailles de référence et remettez les captures et règles qui résolvent les débordements.', 5, 125),
                $this->module('composants-etats-css', 'Créer des composants et états accessibles', 'Unifiez apparence, focus, contraste et mouvement dans des composants réutilisables.', ['Définir des variables et variantes cohérentes', 'Rendre focus et erreurs visibles', 'Respecter la préférence de mouvement réduit'], 'Projet final : interface de tableau de bord', 'Livrez un tableau de bord responsive avec boutons, champs, cartes et états de focus cohérents en thème clair et sombre.', 6, 150),
            ],
            'javascript-web-moderne' => [
                $this->module('syntaxe-fonctions-donnees', 'Utiliser variables, fonctions et structures de données', 'Écrivez des fonctions prévisibles qui transforment les données sans effets involontaires.', ['Choisir const et let à bon escient', 'Parcourir tableaux et objets', 'Séparer transformation et affichage'], 'Exercice : calculateur de panier', 'Écrivez des fonctions qui calculent prix, réductions et total à partir d’un panier, puis vérifiez les cas vide et quantité invalide.', 4, 100),
                $this->module('dom-evenements-formulaires', 'Manipuler le DOM et répondre aux événements', 'Reliez les interactions aux mises à jour d’interface sans compromettre navigation et lisibilité.', ['Sélectionner et mettre à jour des éléments', 'Écouter des événements de formulaire', 'Éviter les insertions de HTML non fiables'], 'Projet : liste interactive', 'Créez une liste avec ajout, recherche et suppression, en traitant les entrées comme du texte et en donnant des retours clairs.', 5, 125),
                $this->module('asynchrone-api-erreurs', 'Utiliser promesses et API HTTP', 'Gérez attente, succès et erreurs lors d’une requête asynchrone.', ['Utiliser async et await', 'Vérifier statut et données reçues', 'Afficher chargement et erreurs récupérables'], 'Exercice : recherche distante', 'Consommez une API de démonstration avec recherche, annulation ou limitation de requête et états chargement, erreur et aucun résultat.', 6, 150),
                $this->module('modules-tests-javascript', 'Organiser les modules et tester les cas limites', 'Séparez les fonctions par responsabilité et vérifiez les comportements importants.', ['Exporter et importer les fonctions utiles', 'Tester entrées valides et limites', 'Lire les erreurs de console sans les masquer'], 'Projet final : mini-application JavaScript', 'Livrez une application modulaire qui consomme des données, valide les entrées, couvre les erreurs et fournit une courte documentation.', 6, 175),
            ],
            'intelligence-artificielle-usage-fiable' => [
                $this->module('modeles-contexte-prompts', 'Comprendre les modèles et formuler des consignes', 'Décrivez tâche, contexte, contraintes et format attendu sans confondre génération et vérification.', ['Distinguer génération et recherche vérifiée', 'Fournir un contexte utile et borné', 'Demander une sortie structurée'], 'Exercice : bibliothèque de consignes', 'Rédigez trois consignes pour des tâches différentes, comparez les sorties et identifiez les informations manquantes ou ambiguës.', 4, 100),
                $this->module('workflow-qualite-evaluation-ia', 'Construire et évaluer un flux de travail IA', 'Définissez un résultat attendu et une grille qui mesure sa fiabilité sur plusieurs cas.', ['Créer des exemples de référence', 'Évaluer exactitude et utilité séparément', 'Comparer les réponses avec une grille explicite'], 'Projet : assistant documentaire évalué', 'Concevez un assistant à partir de documents non sensibles, fournissez des cas de test et mesurez erreurs, réponses utiles et limites.', 5, 125),
                $this->module('donnees-confidentialite-securite-ia', 'Protéger les données et les accès', 'Évitez de transmettre des données confidentielles et contrôlez les sorties et intégrations.', ['Classer les données avant usage', 'Retirer identifiants et secrets', 'Vérifier permissions et provenance du contenu'], 'Exercice : revue de risque IA', 'Analysez un scénario d’usage, identifiez les données à exclure, les accès nécessaires et les contrôles avant publication.', 5, 125),
                $this->module('validation-humaine-limites', 'Organiser la validation humaine et la traçabilité', 'Gardez une responsabilité humaine sur les décisions et documentez incertitudes et corrections.', ['Définir les décisions non automatisables', 'Vérifier les faits avec des sources fiables', 'Tracer version, consigne et validation'], 'Projet final : guide d’usage responsable', 'Remettez un guide d’usage pour un cas précis avec consignes, grille de contrôle, escalade humaine et procédure de correction.', 6, 150),
            ],
            'cybersecurite-applications-web' => [
                $this->module('actifs-menaces-modelisation', 'Identifier les actifs et modéliser les menaces', 'Repérez les données sensibles et les chemins d’attaque avant de choisir des protections.', ['Lister actifs et frontières de confiance', 'Décrire menace, vulnérabilité et impact', 'Prioriser selon vraisemblance et gravité'], 'Exercice : modèle de menace d’un portail', 'Cartographiez un portail de comptes et de fichiers, formulez des scénarios de menace et priorisez les mesures de réduction.', 5, 100),
                $this->module('validation-sorties-web', 'Protéger entrées, sorties et sessions', 'Appliquez validation, encodage et protections adaptées aux interactions Web.', ['Valider les entrées côté serveur', 'Encoder les sorties selon leur contexte', 'Protéger sessions et actions contre les requêtes forgées'], 'Projet : revue OWASP d’un formulaire', 'Auditez un formulaire de démonstration, montrez les risques d’injection et de XSS puis remettez les corrections et leurs contrôles.', 6, 150),
                $this->module('identites-secrets-donnees', 'Sécuriser identités, secrets et données', 'Limitez les accès et protégez secrets et informations personnelles pendant leur cycle de vie.', ['Appliquer moindre privilège et MFA', 'Stocker et faire tourner les secrets', 'Réduire la collecte et la durée de conservation'], 'Exercice : matrice d’accès et secrets', 'Définissez les rôles d’une application, identifiez les secrets exposés et proposez rotation, stockage et contrôles d’accès.', 6, 150),
                $this->module('journalisation-incidents', 'Détecter, traiter et documenter un incident', 'Préparez journaux exploitables, responsabilités de réponse et retour d’expérience.', ['Journaliser sans fuite de données', 'Conserver des traces utiles et protégées', 'Définir triage, confinement et restauration'], 'Projet final : plan de réponse à incident', 'Livrez un plan d’incident avec signaux, responsabilités, actions de confinement, communication et vérifications après remédiation.', 7, 200),
            ],
            'algorithmique-structures-donnees' => [
                $this->module('decomposition-complexite', 'Décomposer un problème et mesurer sa complexité', 'Transformez un énoncé en entrées, sorties, invariants et étapes avant de choisir une implémentation.', ['Écrire des exemples et cas limites', 'Décomposer le traitement en fonctions', 'Comparer les coûts en temps et mémoire'], 'Exercice : spécification d’un calcul', 'Décrivez un problème de classement, donnez exemples, invariants et pseudo-code puis estimez sa complexité dominante.', 4, 100),
                $this->module('structures-tableaux-dictionnaires', 'Choisir une structure de données adaptée', 'Utilisez tableaux, ensembles, piles, files et dictionnaires selon les opérations dominantes.', ['Comparer recherche et insertion', 'Éviter les parcours répétés inutiles', 'Choisir une représentation explicite'], 'Projet : index de mots', 'Construisez un index de mots avec comptages et recherche rapide, puis justifiez la structure et ses limites.', 5, 125),
                $this->module('recherche-tri-parcours', 'Parcourir, rechercher et trier des données', 'Choisissez un algorithme en fonction de l’ordre, du volume et du résultat attendu.', ['Appliquer recherche linéaire et dichotomique', 'Vérifier la précondition d’un tri', 'Comparer stabilité et complexité'], 'Exercice : comparer des stratégies de recherche', 'Implémentez et comparez deux recherches sur des données ordonnées et non ordonnées avec tests de bornes.', 5, 125),
                $this->module('tests-optimisation-algorithmes', 'Tester et améliorer un algorithme', 'Utilisez preuves simples, tests et mesures pour vérifier un résultat avant d’optimiser.', ['Tester entrée vide et cas extrêmes', 'Comparer sortie attendue et réelle', 'Mesurer avant de modifier une solution'], 'Projet final : moteur de recherche et classement', 'Livrez un moteur de recherche de démonstration, sa stratégie de classement, ses tests de limites et une comparaison de complexité.', 6, 150),
            ],
            'uml-modelisation-systemes' => [
                $this->module('acteurs-cas-utilisation', 'Décrire acteurs et cas d’utilisation', 'Délimitez le système et exprimez les objectifs des acteurs sans transformer le diagramme en écran détaillé.', ['Identifier les acteurs externes', 'Nommer les objectifs observables', 'Décrire scénarios principal et alternatifs'], 'Exercice : cas d’utilisation de réservation', 'Modélisez les acteurs d’un service de réservation et rédigez un scénario nominal ainsi que deux exceptions métier.', 4, 100),
                $this->module('classes-domaine-relations', 'Modéliser classes, relations et cardinalités', 'Représentez les concepts du domaine et leurs liens en distinguant attributs, associations et responsabilités.', ['Identifier entités et valeurs', 'Choisir cardinalités et contraintes', 'Éviter de dupliquer les règles métier'], 'Projet : diagramme de classes métier', 'Créez le diagramme de classes d’un portail de réservations, justifiez cardinalités et responsabilités puis repérez les règles à coder.', 5, 125),
                $this->module('sequence-interactions', 'Représenter les interactions avec un diagramme de séquence', 'Décrivez l’ordre des messages et les responsabilités lors d’un scénario important.', ['Lister participants et frontières', 'Ordonnancer appels et retours', 'Montrer alternatives et erreurs utiles'], 'Exercice : séquence de confirmation', 'Modélisez la confirmation d’une réservation avec succès, indisponibilité et échec de paiement. Vérifiez la cohérence avec le domaine.', 5, 125),
                $this->module('activites-validation-architecture', 'Modéliser un processus et valider la cohérence', 'Décrivez décisions et transitions puis reliez les diagrammes aux exigences et aux tests.', ['Représenter décisions et gardes', 'Relier diagrammes et critères d’acceptation', 'Faire relire le modèle par les parties prenantes'], 'Projet final : dossier UML de réservation', 'Remettez cas d’utilisation, classes, séquence et activité d’un même système avec glossaire, hypothèses et traçabilité des règles.', 6, 150),
            ],
        ];
    }

    /**
     * Define transparent freemium pricing (free introductory modules + paid advanced modules)
     * for open-enrollment paths while keeping beginner foundations fully free.
     *
     * @return array{is_paid: bool, price: ?float}
     */
    private function modulePricing(string $formationSlug, string $moduleSlug): array
    {
        $paidModules = [
            'laravel-applications-metier' => [
                'interfaces-livewire' => 19.00,
                'droits-tests' => 24.00,
                'livraison-application' => 29.00,
            ],
            'filament-backoffice-metier' => [
                'medias-contenu' => 15.00,
                'indicateurs-equipe' => 19.00,
                'backoffice-production' => 25.00,
            ],
            'interfaces-accessibles-tailwind' => [
                'composants-accessibles' => 12.00,
                'etats-interactifs' => 12.00,
                'revue-interface' => 15.00,
            ],
            'livewire-applications-reactives' => [
                'navigation-evenements' => 15.00,
                'tests-securite-livewire' => 19.00,
            ],
            'react-inertia-applications-modernes' => [
                'navigation-inertia' => 19.00,
                'autorisations-tests-react-inertia' => 24.00,
            ],
            'deploiement-applications-web' => [
                'pipeline-livraison' => 18.00,
                'surveillance-restauration' => 22.00,
            ],
            'cybersecurite-applications-web' => [
                'identites-secrets-donnees' => 19.00,
                'journalisation-incidents' => 24.00,
            ],
            'analyse-donnees-pratique' => [
                'visualisations-donnees' => 14.00,
                'rapport-recommandations' => 19.00,
            ],
        ];

        $price = $paidModules[$formationSlug][$moduleSlug] ?? null;

        if ($price !== null) {
            return ['is_paid' => true, 'price' => $price];
        }

        return ['is_paid' => false, 'price' => null];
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
