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
                'price' => 0,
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
                'price' => 0,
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
                'title' => 'Tailwind CSS : concevoir des interfaces accessibles et responsives',
                'subtitle' => 'Un système visuel responsive, lisible et cohérent sur tous les écrans.',
                'excerpt' => 'Construisez une interface d’application avec tokens, composants réutilisables, formulaires accessibles et états interactifs clairs.',
                'level' => 'Tous niveaux',
                'hours' => 18,
                'price' => 0,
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
            [
                'slug' => 'livewire-applications-reactives',
                'category' => 'frameworks-librairies',
                'title' => 'Livewire : créer des interfaces réactives avec Laravel',
                'subtitle' => 'Construisez des composants interactifs en gardant la validation et les règles métier côté serveur.',
                'excerpt' => 'Du premier composant à une interface Livewire testée : état, validation, événements, pagination et sécurité.',
                'level' => 'Intermédiaire', 'hours' => 24, 'price' => 0, 'capacity' => 100, 'status' => 'ongoing',
                'prerequisites' => ['Bases de PHP et Laravel', 'Notions de Blade et de formulaires HTML'],
                'outcomes' => ['Construire des composants Livewire à état maîtrisé', 'Valider chaque action sur le serveur', 'Coordonner événements, pagination et navigation', 'Tester les interactions et les autorisations'],
                'audience' => 'Développeurs Laravel qui veulent créer des interfaces interactives sans déplacer les règles métier dans le navigateur.',
                'capstone' => 'Créer un espace de suivi de demandes avec formulaire validé, filtres réactifs, notifications et tests d’accès.',
            ],
            [
                'slug' => 'excel-analyse-automatisation',
                'category' => 'bureautique',
                'title' => 'Excel : analyser, automatiser et présenter ses données',
                'subtitle' => 'Des feuilles fiables, des formules maîtrisées et des tableaux de bord utiles à la décision.',
                'excerpt' => 'Nettoyez des données, utilisez les fonctions de recherche et d’agrégation, créez des tableaux croisés et partagez un rapport contrôlable.',
                'level' => 'Débutant à intermédiaire', 'hours' => 20, 'price' => 0, 'capacity' => 100, 'status' => 'ongoing',
                'prerequisites' => ['Savoir utiliser un ordinateur', 'Aucune formule avancée requise'],
                'outcomes' => ['Structurer une table sans cellules fusionnées', 'Combiner fonctions conditionnelles et recherches', 'Nettoyer et contrôler les données importées', 'Présenter des indicateurs avec tableaux croisés et graphiques'],
                'audience' => 'Étudiants, équipes administratives, entrepreneurs et analystes qui veulent fiabiliser leurs classeurs.',
                'capstone' => 'Livrer un tableau de bord de ventes avec données nettoyées, formules documentées, contrôles et synthèse mensuelle.',
            ],
            [
                'slug' => 'word-documents-professionnels',
                'category' => 'bureautique',
                'title' => 'Word : produire des documents professionnels',
                'subtitle' => 'Structurez, mettez en page et automatisez des documents accessibles et faciles à maintenir.',
                'excerpt' => 'Maîtrisez les styles, sections, tables des matières, modèles, formulaires et publipostages dans un flux de travail propre.',
                'level' => 'Débutant à intermédiaire', 'hours' => 16, 'price' => 0, 'capacity' => 100, 'status' => 'ongoing',
                'prerequisites' => ['Utilisation de base d’un ordinateur'],
                'outcomes' => ['Structurer un document avec des styles cohérents', 'Gérer sections, en-têtes, pagination et table des matières', 'Créer un modèle réutilisable et un formulaire', 'Préparer un publipostage à partir de données vérifiées'],
                'audience' => 'Étudiants, secrétariats, responsables de projet et professionnels qui rédigent des documents structurés.',
                'capstone' => 'Créer un modèle de rapport institutionnel avec styles, page de garde, sommaire automatique, sections et version PDF accessible.',
            ],
            [
                'slug' => 'analyse-donnees-pratique',
                'category' => 'analyse-de-donnees',
                'title' => 'Analyse de données : de la question au rapport vérifiable',
                'subtitle' => 'Préparez des données fiables, choisissez des indicateurs utiles et expliquez vos conclusions.',
                'excerpt' => 'Apprenez à contrôler un jeu de données, explorer les distributions, construire des visualisations lisibles et présenter les limites de l’analyse.',
                'level' => 'Débutant à intermédiaire', 'hours' => 28, 'price' => 0, 'capacity' => 100, 'status' => 'ongoing',
                'prerequisites' => ['Confort avec les tableaux et les pourcentages', 'Curiosité pour les questions métier'],
                'outcomes' => ['Formuler une question mesurable', 'Détecter valeurs manquantes et anomalies', 'Choisir des statistiques et graphiques adaptés', 'Séparer constat, interprétation et recommandation'],
                'audience' => 'Professionnels, étudiants et équipes qui doivent transformer des tableaux en décisions argumentées.',
                'capstone' => 'Analyser un jeu de données de ventes, produire des indicateurs reproductibles et remettre un rapport avec limites et recommandations.',
            ],
            [
                'slug' => 'developpement-web-fondations',
                'category' => 'developpement-web',
                'title' => 'Développement web : construire un site complet de bout en bout',
                'subtitle' => 'Comprenez le navigateur, le serveur, les données et la mise en ligne d’un projet web.',
                'excerpt' => 'Réalisez un site accessible et responsive, ajoutez des interactions, connectez une API puis préparez sa livraison.',
                'level' => 'Débutant', 'hours' => 32, 'price' => 0, 'capacity' => 100, 'status' => 'ongoing',
                'prerequisites' => ['Aucune expérience de programmation requise', 'Savoir gérer des fichiers et naviguer sur le Web'],
                'outcomes' => ['Expliquer le rôle du navigateur, du serveur et du protocole HTTP', 'Construire des pages structurées et adaptatives', 'Relier une interface à des données distantes', 'Livrer un site avec contrôles qualité et documentation'],
                'audience' => 'Débutants, étudiants et porteurs de projet qui souhaitent comprendre et réaliser un produit web.',
                'capstone' => 'Créer un site de présentation avec pages structurées, formulaire fonctionnel, affichage mobile, documentation et version publiée.',
            ],
            [
                'slug' => 'react-inertia-applications-modernes',
                'category' => 'frameworks-librairies',
                'title' => 'React et Inertia : créer une application Laravel moderne',
                'subtitle' => 'Reliez une interface React à Laravel avec des parcours typés, des formulaires fiables et une navigation fluide.',
                'excerpt' => 'Créez des composants React, gérez leurs propriétés et états, puis connectez pages, validations et autorisations via Inertia.',
                'level' => 'Intermédiaire', 'hours' => 30, 'price' => 0, 'capacity' => 100, 'status' => 'ongoing',
                'prerequisites' => ['Bases de JavaScript et React', 'Notions de routes et contrôleurs Laravel'],
                'outcomes' => ['Composer des composants React réutilisables', 'Gérer formulaires et erreurs Inertia', 'Partager les données serveur sans dupliquer l’API', 'Tester les permissions et les parcours de navigation'],
                'audience' => 'Développeurs qui connaissent les bases du Web et veulent bâtir une application full-stack avec Laravel et React.',
                'capstone' => 'Construire un outil de gestion de projets avec pages Inertia, filtres, formulaires React, policies et tests de parcours.',
            ],
            [
                'slug' => 'git-collaboration-versionnement',
                'category' => 'devops-outils',
                'title' => 'Git : versionner et collaborer proprement',
                'subtitle' => 'Maîtrisez commits, branches, résolution de conflits et revue de code en équipe.',
                'excerpt' => 'Passez des commandes essentielles à un workflow partagé, traçable et sûr pour livrer des changements.',
                'level' => 'Débutant', 'hours' => 14, 'price' => 0, 'capacity' => 100, 'status' => 'ongoing',
                'prerequisites' => ['Savoir utiliser un terminal ou un éditeur de code'],
                'outcomes' => ['Créer un historique de commits compréhensible', 'Travailler avec branches et remotes', 'Résoudre des conflits sans perdre de changements', 'Préparer une revue et une version livrable'],
                'audience' => 'Développeurs débutants, étudiants et équipes qui souhaitent partager du code sans écraser le travail des autres.',
                'capstone' => 'Organiser un dépôt collaboratif avec branches de fonctionnalités, pull requests, résolution de conflit et version taguée.',
            ],
            [
                'slug' => 'deploiement-applications-web',
                'category' => 'cloud-hebergement',
                'title' => 'Déployer et exploiter une application web',
                'subtitle' => 'Préparez les environnements, sécurisez la configuration et mettez en production avec méthode.',
                'excerpt' => 'Du serveur et du nom de domaine aux sauvegardes, journaux et retours arrière : apprenez à livrer sans improviser.',
                'level' => 'Intermédiaire', 'hours' => 26, 'price' => 0, 'capacity' => 100, 'status' => 'ongoing',
                'prerequisites' => ['Une application web déjà fonctionnelle', 'Bases de Git et de la ligne de commande'],
                'outcomes' => ['Séparer configuration et secrets par environnement', 'Configurer DNS, HTTPS et serveur web', 'Automatiser une livraison reproductible', 'Surveiller l’application et restaurer une sauvegarde'],
                'audience' => 'Développeurs et petites équipes chargés de publier et maintenir des applications web.',
                'capstone' => 'Déployer une application de démonstration avec HTTPS, variables sécurisées, pipeline, journalisation et procédure de restauration.',
            ],
            [
                'slug' => 'html5-structure-accessibilite',
                'category' => 'developpement-web',
                'title' => 'HTML5 : structurer des pages web accessibles',
                'subtitle' => 'Utilisez les bons éléments, formulaires et repères pour donner une structure claire à chaque page.',
                'excerpt' => 'Apprenez la sémantique HTML, les formulaires, les médias, les métadonnées et les contrôles d’accessibilité.',
                'level' => 'Débutant', 'hours' => 18, 'price' => 0, 'capacity' => 100, 'status' => 'ongoing',
                'prerequisites' => ['Aucun prérequis technique'],
                'outcomes' => ['Choisir des éléments sémantiques adaptés', 'Construire des formulaires correctement associés', 'Fournir des alternatives aux médias', 'Contrôler structure, navigation clavier et métadonnées'],
                'audience' => 'Débutants en développement Web, intégrateurs et créateurs de contenus numériques.',
                'capstone' => 'Réaliser un mini-site sémantique avec navigation, formulaire accessible, médias décrits et contrôle de structure.',
            ],
            [
                'slug' => 'css3-layout-design-responsive',
                'category' => 'developpement-web',
                'title' => 'CSS3 : mise en page, design et responsive',
                'subtitle' => 'Passez des règles CSS aux systèmes de mise en page adaptatifs et maintenables.',
                'excerpt' => 'Maîtrisez cascade, sélecteurs, box model, Flexbox, Grid, responsive design et états de focus.',
                'level' => 'Débutant à intermédiaire', 'hours' => 22, 'price' => 0, 'capacity' => 100, 'status' => 'ongoing',
                'prerequisites' => ['Bases de HTML5'],
                'outcomes' => ['Comprendre cascade, héritage et spécificité', 'Composer des mises en page Flexbox et Grid', 'Adapter l’interface à plusieurs largeurs', 'Garder contrastes, focus et mouvements lisibles'],
                'audience' => 'Débutants et intégrateurs qui veulent créer des interfaces cohérentes sur mobile et ordinateur.',
                'capstone' => 'Construire une page de tableau de bord responsive avec navigation, cartes, formulaire et états interactifs.',
            ],
            [
                'slug' => 'javascript-web-moderne',
                'category' => 'developpement-web',
                'title' => 'JavaScript moderne pour le Web',
                'subtitle' => 'Écrivez du JavaScript lisible pour manipuler l’interface et communiquer avec des services.',
                'excerpt' => 'Variables, fonctions, objets, modules, événements, promesses, requêtes HTTP et gestion des erreurs.',
                'level' => 'Débutant à intermédiaire', 'hours' => 28, 'price' => 0, 'capacity' => 100, 'status' => 'ongoing',
                'prerequisites' => ['Bases de HTML et CSS', 'Aucune expérience JavaScript exigée'],
                'outcomes' => ['Utiliser fonctions, tableaux et objets sans effets cachés', 'Réagir aux événements et mettre à jour le DOM', 'Traiter des requêtes asynchrones et leurs erreurs', 'Organiser le code en modules et vérifier les cas limites'],
                'audience' => 'Débutants du développement web et intégrateurs qui veulent ajouter des interactions fiables à leurs pages.',
                'capstone' => 'Créer une interface de recherche qui consomme une API, gère chargement, erreurs, résultats et navigation clavier.',
            ],
            [
                'slug' => 'intelligence-artificielle-usage-fiable',
                'category' => 'intelligence-artificielle',
                'title' => 'Intelligence artificielle : utiliser et évaluer les outils avec méthode',
                'subtitle' => 'Formulez des demandes utiles, vérifiez les réponses et protégez les données sensibles.',
                'excerpt' => 'Comprenez les modèles génératifs, construisez des consignes, évaluez les résultats et intégrez l’IA dans un flux de travail responsable.',
                'level' => 'Tous niveaux', 'hours' => 18, 'price' => 0, 'capacity' => 100, 'status' => 'ongoing',
                'prerequisites' => ['Utilisation courante d’outils numériques', 'Aucune compétence en mathématiques avancées requise'],
                'outcomes' => ['Distinguer capacités, limites et incertitudes des modèles', 'Écrire une consigne avec contexte et critères de sortie', 'Vérifier les faits et mesurer la qualité des réponses', 'Protéger les données et garder une validation humaine'],
                'audience' => 'Étudiants, enseignants, équipes et créateurs qui veulent intégrer les outils d’IA sans leur déléguer la décision finale.',
                'capstone' => 'Concevoir un assistant de travail documenté avec exemples de consignes, grille d’évaluation, vérification humaine et règles de confidentialité.',
            ],
            [
                'slug' => 'cybersecurite-applications-web',
                'category' => 'securite-tests',
                'title' => 'Cybersécurité des applications web : bases pratiques',
                'subtitle' => 'Repérez les menaces courantes et appliquez des protections vérifiables dans le cycle de développement.',
                'excerpt' => 'Modélisez les risques, protégez sessions et données, validez les entrées et préparez une réponse aux incidents.',
                'level' => 'Intermédiaire', 'hours' => 28, 'price' => 0, 'capacity' => 100, 'status' => 'ongoing',
                'prerequisites' => ['Bases du développement Web', 'Notions de requêtes HTTP'],
                'outcomes' => ['Décrire les actifs, menaces et impacts', 'Prévenir les failles courantes côté serveur', 'Protéger comptes, secrets et données personnelles', 'Documenter détection, réponse et remédiation'],
                'audience' => 'Développeurs et responsables techniques qui veulent intégrer les contrôles de sécurité au travail quotidien.',
                'capstone' => 'Réaliser une revue de sécurité d’une application de démonstration et livrer un plan de correction priorisé avec preuves de vérification.',
            ],
            [
                'slug' => 'algorithmique-structures-donnees',
                'category' => 'developpement-web',
                'title' => 'Algorithmique et structures de données',
                'subtitle' => 'Décomposez un problème, choisissez une structure adaptée et mesurez le coût de votre solution.',
                'excerpt' => 'Travaillez les variables, fonctions, tableaux, dictionnaires, parcours, recherches, tris et tests de cas limites.',
                'level' => 'Débutant à intermédiaire', 'hours' => 24, 'price' => 0, 'capacity' => 100, 'status' => 'ongoing',
                'prerequisites' => ['Savoir utiliser un ordinateur', 'Aucun langage de programmation imposé'],
                'outcomes' => ['Décomposer un problème en étapes testables', 'Choisir tableaux, ensembles ou dictionnaires', 'Comparer les coûts temporels et mémoire', 'Vérifier les cas limites avec des exemples'],
                'audience' => 'Étudiants et développeurs débutants qui veulent consolider leur raisonnement avant d’apprendre un framework.',
                'capstone' => 'Concevoir un petit moteur de recherche et de classement, comparer deux solutions et remettre une analyse de complexité.',
            ],
            [
                'slug' => 'uml-modelisation-systemes',
                'category' => 'modelisation-conception',
                'title' => 'UML : modéliser les besoins et les systèmes',
                'subtitle' => 'Transformez un besoin métier en diagrammes compréhensibles par les utilisateurs et l’équipe technique.',
                'excerpt' => 'Utilisez cas d’utilisation, classes, séquences et activités pour clarifier responsabilités, données et parcours.',
                'level' => 'Débutant à intermédiaire', 'hours' => 20, 'price' => 0, 'capacity' => 100, 'status' => 'ongoing',
                'prerequisites' => ['Aucune connaissance d’UML requise', 'Savoir décrire un processus métier simple'],
                'outcomes' => ['Choisir le diagramme adapté à une question', 'Décrire acteurs et frontières système', 'Modéliser classes, relations et cardinalités', 'Relier les scénarios aux règles et aux tests'],
                'audience' => 'Analystes, étudiants, chefs de projet et développeurs qui doivent clarifier un système avant son implémentation.',
                'capstone' => 'Modéliser un système de réservation avec cas d’utilisation, diagramme de classes, séquence principale et scénarios alternatifs.',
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
                'public_cible' => $data['audience'] ?? 'Développeurs et développeuses souhaitant livrer des applications métier en production.',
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
                        'Modalités' => ["{$data['hours']} heures de pratique guidée", 'Exercices et projet pratique à chaque étape', 'Évaluation de module de 10 questions et examen final de 20 questions'],
                    ]),
                    'location' => 'En ligne',
                    'delivery_mode' => 'online',
                    'status' => $data['status'],
                    'niveau' => $data['level'],
                    'is_active' => true,
                    'start_date' => $data['start_date'] ?? $now->copy()->subWeeks(2)->toDateString(),
                    'end_date' => $data['end_date'] ?? $now->copy()->addMonths(6)->toDateString(),
                    'published_at' => $now->copy()->subMonths(2),
                    'meta' => $meta,
                    'sort_order' => array_search($data['slug'], array_column($formations, 'slug'), true) + 1,
                    'duration' => $data['hours'].' heures',
                    'price' => $data['price'],
                    'currency' => 'EUR',
                    'capacity' => $data['capacity'],
                ],
            );
        }

        $this->command?->info(count($formations).' parcours professionnels ont été créés ou actualisés.');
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
