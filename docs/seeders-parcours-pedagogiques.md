# Catalogue pédagogique et FAQ fournis par les seeders

## Introduction

Les seeders fournissent maintenant un catalogue pédagogique cohérent avec les parcours d’apprentissage de Gaudev. Chaque formation publiée possède des objectifs, des prérequis, une durée, une audience, un projet de synthèse et un programme séquencé. Les formations demandées sont gratuites, en ligne et ouvertes aux inscriptions dans les données de démonstration.

Chaque module contient un exercice évalué de 10 questions et un projet pratique avec consignes et barème. Chaque formation possède aussi un examen final de 20 questions, réparties entre les modules du parcours. Les formations gardent le contrôle d’accès, les inscriptions, les prérequis et la remise de projets de la plateforme.

## Catalogue couvert

Les 18 domaines demandés sont fournis par les parcours suivants :

| Domaine | Formation | Slug |
| --- | --- | --- |
| Laravel | Laravel : construire une application métier complète | `laravel-applications-metier` |
| Livewire | Livewire : créer des interfaces réactives avec Laravel | `livewire-applications-reactives` |
| Tailwind CSS | Tailwind CSS : concevoir des interfaces accessibles et responsives | `interfaces-accessibles-tailwind` |
| Filament | Filament 5 : créer un back-office métier maintenable | `filament-backoffice-metier` |
| Excel | Excel : analyser, automatiser et présenter ses données | `excel-analyse-automatisation` |
| Word | Word : produire des documents professionnels | `word-documents-professionnels` |
| Analyse de données | Analyse de données : de la question au rapport vérifiable | `analyse-donnees-pratique` |
| Développement web | Développement web : construire un site complet de bout en bout | `developpement-web-fondations` |
| React et Inertia | React et Inertia : créer une application Laravel moderne | `react-inertia-applications-modernes` |
| Git | Git : versionner et collaborer proprement | `git-collaboration-versionnement` |
| Déploiement web | Déployer et exploiter une application web | `deploiement-applications-web` |
| HTML5 | HTML5 : structurer des pages web accessibles | `html5-structure-accessibilite` |
| CSS3 | CSS3 : mise en page, design et responsive | `css3-layout-design-responsive` |
| JavaScript | JavaScript moderne pour le Web | `javascript-web-moderne` |
| Intelligence artificielle | Intelligence artificielle : utiliser et évaluer les outils avec méthode | `intelligence-artificielle-usage-fiable` |
| Cybersécurité | Cybersécurité des applications web : bases pratiques | `cybersecurite-applications-web` |
| Algorithmique | Algorithmique et structures de données | `algorithmique-structures-donnees` |
| UML | UML : modéliser les besoins et les systèmes | `uml-modelisation-systemes` |

Trois parcours déjà présents restent également disponibles : API REST avec Laravel, modélisation et performance MySQL, et tests Pest/CI. Le catalogue comporte donc 21 formations au total.

## Organisation d’un parcours

Les parcours Laravel, Filament et Tailwind conservent leurs cinq modules existants. Les autres nouveaux domaines proposent quatre modules progressifs, du cadrage ou des bases jusqu’à une réalisation de synthèse.

Pour chaque module, le seeder crée ou actualise :

1. un module avec sa description, ses objectifs et son prérequis de progression ;
2. un exercice évalué de 10 questions à choix multiples ;
3. un projet pratique obligatoire avec consignes, échéance pédagogique et barème.

Pour chaque formation, l’examen final contient 20 questions et couvre plusieurs modules. Les questions de module reprennent les notions ciblées du parcours et complètent les objectifs, le livrable et les critères de validation. Le seuil de réussite est fixé à 70 %, avec 20 minutes pour l’exercice de module et 45 minutes pour l’examen final.

Les exercices sont des évaluations de type `quiz` dans le modèle `Assessment`, car c’est le type déjà utilisé par la passation automatique. Le projet pratique est un `ModuleProject` distinct et conserve la remise et la correction du formateur.

## Rôle des classes de seeder

### `FormationCategorySeeder`

Crée les catégories nécessaires au catalogue, dont une catégorie dédiée à l’intelligence artificielle. Chaque catégorie est identifiée par son slug afin de pouvoir être actualisée sans doublon.

### `FormationSeeder`

Crée ou actualise les fiches de formation : titre, slug, résumé, niveau, durée, prix, capacité, public visé, prérequis, compétences, dates et contenu éditorial. Les 18 parcours demandés sont gratuits. Les dates de démonstration sont recalculées au moment du seeding pour garder les formations d’exemple ouvertes.

Un utilisateur doit déjà exister, car `Formation.user_id` désigne le responsable de la formation. Le seeder utilise le premier utilisateur existant et s’arrête avec un avertissement si aucune catégorie ou aucun utilisateur n’est disponible.

### `FormationModuleSeeder`

Définit le programme détaillé des parcours. Il crée les modules dans leur ordre, relie chaque module au précédent comme prérequis et attache un projet pratique obligatoire à chacun. Chaque projet comprend un objectif, une description, un délai pédagogique et un barème.

### `FormationAssessmentSeeder`

Crée ou actualise une évaluation de module par module ainsi qu’un examen final par formation. Les questions et options sont mises à jour à partir de leur ordre dans l’évaluation, ce qui rend le seeder relançable sans créer de nouvelles évaluations à chaque passage. Les choix ont un ordre stable et la bonne réponse n’est pas systématiquement en première position. Leur identifiant reste inchangé lors des mises à jour afin de préserver les réponses des anciennes tentatives.

Pour l’examen final, les questions sont prises à tour de rôle dans les banques de chaque module. Cela répartit les 20 questions sur l’ensemble du parcours, même lorsque la formation contient quatre ou cinq modules.

### `FaqSeeder`

Actualise les FAQ existantes et ajoute des réponses sur les inscriptions gratuites, l’accès aux leçons, les projets, les examens, les certificats, la communauté, les groupes, les événements et l’assistance. Les lignes sont identifiées par leur question et portent un ordre stable. L’adresse de contact utilisée est `gauthierlobanga914@gmail.com`.

### Ordre d’orchestration

Le seeder principal doit créer les catégories, les formations, les modules puis les évaluations, dans cet ordre. Cet ordre satisfait les clés étrangères et permet de créer des parcours complets. Le seeder FAQ peut être lancé séparément et se relance sans doublon.

## Exécuter le catalogue

Sur une base vide, définir d’abord les variables de bootstrap dans le `.env` du serveur (ne pas les committer) :

```dotenv
GAUDEV_ADMIN_NAME="Administrateur GauDev"
GAUDEV_ADMIN_EMAIL="votre-adresse-administrateur@example.com"
GAUDEV_ADMIN_PASSWORD="un-secret-unique-d-au-moins-16-caracteres"
```

Le nom est facultatif. Le seeder crée un administrateur actif et vérifié, puis lui attribue `super_admin`. Pour un compte existant, utilise son adresse e-mail; son mot de passe ne sera pas modifié. Si aucun utilisateur et aucun identifiant de bootstrap ne sont présents, `DatabaseSeeder` s’arrête immédiatement au lieu de laisser les seeders dépendants ignorer silencieusement les articles et formations.

Après les migrations, lancer le seeder principal. En production, utiliser `--force` :

```powershell
php artisan config:clear
php artisan config:cache
php artisan migrate --force
php artisan db:seed --force
```

Le seeder principal inclut déjà `FaqSeeder`. Les seeders sont relançables; ils actualisent les enregistrements gérés sans nécessiter une suppression de la base. **Ne pas utiliser `migrate:fresh` en production**, car cette commande détruit les tables et les données.

Pour actualiser seulement les parcours déjà configurés, lancer les seeders dans cet ordre :

```powershell
php artisan db:seed --class=FormationCategorySeeder --no-interaction
php artisan db:seed --class=FormationSeeder --no-interaction
php artisan db:seed --class=FormationModuleSeeder --no-interaction
php artisan db:seed --class=FormationAssessmentSeeder --no-interaction
php artisan db:seed --class=FaqSeeder --no-interaction
```

Les seeders utilisent `updateOrCreate` sur les slugs de formation et de module, les titres contrôlés des évaluations et les questions de FAQ. Ils ne suppriment pas les formations, questions ou FAQ qui ne sont pas gérées par ces jeux de données.

## Formation complète MySQL 8 — LMD, LCT et LCD

Le seeder `Mysql8CompleteFormationSeeder` crée un parcours de neuf modules. Chaque module reçoit le contenu de cours, un quiz de dix questions et un projet avec consignes; l’examen final comporte vingt questions. Les modules portant sur les transactions et la concurrence LCT, ainsi que le module de gestion des comptes et privilèges LCD, sont marqués payants. Les prix fournis sont en USD.

Le seeder a besoin de la catégorie `bases-de-donnees` et d’au moins un utilisateur auteur. `DatabaseSeeder` crée ces prérequis avant de l’appeler. Pour actualiser uniquement le parcours MySQL sur une base déjà préparée, exécuter :

```powershell
php artisan db:seed --class=Mysql8CompleteFormationSeeder --no-interaction
```

Pour une base locale de démonstration fraîche, appliquer les migrations et exécuter `DatabaseSeeder` comme décrit plus haut. Le seeder utilise des identifiants stables pour actualiser les modules et évaluations à chaque relance sans ajouter de doublons. Les détails opérationnels de la livraison sont dans [Améliorations de la plateforme — décembre 2026](ameliorations-plateforme-decembre-2026.md).
