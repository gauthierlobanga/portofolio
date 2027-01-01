GauDevGauDev

[Accueil de la documentation](#accueil)

## Démarrer

[Vue d’ensemble](#readme) [Nouveautés de décembre 2026](#ameliorations-plateforme-decembre-2026)

## Apprentissage

[Catalogue et contenus](#formations-catalogue-et-contenus) [Évaluations](#evaluations-questionnaires) [Bilans et galerie](#bilan-pedagogique-et-galerie) [Parcours et seeders](#seeders-parcours-pedagogiques) [Inscriptions et paiements](#inscriptions-paiements-formations)

## Campus et communauté

[Campus et LMS](#nouvelles-fonctionnalites-campus-lms) [Groupes et messagerie](#communaute-groupes-et-recherche)

## Site et interface

[Accueil et blog](#experience-accueil-blog) [Pages éditoriales](#pages-editoriales) [Recherche du tableau de bord](#recherche-intelligente-dashboard)
[Animations interactives des héros](#animations-heros)

## Sécurité

[Secrets et intégrations](#configurer-secrets-integrations) [Protection des liens](#protection-liens-web-risk)

## Exploitation

[Déploiement CI/CD](#deploiement-ci-cd-github-actions-hostinger) [Serveur Hostinger](#server)

# La documentation GauDev

Formations, évaluations, Campus, sécurité et mise en production : tout ce que contiennent vos guides, au même endroit.

## Par où commencer

1. [Installer et comprendre la plateforme](#readme)
2. [Publier une formation](#formations-catalogue-et-contenus)
3. [Brancher les services externes](#configurer-secrets-integrations)
4. [Mettre en production](#deploiement-ci-cd-github-actions-hostinger)

## Points à vérifier dans vos sources

- **Mot de passe exposé.** Le guide serveur contient le mot de passe de la base en clair. Il est masqué ici : changez-le et retirez-le du fichier et de l’historique Git.
- **Dossier de production.** Le guide serveur indique `public_html/dev`, le guide CI/CD indique `domains/cadersaasbl.com/portfolio`.
- **Build des assets.** Le guide serveur décrit un build local et un transfert manuel ; le pipeline CI/CD le fait automatiquement.
- **Version de PHP.** Le README demande PHP 8.4 ; la CI teste 8.4 et 8.5.
- **Lint non bloquant.** Le déploiement attend la CI, pas le workflow Pint.

## Limites connues

Plusieurs fonctions (certificats PDF et QR, portefeuille public, paiements automatiques hors parcours existant, SCORM, SSO) sont partielles. [Voir la liste dans Campus et LMS](#nouvelles-fonctionnalites-campus-lms).

# GauDev — Documentation de la plateforme

Ce document regroupe les repères d’installation, de configuration, de sécurité, de développement et d’exploitation de GauDev (Laravel, Livewire/Volt, Filament, FluxUI et Vite).

---

### Table des matières

1. Vue d'ensemble
2. Structure du dépôt
3. Installation et configuration locale
4. Commandes courantes
5. Tests et analyses statiques
6. Sécurité (en-têtes, secrets, CSP)
7. Frontend (Vite, Livewire, Alpine, GSAP)
8. Composant cookie-consent
9. Déploiement
10. Surveillance et collecte de rapports CSP
11. Bonnes pratiques et checklist avant production
12. Contacts / Ressources

---

### 1) Vue d'ensemble

Application Laravel moderne (v13) utilisant:

- PHP 8.4
- Livewire (volt/livewire) pour composants côté serveur
- Vite pour bundling JS/CSS
- Tailwind pour le style
- Spatie MediaLibrary pour médias
- Spatie Laravel Settings pour configuration persistée

Objectif: site institutionnel avec contenu éditable (posts, projects, services), gestion médias (PDFs/images) et consentement cookies.

---

### 2) Structure du dépôt (points clés)

- app/ : code applicatif (Models, Http/Middleware, Settings, etc.)
- app/Http/Middleware/SecurityHeaders.php — middleware de sécurité (CSP, HSTS, X-Frame-Options...) — patché pour séparer local/production et supporter report-only
- app/Models/ — modèles Eloquent (Post, Project, Service, User...)
- app/Settings/ — classes Spatie\\LaravelSettings
- resources/js/ — point d'entrée JS (Vite)
- resources/views/ — vues Blade et composants
- resources/views/components/cookie-consent.blade.php — composant cookie
- routes/ — routes web/api
- bootstrap/app.php — enregistrement du middleware SecurityHeaders
- storage/logs/browser.log — logs d'erreurs frontend collectés par le runtime

---

### 3) Installation & configuration locale

Pré-requis:

- PHP 8.4 + extensions usuelles
- Composer
- Node.js (version compatible avec le fichier package.json)
- Redis / MySQL/Postgres selon config .env

Étapes de base:

1. Copier .env.example -> .env et configurer DB et clés
2. composer install
3. npm ci
4. php artisan key:generate
5. php artisan migrate --seed (si requis)
6. npm run dev (pour développement) ou npm run build (production)
7. php artisan serve ou démarrer via votre serveur (nginx/apache)

Fichiers de config utiles à vérifier:

- `CSP_REPORT_URI` est exposée dans `config('app.csp_report_uri')` et active le rapport CSP en mode report-only.

---

### 4) Commandes courantes

- Installer dépendances PHP: `composer install`
- Installer dépendances JS: `npm ci`
- Lancer dev server Vite: `npm run dev`
- Builder pour prod: `npm run build`
- Lancer tests: `php artisan test --compact` (Pest/PHPUnit)
- Lancer PHPStan: `vendor/bin/phpstan analyse`
- Lancer Pint (format): `vendor/bin/pint --parallel --format=agent`
- Exécuter Pint et PHPStan avant commit

---

### 5) Tests & analyses statiques

- Pest/PHPUnit: la suite de tests se trouve sous tests/ (Feature, Unit). Exécuter `php artisan test`.
- PHPStan (via vendor/bin/phpstan) pour l'analyse statique; corriger les erreurs plutôt que de les ignorer.
- Laravel Pint pour formatage automatique.

A noter: des corrections récentes ont été appliquées pour fixer des erreurs PHPStan liées à des collections/retours non typés et à Spatie\\LaravelSettings.

---

### 6) Sécurité (en-têtes, secrets, CSP)

Résumé des modifications / recommandations:

- Middleware: `app/Http/Middleware/SecurityHeaders.php`
- Environnement local/testing: politique CSP relâchée (permet Vite/HMR et développement rapide)
- Environnement production: CSP stricte (suppression de 'unsafe-inline' et 'unsafe-eval') et génération d'un nonce par requête exposé via l'en-tête `X-CSP-Nonce`.
- Report-only: si `config('app.csp_report_uri')` (défini via .env CSP_REPORT_URI) est présent, le middleware envoie aussi `Report-To` et `Content-Security-Policy-Report-Only` pour collecter les violations en phase de test.
- Remplacement des appels `env()` par `config()` pour être compatible avec le cache de configuration (évite erreurs Larastan/PHPStan).
- Autres en-têtes présents: `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`, HSTS (activé uniquement en production HTTPS).
- CSP & Nonces:
- Pour scripts inline autorisés de manière sûre: `<script nonce="{{ request()->header('X-CSP-Nonce') }}">...</script>`
- Préférence: bundle les scripts avec Vite pour éviter les inline.
- Secrets:
- NE JAMAIS committer `.env`. Si `.env` a été poussé, retirer du Git (`git rm --cached .env`) et rotater `APP_KEY` et toutes API keys exposées.
- Utiliser un secret manager en production.
- La vérification des URL contre l’hameçonnage et les logiciels malveillants est décrite dans [Protection anti-hameçonnage des liens externes](#protection-liens-web-risk).

---

### 7) Frontend: Livewire, Alpine, GSAP, Vite

Points importants:

- Ordre de chargement: Livewire doit être disponible avant d'évaluer certains bindings `@entangle`. Les erreurs "Cannot read properties of undefined (reading 'entangle')" viennent souvent d'une initialisation Alpine/Livewire trop tôt.
- Correction appliquée: exposition des plugins GSAP/SplitText/globales dans `resources/js/app.js` et déplacement des initialisations Alpine délicates dans du JS qui s'attache après l'événement `livewire:load`.
- Vite (dev) nécessite souvent des CSP plus permissives; en production CSP stricte sans unsafe-\* est appliquée.

---

### 8) Composant cookie-consent

Fichiers clés:

- resources/views/components/cookie-consent.blade.php
- Logic in resources/js/app.js (registering Alpine data safely)

Problèmes résolus:

- Modal restait ouvert: causé par initialisation Alpine inline avec `@entangle` évalué avant Livewire. Solution: rendre l'affichage côté serveur (conditions `@if($showBanner)` / `@if($showPreferences)`) et déplacer l'init Alpine dans JS qui s'exécute après `livewire:load`.
- Vérifier les classes utilitaires CSS du wrapper (pointer-events) — corrigées pour permettre le clic sur le bouton de fermeture.

Guide rapide pour tests manuels:

1. Ouvrir la page d'accueil en mode dev
2. Vérifier le banner/modal cookie apparaît
3. Cliquer sur fermer / accepter / preferences — confirmer que le modal se ferme et que l'état est persistant (via cookie ou Livewire)

---

### 9) Déploiement (checklist)

Avant déploiement en production:

- Supprimer les fichiers sensibles du repo, rotater les clés si exposées
- `composer install --no-dev --optimize-autoloader`
- `npm ci && npm run build`
- `php artisan config:cache && php artisan route:cache && php artisan view:cache`
- S'assurer que `APP_ENV=production`, `APP_DEBUG=false`
- Vérifier CSP_REPORT_URI en staging pour collecter violations
- Activer HSTS uniquement si l'app est derrière HTTPS
- Mettre en place un monitoring d'erreurs (Sentry, LogRocket, etc.)

---

### 10) Collecte des rapports CSP

- Définir `CSP_REPORT_URI` dans `.env` pour envoyer les rapports CSP.
- En staging, le middleware enverra `Content-Security-Policy-Report-Only` + `Report-To` afin de collecter info sans bloquer les utilisateurs.
- Après observation, passer en enforcement en production (retirer report-only).

---

### 11) Bonnes pratiques & checklist rapide avant mise en prod

- Lancer: `vendor/bin/phpstan analyse` et corriger toutes les erreurs.
- Lancer: `vendor/bin/pint --parallel --format=agent` pour formater.
- Lancer: `php artisan test --compact` et corriger les tests échoués.
- Revoir CSP pour éviter unsafe-\* en production; utiliser nonces ou hashs.
- Retirer `APP_DEBUG` (mettre false) et vérifier logs.
- Vérifier que Livewire/Alpine initialisations n'utilisent pas `@entangle` avant `livewire:load`.

---

### 12) Contacts / ressources

- Mainteneur principal: \[@gauthierlobanga\]
- Docs utiles:
- Inscriptions et paiements de formation: [inscriptions-paiements-formations.md](#inscriptions-paiements-formations)
- Catalogue, contenus pédagogiques et accès aux formations: [formations-catalogue-et-contenus.md](#formations-catalogue-et-contenus)
- Pages éditoriales des articles, projets et services: [pages-editoriales.md](#pages-editoriales)
- Communauté, groupes Campus, invitations, modération et notifications: [communaute-groupes-et-recherche.md](#communaute-groupes-et-recherche)
- Secrets e-mail, fournisseurs IA, Google, GitHub et Web Risk: [configurer-secrets-integrations.md](#configurer-secrets-integrations)
- Procédure CI/CD de VS Code à GitHub Actions et Hostinger: [deploiement-ci-cd-github-actions-hostinger.md](#deploiement-ci-cd-github-actions-hostinger)
- Récapitulatif des changements, migrations, tentatives, coupons, devises et seeder MySQL 8: [ameliorations-plateforme-decembre-2026.md](#ameliorations-plateforme-decembre-2026)
- Fonctionnalités Campus, LMS, PWA, groupes, IA, carrière et gouvernance: [nouvelles-fonctionnalites-campus-lms.md](#nouvelles-fonctionnalites-campus-lms)
- Sécurité des liens externes et limites du contrôle Web Risk: [protection-liens-web-risk.md](#protection-liens-web-risk)
- Laravel: [https://laravel.com/docs](https://laravel.com/docs)
- Livewire: [https://laravel-livewire.com/docs](https://laravel-livewire.com/docs)
- Vite + Laravel: [https://laravel.com/docs/vite](https://laravel.com/docs/vite)
- Spatie Laravel Settings: [https://spatie.be/docs/laravel-settings](https://spatie.be/docs/laravel-settings)
- OWASP CSP guide: [https://owasp.org/www-project-cheat-sheets/cheatsheets/Content_Security_Policy_Cheat_Sheet.html](https://owasp.org/www-project-cheat-sheets/cheatsheets/Content_Security_Policy_Cheat_Sheet.html)
- Filament v5: [https://filamentphp.com/](https://filamentphp.com/)

---

# Améliorations de la plateforme — décembre 2026

Ce guide récapitule les changements fonctionnels de cette livraison, leur comportement opérationnel et les actions à réaliser après mise à jour. Les procédures de configuration détaillées sont liées par domaine.

### Mise à jour après récupération du code

Dans une fenêtre de maintenance, sauvegarder la base, récupérer le code puis appliquer les migrations et compiler les ressources :

```powershell
php artisan down --no-interaction
php artisan migrate --force --no-interaction
npm ci
npm run build
php artisan optimize:clear
php artisan up --no-interaction
```

La maintenance convient à une mise en production avec migrations; adapter l’ordre si l’hébergeur dispose déjà d’une procédure de déploiement sans interruption. Conserver la valeur existante de `APP_KEY`, les migrations de décembre ajoutent des colonnes ou changent des valeurs par défaut et ne doivent pas être rejouées manuellement.

### Inscriptions aux événements et concours

Les réservations d’événements payants ou gratuits exigent une session authentifiée et une adresse e-mail vérifiée. Une signature d’URL temporaire ne permet pas de contourner ces contrôles. Les tentatives de réservation sont limitées, et lorsqu’un compte possède déjà une réservation pour le même événement, l’application le redirige vers celle-ci au lieu d’en créer une seconde.

Les inscriptions aux concours et les accès à leurs épreuves passent par les mêmes contrôles d’identité. Une inscription existante est réutilisée; l’utilisateur ne doit pas être compté ou facturé deux fois pour une réservation répétée.

### Évaluations : deux tentatives au maximum

La limite globale est désormais de deux tentatives au maximum par évaluation de formation. Une limite d’évaluation plus basse reste respectée; une valeur Filament supérieure à deux est ramenée à deux côté serveur. Les anciennes évaluations configurées à trois ou plus sont plafonnées par la migration `2026_12_15_175658_enforce_two_attempts_for_assessments`.

Après chaque soumission, l’apprenant voit le résultat et les réponses selon le statut de correction. Après deux tentatives consommées, une troisième tentative ne peut pas être ouverte : l’apprenant conserve l’accès à ses résultats et doit contacter le formateur ou le support pour demander une revue ou une suite pédagogique. L’interface ne dévoile pas la bonne réponse au moment du choix.

Détails du déroulement, de l’expiration et des évaluations en présentiel : [Questions et évaluations](#evaluations-questionnaires).

### Coupons et prix

Un bon de réduction est admissible si son état actif, sa période de validité, sa portée, son éventuelle restriction d’utilisateur, son minimum d’achat et son nombre maximal d’utilisations sont respectés. `starts_at` marque le début; `expires_at` marque la date et l’heure de fin. Au moment exact de `expires_at`, le bon est expiré et ne peut plus être appliqué. Un bon sans `expires_at` n’expire pas par date, mais reste soumis aux autres limites, notamment `is_active` et `max_uses`.

Le montant du coupon est limité au total payé : une réduction fixe ne peut pas produire un montant négatif. Les coupons peuvent viser tous les paiements, les abonnements, les formations ou les modules payants. La ressource Filament **Bons de réduction** expose les dates de début et d’expiration, la devise, le nombre d’utilisations, la portée et l’état.

### Devises

Les nouveaux montants de formations, inscriptions, achats de modules et événements utilisent **USD** par défaut. Les sélecteurs métier proposent **USD** et **CDF**. Les devises historiques encore présentes restent visibles pour permettre de consulter les anciennes lignes. La migration `2026_12_15_071522_set_usd_as_default_for_monetary_records` change les valeurs par défaut; elle ne convertit pas les montants déjà enregistrés et ne réalise pas de conversion de taux.

### Formation complète MySQL 8

`Mysql8CompleteFormationSeeder` crée une formation idempotente de neuf modules. Elle inclut une leçon, un exercice de dix questions, un projet à remettre et un barème pour chaque module, puis un examen final de vingt questions. Les modules LCT sur transactions/concurrence et le module LCD sur comptes/privilèges sont payants; les modules fondamentaux sont gratuits. Les prix du seed sont indiqués en USD.

Prérequis : migrations appliquées, catégorie `bases-de-donnees` présente et au moins un utilisateur existant pour servir d’auteur. La méthode la plus simple en base de démonstration est :

```powershell
php artisan migrate --no-interaction
php artisan db:seed --class=DatabaseSeeder --no-interaction
```

Pour créer seulement cette formation sur une base déjà préparée :

```powershell
php artisan db:seed --class=Mysql8CompleteFormationSeeder --no-interaction
```

Si la catégorie ou l’auteur manque, le seeder affiche un avertissement et ne crée pas la formation. Le seeder peut être relancé pour mettre à jour cette formation; il n’est pas destructif pour les autres formations.

### Administration Filament

Les ressources Formation, Modules, Inscriptions, Achats de modules, Projets, Remises, Évaluations, Questions, Options, Tentatives, Réponses, Coupons, Abonnements, Événements, Communauté, Commentaires, Newsletters, Compétences, Récompenses et autres ressources métier exposent davantage les propriétés persistées dans leurs formulaires, fiches, tables, filtres ou onglets. Les nouvelles actions d’administration doivent continuer à appliquer les politiques et à conserver les relations/contraintes définies par les modèles.

Les devises et dates importantes sont visibles dans les tables, et les relations fréquentes disposent de filtres ou onglets lorsque cela convient au cycle de gestion. Pour les nouveaux champs d’un modèle, consulter aussi sa ressource Filament correspondante avant de considérer l’administration complète.

### Interface apprenant et formateur

- Le filtre des formations dans **Suivi des apprenants** est un menu radio FluxUI, lisible sur mobile et avec des titres longs. La recherche et le filtre s’empilent aux petits écrans.
- Les tableaux de bord chargent leurs graphiques depuis des modules JavaScript dédiés; les vues d’apprenant et formateur comprennent leurs propres graphiques de progression et de remises.
- Les pages de cours, remises, examens, concours, communauté, événements et espaces Campus ont reçu des ajustements d’alignement, d’espacement et de mise en page responsive.
- Les composants de navigation, les actions, les callouts et les formulaires doivent rester utilisables en thème clair et sombre et avec une largeur tactile réduite.

### Intégrations externes

Configurer le transport e-mail, les clés IA et les connexions Google/GitHub avant d’activer ces services : [Configurer les secrets et intégrations](#configurer-secrets-integrations). La clé Google pour l’authentification OAuth, la clé de l’API Gemini et la clé Web Risk sont trois secrets distincts.

La protection des liens externes utilise Web Risk avec refus en cas de clé absente, menace détectée ou service indisponible. Les champs concernés et ses limites sont décrits dans [Protection anti-hameçonnage des liens externes](#protection-liens-web-risk). Ce contrôle ne constitue pas une garantie absolue et ne rescane pas le contenu historique.

### Vérifications avant mise en ligne

Exécuter les tests couvrant les changements touchés, puis vérifier les scripts générés :

```powershell
php artisan test --compact tests/Feature/AnnouncementRegistrationSecurityTest.php tests/Feature/PaymentCouponExpiryTest.php tests/Feature/AssessmentSecurityTest.php tests/Feature/WebRiskUrlReputationTest.php tests/Feature/TrainerLearnersResponsiveFilterTest.php
vendor/bin/pint --dirty --format agent
npm run build
```

Pour l’ensemble des ressources et parcours, exécuter aussi la suite Pest complète sur une base dédiée. Ne pas lancer les seeders de démonstration sur une base de production sans vérifier les enregistrements qu’ils ajoutent ou mettent à jour.

# Catalogue des formations et séparation des contenus

### Introduction

Les pages publiques d’une formation présentent son offre et son programme. Elles ne remplacent pas l’espace de cours : le texte intégral des leçons, les consignes complètes des projets et les ressources pédagogiques sont consultés dans l’espace d’apprentissage, après contrôle des droits de l’apprenant.

Cette séparation rend le catalogue lisible pour les visiteurs et évite de publier le contenu pédagogique complet dans le programme public. Les pages utilisent le thème clair ou sombre de l’application et s’adaptent aux petits écrans.

### Parcours et routes

| Route | Usage |
| --- | --- |
| `/formations` | Catalogue et filtres des formations publiées |
| `/formations/{slug}` | Présentation publique et programme synthétique d’une formation |
| `/formations/{slug}/apprendre` | Leçons complètes, vidéos, projets, notes et évaluations accessibles à l’apprenant |
| `/formations/{slug}/apprendre?module={slug}` | Ouvre un module précis dans l’espace d’apprentissage |

Les routes nommées correspondantes sont `formations.index`, `formations.show` et `formations.learn` dans `routes/web.php`.

### Où administrer les contenus dans Filament

#### Fiche de formation — `FormationResource`

La ressource `app/Filament/Resources/Formations/FormationResource.php` s’appuie sur `FormationForm`. Elle gère le contenu global affiché sur la page de présentation :

- titre, slug et catégorie ;
- sous-titre, extrait et texte éditorial de la formation ;
- traductions par langue ;
- couverture, galerie et vidéos ;
- format (en ligne, présentiel ou hybride), lieu, durée et dates ;
- publication, capacité, prix, devise et modalités d’accès ;
- tags, paramètres de classement et éventuel test d’admission.

Le contenu du champ `content` sert à l’extrait de la fiche publique. Il ne remplace pas les descriptions détaillées des modules.

#### Modules et leçons — `FormationModuleResource`

La ressource `FormationModuleResource` utilise `FormationModuleForm`. Elle permet de choisir la formation, le titre, le slug, l’ordre et l’état du module, puis d’éditer la vidéo et le champ riche `description` de la leçon. Les descriptions traduites sont gérées dans la section de traduction du même formulaire.

Les modules sont également modifiables depuis le relation manager **Modules** de `FormationResource`. Le détail complet du champ `description` reste rendu dans `/formations/{slug}/apprendre`.

#### Projets — `ModuleProjectResource`

La ressource `ModuleProjectResource` gère les projets liés aux modules et leurs remises. Les titres et consignes détaillées restent dans l’espace d’apprentissage. Le programme public peut afficher un titre et un résumé court, sans restituer la consigne intégrale.

#### Évaluations — `AssessmentResource`

La ressource `AssessmentResource` utilise `AssessmentForm`. Les évaluations des formations en présentiel exigent une date d’ouverture et une date de clôture. La clôture doit suivre l’ouverture. Pour les autres formats, la période demeure facultative.

### Présentation publique du programme

Les pages de catalogue et de détail sont organisées par les composants suivants :

- `resources/views/pages/formations/⚡index.blade.php` : catalogue ;
- `resources/views/pages/formations/⚡show.blade.php` : données de la fiche, droits d’accès et sélection d’un module ou projet ;
- `resources/views/components/formations/online-show.blade.php` : fiche et programme des formations en ligne ou hybrides ;
- `resources/views/components/formations/in-person-show.blade.php` : fiche et programme des formations en présentiel ;
- `resources/views/components/formations-banner.blade.php` : bannière du catalogue ;
- `resources/views/components/project-assessment-row.blade.php` : résumé d’une activité d’évaluation ou de projet.

Le programme affiche les titres, l’ordre des modules, les objectifs, les compétences et les types d’activités. Les descriptions des modules sont converties en texte brut et limitées à un aperçu de 220 caractères. Le panneau d’un module sélectionné affiche un résumé limité à 240 caractères et propose, lorsque l’accès est valide, d’ouvrir l’espace d’apprentissage. Le panneau de projet suit le même principe pour son résumé.

Les aperçus utilisent `localizedPlainText()` pour retirer le balisage riche avant l’affichage, puis `Str::limit()` pour en borner la longueur. Les pages ne rendent donc pas le champ riche intégral avec du HTML dans le programme, y compris pour les formations gratuites ou les apprenants déjà inscrits.

### Contrôle d’accès à l’espace d’apprentissage

Le composant Volt `resources/views/pages/formations/⚡learn.blade.php` vérifie côté serveur `Formation::canAccessLearningContent()`. Si l’utilisateur n’a pas accès, il est redirigé vers la fiche publique. L’accès aux modules est aussi contrôlé avec `Formation::canAccessModuleContent()`, qui tient compte de l’inscription active, de la réussite au test d’admission et, le cas échéant, de l’achat d’un module.

Cette vérification est appliquée dans les actions Livewire et le chargement du cours ; masquer un bouton dans le programme ne constitue pas une autorisation. Les vidéos et médias pédagogiques utilisent leurs contrôles d’accès dédiés.

#### Modules payants dans une formation gratuite

Une formation dont le prix global est nul peut contenir des modules individuellement payants. Dans ce cas :

1. l’apprenant doit d’abord être inscrit et approuvé pour la formation gratuite ;
2. il peut ouvrir la modale d’achat depuis la page publique ou avec le bouton **Acheter ce module** dans l’espace d’apprentissage ;
3. après acceptation des conditions, sa commande est créée et il est redirigé vers **Paiements & Factures** pour choisir Mobile Money, virement bancaire ou Stripe si celui-ci est configuré ;
4. pour Mobile Money ou virement, il indique sa référence de transaction ; Stripe et un coupon ramenant le prix à zéro ne nécessitent pas de référence manuelle ;
5. les paiements manuels restent à l’état `pending` jusqu’à validation administrative ; un paiement Stripe confirmé ou un coupon valide à 100 % peut régler la commande automatiquement ;
6. seuls les achats au statut `paid` débloquent le contenu, les projets et les évaluations du module.

Le prix et la devise du module doivent être configurés dans Filament. Les instructions globales de paiement de la formation ne sont pas requises : le checkout commun fournit les moyens de paiement. Si l’utilisateur n’est pas encore inscrit, le parcours redirige vers la page d’inscription gratuite avant d’autoriser la demande d’achat. Les prérequis du module restent obligatoires même après le paiement.

### Évaluations en présentiel

Les dates sont configurées dans Filament, dans `AssessmentForm`. `Assessment::availabilityState()` distingue une évaluation à programmer, à venir, ouverte ou clôturée. `Assessment::isAvailableFor()` exige une fenêtre ouverte et, pour une évaluation liée à une formation en présentiel, une inscription avec accès actif.

La page `/formations/{slug}/apprendre` affiche la période, l’état et l’action adaptée. `TakeAssessment` répète les contrôles côté serveur avant d’autoriser une nouvelle tentative ; après la date de clôture, aucune nouvelle tentative ne démarre. L’échéance de chaque remise reste visible pour l’apprenant concerné.

### Alertes de nouveaux modules et évaluations

`FormationModuleObserver` avertit les apprenants quand un module actif est créé ou activé dans une formation publiée. Le service cible les inscriptions qui donnent actuellement accès au cours, puis écarte les personnes qui ne peuvent pas encore ouvrir le module à cause d’un achat requis ou d’un prérequis non terminé. Le lien de la notification ouvre `/formations/{slug}/apprendre` en sélectionnant le module concerné.

Les évaluations sont notifiées à leur ouverture selon les règles décrites dans [la documentation des évaluations](#evaluations-questionnaires). Les deux types d’alertes utilisent `LearningActivityAvailable`, sont enregistrés dans les notifications Laravel et peuvent être diffusés en temps réel. La notification respecte les préférences d’application de sa catégorie : **Annonces** pour un module et **Évaluations** pour un examen ou un exercice.

Après déploiement, appliquer la migration qui ajoute `assessments.availability_notified_at`, puis laisser le planificateur Laravel actif chaque minute et le worker de file d’attente en marche :

```powershell
php artisan migrate --no-interaction
php artisan schedule:work
php artisan queue:work
```

| Fichier | Rôle |
| --- | --- |
| `app/Observers/FormationModuleObserver.php` | Détecte la création et l’activation des modules |
| `app/Observers/AssessmentObserver.php` | Détecte la création et les changements de disponibilité des évaluations |
| `app/Services/LearningActivityNotificationService.php` | Filtre les apprenants selon leurs droits effectifs |
| `app/Notifications/LearningActivityAvailable.php` | Définit les données et canaux des alertes pédagogiques |
| `app/Console/Commands/SendAvailableLearningActivityNotifications.php` | Envoie l’alerte à l’ouverture d’une évaluation programmée |
| `routes/console.php` | Planifie la vérification des ouvertures chaque minute |

### Vérification après modification

Après une modification du formulaire Filament ou des composants de présentation, compiler les vues Blade :

```powershell
php artisan view:cache --no-interaction
```

Vérifier ensuite les trois parcours avec une formation en ligne, une formation gratuite et une formation en présentiel : la page publique doit rester un aperçu, `/apprendre` doit afficher les leçons complètes uniquement à un utilisateur autorisé, et l’évaluation en présentiel doit respecter ses dates et l’inscription active.

# Questions et évaluations

### Introduction

Les évaluations Gaudev utilisent des questions rattachées à une évaluation et des réponses rattachées à une tentative. Le formateur configure les questions dans Filament. Le composant Livewire de passation valide et sauvegarde les réponses, puis calcule le résultat à la soumission.

Cette évolution ajoute les choix multiples, les justifications facultatives ou obligatoires et leur restitution dans le détail des résultats. Les questions à réponse rédigée et l’éditeur de code restent disponibles.

Elle ajoute aussi une fenêtre d’ouverture et de clôture aux évaluations. Les dates des évaluations de formations en présentiel sont gérées dans Filament et leur passation a lieu en ligne dans l’espace d’apprentissage.

### Types de questions

Le champ `assessment_questions.type` prend en charge :

- `multiple_choice` : choix parmi des options préparées par le formateur ;
- `text` : réponse rédigée par l’apprenant ;
- `code_editor` : réponse produite dans l’éditeur de code.

Les anciens alias `qcm` et `code` sont normalisés par le modèle `AssessmentQuestion`.

### Nombre de tentatives

Une évaluation de formation permet au plus deux tentatives par apprenant. Une configuration inférieure à deux reste possible; une valeur supérieure ne dépasse pas la limite serveur de deux. La migration `2026_12_15_175658_enforce_two_attempts_for_assessments` met le défaut à deux et plafonne les évaluations déjà configurées au-dessus.

Chaque tentative commencée compte, y compris si elle est interrompue puis finalisée par échéance ou inactivité. Après la deuxième soumission, le résultat reste consultable mais une nouvelle tentative n’est pas créée. Pour une difficulté ou une demande de revue, l’apprenant doit contacter son formateur ou le support; il ne peut pas contourner la limite en rechargeant la page.

### Configuration dans Filament

Dans une fiche d’évaluation, l’onglet **Questions** contient un formulaire répétable. Une question à choix propose les options et un indicateur pour autoriser plusieurs réponses correctes. Le formateur doit cocher l’ensemble des options correctes.

Pour tous les types de questions, le formateur peut activer **Demander une justification**. Le champ associé permet ensuite de choisir si cette justification est obligatoire. La règle métier du modèle désactive automatiquement l’obligation lorsque la justification est désactivée, et désactive le choix multiple pour les questions qui ne sont pas des QCM.

Le formulaire autonome de questions reprend les mêmes paramètres. Les options QCM continuent d’être gérées par la relation `AssessmentQuestion::options()` et par le formulaire répétable de la fiche d’évaluation.

### Stockage des réponses

`UserAssessmentAnswer` conserve la réponse principale dans `answer_text` et l’explication dans `justification_text`.

- Un choix unique conserve l’identifiant de l’option dans `answer_text`.
- Plusieurs choix conservent une liste JSON d’identifiants d’options dans `answer_text`.
- Une réponse rédigée est conservée comme texte brut.
- Le code soumis est lié à son enregistrement `CodeSubmission` comme auparavant.
- La justification est conservée dans `justification_text` et ne participe pas au calcul automatique de la note.

La migration `2026_12_12_183528_add_choice_and_justification_fields_to_assessments_tables` ajoute les trois indicateurs de configuration à `assessment_questions` et le texte de justification à `user_assessment_answers`. Les valeurs par défaut gardent le comportement existant pour les questions déjà enregistrées.

### Validation et correction

Le composant `App\Livewire\Assessments\TakeAssessment` valide côté serveur que chaque identifiant d’option appartient bien à la question. Pour un QCM à sélection multiple, la réponse est correcte si l’ensemble sélectionné correspond exactement à l’ensemble des options déclarées correctes. Sélectionner seulement une partie des bonnes réponses ou ajouter une mauvaise option ne donne pas les points.

Les justifications obligatoires sont validées avant la soumission normale. Le système conserve la réponse et la justification séparément. Le détail du résultat affiche les libellés des options choisies et la justification enregistrée.

### Fin automatique d’une tentative

Le compte à rebours demande la soumission lorsque le temps atteint zéro. Le serveur vérifie aussi l’échéance lors du chargement de la page : une tentative déjà expirée est finalisée même si le navigateur n’a pas exécuté le compte à rebours.

#### Rappels de temps pendant l’évaluation

Pour les évaluations chronométrées, la vue Livewire affiche un rappel temporaire centré en haut de l’écran lorsque le temps passe sous les seuils de 10 minutes, 5 minutes, 1 minute et 30 secondes. Le rappel disparaît après 6,5 secondes, peut être fermé immédiatement et utilise `role="status"` avec `aria-live="polite"` pour les technologies d’assistance. Si l’apprenant ouvre une tentative déjà proche de sa limite, le premier rappel correspondant à son temps restant s’affiche dès le chargement.

Le compte à rebours et les rappels partagent la même valeur Alpine `remainingSeconds`. Chaque seuil n’est annoncé qu’une fois pendant l’affichage de la tentative. À zéro, l’intervalle s’arrête et la méthode Livewire `submit()` envoie les réponses enregistrées. Les questions laissées sans réponse sont acceptées comme telles et comptent zéro point; une justification obligatoire reste requise pour une réponse renseignée tant que l’échéance n’est pas atteinte. Après l’échéance, les réponses sauvegardées sont soumises même si une justification manque. Lors d’un départ ou d’une fermeture de page, `finishOnLeave()` arrête aussi l’intervalle et le délai de fermeture du rappel pour éviter de conserver des minuteries côté navigateur.

Quand l’apprenant quitte l’évaluation avec la navigation Livewire ou ferme/recharge l’onglet, le navigateur envoie une requête de fermeture en arrière-plan. La route `assessments.finish-on-leave` exige une session authentifiée, vérifie que la tentative appartient à l’utilisateur, applique une limite de débit et utilise une transaction avec verrouillage. Elle complète les réponses manquantes, corrige les choix et réponses acceptées, conserve les réponses rédigées pour correction manuelle, et rend le résultat accessible lors du prochain affichage de l’évaluation.

#### Soumettre manuellement

Le bouton final ouvre la fenêtre de confirmation commune. Elle reçoit l’identifiant Livewire exact du composant `TakeAssessment`, récupère son proxy public `component.$wire`, puis appelle `submit()` avec l’API Livewire 4 `component.$wire.$call(method, ...params)`. L’objet interne renvoyé par `Livewire.find(id)` n’expose pas les actions serveur directement : appeler `component[method]()` faisait donc échouer la confirmation avant l’envoi. Si le composant ou l’API d’action est introuvable, la fenêtre reste ouverte et affiche une erreur; l’exception est aussi inscrite dans la console pour faciliter le diagnostic. La fenêtre ne se ferme qu’après la résolution réussie de l’action. L’examen et l’exercice de module utilisent le même composant et le même chemin d’envoi.

##### Dépannage du bouton « Soumettre l’évaluation »

Les pages d’examen et d’exercice utilisent le composant `App\Livewire\Assessments\TakeAssessment`. Leur bouton final transmet l’identifiant de cette instance à `resources/views/components/confirm-modal.blade.php`. Le composant partagé lance ensuite `submit()` par `$wire.$call`, API publique de l’objet proxy Livewire. Ne pas appeler l’action sur le résultat direct de `Livewire.find()` : il s’agit de l’objet interne du composant, pas de son proxy d’actions.

Après une confirmation, la fenêtre attend la fin de l’action avant de se fermer. Les questions sans réponse ne bloquent pas l’envoi : elles sont enregistrées sans réponse et reçoivent zéro point. Une justification obligatoire demeure contrôlée pour toute réponse fournie, sauf lorsque le temps est écoulé. Une fois l’envoi enregistré, `TakeAssessment::submit()` revient sur la route de l’évaluation, qui affiche alors le résultat. Si une requête est répétée après la soumission, le composant affiche directement ce résultat au lieu de renvoyer l’apprenant au tableau de bord. En cas de problème JavaScript, consulter la console du navigateur pour l’entrée `Gaudev confirmation action failed` et le panneau réseau pour la réponse Livewire. Ce diagnostic s’applique aux deux routes `/assessments/{assessment}/take`, qu’il s’agisse d’un examen ou d’une évaluation de module.

### Fenêtre d’accès et formations en présentiel

Les champs `assessments.opens_at` et `assessments.closes_at` forment une période d’accès. Ils sont modifiables dans Filament, ressource **Évaluations**, onglet **Détails**. La fermeture doit être postérieure à l’ouverture.

Pour une formation en présentiel, les deux dates sont obligatoires dans le formulaire Filament. Les anciennes évaluations en présentiel sans dates sont considérées comme « dates à définir » et restent fermées jusqu’à ce qu’un responsable les programme. Les évaluations des formations en ligne peuvent conserver les deux champs vides, ou choisir une période facultative.

La période s’applique à toute tentative :

- avant `opens_at`, une nouvelle tentative ne peut pas être créée;
- entre l’ouverture et la clôture, un apprenant admissible peut commencer;
- pour une évaluation en présentiel, l’apprenant doit aussi avoir une inscription approuvée qui lui donne encore accès à la formation. Un abonnement Premium seul ne remplace pas cette inscription;
- la route de passation vérifie à nouveau l’inscription, y compris pour une tentative existante; un abonnement Premium seul ne contourne donc pas la liste des participants;
- à `closes_at`, aucune nouvelle tentative ne démarre. Une tentative déjà commencée est soumise automatiquement avec ses réponses sauvegardées, même si sa durée individuelle n’est pas encore écoulée;
- si l’évaluation a aussi une durée en minutes, le compte à rebours prend la première échéance atteinte entre cette durée et `closes_at`;
- les tentatives déjà terminées et leurs résultats restent consultables après la clôture; les nouvelles reprises restent interdites.

Le fil de `/formations/{slug}/apprendre` affiche l’état de l’évaluation : date d’ouverture, date limite, clôture ou dates à définir. Pour une évaluation en présentiel, seules les personnes disposant d’une inscription active la voient dans la liste. L’URL de passation vérifie les mêmes règles côté serveur : masquer un bouton dans l’interface ne suffit pas à obtenir l’accès. Les tentatives en cours affichent « Reprendre », les copies en attente de correction « Voir la correction », et les résultats publiés leur action adaptée.

Les règles sont centralisées dans `Assessment::availabilityState()`, `Assessment::isAvailableFor()` et `Assessment::hasActiveParticipant()`. `TakeAssessment` les applique lors de la création d’une tentative et finalise une tentative en cours à la date de clôture. Les réponses envoyées après la date limite déclenchent cette soumission et ne sont pas enregistrées comme une nouvelle réponse.

#### Départ, interruption et expiration côté serveur

Une tentative est finalisée au premier de ces événements : envoi volontaire, échéance individuelle, date de clôture, départ détecté de la page ou inactivité prolongée. Les réponses et justifications sont enregistrées à chaque modification Livewire; les réponses enregistrées sont donc utilisées si la tentative est finalisée sans clic sur **Soumettre**.

`TakeAssessment` envoie une finalisation immédiate lorsque le navigateur quitte la page ou la passe en arrière-plan. La requête utilise `sendBeacon`, avec `fetch` en repli. Comme le navigateur peut être fermé ou hors ligne avant d’envoyer cette requête, la page envoie aussi un heartbeat Livewire toutes les 30 secondes lorsqu’elle est visible. La colonne `user_assessment_attempts.last_activity_at` stocke cette présence; le serveur réactualise également cette date à chaque requête Livewire de la tentative.

La commande `app:finalize-expired-assessment-attempts` s’exécute chaque minute. Elle finalise les tentatives dont la date de clôture ou la durée est dépassée, ainsi que les sessions sans heartbeat depuis deux minutes. Avant de finaliser, `FinalizeAssessmentAttempt` verrouille la tentative et revérifie qu’elle est encore échue ou inactive; un heartbeat concurrent empêche donc une clôture obsolète. Si l’apprenant revient après la finalisation, la page affiche les résultats enregistrés au lieu de reprendre l’épreuve.

Cette reprise serveur requiert le planificateur Laravel actif chaque minute. En local :

```powershell
php artisan schedule:work
```

En production, configurer le cron Laravel habituel (`php artisan schedule:run` chaque minute). Les notifications et corrections asynchrones continuent d’utiliser le worker de file d’attente déjà requis par l’application.

| Fichier | Rôle |
| --- | --- |
| `app/Livewire/Assessments/TakeAssessment.php` | Heartbeat, vérification de session inactive et synchronisation de l’activité |
| `resources/views/livewire/assessments/take-assessment.blade.php` | Heartbeat visible et finalisation à la sortie ou au masquage de la page |
| `app/Actions/Assessments/FinalizeAssessmentAttempt.php` | Enregistre les réponses restantes et ferme la tentative sous verrou transactionnel |
| `app/Console/Commands/FinalizeExpiredAssessmentAttempts.php` | Repère les tentatives dont le délai est dépassé ou la session abandonnée |
| `database/migrations/2026_12_13_174434_add_last_activity_at_to_user_assessment_attempts_table.php` | Enregistre et indexe le heartbeat serveur |
| `routes/console.php` | Planifie la finalisation chaque minute |

#### Notifications d’ouverture des évaluations

Lorsqu’une évaluation devient disponible, les apprenants admissibles reçoivent une notification dans l’application et, si Echo/Reverb est configuré, en temps réel. Pour une évaluation planifiée, `AssessmentObserver` réagit à sa création ou à la modification de son état et de ses dates. Si elle est encore à venir, `SendAvailableLearningActivityNotifications` la détecte à son ouverture; la commande est planifiée chaque minute et ne traite que les fenêtres non clôturées. Les évaluations en présentiel sans date de clôture sont ignorées tant qu’elles ne sont pas correctement programmées.

Les destinataires sont les comptes actifs dont l’adresse e-mail est vérifiée et qui disposent de l’accès requis. Une évaluation d’admission cible les inscriptions en attente ou sur liste d’attente. Les autres évaluations ciblent les inscriptions qui donnent accès à la formation; les évaluations en présentiel restent limitées aux participants inscrits. Un module lié doit être accessible et ses prérequis doivent être satisfaits. Les préférences d’application de la catégorie **Évaluations** sont respectées.

`availability_notified_at` rend l’envoi planifié idempotent : après l’envoi du lot, une nouvelle exécution ne renvoie pas la même alerte. Les modifications de dates ou d’activation réinitialisent ce marqueur pour permettre une nouvelle publication de disponibilité. L’alerte apparaît dans le toast du tableau de bord; la fermeture la réduit en bouton flottant, et la consultation du détail marque la notification comme lue et retire ce rappel.

| Fichier | Rôle |
| --- | --- |
| `app/Observers/AssessmentObserver.php` | Déclenche les notifications lors de la création ou d’un changement d’activation ou de dates |
| `app/Services/LearningActivityNotificationService.php` | Vérifie la disponibilité, les inscriptions, les prérequis et les droits des destinataires |
| `app/Notifications/LearningActivityAvailable.php` | Transporte l’alerte via les canaux base de données et diffusion |
| `app/Console/Commands/SendAvailableLearningActivityNotifications.php` | Repère les évaluations planifiées qui viennent de s’ouvrir |
| `database/migrations/2026_12_13_054350_add_availability_notified_at_to_assessments_table.php` | Ajoute le marqueur d’envoi idempotent |
| `resources/views/components/live-notification-alert.blade.php` | Toast, réduction persistante et accès au détail |

La commande est enregistrée dans `routes/console.php`. Le planificateur Laravel doit tourner chaque minute et un worker doit traiter la file pour recevoir les notifications en temps réel. Sans transport de diffusion, l’alerte reste consultable dans les notifications enregistrées en base.

#### Organisation de l’espace `/apprendre`

Le contenu complet du cours reste dans `resources/views/pages/formations/⚡learn.blade.php`, après l’inscription et le contrôle d’accès. Le programme sert à choisir une leçon; il ne remplace pas le contenu de cette page. L’en-tête affiche la progression et propose un mode focus qui masque le sommaire sur grand écran.

La leçon regroupe ses informations dans des onglets : aperçu et objectifs, cours et résumé, remise de projet, notes personnelles, ressources de la formation et discussion du module. La section d’évaluation reste distincte sous la leçon pour rendre visibles les dates, le statut et l’action suivante sans mélanger le sujet du cours avec l’examen. La liste récupère les évaluations des modules et celles rattachées directement à la formation; elle ne présente une évaluation en présentiel qu’aux membres inscrits qui ont encore accès à la formation.

Dans Filament, ouvrir **Évaluations → modifier → Détails**, sélectionner la formation ou son module et définir l’ouverture ainsi que la clôture. Le formulaire détermine aussi la formation depuis le module sélectionné. Pour les formations en présentiel, ces deux champs sont requis; pour les autres modes, ils restent facultatifs. Une date de clôture doit être postérieure à l’ouverture.

#### Déploiement

Après publication du code, exécuter la migration qui ajoute `opens_at` et `closes_at` :

```powershell
php artisan migrate --no-interaction
```

Ensuite, ouvrir **Filament → Évaluations**, renseigner une ouverture et une clôture pour chaque évaluation de formation en présentiel, puis vérifier les dates et les inscriptions concernées avant la session. La migration est additive; le retour arrière supprime ces deux champs et donc les dates configurées.

L’envoi déclenché par le navigateur est une requête « best effort » : le navigateur peut être fermé brutalement ou hors connexion avant de l’envoyer. La limite de temps est donc aussi appliquée côté serveur au prochain chargement.

### Mise à jour de la base

Après déploiement du code, appliquer la migration Laravel :

```powershell
php artisan migrate --no-interaction
```

Les questions existantes obtiennent `false` pour les nouvelles options. Elles restent donc en choix unique sans justification jusqu’à ce qu’un formateur les modifie.

### Fichiers principaux

- `app/Models/AssessmentQuestion.php` : types, attributs configurables et invariants du modèle.
- `app/Models/Assessment.php` : dates, validation de la fenêtre et admissibilité de l’apprenant.
- `app/Models/UserAssessmentAnswer.php` : attributs de réponse et de justification.
- `app/Livewire/Assessments/TakeAssessment.php` : sauvegarde, validation et correction automatique.
- `app/Filament/Resources/Assessments/Schemas/AssessmentForm.php` : gestion de l’ouverture et de la clôture dans Filament.
- `resources/views/pages/formations/⚡learn.blade.php` : affichage des évaluations et de leur état dans l’espace apprenant.
- `app/Actions/Assessments/FinalizeAssessmentAttempt.php` : finalisation transactionnelle d’une tentative interrompue.
- `app/Http/Controllers/Assessments/FinishAssessmentAttemptController.php` : autorisation de la requête de fermeture.
- `app/Filament/Resources/Assessments/Schemas/AssessmentForm.php` : configuration des questions dans une évaluation.
- `app/Filament/Resources/AssessmentQuestions/Schemas/AssessmentQuestionForm.php` : configuration d’une question autonome.
- `resources/views/livewire/assessments/take-assessment.blade.php` : saisie des réponses, compte à rebours, rappels de temps et détail du résultat.

### Vérifications de la tranche de rappels

- Compilation des vues avec `php artisan view:cache --no-interaction`.
- Le rappel est rendu uniquement pour une tentative chronométrée.
- Les seuils de 10 minutes, 5 minutes, 1 minute et 30 secondes sont gérés côté client depuis le temps restant calculé côté serveur.
- Le même compte à rebours déclenche la soumission lorsque le temps atteint zéro.
- La compilation des vues passe après l’ajout de l’état des fenêtres programmées dans `/apprendre`.

# Bilan pédagogique et recommandations de la galerie

### Bilan automatique des évaluations

Lorsqu’une tentative d’évaluation de module ou d’examen final est corrigée, GauDev enregistre un bilan pédagogique dans `user_assessment_attempts.automated_feedback`. Le bilan est distinct du champ `feedback`, réservé au commentaire manuel du formateur. Les tests d’admission et les évaluations de concours ne reçoivent pas ce bilan.

`App\Actions\Assessments\BuildAssessmentFeedback` construit le bilan à partir du résultat et du contexte de la tentative :

- titre de l’évaluation, de la formation et du module lorsqu’ils existent ;
- score obtenu et seuil de réussite ;
- nombre de réponses correctes lorsque toutes les réponses sont corrigées ;
- jusqu’à trois questions à retravailler pour un résultat insuffisant ;
- prochaine étape adaptée à la réussite, au type d’évaluation et au nombre de tentatives restantes.

Un résultat réussi produit un message de félicitations adapté au score. En cas d’échec, le message indique l’écart au seuil et les possibilités de reprise. Le bilan apparaît dans le résultat de l’évaluation et dans le détail de la notification. La notification reprend aussi le commentaire manuel lorsqu’il existe et le présente séparément.

Les anciennes tentatives corrigées sans bilan enregistré peuvent le calculer à l’affichage du résultat. Le champ étant persistant, les tentatives corrigées après la mise à jour le conservent pour les consultations suivantes.

#### Mise à jour de la base

Après déploiement, appliquer la migration qui ajoute la colonne JSON nullable :

```powershell
php artisan migrate --no-interaction
```

La migration est `database/migrations/2026_12_18_114501_add_automated_feedback_to_user_assessment_attempts_table.php`.

### Galerie et recommandations

La galerie rassemble projets, formations, articles et services. Pour un utilisateur connecté, `App\Actions\Recommendations\BuildLearningRecommendations` classe les contenus selon ses compétences et intérêts, sa progression et ses contenus favoris. Les services sont évalués à partir de leur titre, de leurs expertises et de leur contenu. La galerie alterne les catégories recommandées et explique les suggestions personnalisées avec un motif associé.

Quand aucun signal personnalisé n’est disponible, la galerie répartit les contenus récents entre les catégories disponibles. Le filtre **Recommandé pour vous** permet de retrouver ce classement; les filtres de type, la recherche et le tri restent utilisables.

La liste s’affiche par groupes de neuf cartes. **Voir plus** demande le groupe suivant sans recharger la page. Le compteur est protégé côté serveur avec `#[Locked]`; le nombre demandé augmente uniquement par l’action Livewire `showMore()`. À chaque recherche, changement de type ou de tri, l’affichage revient au premier groupe. Les cartes qui entrent dans la page utilisent une animation légère, désactivée lorsque le navigateur préfère réduire les mouvements.

### Fichiers principaux

- `app/Actions/Assessments/BuildAssessmentFeedback.php` : contenu du bilan de résultat.
- `app/Observers/UserAssessmentAttemptObserver.php` : enregistrement du bilan lors de la correction.
- `app/Notifications/AssessmentAttemptReviewed.php` : bilan et commentaire manuel dans les notifications.
- `resources/views/livewire/assessments/take-assessment.blade.php` : affichage du bilan, des réponses et du commentaire du formateur.
- `app/Actions/Recommendations/BuildLearningRecommendations.php` : classement des recommandations pour l’apprenant.
- `resources/views/pages/site/⚡gallery.blade.php` : filtres, suggestions et affichage progressif de la galerie.
- `resources/css/app.css` : animation d’apparition des cartes de la galerie.

# Catalogue pédagogique et FAQ fournis par les seeders

### Introduction

Les seeders fournissent maintenant un catalogue pédagogique cohérent avec les parcours d’apprentissage de Gaudev. Chaque formation publiée possède des objectifs, des prérequis, une durée, une audience, un projet de synthèse et un programme séquencé. Les formations demandées sont gratuites, en ligne et ouvertes aux inscriptions dans les données de démonstration.

Chaque module contient un exercice évalué de 10 questions et un projet pratique avec consignes et barème. Chaque formation possède aussi un examen final de 20 questions, réparties entre les modules du parcours. Les formations gardent le contrôle d’accès, les inscriptions, les prérequis et la remise de projets de la plateforme.

### Catalogue couvert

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

### Organisation d’un parcours

Les parcours Laravel, Filament et Tailwind conservent leurs cinq modules existants. Les autres nouveaux domaines proposent quatre modules progressifs, du cadrage ou des bases jusqu’à une réalisation de synthèse.

Pour chaque module, le seeder crée ou actualise :

1. un module avec sa description, ses objectifs et son prérequis de progression ;
2. un exercice évalué de 10 questions à choix multiples ;
3. un projet pratique obligatoire avec consignes, échéance pédagogique et barème.

Pour chaque formation, l’examen final contient 20 questions et couvre plusieurs modules. Les questions de module reprennent les notions ciblées du parcours et complètent les objectifs, le livrable et les critères de validation. Le seuil de réussite est fixé à 70 %, avec 20 minutes pour l’exercice de module et 45 minutes pour l’examen final.

Les exercices sont des évaluations de type `quiz` dans le modèle `Assessment`, car c’est le type déjà utilisé par la passation automatique. Le projet pratique est un `ModuleProject` distinct et conserve la remise et la correction du formateur.

### Rôle des classes de seeder

#### `FormationCategorySeeder`

Crée les catégories nécessaires au catalogue, dont une catégorie dédiée à l’intelligence artificielle. Chaque catégorie est identifiée par son slug afin de pouvoir être actualisée sans doublon.

#### `FormationSeeder`

Crée ou actualise les fiches de formation : titre, slug, résumé, niveau, durée, prix, capacité, public visé, prérequis, compétences, dates et contenu éditorial. Les 18 parcours demandés sont gratuits. Les dates de démonstration sont recalculées au moment du seeding pour garder les formations d’exemple ouvertes.

Un utilisateur doit déjà exister, car `Formation.user_id` désigne le responsable de la formation. Le seeder utilise le premier utilisateur existant et s’arrête avec un avertissement si aucune catégorie ou aucun utilisateur n’est disponible.

#### `FormationModuleSeeder`

Définit le programme détaillé des parcours. Il crée les modules dans leur ordre, relie chaque module au précédent comme prérequis et attache un projet pratique obligatoire à chacun. Chaque projet comprend un objectif, une description, un délai pédagogique et un barème.

#### `FormationAssessmentSeeder`

Crée ou actualise une évaluation de module par module ainsi qu’un examen final par formation. Les questions et options sont mises à jour à partir de leur ordre dans l’évaluation, ce qui rend le seeder relançable sans créer de nouvelles évaluations à chaque passage. Les choix ont un ordre stable et la bonne réponse n’est pas systématiquement en première position. Leur identifiant reste inchangé lors des mises à jour afin de préserver les réponses des anciennes tentatives.

Pour l’examen final, les questions sont prises à tour de rôle dans les banques de chaque module. Cela répartit les 20 questions sur l’ensemble du parcours, même lorsque la formation contient quatre ou cinq modules.

#### `FaqSeeder`

Actualise les FAQ existantes et ajoute des réponses sur les inscriptions gratuites, l’accès aux leçons, les projets, les examens, les certificats, la communauté, les groupes, les événements et l’assistance. Les lignes sont identifiées par leur question et portent un ordre stable. L’adresse de contact utilisée est `gauthierlobanga914@gmail.com`.

#### Ordre d’orchestration

Le seeder principal doit créer les catégories, les formations, les modules puis les évaluations, dans cet ordre. Cet ordre satisfait les clés étrangères et permet de créer des parcours complets. Le seeder FAQ peut être lancé séparément et se relance sans doublon.

### Exécuter le catalogue

Sur une base vide, définir d’abord les variables de bootstrap dans le `.env` du serveur (ne pas les committer) :

```dotenv
GAUDEV_ADMIN_NAME="Administrateur GauDev"
GAUDEV_ADMIN_EMAIL="votre-adresse-administrateur@example.com"
GAUDEV_ADMIN_PASSWORD="replace-with-a-unique-secret"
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

### Formation complète MySQL 8 — LMD, LCT et LCD

Le seeder `Mysql8CompleteFormationSeeder` crée un parcours de neuf modules. Chaque module reçoit le contenu de cours, un quiz de dix questions et un projet avec consignes; l’examen final comporte vingt questions. Les modules portant sur les transactions et la concurrence LCT, ainsi que le module de gestion des comptes et privilèges LCD, sont marqués payants. Les prix fournis sont en USD.

Le seeder a besoin de la catégorie `bases-de-donnees` et d’au moins un utilisateur auteur. `DatabaseSeeder` crée ces prérequis avant de l’appeler. Pour actualiser uniquement le parcours MySQL sur une base déjà préparée, exécuter :

```powershell
php artisan db:seed --class=Mysql8CompleteFormationSeeder --no-interaction
```

Pour une base locale de démonstration fraîche, appliquer les migrations et exécuter `DatabaseSeeder` comme décrit plus haut. Le seeder utilise des identifiants stables pour actualiser les modules et évaluations à chaque relance sans ajouter de doublons. Les détails opérationnels de la livraison sont dans [Améliorations de la plateforme — décembre 2026](#ameliorations-plateforme-decembre-2026).

# Inscriptions et références de paiement des formations

Cette note décrit le paiement d’une inscription à une formation et la protection qui empêche de réutiliser une même référence de transaction pour plusieurs inscriptions.

### Parcours concerné

Le formulaire de paiement est géré par le composant Volt `resources/views/pages/⚡billing.blade.php`, sur la page **Paiements & Factures** (`/dashboard/paiements`). L’action `submitUnifiedPayment()` valide le mode et les coordonnées de paiement, puis met à jour l’inscription dans une transaction SQL. La référence est demandée pour les paiements Mobile Money et virement; Stripe et un coupon qui ramène le montant à zéro n’exigent pas de référence manuelle.

La règle d’unicité porte sur les inscriptions aux formations (`FormationRegistration`). Les achats individuels de modules utilisent un autre modèle et ne sont pas inclus dans cette contrainte.

### Achat d’un module dans une formation gratuite

Lorsqu’une formation reste gratuite au niveau global mais qu’un module possède `is_paid=true` et un prix positif, l’accès à ce module passe par `FormationModulePurchase`. L’utilisateur doit d’abord avoir une inscription approuvée et un paiement global gratuit valide pour la formation.

Depuis la page publique ou l’espace d’apprentissage, le bouton d’achat ouvre `showModulePurchaseModal`. Après acceptation des conditions, la demande vérifie les prérequis, conserve le montant et la devise du module, crée un achat `pending`, puis redirige l’apprenant vers **Paiements & Factures**. Il choisit Mobile Money, virement bancaire ou Stripe si Stripe est configuré. Une référence est demandée pour Mobile Money et virement, mais pas pour Stripe ni pour un coupon qui ramène le montant à zéro. Les paiements manuels notifient l’apprenant et l’équipe administrative et restent en attente de validation ; Stripe confirmé ou un coupon de 100 % peut régler l’achat automatiquement. Après paiement, `Formation::canAccessModuleContent()` autorise l’accès au contenu du module.

Le champ `payment_instructions` de la formation n’est pas nécessaire pour acheter un module : les moyens et les instructions de paiement sont gérés par le checkout commun.

### Normalisation de la référence

Avant comparaison et enregistrement, `FormationRegistration::normalizePaymentReference()` retire les espaces en début et fin, transforme une valeur vide en `null` et convertit les caractères en majuscules. Ainsi, `mp261205.9981`, `MP261205.9981` et `MP261205.9981` représentent la même référence.

`FormationRegistration::paymentReferenceFingerprint()` calcule un SHA-256 de cette valeur normalisée. Le modèle renseigne automatiquement `payment_reference_fingerprint` lorsqu’un enregistrement modifie `payment_reference`. Le texte original normalisé reste stocké dans `payment_reference` pour l’examen par l’équipe financière.

### Contrôle avant et pendant l’enregistrement

`FormationRegistration::paymentReferenceIsUsed()` vérifie la référence dans toutes les inscriptions, y compris celles qui ont été supprimées logiquement (`withTrashed()`). Lors de la modification d’un paiement existant, l’identifiant de cette inscription est exclu; cela autorise son propriétaire à corriger ou représenter sa propre référence sans fausse alerte.

La page de paiement effectue ce contrôle pendant la validation Livewire et affiche une erreur sur le champ si la référence est déjà prise. Cette première vérification donne un retour rapide, mais deux paiements simultanés pourraient tous deux passer la validation avant l’écriture. L’index SQL unique `formation_registrations_payment_reference_fingerprint_unique` constitue donc la protection finale contre cette course. L’exception de contrainte est convertie en la même erreur de validation, au lieu d’un écran 500.

### Migration et références déjà présentes

La migration `2026_12_12_091330_add_unique_payment_reference_fingerprint_to_formation_registrations_table` ajoute le fingerprint nullable, calcule les empreintes non ambiguës puis crée l’index unique.

Avant le déploiement, si plusieurs inscriptions historiques ont la même référence après normalisation, la migration laisse leur fingerprint à `null` pour ne supprimer ni modifier les paiements existants. Elles restent toutefois réservées : `paymentReferenceIsUsed()` compare aussi directement la référence historique avec `LOWER(TRIM(payment_reference))`, ce qui bloque toute nouvelle utilisation de ces valeurs. Les empreintes nulles sont permises en plusieurs exemplaires par MySQL, tandis que toute nouvelle référence non vide reçoit son empreinte avant sauvegarde.

Appliquer et vérifier la migration dans la base réellement utilisée par l’application :

```powershell
php artisan migrate --no-interaction
php artisan migrate:status --no-interaction
```

La table `formation_registrations` doit contenir la colonne `payment_reference_fingerprint` et l’index unique `formation_registrations_payment_reference_fingerprint_unique`.

### Fichiers et responsabilités

| Fichier | Responsabilité |
| --- | --- |
| `app/Models/FormationRegistration.php` | Normalisation, empreinte SHA-256, contrôle des références déjà utilisées et mise à jour automatique du fingerprint |
| `resources/views/pages/⚡billing.blade.php` | Validation Livewire, exclusion de l’inscription en cours, transaction et conversion d’une collision SQL en erreur de formulaire |
| `database/migrations/2026_12_12_091330_add_unique_payment_reference_fingerprint_to_formation_registrations_table.php` | Ajout du champ, traitement prudent des anciennes valeurs et index unique |

### Dépannage

Si le formulaire affiche « Cette référence de transaction a déjà été utilisée pour une autre inscription », choisir une référence de transaction distincte et vérifier le reçu du fournisseur de paiement. Si une erreur SQL mentionne `formation_registrations_payment_reference_fingerprint_unique`, vérifier que le code du modèle renseigne le fingerprint et que cette migration a été appliquée dans la même base que celle du serveur web. Ne pas retirer l’index unique : le contrôle de formulaire seul ne protège pas les paiements simultanés.

# Fonctionnalités Campus, LMS et conversation GauDev

### Public

Ce guide décrit les fonctionnalités ajoutées à la plateforme GauDev pour les apprenants, formateurs, responsables, administrateurs, employeurs et visiteurs. Il explique où les utiliser, dans quel ordre, quelles données sont enregistrées et quelles intégrations externes restent à configurer.

### 1. Parcours d’apprentissage

#### Chapitres et leçons

Les formations utilisent maintenant une structure en trois niveaux :

1. formation;
2. chapitre;
3. leçon.

Les chapitres sont enregistrés dans `formation_chapters`. Chaque chapitre peut être rattaché à une formation ou à un module. Les leçons sont enregistrées dans `formation_lessons` et peuvent contenir :

- un titre;
- un résumé;
- du contenu riche;
- une URL vidéo;
- une durée;
- une transcription;
- des sous-titres;
- des liens de téléchargement;
- une option de contenu gratuit à la prévisualisation;
- un état publié ou suspendu.

Pour créer un chapitre :

1. Ouvrir Filament.
2. Ouvrir **Formations**, puis sélectionner la formation.
3. Ajouter ou modifier les données de chapitre dans l’interface administrée.
4. Affecter le chapitre à toute la formation ou à un module précis.
5. Définir son ordre de présentation.
6. Le publier après vérification.

Pour ajouter une leçon :

1. Choisir le chapitre concerné.
2. Saisir son titre et son slug.
3. Ajouter le résumé affiché dans la liste.
4. Ajouter le contenu riche ou la vidéo.
5. Indiquer la durée en secondes lorsque possible.
6. Ajouter un fichier de transcription ou de sous-titres si disponible.
7. Définir les liens de téléchargement autorisés.
8. Activer la prévisualisation uniquement pour une leçon volontairement gratuite.
9. Publier la leçon.

Dans l’espace d’apprentissage, les apprenants voient les chapitres rattachés à leur module et peuvent ouvrir une leçon avec un clic.

#### Progression vidéo

La position du lecteur est enregistrée dans `formation_lesson_progress`.

Le système conserve :

- la durée du média;
- la position exacte en secondes;
- le pourcentage de progression;
- la date de début;
- la dernière consultation;
- la date de fin lorsque environ 90 % du média est atteint.

Pour l’apprenant :

1. Ouvrir une formation autorisée.
2. Choisir un module.
3. Ouvrir une leçon.
4. Lire la vidéo.
5. Fermer la page ou changer de leçon.
6. Revenir sur la leçon : la position est restaurée.

Un changement de position inférieur à la durée enregistrée ne termine pas la leçon. Une progression d’au moins 90 % est considérée comme terminée.

#### Signets et notes

Les signets sont conservés dans `formation_lesson_bookmarks`.

Depuis une leçon :

1. Lire la vidéo jusqu’au passage utile.
2. Cliquer sur l’action **Ajouter un signet**.
3. Utiliser le repère affiché au format `MM:SS`.
4. Le système restaure la position du média depuis ce repère.
5. Un autre clic sur le même repère supprime le signet.

Les notes personnelles restent liées au module ou à l’utilisateur. Elles ne sont pas visibles aux autres apprenants sauf dans les espaces explicitement configurés comme partagés.

Pour exporter les notes :

1. Ouvrir les ressources ou la zone de notes.
2. Conserver les notes personnelles dans l’application.
3. Utiliser l’export prévu par votre instance ou une sauvegarde administrateur.

L’export PDF/CSV des notes n’est pas encore proposé comme bouton public. La donnée est conservée dans la base et peut être ajoutée à un export administrateur.

#### Progression réelle

La progression principale du module reste calculée à partir des modules validés. La progression granulaire est calculée à partir des leçons. Les deux niveaux sont complémentaires :

- progression du module : jalons pédagogiques;
- progression de leçon : lecture, signets et reprise;
- progression globale : moyenne des modules terminés;
- progression financière ou enregistrée : accès réel à la formation.

#### Prévisualisation et achat

Une leçon marquée `is_preview` doit être utilisée pour le contenu visible avant inscription. Une leçon non publiée reste inaccessible. La fiche publique doit afficher :

- les objectifs;
- les prérequis;
- la certification visée;
- les conditions d’obtention;
- le format de formation;
- la durée;
- les places disponibles;
- le prix ou l’accès gratuit.

Étapes recommandées pour publier une formation :

1. Vérifier les informations d’accès.
2. Définir les modules.
3. Définir les prérequis.
4. Créer les chapitres et leçons.
5. Marquer une leçon comme aperçu.
6. Vérifier les évaluations et projets.
7. Publier la formation.
8. Tester l’accès avec un apprenant non inscrit, puis avec un apprenant inscrit.

### 2. PWA mobile

Le fichier `public/manifest.webmanifest` configure l’application installable.

Fonctionnalités disponibles :

- ajout à l’écran d’accueil;
- lancement plein écran;
- couleurs GauDev;
- raccourcis vers les formations et Campus;
- service worker;
- page hors ligne;
- mise en cache des assets publics;
- reprise réseau pour certaines opérations locales.

Sur Android ou Chrome :

1. Ouvrir GauDev sur HTTPS.
2. Ouvrir le menu du navigateur.
3. Choisir **Ajouter à l’écran d’accueil** ou **Installer l’application**.
4. Confirmer l’installation.
5. Ouvrir GauDev depuis l’écran d’accueil.

Sur iOS :

1. Ouvrir GauDev dans Safari.
2. Appuyer sur Partager.
3. Choisir **Sur l’écran d’accueil**.
4. Confirmer.

Le mode hors ligne ne télécharge pas automatiquement toutes les vidéos. Pour l’instant, les assets statiques et la page hors ligne sont mis en cache. Les vidéos, PDF et contenus privés doivent être rendus disponibles explicitement après génération d’un téléchargement officiel.

Fonctionnalités PWA actives :

- icônes 192 × 192, 512 × 512 et maskable;
- bannière d’installation Android avec `beforeinstallprompt`;
- instruction d’installation manuelle sur iOS/Safari;
- bannière de mise à jour après installation d’un nouveau service worker;
- message de reconnexion/hors ligne;
- cache séparé pour les assets statiques;
- exclusion des pages `/dashboard`, `/admin`, `/livewire`, `/api`, `/assessments` et `/paiements`;
- page hors ligne;
- gestion des notifications `push` et clic sur notification;
- reprise automatique des messages Campus conservés dans la file locale.

Le contenu pédagogique privé n’est jamais ajouté au cache navigation par défaut. Un téléchargement hors ligne doit être créé par une action autorisée et une politique explicite de conservation.

Les mises à jour du service worker doivent être déployées après un changement majeur. Le navigateur vérifie ensuite `sw.js` et rafraîchit son cache.

### 3. Cohortes

Les cohortes sont gérées par `CampusCohort` et `CampusCohortMember`.

Une cohorte contient :

- un nom;
- une année académique;
- un semestre;
- une description;
- des dates;
- un état;
- un groupe Campus optionnel;
- des responsables;
- des apprenants.

#### Pour un formateur ou responsable

1. Ouvrir `/dashboard/campus`.
2. Sélectionner l’onglet **Cohortes**.
3. Saisir le nom de la promotion.
4. Saisir l’année académique.
5. Saisir le semestre.
6. Cliquer sur **Créer**.
7. Le système ajoute le créateur comme responsable actif.
8. Ajouter les apprenants depuis la gestion liée à la cohorte.

Les rôles disponibles dans `campus_cohort_members` sont `learner` et `responsible`.

Les états possibles sont `draft`, `active`, `completed` ou `archived`. Ils doivent être appliqués comme une décision métier, pas seulement comme une couleur d’interface.

### 4. Sessions académiques

Les sessions sont enregistrées dans `campus_academic_sessions`.

Une session peut représenter :

- un cours;
- un atelier;
- une soutenance;
- un examen;
- une réunion;
- une séance de tutorat.

Elle peut être en présentiel, en ligne ou hybride.

#### Planifier une session

1. Ouvrir `/dashboard/campus`.
2. Sélectionner **Sessions**.
3. Vérifier qu’une cohorte existe.
4. Saisir le titre.
5. Saisir le lieu.
6. Saisir la date de début.
7. Saisir la date de fin.
8. Ajouter un lien de visioconférence si nécessaire.
9. Cliquer sur **Planifier**.
10. Les membres actifs de la cohorte reçoivent une ligne de présence enregistrée.

#### Utiliser une présence

Le modèle `CampusAcademicAttendance` conserve :

- le statut;
- l’heure d’enregistrement;
- la méthode de présence;
- la justification;
- la date de justification.

Les statuts sont :

- `registered`;
- `present`;
- `absent`;
- `late`;
- `excused`.

Pour marquer une présence :

1. Ouvrir la session concernée.
2. Vérifier l’identité de l’apprenant.
3. Choisir `present`, `late`, `absent` ou `excused`.
4. Ajouter une justification en cas d’absence ou de retard.
5. Verrouiller les présences après la session si nécessaire.

Les appels QR, le check-in géographique et la détection automatique d’absence sont des fondations prévues par le schéma ou à finaliser dans les écrans. Ils ne doivent pas être présentés comme actifs tant qu’un workflow serveur dédié n’a pas été ajouté.

### 5. Rendez-vous avec formateurs

Les rendez-vous utilisent `CampusMeeting`.

Fonctionnalités disponibles :

- demande de rendez-vous;
- choix en ligne, présentiel ou hybride;
- confirmation par formateur;
- lien de visioconférence;
- annulation;
- calendrier Google;
- calendrier Microsoft Outlook;
- compte rendu;
- décisions;
- tâches.

#### Demander un rendez-vous

1. Ouvrir `/dashboard/campus`.
2. Sélectionner **Soutien et rendez-vous**.
3. Choisir un formateur.
4. Saisir le motif.
5. Choisir le format.
6. Choisir une date future.
7. Ajouter un message facultatif.
8. Envoyer la demande.

Le système vérifie les plages déjà occupées avant d’accepter la demande. Une demande demandée ou confirmée bloque normalement le créneau pendant une heure par défaut.

#### Confirmer ou terminer un rendez-vous

Dans le tableau de bord formateur :

1. Sélectionner l’apprenant.
2. Sélectionner le rendez-vous.
3. Corriger l’horaire si nécessaire.
4. Ajouter le lien de visioconférence.
5. Confirmer le rendez-vous.
6. Après l’échéance, le marquer terminé.
7. Ajouter une note formateur.

Le rendez-vous ne peut pas être annulé après son passage. Il ne peut pas être confirmé dans le passé.

#### Ajouter un compte rendu

Les tables `campus_meeting_minutes` et `campus_meeting_tasks` enregistrent :

- le résumé;
- les décisions;
- les prochaines étapes;
- les responsables;
- les échéances;
- l’état de la tâche.

Étapes recommandées :

1. Terminer la séance.
2. Ajouter le compte rendu.
3. Ajouter chaque décision.
4. Assigner les tâches.
5. Définir une échéance.
6. Publier le compte rendu lorsque les parties peuvent le consulter.

### 6. Formation de leçons et évaluation

#### Pour l’apprenant

1. Ouvrir une formation inscrite.
2. Cliquer sur **Apprendre**.
3. Sélectionner un module autorisé.
4. Lire les objectifs.
5. Ouvrir les chapitres et leçons.
6. Lire ou regarder le contenu.
7. Ajouter une note personnelle.
8. Ajouter un signet.
9. Remettre un projet.
10. Réaliser les évaluations.
11. Consulter les résultats.

Un prérequis bloque automatiquement le module suivant tant que le module précédent n’est pas validé.

#### Pour le formateur

1. Configurer les modules.
2. Définir les prérequis.
3. Lier les compétences.
4. Configurer les objectifs.
5. Ajouter les vidéos.
6. Ajouter les projets.
7. Configurer les évaluations.
8. Publier uniquement lorsque l’accès est vérifié.

### 7. Évaluations professionnelles

La table `assessments` contient maintenant les options suivantes :

- questions randomisées;
- mode sécurisé;
- adaptation;
- retour arrière;
- temps par question;
- taille du pool;
- mode de feedback.

Les questions peuvent contenir :

- une compétence;
- une difficulté;
- un objectif;
- un poids.

#### Configurer une évaluation

1. Ouvrir Filament.
2. Aller dans **Évaluations**.
3. Sélectionner la formation ou le module.
4. Définir le titre.
5. Définir la durée.
6. Définir l’ouverture.
7. Définir la clôture.
8. Définir le seuil de réussite.
9. Définir le nombre de tentatives.
10. Activer la randomisation si nécessaire.
11. Activer le mode sécurisé si la formation doit limiter les changements d’onglet.
12. Définir un pool de questions.
13. Ajouter les questions.

#### Types de questions

- choix unique;
- choix multiples;
- texte rédigé;
- éditeur de code;
- justification facultative;
- justification obligatoire.

#### Passation

L’apprenant :

1. Ouvre l’évaluation autorisée.
2. Lit les consignes.
3. Répond aux questions dans l’ordre.
4. Sauvegarde automatiquement ses réponses.
5. Confirme la soumission.
6. Consulte son score.
7. Consulte le feedback publié.

Si une tentative est abandonnée ou expirée, la finalisation serveur reprend les réponses enregistrées. Le mode sécurisé peut détecter le masquage de page, mais ne constitue pas une surveillance inviolable sur tous les terminaux.

### 8. Banques de questions

`LearningQuestionBank` et `LearningQuestionBankItem` permettent de préparer plusieurs questions par compétence.

Pour utiliser une banque :

1. Créer une banque dans une formation.
2. Affecter une banque au module concerné.
3. Ajouter les questions avec `skill`, `difficulty` et `weight`.
4. Sélectionner un pool aléatoire dans l’évaluation.
5. Vérifier que les questions répondent aux objectifs.

Une banque ne remplace pas l’évaluation elle-même. Elle fournit un stock contrôlé utilisable par plusieurs tentatives.

### 9. Projets professionnels

Les projets peuvent maintenant contenir :

- des livrables obligatoires;
- une rubrique;
- une exigence de dépôt Git;
- un environnement sandbox;
- des critères de notation;
- des tentatives de soumission;
- des corrections;
- des critiques entre pairs.

#### Créer une rubrique

1. Créer `ProjectRubric`.
2. Ajouter un titre.
3. Ajouter une description.
4. Ajouter des critères.
5. Affecter une note à chaque critère.
6. Définir un ordre.
7. Affecter la rubrique au projet.

#### Pour l’apprenant

1. Ouvrir le projet pratique.
2. Lire les livrables obligatoires.
3. Ajouter l’URL du dépôt si demandée.
4. Téléverser les preuves.
5. Ajouter les notes au formateur.
6. Soumettre.
7. Attendre l’évaluation.
8. Corriger puis resoumettre si nécessaire.

#### Pour le formateur

1. Consulter les soumissions.
2. Vérifier les livrables.
3. Appliquer la rubrique.
4. Noter chaque critère.
5. Ajouter une rétroaction.
6. Publier la correction.

### 10. Critiques entre pairs

`LearningPeerReview` conserve :

- le correcteur;
- l’apprenant évalué;
- le projet;
- la soumission;
- la note;
- le commentaire;
- la date de publication.

Procédure :

1. Affecter deux apprenants ou plus.
2. Autoriser la remise du projet.
3. Choisir les soumissions à corriger.
4. Appliquer une anonymisation si nécessaire.
5. Publier la critique après validation humaine.

La critique par un pair est une preuve pédagogique, pas une décision automatique de réussite.

### 11. Dépôts Git

`LearnerRepositoryConnection` conserve les connexions à GitHub, GitLab ou autre fournisseur.

Étapes prévues :

1. Ouvrir le profil apprenant.
2. Choisir le fournisseur.
3. Fournir l’URL autorisée.
4. Connecter un accès avec les scopes minimaux.
5. Ajouter le dépôt au projet.
6. Vérifier la branche, les livrables et la date de remise.

Ne pas enregistrer de jeton Git directement dans un texte libre. Utiliser un secret chiffré ou un fournisseur OAuth officiel.

### 12. Portefeuille apprenant

`LearnerPortfolio` contient le profil public ou privé de l’apprenant.

Les entrées `LearnerPortfolioEntry` peuvent représenter :

- une formation;
- un projet;
- une certification;
- une compétence;
- une expérience;
- une récompense.

Étapes :

1. Ouvrir `/dashboard/campus`.
2. Sélectionner **Portefeuille**.
3. Rédiger l’accroche.
4. Ajouter les projets.
5. Vérifier les preuves.
6. Ajouter les compétences.
7. Choisir une publication publique ou privée.
8. Vérifier le statut Career Ready.

La page publique du portefeuille n’est pas encore créée comme route dédiée. Le modèle est prêt, mais elle doit être reliée à une URL publique avec contrôle d’anonymat.

### 13. Certificats et badges vérifiables

`FormationCertificate` peut contenir :

- un payload QR;
- un payload badge;
- les compétences;
- les critères;
- une date d’expiration;
- une révocation;
- une raison de révocation.

Pour générer un certificat :

1. Vérifier l’inscription approuvée.
2. Vérifier le paiement ou l’accès gratuit.
3. Vérifier les modules requis.
4. Vérifier les évaluations minimales.
5. Vérifier les projets obligatoires.
6. Générer le numéro de certificat.
7. Ajouter les compétences.
8. Ajouter les critères.
9. Publier le certificat.
10. Générer le QR.
11. Générer le PDF.

Pour vérifier un certificat :

1. Scanner le QR.
2. Ouvrir la page publique.
3. Vérifier le numéro.
4. Vérifier l’identité apprenant.
5. Vérifier les dates.
6. Vérifier l’absence de révocation.

Le QR permanent, le PDF numérique complet et l’intégration Open Badges peuvent être générés à partir des colonnes ajoutées. Les modèles sont disponibles, mais des générateurs visuels externes peuvent encore être nécessaires.

### 14. Opportunités de carrière

`CareerOpportunity` contient les offres de stage, emploi, mission ou bénévolat.

Pour publier une opportunité :

1. Ouvrir le module administrateur ou le formulaire autorisé.
2. Saisir le titre.
3. Saisir l’entreprise.
4. Choisir le type.
5. Ajouter la description.
6. Ajouter le lieu.
7. Ajouter le lien de candidature.
8. Ajouter les compétences recherchées.
9. Définir la date de publication.
10. Définir la date d’expiration.

Pour postuler :

1. Ouvrir `/dashboard/campus`.
2. Sélectionner **Carrière**.
3. Choisir une opportunité non expirée.
4. Cliquer sur **Postuler**.
5. Le système crée une candidature unique.
6. Un second clic ne crée pas de doublon.

### 15. Assistant IA Campus

`CampusTutor` fournit un agent pédagogique strict. `PlatformAiRequest` conserve les questions, réponses, citations, état et validation humaine.

États possibles :

- `pending`;
- `human_review`;
- `approved`;
- `failed`;
- `rejected`.

Pour utiliser l’assistant :

1. Ouvrir `/dashboard/campus`.
2. Sélectionner **Assistant Campus**.
3. Poser une question en langage naturel.
4. Envoyer la demande.
5. Une tâche file d’attente traite la demande.
6. La réponse est enregistrée.
7. La réponse passe à `human_review`.
8. Un responsable ou formateur vérifie les citations.
9. Le responsable approuve ou rejette la réponse.

Le job `ProcessCampusAiRequest` appelle l’agent Laravel AI. Les API provider doivent être configurées dans `config/ai.php` et `.env`.

Bonnes pratiques :

- fournir uniquement du contenu vérifié au prompt;
- ne pas demander une décision d’examen automatique;
- ne pas faire approuver un paiement automatiquement;
- conserver une validation humaine;
- ne pas envoyer de données personnelles non nécessaires;
- limiter les citations aux documents accessibles;
- supprimer les questions sensibles selon la politique de conservation.

La transcription d’un message vocal utilise le package Laravel AI `Transcription` si un fournisseur de transcription est configuré. Cette opération n’est pas autonome sans clé API.

### 16. Paiements et transactions

`PaymentTransaction` fournit une couche neutre pour tous les fournisseurs.

Elle conserve :

- le fournisseur;
- la référence fournisseur;
- le modèle de paiement;
- l’ID polymorphique;
- la devise;
- le montant;
- les remboursements;
- l’état;
- les métadonnées;
- la date de paiement;
- la date de remboursement.

Pour intégrer un fournisseur :

1. Configurer les clés dans `.env`.
2. Ajouter le service Stripe, CinetPay, MonCash ou autre.
3. Créer une transaction locale avant la redirection.
4. Vérifier la signature du webhook.
5. Chercher la transaction avec la référence fournisseur.
6. Mettre à jour son état.
7. Autoriser l’inscription uniquement après confirmation.
8. Créer la facture.
9. Envoyer une notification.

La migration contient seulement la fondation. Elle ne remplace pas les vérifications de signature spécifiques à chaque fournisseur.

### 17. Gouvernance et audit

#### Audit

`PlatformAuditLog` conserve :

- l’acteur;
- l’utilisateur concerné;
- l’action;
- le type du sujet;
- l’identifiant du sujet;
- un hash d’IP;
- les métadonnées;
- la date.

L’audit doit être utilisé pour :

- vérification Campus;
- modifications de projet;
- présences;
- décisions de réunion;
- validations de paiement;
- révocation de certificat;
- suppression de données;
- export de données;
- changements de rôle.

Il ne doit jamais contenir des mots de passe, clés, jetons ou données de paiement brutes.

#### Consentements

`PlatformUserConsent` conserve :

- le membre;
- la finalité;
- l’acceptation;
- la version;
- la date;
- la révocation.

Avant une collecte sensible :

1. Afficher la finalité.
2. Afficher la version du texte.
3. Obtenir l’acceptation.
4. Enregistrer `accepted_at`.
5. Permettre la révocation.
6. Conserver l’audit.

#### Export et suppression

Un administrateur ou responsable doit pouvoir :

1. Exporter les données du membre.
2. Vérifier l’identité.
3. Traiter la demande.
4. Conserver une preuve d’export ou de suppression.
5. Effacer les données selon la durée de conservation.
6. Conserver les obligations légales ou comptables nécessaires.

Les demandes de confidentialité Campus existantes peuvent être étendues avec ces tables.

### 18. Sécurité et autorisation

Les actions Livewire doivent toujours :

- vérifier l’utilisateur authentifié;
- vérifier l’e-mail vérifié;
- vérifier le rôle;
- vérifier l’adhésion au groupe;
- vérifier l’inscription à la formation;
- verrouiller les opérations critiques;
- valider les identifiants envoyés par le navigateur;
- utiliser une transaction;
- enregistrer l’audit.

Les identifiants envoyés par Livewire ne sont pas de confiance. Toutes les actions vérifient l’existence du sujet et l’autorisation avant modification.

### 19. Messages, groupes et événements

#### Sélection multiple

Dans une conversation privée :

1. Appui long sur un message mobile.
2. Clic droit sur desktop.
3. Sélectionner plusieurs messages.
4. Utiliser Répondre, Épingler, Marquer non lu, Exporter ou Supprimer.
5. Appuyer sur Échap pour quitter.
6. Ctrl+A ou Cmd+A peut sélectionner les messages visibles lorsque le mode est actif.

Les actions groupées doivent respecter les droits d’écriture, de suppression et d’export.

#### Réactions

1. Appuyer sur une réaction rapide.
2. Appuyer à nouveau pour retirer.
3. Cliquer sur une autre réaction pour la remplacer.

#### Réponse, copie et partage

- Répondre ouvre la citation dans le composeur.
- Copier utilise le presse-papiers.
- Partager utilise le Web Share API si disponible.
- Sinon, le texte est copié.

#### Hors ligne

Lorsque le navigateur perd sa connexion :

1. Le texte est conservé localement.
2. Un état hors ligne apparaît.
3. À la reconnexion, les messages sont envoyés automatiquement.
4. Une erreur réseau conserve les éléments non envoyés.

#### Sondages

Un sondage peut être :

- choix unique;
- choix multiples;
- classement;
- anonyme;
- obligatoire;
- limité par quorum;
- limité par une date;
- masqué jusqu’à clôture.

Pour créer un sondage :

1. Ouvrir le menu Plus mobile ou les actions de composition desktop.
2. Sélectionner **Sondage**.
3. Saisir la question.
4. Ajouter deux à quatre options.
5. Choisir le mode.
6. Définir les paramètres.
7. Publier.

#### Événements

Un événement peut contenir :

- titre;
- description;
- début;
- fin;
- format;
- lieu;
- visioconférence;
- capacité;
- liste d’attente;
- rappel;
- réponses Oui, Peut-être, Non.

Pour créer un événement :

1. Ouvrir la composition.
2. Sélectionner **Événement**.
3. Renseigner les informations.
4. Choisir une date future.
5. Ajouter le lien si nécessaire.
6. Publier.
7. Ajouter au calendrier avec le bouton ICS.

### 20. Page du groupe Campus

Pour corriger l’affichage de couverture :

1. Aller dans l’administration des groupes.
2. Ajouter une image de couverture.
3. L’image doit être stockée sur `local` ou migrée depuis `public`.
4. Ouvrir la page du groupe.
5. La couverture remplit le bandeau avec `object-cover`.
6. Les ressources sont affichées sous le bandeau, pas dans l’image.

Pour une couverture réelle :

1. Exporter une image horizontale.
2. Préférer un ratio proche de 16:9.
3. Vérifier le contraste central.
4. Éviter du texte important sur les bordures.
5. Vérifier le mode sombre.
6. Vérifier la vue mobile.

### 21. Tableaux de bord formateur

Le tableau formateur doit fournir :

- cohortes;
- apprenants à risque;
- soumissions à corriger;
- rendez-vous;
- présences;
- résultats;
- projets;
- certificats;
- alertes IA;
- tâches incomplètes.

Le filtre par cohorte, semestre et statut doit être ajouté dans la vue administrateur. Les compteurs doivent être calculés dans le serveur, pas dans des données inventées côté navigateur.

### 22. Limites actuelles

Les éléments ci-dessous sont fondés dans le schéma ou présents partiellement, mais nécessitent encore des services externes ou des écrans complets :

1. Paiements automatiques Stripe/CinetPay/MonCash.
2. Webhooks de paiement.
3. Fournisseur de visioconférence générant automatiquement les liens.
4. Transcription vocale IA réelle.
5. Synthèse automatique du cours.
6. Génération PDF du certificat.
7. QR code du certificat.
8. Badge Open Badges.
9. Portefeuille public accessible par URL.
10. OAuth GitHub/GitLab complet.
11. Sandbox de projet technique.
12. API publique et webhooks interentreprises.
13. SSO institutionnel.
14. Import/export SCORM.
15. Sauvegarde et restauration automatisées.
16. Génération complète de l’analyse des apprenants à risque.

Ces éléments doivent être traités comme des intégrations professionnelles séparées, pas comme des boutons factices.

### 23. Commandes d’exploitation

Installer les dépendances :

```powershell
composer install
npm install
```

Appliquer les migrations :

```powershell
php artisan migrate --no-interaction
```

Générer les fichiers :

```powershell
npm run build
php artisan view:cache --no-interaction
```

Lancer les tests :

```powershell
php artisan test --compact
php artisan test --compact tests/Feature/CampusCommunicationTest.php
php artisan test --compact tests/Feature/FormationLessonNotesTest.php
php artisan test --compact tests/Feature/CampusGroupConversationTest.php
```

Démarrer le worker de file :

```powershell
php artisan queue:work
```

Démarrer le planificateur :

```powershell
php artisan schedule:work
```

Vérifier les migrations :

```powershell
php artisan migrate:status --no-interaction
```

### 24. Filament Shield et permissions

Toutes les nouvelles ressources LMS, Campus, portefeuille, carrière, paiements, IA et gouvernance disposent maintenant d’une ressource Filament et d’une policy Shield.

Les ressources principales sont :

- chapitres et leçons;
- progression et signets;
- cohortes et membres;
- sessions académiques et présences;
- comptes rendus et tâches de rendez-vous;
- banques de questions;
- portefeuilles;
- crédits et certificats;
- opportunités et candidatures;
- transactions;
- demandes IA;
- journaux d’audit;
- consentements;
- rubriques et critères;
- connexions de dépôts;
- critiques entre pairs;
- disponibilités formateur.

Dans Filament Shield :

1. Ouvrir le panneau administrateur.
2. Ouvrir **Bouclier → Rôles**.
3. Créer ou sélectionner un rôle.
4. Cocher les permissions nécessaires à chaque ressource.
5. Séparer les responsabilités : apprenant, formateur, responsable, administrateur et super-admin.
6. N’accorder aux rôles non administratifs que les permissions nécessaires.

Les permissions sont générées sous forme `ViewAny`, `View`, `Create`, `Update`, `Delete`, `DeleteAny`, `Restore`, `RestoreAny`, `ForceDelete`, `ForceDeleteAny`, `Replicate` et `Reorder`.

Le rôle `super_admin` dispose d’un bypass global via `Gate::before()` dans `AppServiceProvider`. Toute autre autorisation reste contrôlée par les policies et les permissions Shield.

Après ajout d’une nouvelle ressource ou politique :

```powershell
php artisan shield:generate --all --panel=admin --option=policies_and_permissions --no-interaction
php artisan shield:super-admin --user=<uuid-utilisateur> --panel=admin --no-interaction
```

Le seeder `CreateAdminUserSeeder` synchronise les permissions en base puis attribue le rôle `super_admin`. Il ne régénère pas les fichiers PHP de policies pendant un déploiement. Après l’ajout d’une ressource, la génération des policies reste une opération de développement à vérifier et à committer avec le code.

Pour séparer les droits futurs :

- **Formateur** : Cohortes, Sessions, Présences, Rendez-vous, Évaluations, Soumissions, Critiques.
- **Responsable Campus** : Cohortes, Sessions, Présences, Comptes rendus, Annuaires, Projets.
- **Finances** : Transactions, Paiements, Inscriptions, Coupons.
- **IA/Réponse** : Demandes IA, Ressources pédagogiques vérifiées, Validation humaine.
- **Auditeur** : Logs d’audit, Consentements, Certificats, Téléchargements.
- **Super-admin** : Toutes les ressources sans exception.

Ne pas donner à un formateur les permissions des transactions, du rôle super-admin, des journaux d’audit ou des consentements sauf nécessité validée.

### 25. Séquence de déploiement complète

1. Sauvegarder la base.
2. Lire les migrations en attente.
3. Appliquer les migrations pendant une maintenance courte.
4. Vérifier les clés étrangères.
5. Vérifier les fichiers uploadés.
6. Exécuter les tests ciblés.
7. Compiler le frontend.
8. Vider et recompiler les vues.
9. Mettre à jour les permissions.
10. Activer les workers.
11. Activer le planificateur.
12. Tester un apprenant.
13. Tester un formateur.
14. Tester un administrateur.
15. Tester un paiement.
16. Tester une visioconférence.
17. Tester une notification.
18. Tester une suppression de données.
19. Vérifier les backups.
20. Publier.

### 26. Checklist finale

- Les migrations sont toutes appliquées.
- Les vues Blade compilent.
- Les tests ciblés passent.
- Les images sont accessibles.
- Les groupes respectent les droits.
- Les présences sont contrôlées.
- Les rendez-vous ne se chevauchent pas.
- Les évaluations sont programmées.
- Les projets ont une rubrique.
- Les certificats sont vérifiables.
- Les paiements sont confirmés côté serveur.
- L’IA reste limitée et vérifiée.
- Les secrets ne sont pas dans Git.
- Le PWA est installé depuis HTTPS.
- Les workers et planificateurs sont actifs.

# Communauté, groupes Campus et recherche du tableau de bord

### Introduction

Ce document décrit la tranche d’intégration qui sépare le fil public des publications propres aux groupes Campus, sécurise l’accès aux groupes, ajoute les événements et annonces de groupe, relie les invitations et les mentions aux bons membres, et corrige la recherche du tableau de bord lorsqu’un mot-clé est fourni sous forme de tableau.

Les groupes réutilisent le modèle de publication communautaire. Une publication publique conserve `campus_group_id = null`; une publication de groupe reçoit l’identifiant du groupe. Cette distinction permet de garder un seul système de commentaires, de réactions et de modération tout en contrôlant séparément la visibilité.

### Résumé du correctif de base de données

La page `/communaute` exécute des agrégations sur les publications qui n’appartiennent à aucun groupe. Elle filtre donc `community_posts.campus_group_id` avec `WHERE campus_group_id IS NULL`. Le code avait été déployé alors que la migration ajoutant cette colonne n’avait pas encore été exécutée, ce qui provoquait `SQLSTATE[42S22] Unknown column campus_group_id`.

La migration `2026_12_12_092953_add_campus_group_scope_to_community_posts_table.php` ajoute :

- `campus_group_id`, une clé UUID nullable vers `campus_groups.id`;
- une suppression en cascade des publications si le groupe est supprimé;
- un index composé sur `campus_group_id` et `created_at`, utilisé par le fil de groupe.

Les publications déjà présentes restent des publications globales : leur nouvelle colonne vaut `NULL`.

La migration `2026_12_11_100431_enhance_community_posts_engagement_and_moderation.php` complète les publications avec les sondages, favoris, verrouillage et compteurs. Les champs `is_solved` et `solution_comment_id` existent déjà depuis `2026_12_03_214414_add_community_content_moderation_fields.php`; la migration de décembre vérifie maintenant les colonnes, index et clés étrangères avant de les créer. Cette vérification évite l’erreur `Duplicate column` sur une base où la première migration de modération a déjà été appliquée.

Deux migrations voisines créent aussi les données nécessaires aux annonces, événements et invitations :

- `2026_12_12_093004_create_campus_group_updates_table.php` pour les annonces et événements;
- `2026_12_12_093016_create_campus_group_invitations_table.php` pour les liens d’invitation.

Ces migrations sont additives. Leur méthode `down()` supprime les tables ou la colonne concernée : ne pas l’exécuter après que la production a enregistré des publications de groupe, événements ou invitations, car ces données seraient perdues. En production, préférer une migration corrective en avant.

### Déploiement et vérification du schéma

Exécuter les migrations dans l’environnement ciblé avant d’ouvrir le trafic sur la nouvelle version :

```powershell
php artisan migrate --pretend --no-interaction
php artisan migrate --no-interaction
php artisan migrate:status --no-interaction
```

La sortie de `migrate:status` doit afficher les migrations `092953`, `093004` et `093016` comme `Ran`. Le schéma de `community_posts` doit inclure `campus_group_id`, et les tables `campus_group_updates` et `campus_group_invitations` doivent exister.

Ne pas ajouter la colonne manuellement dans MySQL : le système de migrations Laravel doit rester la source de vérité pour les nouvelles installations et les environnements existants.

### Modèles et responsabilités

#### `App\Models\CampusGroup`

Représente un groupe Campus. Il porte les règles de visibilité (`public` ou `private`) et de demande d’adhésion (`open` ou `approval`). Ses relations exposent le créateur, les membres actifs, les demandes en attente, les publications, les annonces/événements et les invitations.

- `canManage(User $user)` autorise le créateur et les utilisateurs ayant accès au tableau de bord formateur.
- `hasActiveMember(User $user)` vérifie l’adhésion effective, pas uniquement la présence d’une ligne pivot.
- `canBeViewedBy(?User $user)` ouvre un groupe public actif, ou un groupe privé à ses membres actifs et responsables.
- `avatarUrl()` et `coverUrl()` renvoient les routes protégées des fichiers du groupe.

#### `App\Models\CommunityPost`

Modèle partagé par le fil public et les fils des groupes. `campus_group_id` est modifiable uniquement par le code serveur de la page de groupe. Les relations de mentions, votes, favoris et réactions restent rattachées à la publication.

#### `App\Models\CampusGroupUpdate`

Stocke les annonces et événements d’un groupe. `type` distingue `announcement` et `event`. Pour un événement, le modèle conserve les dates, le format, le lieu et la couverture. Les fichiers d’événement sont enregistrés sur le disque privé `local`.

#### `App\Models\CampusGroupInvitation`

Stocke le SHA-256 du jeton, son expiration, son plafond d’utilisations et son état de révocation. Le jeton brut n’est pas conservé en base.

#### Modèles d’engagement communautaire

- `CommunityPostMention` lie une mention à un membre;
- `CommunityPostBookmark` enregistre un favori privé à chaque utilisateur;
- `CommunityPostPollVote` conserve un vote par membre et publication;
- `CommunityPostReaction` stocke une réaction;
- `CommentReport` conserve les signalements, leur statut et la décision du modérateur.

### Contrôleurs et routes

#### Liens d’invitation

`App\Http\Controllers\Community\CampusGroupInvitationController` gère l’aperçu et l’acceptation. L’aperçu est signé et limité à 10 requêtes par minute. L’acceptation utilise une route signée, exige un compte actif, une adresse vérifiée et un profil Campus vérifié, puis verrouille l’invitation dans une transaction avant de compter l’usage.

- `GET /campus/group-invitations/{token}` — aperçu;
- `POST /campus/group-invitations/{token}` — adhésion;
- `CampusGroupInvitation::isUsable()` refuse un lien révoqué, expiré ou arrivé à sa limite.

Un responsable peut créer un lien; un membre actif peut le faire pour un groupe public actif. Chaque lien expire après sept jours et accepte au plus 25 adhésions.

#### Fichiers de groupe

`CampusGroupAssetController` est servi par `campus.groups.assets` et limité à 120 requêtes par minute. Il autorise l’accès selon le groupe, résout les couvertures d’événements à travers les enregistrements actifs du groupe, puis sert le fichier avec `nosniff`. Les groupes privés utilisent une réponse `private, no-store`.

Les nouveaux fichiers privés sont stockés sur `local`, jamais exposés par une URL publique directe. Le contrôleur prend également en charge les anciens chemins publics lors de leur migration vers le stockage privé.

#### Recherche de membres à mentionner

`SearchMentionableMembersController` sert la route `community.mentions.search`, limitée à 60 requêtes par minute. Dans un groupe, l’appel doit fournir `group_id`; l’accès au groupe est vérifié côté serveur et les suggestions sont restreintes aux membres actifs et au créateur. Les résultats ne constituent donc pas un annuaire des membres d’un groupe privé.

Le composant réutilisable `resources/views/components/community/composer-textarea.blade.php` interroge cette route après le caractère `@`, gère les flèches du clavier, Entrée, Tabulation et Échap, puis émet `member-mentioned`. La page de groupe transmet maintenant son identifiant afin que l’autocomplétion reste limitée au groupe.

L’URL peut déjà contenir `group_id`; le composant construit les paramètres avec `URL.searchParams` afin de conserver ce filtre quand il ajoute le texte recherché. Chaque nouvelle saisie annule la requête précédente et ignore son résultat si elle revient ensuite. Ainsi, une réponse lente pour une ancienne recherche ne remplace pas les suggestions correspondant à la saisie actuelle, et les recherches de groupe ne perdent pas leur portée d’accès.

#### Routes principales

| Route | Nom | Accès |
| --- | --- | --- |
| `/communaute` | `community` | Fil communautaire public |
| `/dashboard/campus` | `dashboard.campus` | Utilisateur connecté et vérifié |
| `/dashboard/campus/groups/{group}` | `dashboard.community.groups.show` | Utilisateur connecté; autorisation par groupe |
| `/dashboard/community-management` | `dashboard.community.manage` | Formateur ou administrateur autorisé |
| `/campus/groups/{group}/assets/{asset}` | `campus.groups.assets` | Accès contrôlé par le groupe |
| `/communaute/membres` | `community.mentions.search` | Utilisateur connecté, limité en débit |

### Pages et flux utilisateur

#### `/dashboard/campus`

Présente les groupes avec leur couverture et leur avatar lorsque ces images sont disponibles. Le membre peut ouvrir un groupe public, demander l’accès si une approbation est requise, ou accéder aux groupes qu’il a déjà rejoints.

#### Page d’un groupe

`resources/views/pages/⚡campus-group.blade.php` affiche les onglets Publications, Annonces, Événements et Membres. Les publications sont créées avec l’identifiant du groupe côté serveur; le navigateur ne choisit pas librement la portée.

L’adhésion publique requiert un profil Campus vérifié. Une demande en attente ne donne pas accès aux publications. Les gestionnaires peuvent publier les annonces et événements, modérer les publications, gérer les demandes et créer des liens d’invitation.

Quand une publication contient `@all`, seuls les membres actifs du groupe reçoivent la notification correspondante. Les mentions individuelles sont également limitées aux membres actifs du groupe.

#### `/dashboard/community-management`

`App\Livewire\Dashboard\CommunityManagement` centralise les groupes, leurs membres, les publications et les signalements. Les gestionnaires peuvent modifier visibilité et politique d’adhésion, suspendre les nouvelles adhésions, approuver/refuser les demandes, ajouter/retirer un membre, épingler/verrouiller/masquer une publication et traiter un signalement.

L’onglet **Charte et règles** permet aux formateurs et administrateurs autorisés de modifier les consignes et les contrôles automatiques. L’onglet **Signalements** sépare les alertes automatiques des signalements transmis par les membres. Les deux files permettent de conserver le contenu, de le masquer après examen, ou d’écarter une alerte comme faux positif. Les décisions automatiques ne retirent jamais un contenu sans intervention d’un responsable.

##### Règles de publication et détection

`CommunityModerationRule` stocke une règle, sa portée (`all`, `posts`, `comments`), son état, ses expressions éventuelles et son seuil. Les règles intégrées créées par la migration sont :

1. **Liens multiples non contextualisés** : signale un contenu qui contient au moins trois URL `http` ou `https`.
2. **Protection des coordonnées personnelles** : signale un contenu contenant une adresse e-mail ou une séquence ressemblant à un numéro de téléphone.

Les responsables peuvent ajouter une règle d’expressions interdites en saisissant une expression par ligne (20 maximum), préciser si elle concerne les publications, les commentaires ou les deux, puis activer ou suspendre le contrôle. La détection des expressions ignore la casse et les accents et recherche une expression complète après normalisation.

`CommunityContentModerator` inspecte le titre et le corps des objets `CommunityPost`, ainsi que le texte des `Comment` dont le modèle parent est une publication communautaire. Il est appelé à la création et après une modification du texte. Une correspondance crée une `CommunityModerationAlert` unique par règle et contenu; si une alerte précédemment traitée réapparaît après une modification, elle revient dans la file d’examen.

Les règles intégrées sont heuristiques : le détecteur de coordonnées peut signaler un faux positif, et le seuil de liens compte les URL explicites. Il ne comprend pas le contexte ni le sens d’un message. Les responsables doivent examiner le contenu avant de le conserver ou de le masquer. Les commentaires liés à des exercices ou à d’autres modèles ne sont pas contrôlés par ces règles.

##### Files de revue et notifications

`CommunityModerationAlert` conserve le contenu concerné, la règle, l’auteur, le déclencheur détecté, le statut et la décision du modérateur. Les alertes sont mises à jour sous transaction avec verrouillage de ligne afin que deux responsables ne puissent pas traiter simultanément la même alerte.

`CommunityModerationAlertSubmitted` avertit les utilisateurs actifs, vérifiés et disposant de l’un des rôles `super_admin`, `admin`, `Manager`, `trainer` ou `formateur`, via les canaux `database` et `broadcast`. La notification inclut l’identifiant de l’alerte et ouvre `/dashboard/community-management`. Le worker de file Laravel doit fonctionner pour la livraison différée des notifications; l’alerte est néanmoins enregistrée immédiatement dans la base et visible dans l’onglet de gestion.

Les signalements des membres couvrent maintenant les publications et les commentaires de publications communautaires. `ModerateReportedContent` conserve une décision de modération, masque le contenu ou écarte le signalement. Les signalements liés à un commentaire sont conservés lorsque celui-ci est supprimé de façon réversible; ils ne sont supprimés que si le commentaire est définitivement effacé.

##### Affichage de la charte

Les règles actives et leurs descriptions sont montrées dans les formulaires de publication de `/communaute` et des groupes Campus. La charte n’est pas affichée depuis les règles suspendues. Les membres sont informés que le contrôle peut créer une alerte de revue et qu’une alerte ne masque pas automatiquement le contenu.

##### Installation et exploitation

La migration `2026_12_12_214650_create_community_moderation_tables.php` crée les tables `community_moderation_rules` et `community_moderation_alerts` et insère les deux règles intégrées. L’appliquer après déploiement :

```powershell
php artisan migrate --force --no-interaction
php artisan migrate:status --no-interaction
```

Les contrôles sont disponibles dans **Tableau de bord → Gestion de la communauté → Charte et règles**. Il faut un compte actif, une adresse e-mail vérifiée et l’accès au tableau de bord formateur. Pour suspendre temporairement une règle, utilisez le bouton **Suspendre**; les consignes correspondantes ne seront alors plus affichées dans les formulaires.

##### Classes et fichiers de modération

| Fichier | Rôle |
| --- | --- |
| `app/Models/CommunityModerationRule.php` | Modèle, types de contrôles, portées et options de la charte |
| `app/Models/CommunityModerationAlert.php` | Alerte, contenu polymorphe, auteur et décision de modération |
| `app/Services/CommunityContentModerator.php` | Moteur déterministe d’analyse et création des alertes |
| `app/Notifications/CommunityModerationAlertSubmitted.php` | Notifications destinées aux responsables |
| `database/migrations/2026_12_12_214650_create_community_moderation_tables.php` | Tables et règles initiales |
| `app/Livewire/Dashboard/CommunityManagement.php` | Autorisation, édition des règles et revue transactionnelle |
| `resources/views/livewire/dashboard/community-management.blade.php` | Onglets de configuration et files de revue |
| `resources/views/pages/⚡community.blade.php` | Charte dans le formulaire de publication publique |
| `resources/views/pages/⚡campus-group.blade.php` | Charte dans le formulaire de publication d’un groupe |
| `app/Models/CommunityPost.php` et `app/Models/Comment.php` | Déclenchement de l’analyse à la création ou modification du contenu |

### Notifications et temps réel

`CampusUpdateNotification` utilise les canaux `database` et `broadcast`. Une publication, annonce ou événement de groupe avertit les autres membres actifs; les auteurs ne reçoivent pas leur propre notification. `CommunityMemberMentioned` gère les mentions individuelles.

Pour une nouvelle publication dans le fil public, `CommunityPostPublished` avertit les comptes actifs et vérifiés, sauf l’auteur et les personnes déjà notifiées par une mention directe. Les publications avec `@all` gardent le parcours de notification dédié et ne déclenchent pas en plus la notification générique. Les résultats sont parcourus par lots de 500 utilisateurs. La notification est mise en file et utilise les canaux `database` et `broadcast`.

`resources/js/echo.js` écoute le canal privé `App.Models.User.{id}` et relaie la notification à l’interface. Le composant `live-notification-alert` affiche la dernière notification non lue dès l’ouverture de l’espace apprenant/formateur, y compris lorsque l’utilisateur était hors ligne au moment de sa création. La fermeture réduit le toast en bouton flottant et conserve uniquement son identifiant dans `sessionStorage`, sans mémoriser le message. Le survol ou le focus clavier rouvre le toast. La consultation du détail marque la notification comme lue et l’événement `portfolio-notification-visited` retire le bouton flottant.

Une livraison instantanée dans plusieurs sessions nécessite un transport de diffusion actif (par exemple Reverb) et un worker de file d’attente. Sans Echo/Reverb, l’enregistrement en base reste disponible et le dernier élément non lu réapparaît à la prochaine ouverture du tableau de bord.

Les notifications liées à une publication de groupe renvoient à la page de ce groupe, pas au fil global qui masque volontairement les publications de groupe.

### Messagerie privée entre membres d’un groupe

Chaque groupe dispose d’un onglet **Messages** réservé à ses membres actifs. Depuis cet onglet, un membre retrouve ses conversations; depuis la liste des membres, il peut ouvrir un fil individuel. La route `dashboard.community.groups.messages.show` pointe vers `App\Livewire\Community\CampusGroupConversation` et reçoit l’identifiant du groupe et celui du membre destinataire. Les deux comptes doivent être actifs, vérifiés et membres actifs du même groupe. Une personne ne peut pas ouvrir une conversation avec elle-même.

#### Données et unicité des conversations

La table `campus_group_conversations` stocke le groupe, les deux participants triés par identifiant et la date du dernier message. Son index unique sur `(campus_group_id, participant_one_id, participant_two_id)` empêche la création concurrente de fils en double. La création verrouille aussi la ligne du groupe, puis revérifie les deux adhésions avant de créer le fil.

La table `campus_group_messages` contient le texte, l’expéditeur, l’horodatage de lecture et la conversation. Le corps est limité à 5 000 caractères et rendu comme texte échappé par Blade. L’interface charge les 100 messages les plus récents, les ordonne chronologiquement et affiche les confirmations « Envoyé » et « Lu ». À chaque actualisation, seuls les messages entrants du fil courant sont marqués comme lus.

#### Confidentialité et autorisations

Les propriétés Livewire du groupe, du destinataire et de la conversation sont verrouillées. Le composant revérifie l’appartenance à chaque rendu, à chaque actualisation et à chaque envoi. L’envoi verrouille la conversation dans une transaction, recharge son modèle puis revérifie l’autorisation juste avant l’insertion. La liste ne présente que les fils dont les deux participants sont encore membres actifs, ont un compte actif et ont vérifié leur adresse e-mail. Une exclusion du groupe ou un changement d’état du compte coupe donc l’accès au fil et aux prochains envois.

Les canaux Echo sont privés : `campus-group-conversations.{conversationId}`. `routes/channels.php` autorise uniquement les deux participants si les deux sont toujours des membres actifs du groupe. L’événement `CampusGroupPrivateMessageSent` n’inclut aucun texte de message; il diffuse seulement les identifiants de conversation et de message après validation de la transaction (`ShouldDispatchAfterCommit`).

#### Temps réel et solution de repli

Quand Laravel Reverb et le worker de file d’attente sont actifs, Echo met à jour le fil dès la réception de l’événement privé. Le composant utilise aussi `wire:poll.visible.10s` comme repli : le fil reste synchronisé si le transport Echo n’est pas disponible, tant que la conversation est visible. Le polling est suspendu par Livewire lorsque le composant sort de la zone visible.

#### Installation et diagnostic

Appliquer les migrations dans l’environnement qui sert l’application. Les tables sont créées par `2026_12_12_223851_create_campus_group_conversations_table.php` et `2026_12_12_223919_create_campus_group_messages_table.php`; les migrations suivantes ajoutent les métadonnées des médias, l’expiration, la vue unique, les réponses et les réactions. Il faut appliquer les migrations dans l’ordre chronologique et ne pas exécuter uniquement une migration d’ajout avant ses migrations de création :

```powershell
php artisan migrate --no-interaction
php artisan migrate:status --no-interaction
```

Vérifier ensuite que `campus_group_conversations` et `campus_group_messages` existent. Pour les notifications instantanées, vérifier les paramètres Reverb/Echo et démarrer le serveur Reverb ainsi qu’un worker de file d’attente. Le polling de dix secondes sert de repli, mais ne remplace pas un transport Echo actif lorsqu’une livraison immédiate est attendue.

Fichiers principaux :

| Fichier | Rôle |
| --- | --- |
| `app/Models/CampusGroupConversation.php` | Participants, dernier message, fil et autorisation de lecture |
| `app/Models/CampusGroupMessage.php` | Message, expéditeur et état de lecture |
| `app/Livewire/Community/CampusGroupConversation.php` | Accès, création du fil, envoi, lecture et actualisation |
| `app/Events/CampusGroupPrivateMessageSent.php` | Événement minimal diffusé sur le canal privé |
| `routes/channels.php` | Autorisation Echo au niveau de la conversation |
| `resources/views/livewire/community/campus-group-conversation.blade.php` | Fil responsive et formulaire de message |
| `resources/views/pages/⚡campus-group.blade.php` | Onglet Messages et accès depuis la liste des membres |

La vue du composant est rangée dans `resources/views/livewire/community/campus-group-conversation.blade.php` et le composant appelle `view('livewire.community.campus-group-conversation')`. Laravel résout chaque point du nom de vue en sous-dossier sous `resources/views`; le nom et le chemin doivent rester synchronisés lors d’un déplacement ou d’un renommage.

Si Laravel signale que cette vue est introuvable, vérifier que le serveur utilise bien la racine du dépôt et que le fichier ci-dessus est présent, puis vider les vues compilées avec `php artisan view:clear --no-interaction`. Redémarrer un serveur de développement qui aurait gardé l’ancienne version du dépôt en mémoire. Ne pas créer un second template sous un autre chemin : il faut conserver le nom de vue et le chemin source synchronisés.

### Cloisonnement du fil communautaire

La méthode `publicCommunityPosts()` de la page communautaire applique `whereNull('campus_group_id')`. Le fil, les compteurs, les catégories, les favoris et les agrégations du fil global s’appuient sur cette portée. Les publications privées ne sont donc pas exposées par une requête de statistiques ou une liste globale.

Les commentaires d’une publication de groupe contrôlent aussi l’appartenance au groupe avant d’autoriser la lecture et l’écriture.

#### Réparer une colonne de portée absente

Le fil public appelle `publicCommunityPosts()` et applique `whereNull('campus_group_id')` pour ne jamais mélanger les publications des groupes avec la communauté générale. Si cette colonne manque, l’agrégation des catégories échoue avec une erreur SQL `Unknown column 'campus_group_id'`.

La migration `2026_12_12_203854_repair_community_posts_group_scope_if_missing` répare le cas où l’ancienne migration de portée est inscrite comme exécutée mais où la colonne est absente de la base. Elle ajoute une clé UUID nullable, sa clé étrangère vers `campus_groups` et l’index utilisé par le fil. Si la colonne existe déjà, elle ne modifie pas la table. Son rollback est volontairement non destructif afin de préserver les publications déjà rattachées à des groupes.

Après déploiement, exécuter la migration dans le même environnement et avec la même configuration de base que le serveur web :

```powershell
php artisan migrate --force --no-interaction
php artisan migrate:status --no-interaction
```

Vérifier ensuite que `campus_group_id` apparaît dans `community_posts`. Conserver le filtre `whereNull` : le retirer ferait apparaître les publications de groupes dans le fil général et contournerait le cloisonnement attendu.

### Recherche du tableau de bord

`App\Livewire\Dashboard\LearningSearch` compose des résultats de navigation, formations, modules, événements et notifications selon les droits de l’utilisateur et le contexte de recherche.

Le défaut `Array to string conversion` venait de la concaténation directe de `title`, `detail`, `keywords` et `group`. Certains mots-clés sont des tableaux. `normalizeForSearch(mixed $value)` traite maintenant récursivement les tableaux, normalise les valeurs scalaires ou `Stringable`, et ignore les valeurs non convertibles. Le composant construit l’index textuel à partir d’un tableau de champs au lieu de concaténer les valeurs directement.

### Classes et fichiers à consulter

| Fichier | Rôle |
| --- | --- |
| `app/Models/CampusGroup.php` | Visibilité, adhésion et relations du groupe |
| `app/Models/CommunityPost.php` | Publication globale ou rattachée à un groupe |
| `app/Notifications/CommunityPostPublished.php` | Notification en base et en temps réel pour les nouvelles publications publiques |
| `app/Models/CampusGroupUpdate.php` | Annonces et événements de groupe |
| `app/Models/CampusGroupInvitation.php` | Validité et limites d’un lien d’invitation |
| `app/Http/Controllers/Community/CampusGroupInvitationController.php` | Aperçu et acceptation sécurisés |
| `app/Http/Controllers/Community/CampusGroupAssetController.php` | Autorisation et diffusion des images |
| `app/Http/Controllers/Community/SearchMentionableMembersController.php` | Suggestions de membres filtrées |
| `app/Services/CommunityMentionResolver.php` | Résolution et rendu sûr des mentions |
| `app/Livewire/Dashboard/CommunityManagement.php` | Gestion centrale des groupes et signalements |
| `resources/views/pages/⚡campus-group.blade.php` | Page interactive d’un groupe |
| `resources/views/layouts/app/sidebar.blade.php` | Chargement de la dernière notification non lue dans le dashboard |
| `resources/views/components/community/composer-textarea.blade.php` | Saisie, autocomplétion et clavier des mentions |
| `resources/views/components/live-notification-alert.blade.php` | Toast et bouton de notification persistant |
| `resources/js/app.js` | Réduction, réouverture et nettoyage de l’alerte côté navigateur |
| `resources/views/pages/⚡notification-show.blade.php` | Marquage comme lu et signal de consultation à l’alerte |
| `resources/js/echo.js` | Écoute des notifications diffusées sur le canal privé du membre |
| `app/Livewire/Dashboard/LearningSearch.php` | Recherche unifiée du tableau de bord |

### Références produit et conception

Le découpage espaces/discussions/événements suit des conventions de communautés professionnelles documentées par [Circle pour les discussions et répertoires de membres](https://circle.so/platform) et [Circle pour les pages d’événements et rappels](https://circle.so/events). Ces références servent de repères UX; elles ne signifient pas que GauDev possède toutes les fonctions de ces services.

### Messagerie privée : saisie en direct, émojis et images

La conversation privée entre deux membres actifs du même groupe prend en charge l’indicateur de saisie en direct, l’insertion d’émojis et les images jointes. L’envoi accepte un message texte, une image seule ou les deux ensemble. Le texte reste limité à 5 000 caractères et une image peut peser jusqu’à 5 Mo. Les formats acceptés sont JPEG, PNG, WebP et GIF.

#### Parcours d’envoi d’une image

1. Le sélecteur de fichier Livewire envoie l’image temporaire et l’interface affiche un aperçu local.
2. `CampusGroupConversation::sendMessage()` valide le type MIME, l’extension autorisée et la taille, puis enregistre le fichier dans le disque privé `local`, sous `campus/group-messages/{conversation}`.
3. Le message garde le chemin privé, le type MIME et la taille dans `campus_group_messages`. Si l’enregistrement en base échoue, le fichier déjà stocké est supprimé afin d’éviter un fichier orphelin.
4. La route nommée `dashboard.community.groups.messages.media` sert l’image après avoir revérifié l’identité vérifiée et active, l’accès des deux participants au groupe, le préfixe du chemin et le type MIME. Elle ajoute `private, no-store`, `nosniff` et `X-Frame-Options: DENY`.

Le navigateur ne reçoit ni URL publique de stockage ni nom de fichier fourni par l’utilisateur comme chemin de stockage. L’URL est une route authentifiée vers l’identifiant du message. Un membre qui quitte le groupe ou dont l’accès est suspendu ne peut plus charger l’image, même s’il conserve l’URL.

#### Indicateur de saisie

`campusPrivateConversation` dans `resources/js/app.js` rejoint le canal Echo privé `campus-group-conversations.{id}`. Il envoie les événements temporaires `typing` et `typing-stopped` par `whisper`, sans créer de ligne de message ni de notification persistante. La présence de frappe expire côté navigateur après 1,8 seconde si aucun autre signal n’arrive. Echo/Reverb doit être configuré pour afficher cet état en temps réel. Sans Echo, l’envoi et l’actualisation du fil continuent à fonctionner avec le polling Livewire visible de dix secondes.

Le canal n’accepte que les deux participants dont les comptes sont actifs et vérifiés et qui disposent toujours d’une adhésion active au même groupe. Les événements whisper ne contiennent que l’identifiant du participant, et ils sont supprimés à la sortie de la page.

#### Émojis et interface

La vue réutilise `x-community.emoji-picker`, déjà employé par l’éditeur de publication. L’émoji choisi est inséré à la position du curseur dans le champ du message, puis l’événement `input` met à jour le modèle Livewire. L’aperçu d’image, l’erreur de validation et l’état de chargement restent visibles dans la barre de rédaction responsive.

#### Fichiers de cette tranche

| Fichier | Responsabilité |
| --- | --- |
| `database/migrations/2026_12_13_175603_add_media_metadata_to_campus_group_messages_table.php` | Stocke les métadonnées d’image sans exposer de URL publique |
| `app/Models/CampusGroupMessage.php` | Autorise et caste les nouvelles métadonnées |
| `app/Livewire/Community/CampusGroupConversation.php` | Valide le texte et les images, écrit le message, publie l’événement privé et nettoie le stockage en cas d’échec |
| `app/Http/Controllers/Community/CampusGroupMessageMediaController.php` | Contrôle l’accès au fil et sert une image depuis le disque privé |
| `routes/web.php` | Déclare la route média protégée et limitée en débit |
| `resources/views/livewire/community/campus-group-conversation.blade.php` | Affiche l’état de saisie, l’aperçu et les images, et relie le sélecteur d’émojis |
| `resources/js/app.js` | Envoie/reçoit les whispers Echo et gère insertion d’émoji et nettoyage de présence |

Après installation, appliquer la migration ciblée dans l’environnement de l’application :

```powershell
php artisan migrate --path=database/migrations/2026_12_13_175603_add_media_metadata_to_campus_group_messages_table.php --no-interaction
php artisan migrate:status --no-interaction
```

Pour la saisie en temps réel, lancer le serveur Reverb et le processus de diffusion déjà configurés par l’application. Le message, les images et l’actualisation Livewire restent utilisables si le transport Echo est indisponible.

### Confidentialité avancée des messages privés

Une conversation peut définir une durée de conservation pour les **nouveaux** messages : désactivée, une heure, 24 heures, sept jours ou 30 jours. Le réglage est commun aux deux participants; chaque participant peut le modifier. Les messages déjà envoyés ne changent pas de durée lorsqu’on modifie ce réglage.

Chaque message reçoit alors `expires_at`. La liste masque les messages échus immédiatement, même avant le passage du planificateur. La commande `campus:purge-expired-private-messages`, planifiée chaque minute avec `withoutOverlapping`, supprime ensuite la ligne et le fichier privé éventuel. Cette étape supprime réellement les données stockées au lieu de simplement les cacher dans l’interface.

#### Images à vue unique

L’expéditeur peut marquer une image jointe comme « vue unique ». Seul l’autre participant peut l’ouvrir. Le bouton appelle la route POST `dashboard.community.groups.messages.view-once`; elle verrouille la ligne, vérifie à nouveau le fil et les adhésions, puis attribue le premier accès au participant demandeur. Les ouvertures concurrentes sont sérialisées par le verrou SQL : une seule peut réussir. Les réponses sont privées et sans cache.

La route de téléchargement classique refuse toutes les images à vue unique. Après la première consultation, un nouvel essai répond `410 Gone`. Le fichier reste inaccessible et est supprimé par la commande de nettoyage cinq minutes après la consultation, afin que l’interruption d’un processus ne laisse pas le contenu accessible. L’aperçu affiché dans le navigateur est un blob temporaire; l’URL locale est révoquée quand la fenêtre d’image se ferme ou que le composant est détruit.

Cette fonction contrôle le nombre de récupérations via l’application; elle ne peut pas empêcher une capture d’écran, une photographie externe ou une copie faite par le système d’exploitation du destinataire.

#### Suppression pour tous

Un expéditeur peut retirer son message dans les deux vues. L’action vérifie le participant, prend un verrou, efface le texte et les métadonnées du média, marque `deleted_for_everyone_at`, puis supprime le fichier privé. Un événement Echo de modification actualise immédiatement la conversation de l’autre membre. Le fil conserve seulement un tombstone indiquant que le message a été supprimé; son contenu n’est plus récupérable depuis l’application.

#### Exécution et fichiers concernés

Appliquer la migration de cette tranche dans l’environnement visé :

```powershell
php artisan migrate --path=database/migrations/2026_12_13_180800_add_ephemeral_controls_to_campus_group_conversations_and_messages.php --no-interaction
php artisan migrate:status --no-interaction
```

La tâche planifiée nécessite le scheduler Laravel actif. Confirmer son inscription avec `php artisan schedule:list --no-interaction`. Les changements de lecture unique et de suppression utilisent aussi le canal Echo privé; le polling Livewire visible constitue le repli pour les mises à jour du fil.

| Fichier | Responsabilité |
| --- | --- |
| `database/migrations/2026_12_13_180800_add_ephemeral_controls_to_campus_group_conversations_and_messages.php` | Configure la durée de conservation, le statut vue unique et les dates d’expiration/suppression |
| `app/Models/CampusGroupConversation.php` | Expose le réglage partagé de durée de vie |
| `app/Models/CampusGroupMessage.php` | Expose l’expiration, l’état de lecture unique et le tombstone de suppression |
| `app/Livewire/Community/CampusGroupConversation.php` | Valide le réglage, inscrit l’expiration, contrôle la suppression et recharge le fil |
| `app/Http/Controllers/Community/CampusGroupMessageMediaController.php` | Verrouille le premier accès à une image unique et refuse les téléchargements répétitifs |
| `app/Events/CampusGroupPrivateMessageChanged.php` | Diffuse les changements sur le canal privé de la conversation |
| `app/Console/Commands/Community/PurgeExpiredCampusGroupMessages.php` | Purge les messages arrivés à expiration et les fichiers déjà consultés |
| `routes/console.php` | Planifie le nettoyage chaque minute |
| `routes/web.php` | Protège la route POST de lecture unique |
| `resources/js/app.js` | Gère l’ouverture temporaire de l’image et révoque son URL locale |
| `resources/views/livewire/community/campus-group-conversation.blade.php` | Contrôle la durée, l’option vue unique, la suppression et le visionneur temporaire |

### Réponses, réactions et modification des messages

Les messages privés prennent maintenant en charge les réponses citées, les réactions rapides et la modification de texte. Une réponse conserve un lien vers le message d’origine; le fil affiche son auteur et un extrait. Le lien est limité à la même conversation et une réponse vers un message supprimé ou expiré est rejetée. Si le message source est ensuite supprimé, sa clé étrangère devient nulle et les anciennes réponses restent lisibles sans conserver de relation invalide.

Un membre peut avoir au plus une réaction par message. Cliquer sur sa réaction actuelle la retire; sélectionner une autre remplace la réaction. Les emojis sont limités à une liste approuvée côté serveur, et les agrégats de réactions sont chargés ensemble pour éviter une requête par message. Quand un message est supprimé pour tous, ses réactions sont également effacées. Quand le message expire puis est purgé, les réactions sont supprimées par la contrainte `cascadeOnDelete`.

L’auteur peut modifier le texte d’un message pendant les 15 minutes qui suivent son envoi. La durée est contrôlée à nouveau sous verrou SQL au moment de l’enregistrement. Les messages supprimés et les textes vides ne peuvent pas être modifiés. L’état modifié est visible dans le fil et un événement Echo met à jour les deux côtés de la conversation.

#### Installation

Appliquer la migration qui ajoute la relation de réponse, la date de modification et la table des réactions :

```powershell
php artisan migrate --path=database/migrations/2026_12_13_182148_add_reply_and_reaction_support_to_campus_group_messages.php --no-interaction
php artisan migrate:status --no-interaction
```

#### Fichiers concernés

| Fichier | Responsabilité |
| --- | --- |
| `database/migrations/2026_12_13_182148_add_reply_and_reaction_support_to_campus_group_messages.php` | Crée le lien de réponse, l’horodatage d’édition et l’index unique des réactions |
| `app/Models/CampusGroupMessage.php` | Déclare les champs d’édition et la relation vers le message cité |
| `app/Livewire/Community/CampusGroupConversation.php` | Vérifie les droits, l’appartenance au fil, la fenêtre de 15 minutes et la liste d’emojis autorisés |
| `resources/views/livewire/community/campus-group-conversation.blade.php` | Affiche les citations, les compteurs, les réactions et les états de réponse/édition |
| `app/Events/CampusGroupPrivateMessageChanged.php` | Actualise le contenu et les réactions via le canal Echo privé existant |

# Accueil et expérience éditoriale du blog

### Introduction

Cette tranche harmonise l’accueil et les pages du blog autour de l’identité visuelle GauDev. Elle clarifie les premiers parcours vers les formations et les articles, améliore les liens de navigation dans le contenu long, et conserve les données éditoriales déjà administrées.

Les pages concernées sont la page d’accueil (`/`) et le blog (`/posts` et le détail d’un article). Aucun schéma de base, route ou dépendance n’est ajouté.

### Page d’accueil

`resources/views/pages/site/⚡home.blade.php` porte la page d’accueil Volt. Le conteneur utilise `gaudev-shared-design`, la classe de styles partagés déjà employée dans l’application. Le héros conserve son contenu dynamique et ajoute trois repères sous l’appel à l’action : projets concrets, parcours guidés et retours de formateur. La bande de technologies sépare chaque nom dans son propre élément pour un affichage flexible sur petit écran.

Le fond du héros utilise deux dégradés radiaux en clair et en sombre, posés sur un calque décoratif distinct. La classe `.home-ambient-wash` déplace très légèrement ce calque sur 28 secondes; elle n’anime ni le texte, ni les boutons, ni les images. La règle `prefers-reduced-motion: reduce` désactive l’animation et le `will-change` pour les personnes qui demandent une réduction des mouvements.

L’accueil continue à afficher les sections de services et projets seulement lorsqu’elles disposent de contenu. Le présent changement ajoute les repères éditoriaux au héros sans remplacer ces sections ni leurs ressources Livewire.

#### Découverte de la communauté Campus

La section **Communauté GauDev**, placée après les formations, présente jusqu’à trois groupes Campus actifs et publics. Le composant Volt ne charge que les groupes ayant `is_active = true` et `visibility = public`, avec leurs nombres de membres actifs et de publications; aucune donnée d’un groupe privé n’est incluse dans la requête. Cette liste n’est pas mise en cache afin qu’un changement de visibilité soit appliqué sans délai depuis l’accueil.

Chaque carte affiche la bannière et l’avatar du groupe s’ils sont configurés, sinon une illustration Flux UI, puis le nom, la description, le nombre de membres et le volume de discussions. Les images passent par `CampusGroupAssetController`, qui vérifie que le groupe peut être consulté avant de servir le fichier. La carte mène à la page authentifiée du groupe; un visiteur est envoyé vers la connexion et revient ensuite sur la destination demandée. Le lien **Explorer la communauté** ouvre `/communaute`. Si aucun groupe public actif n’existe, l’accueil conserve la section et affiche une invitation vers le fil communautaire.

Les libellés de la section passent par `__()` pour être traduisibles. La mise en page se replie en une colonne sur mobile, puis en deux et trois cartes selon la largeur disponible, avec bordures discrètes, contraste clair/sombre et focus clavier visible.

### Illustration éditoriale réutilisable

`resources/views/components/editorial-hero-art.blade.php` est un composant Blade décoratif, utilisé dans les héros éditoriaux du blog. Il remplace l’ancienne composition de cercles par une carte de parcours en quatre étapes : fondamentaux, ateliers, évaluations et attestation. Cette carte est masquée sur mobile pour éviter de réduire la place disponible au titre et à l’action principale.

La carte indique le caractère pratique du parcours et suit les thèmes clair et sombre. Elle reste décorative (`aria-hidden`) : les mêmes informations sont déjà communiquées par les pages et les sections voisines. Le slot du composant conserve la possibilité de fournir une icône propre au contexte.

### Index du blog

`resources/views/components/posts-banner.blade.php` conserve le titre, l’introduction et les statistiques issus des réglages éditoriaux. Il ajoute deux liens internes :

- **Explorer les articles** rejoint `#scroll-to-reference`, l’ancre de la liste et de ses filtres;
- **Recevoir les nouveautés** rejoint `#blog-newsletter-section`.

`resources/views/pages/posts/⚡index.blade.php` applique les styles partagés au conteneur et nomme la section d’inscription à la newsletter afin que ce second lien fonctionne. Les filtres et la liste existants gardent leur logique Livewire.

### Détail d’un article

`resources/views/pages/posts/⚡show.blade.php` applique aussi les styles partagés. Le héros propose **Commencer la lecture**, qui mène à `#article-body`, ainsi qu’un retour vers l’index des articles. L’élément qui contient le contenu riche reçoit l’identifiant `article-body` et un décalage de défilement pour rester visible sous les en-têtes fixes.

Le rendu localisé de l’article, la progression de lecture, les favoris, les commentaires et les recommandations existants restent dans leurs composants habituels. Les ajouts servent à guider la lecture; ils ne changent ni le stockage ni la publication des articles.

### Adaptation visuelle et accessibilité

- Les actions restent utilisables au clavier et affichent un anneau de focus visible.
- Les liens utilisent des ancres nommées et ont un libellé explicite.
- Les héros s’adaptent aux écrans étroits; l’illustration secondaire n’apparaît qu’à partir du breakpoint `lg`.
- Les surfaces, bordures et textes définissent leurs variantes `dark:`.
- Les libellés ajoutés utilisent `__()` pour entrer dans le catalogue de traduction.
- Le composant de parcours est marqué décoratif afin d’éviter une répétition inutile aux lecteurs d’écran.

### Fichiers concernés

| Fichier | Responsabilité |
| --- | --- |
| `resources/views/pages/site/⚡home.blade.php` | Héros et sections de la page d’accueil |
| `app/Models/CampusGroup.php` | Fournit la visibilité, les comptages de membres/publications et les URL d’images publiques |
| `app/Http/Controllers/Community/CampusGroupAssetController.php` | Sert les images du groupe après vérification de la visibilité |
| `routes/web.php` | Déclare les destinations de la communauté et du groupe |
| `resources/views/components/editorial-hero-art.blade.php` | Carte de parcours réutilisable des héros éditoriaux |
| `resources/views/components/posts-banner.blade.php` | Héros et raccourcis de l’index du blog |
| `resources/views/pages/posts/⚡index.blade.php` | Liste, filtres et inscription aux nouveautés |
| `resources/views/pages/posts/⚡show.blade.php` | Héros et contenu du détail d’article |

### Vérification et maintenance

La compilation complète des vues se vérifie avec :

```powershell
php artisan view:clear --no-interaction
php artisan view:cache --no-interaction
```

Si une ancre change dans une page, mettre à jour le lien correspondant dans le composant du héros. Garder l’illustration informative secondaire absente sur mobile pour laisser les actions principales immédiatement visibles.

# Pages éditoriales : articles, projets et services

### Objectif

Ce guide décrit la structure des pages publiques de détail des articles, projets et services GauDev. Il sert à garder une lecture confortable, une navigation claire vers les informations utiles et une présentation cohérente entre les thèmes clair et sombre.

La direction visuelle s’appuie sur deux principes observés dans les références professionnelles consultées : une page éditoriale expose rapidement sa date, son sujet, son auteur et son temps de lecture, comme les articles de [Stripe Engineering](https://stripe.dev/engineering) ; une interface conserve une hiérarchie visuelle sobre et limite les éléments qui se disputent l’attention, principe décrit dans la [refonte de design de Linear](https://linear.app/now/behind-the-latest-design-refresh). Ces références ont servi de repères, sans reprendre leur identité graphique.

### Sources de contenu et administration

Les vues lisent le contenu localisé des modèles et gardent l’administration dans les ressources Filament existantes :

| Type de page | Vue publique | Ressource Filament | Modèle |
| --- | --- | --- | --- |
| Article | `resources/views/pages/posts/⚡show.blade.php` | `app/Filament/Resources/Posts/PostResource.php` | `App\Models\Post` |
| Projet | `resources/views/pages/projets/show.blade.php` | `app/Filament/Resources/Projects/ProjectResource.php` | `App\Models\Project` |
| Service | `resources/views/pages/services/⚡show.blade.php` | `app/Filament/Resources/Services/ServiceResource.php` | `App\Models\Service` |

Les titres, extraits, contenus, images, catégories, dates, liens, expertises et documents sont alimentés par les données des modèles. Une modification de présentation se fait dans la vue correspondante ; une modification de contenu se fait dans la ressource Filament et les champs du modèle, sans ajouter de texte fictif dans le gabarit.

### Principes de mise en page

#### Lecture du contenu

- Le corps d’un article est limité à `72ch` pour éviter des lignes trop longues.
- Les corps de projet et de service sont limités à `76ch` dans leur colonne principale.
- Les contenus riches continuent d’être rendus par `renderLocalizedRichContent()`, afin de préserver leur localisation et le rendu sécurisé existant.
- Les galeries, documents, études de cas, commentaires et contenus associés restent des sections distinctes sous le corps éditorial.

#### Panneau latéral

- Les informations de lecture, de projet ou de service restent dans une colonne secondaire sur grand écran.
- Le panneau reste visible pendant la lecture sur grand écran avec `sticky` et reprend le flux normal sur petit écran.
- Les cartes utilisent une bordure discrète, un fond adapté au thème et un rayon `rounded-2xl`. Les ombres fortes ont été retirées pour donner la priorité au texte et aux médias.
- Les métadonnées sont présentées en lignes compactes ; les actions et les contenus optionnels n’apparaissent que lorsque les données existent.
- La carte auteur du blog utilise une disposition horizontale compacte pour réduire la hauteur de la colonne.

### Détail par page

#### Article

Le héros présente le sujet, la catégorie, la date, l’auteur, les vues et la durée estimée de lecture. Le bouton « Commencer la lecture » mène directement au corps de l’article. Le panneau latéral fournit les repères de lecture, l’auteur, les documents éventuels, les thématiques, l’inscription à la lettre d’information et les commandes de partage.

Le corps de l’article a une largeur de lecture dédiée. Les liens vers les articles précédent, suivant et similaires restent après le contenu principal.

#### Projet

Le héros conserve le statut, le lieu, les dates, les thèmes et les liens vers le site ou le dépôt du projet. La section de contenu rassemble le texte éditorial, l’étude de cas, la galerie et les documents. Le panneau secondaire résume le statut, le lieu, les dates, le nombre de médias et les thèmes techniques.

Les actions d’étoile et d’épinglage restent liées au compte et au fonctionnement existants ; cette amélioration ne modifie pas leur logique métier.

#### Service

Le héros expose les appels à l’action de contact et de découverte de l’approche. La colonne de contenu présente ensuite le texte riche, la galerie et les documents disponibles. Le panneau secondaire synthétise le statut, les médias, les documents, la date de mise à jour et les expertises.

### Responsive et thèmes

La grille passe à une seule colonne avant le point de rupture `lg`. Le panneau latéral se retrouve alors après le contenu principal, ce qui garde une lecture linéaire sur téléphone et tablette. Les vues conservent leurs variantes `dark:` sur les fonds, textes, bordures et liens pour éviter les contrastes incohérents.

Pour ajouter une donnée au panneau, utiliser les champs existants du modèle et protéger son rendu par une condition Blade lorsque la valeur peut être vide. Toute nouvelle ligne doit garder un libellé court, une valeur lisible sur mobile et une variante de couleur pour les deux thèmes.

### Vérification après modification

Après un changement de gabarit :

1. Compiler les vues avec `php artisan view:cache --no-interaction`.
2. Vérifier chaque page en thème clair et sombre.
3. Vérifier le passage en une colonne sur mobile et le panneau sticky sur grand écran.
4. Vérifier les contenus facultatifs absents : image, date, tags, documents et liens externes.
5. Pour une modification de comportement, ajouter une couverture ciblée selon les conventions du dépôt.

Cette tranche modifie uniquement la présentation : largeur de lecture, densité des panneaux latéraux et format de la carte auteur. Elle ne change pas les données, les autorisations, les liens externes ni les actions existantes.

# Recherche intelligente du tableau de bord

### Introduction

La recherche du tableau de bord réunit les raccourcis de navigation, les formations accessibles, leurs modules, les événements et, dans le contexte Notifications, les notifications de l’utilisateur. Les résultats sont préparés par le composant Livewire `App\Livewire\Dashboard\LearningSearch`, puis rendus dans `resources/views/livewire/dashboard/learning-search.blade.php`.

Ce document explique la correction de l’erreur `Array to string conversion` et le contrat de données utilisé entre le composant et sa vue.

### Origine de l’erreur

Les champs renvoyés par `HasLocalizedContent::localized()` ont volontairement un type de retour `mixed`. Une traduction peut être un texte, mais certaines données de traduction ou de notification peuvent aussi être des tableaux. La recherche concaténait auparavant des valeurs du catalogue comme si elles étaient toujours des chaînes. Blade recevait également directement des titres localisés dans certains résultats. Un tableau utilisé dans une concaténation PHP ou échappé par Blade provoquait une erreur HTTP 500.

### Règle de données

Tous les champs destinés à être affichés dans les résultats sont préparés comme du texte avant d’être transmis à la vue. Les valeurs destinées à la recherche sont normalisées séparément afin de comparer les mots-clés sans tenir compte des accents et de la casse.

#### `normalizeDisplayLabel(mixed $value): string`

Cette méthode transforme une valeur d’affichage en chaîne sûre :

1. Les tableaux sont parcourus récursivement, les valeurs vides sont ignorées puis les textes sont réunis par `·`.
2. Les valeurs scalaires et les objets `Stringable` sont convertis en texte.
3. Les autres types deviennent une chaîne vide au lieu d’être convertis implicitement.
4. Les balises HTML sont retirées et les espaces successifs sont réduits.

Elle est utilisée pour les libellés du catalogue, les champs localisés des formations, modules et annonces, ainsi que les titres et résumés de notifications.

#### `normalizeForSearch(mixed $value): string`

Cette méthode accepte les tableaux imbriqués et les valeurs textuelles, les aplatit récursivement, retire le balisage HTML, réduit les espaces, met le texte en minuscules et retire les accents. `searchNavigation()` l’utilise pour construire la chaîne de comparaison à partir du titre, du détail, des mots-clés et du groupe. La recherche ne concatène donc plus directement des valeurs de type inconnu.

### Parcours des résultats

#### Navigation

`navigationCatalog()` construit les raccourcis autorisés selon le rôle du compte. Avant de retourner la collection, il normalise `title`, `detail`, `href`, `icon`, `group` et `keywords`. Cela couvre à la fois les raccourcis rapides et les résultats filtrés.

`searchNavigation()` découpe la requête en termes, compare chaque terme aux champs normalisés, classe les résultats selon la correspondance du titre, puis limite la liste aux six meilleurs liens.

#### Formations et modules

`searchCourses()` et `searchModules()` appliquent les règles de publication et de visibilité. Au moment de préparer les résultats, les titres et sous-titres localisés sont convertis en chaînes. Un sous-titre vide utilise le libellé de remplacement « Formation publiée ».

#### Événements

`searchEvents()` filtre les annonces actives, non expirées et visibles par l’utilisateur. Le titre et le message localisés sont normalisés avant d’être rendus. La date remplace le détail textuel lorsqu’une date de début est définie.

#### Notifications

`searchNotifications()` sélectionne les notifications du compte courant, limite le volume analysé, puis prépare titre, détail, badge et lien. Le titre et le détail acceptent aussi les tableaux de données et sont convertis avec `normalizeDisplayLabel()`.

`formatNotification()` prépare de la même manière les notifications récentes affichées dans le panneau. Les valeurs non textuelles y reçoivent un libellé de remplacement au lieu d’être converties implicitement.

### Vue associée

`resources/views/livewire/dashboard/learning-search.blade.php` affiche uniquement les collections préparées par le composant. Les champs de résultat utilisés dans le texte doivent rester des chaînes (`title`, `detail`, `group`, `type` et `readLabel`). Les URL et noms d’icônes restent également des champs scalaires dédiés.

Lorsqu’un nouveau type de résultat est ajouté :

1. Définir ses règles d’accès dans la requête qui le récupère.
2. Normaliser les libellés avant de construire le tableau transmis à Blade.
3. Ne jamais concaténer directement une valeur issue d’un champ localisé, JSON ou d’une notification.
4. Ajouter une limite de volume et un `wire:key` stable à sa boucle Blade.

### Fichiers concernés

- `app/Livewire/Dashboard/LearningSearch.php` : collecte, filtrage, autorisation et normalisation des résultats.
- `app/Concerns/HasLocalizedContent.php` : fournit `localized()` et explique pourquoi le résultat peut être de type mixte.
- `resources/views/livewire/dashboard/learning-search.blade.php` : rendu des résultats déjà préparés.

### Vérification effectuée pour cette correction

- `php -l app/Livewire/Dashboard/LearningSearch.php` : réussi.
- `vendor/bin/pint --dirty --format agent` : réussi.
- `php artisan view:clear --no-interaction` puis `php artisan view:cache --no-interaction` : réussis.
- `git diff --check` : réussi.

Les tests applicatifs n’ont pas été exécutés dans cette correction.

# Configurer les secrets et intégrations

Ce guide indique où créer les identifiants et où les enregistrer dans GauDev. Les clés entrées dans l’administration sont conservées dans le champ chiffré `IntegrationSecrets.credentials`. L’interface ne recharge jamais le contenu d’un secret existant : elle indique seulement qu’une valeur est déjà enregistrée.

### Accéder au coffre d’intégrations

1. Ouvrir `/admin/integration-secrets` avec un compte ayant le rôle `super_admin`.
2. Ouvrir la section correspondant au service.
3. Renseigner les champs indiqués dans ce guide, puis cliquer sur **Enregistrer**.
4. Pour remplacer un secret, saisir la nouvelle valeur et enregistrer. Pour le supprimer, cocher **Supprimer le secret enregistré** à côté du champ, puis enregistrer.

Les secrets inscrits dans le coffre chiffré priment sur les valeurs correspondantes de l’environnement. Les réglages sont appliqués à l’exécution. Après rotation d’une clé ou d’un mot de passe, redémarrer les processus longue durée qui gardent leur configuration en mémoire, par exemple les workers de queue, Octane et Reverb.

### Envoyer les e-mails

La section **Configuration des services** contient les réglages généraux :

| Champ Filament | Valeur à renseigner |
| --- | --- |
| **Transport e-mail (MAIL_MAILER)** | `smtp`, `postmark`, `resend` ou `ses` selon le fournisseur. `log` et `array` servent au journal et aux tests; ils ne livrent pas de courrier. |
| **Adresse d’expédition (MAIL_FROM_ADDRESS)** | Adresse autorisée par le fournisseur et visible par les destinataires. |
| **Nom d’expédition (MAIL_FROM_NAME)** | Nom public de l’application ou de l’organisation. |
| **Hôte SMTP (MAIL_HOST)** | Serveur donné par le fournisseur. |
| **Port SMTP (MAIL_PORT)** | En général `587` avec `smtp`/STARTTLS ou `465` avec `smtps`/SSL-TLS. Suivre les paramètres indiqués par le fournisseur. |
| **Sécurité SMTP (MAIL_SCHEME)** | `smtp` pour STARTTLS ou `smtps` pour SSL/TLS. |

Dans **E-mail, AWS & Diffusion**, renseigner les identifiants correspondant au transport choisi :

| Transport | Champs secrets à remplir |
| --- | --- |
| SMTP | **Identifiant SMTP** (`mail.smtp_username`) et **Mot de passe SMTP** (`mail.smtp_password`). **URL SMTP** (`mail.smtp_url`) peut remplacer les champs hôte, port et identifiants; elle contient des identifiants et doit rester secrète. |
| Postmark | **Clé API Postmark** (`mail.postmark_api_key`), généralement le Server API Token du serveur Postmark. |
| Resend | **Clé API Resend** (`mail.resend_api_key`). |
| Amazon SES | Sélectionner `ses`, renseigner **AWS Access Key ID** et **AWS Secret Access Key**. Définir aussi la région AWS dans l’environnement (`AWS_DEFAULT_REGION`) et autoriser l’expéditeur dans SES. |

Pour Gmail/Google Workspace par SMTP, l’hôte habituel est `smtp.gmail.com`, avec le port et le mécanisme de sécurité compatibles avec le compte. Un mot de passe d’application Google exige la validation en deux étapes et Google le recommande seulement lorsqu’une connexion OAuth n’est pas disponible. Pour une plateforme, privilégier un fournisseur transactionnel avec un domaine d’envoi vérifié plutôt qu’un compte personnel.

Après l’enregistrement, utiliser l’action **Envoyer un test** dans une campagne de newsletter de test pour confirmer la livraison. Vérifier aussi les dossiers indésirables, les journaux de l’application, les limites du fournisseur ainsi que la configuration SPF/DKIM/DMARC du domaine d’envoi.

### Configurer un fournisseur d’IA

Dans **Configuration des services**, choisir **Fournisseur IA par défaut**. Dans **Fournisseurs IA**, coller la clé dans le champ du fournisseur sélectionné. Une clé d’abonnement à l’interface web d’un assistant n’est pas nécessairement une clé d’API; créer une clé de développeur depuis le portail API du fournisseur.

| Fournisseur | Champ Filament | Où créer l’identifiant |
| --- | --- | --- |
| OpenAI | **Clé API OpenAI** (`ai.providers.openai.key`) | [Portail des clés API OpenAI](https://platform.openai.com/api-keys). L’usage API et la facturation sont distincts d’un abonnement ChatGPT. |
| Anthropic / Claude | **Clé API Anthropic** (`ai.providers.anthropic.key`) | [Claude Console — créer une clé API](https://platform.claude.com/docs/en/get-api-key). Choisir une clé destinée à appeler l’API Claude. |
| Google Gemini | **Clé API Gemini** (`ai.providers.gemini.key`) | [Google AI Studio / Gemini API](https://aistudio.google.com/app/apikey). Vérifier le projet Google, le quota et la facturation applicables. |
| Azure OpenAI | **Clé API Azure OpenAI** (`ai.providers.azure.key`) | Créer ou ouvrir une ressource Azure OpenAI. Son endpoint, sa version d’API et ses déploiements sont configurés dans l’environnement, pas dans ce champ secret. |
| Amazon Bedrock | **Jeton Bedrock** (`ai.providers.bedrock.key`), **AWS Access Key ID** (`ai.providers.bedrock.access_key_id`), **AWS Secret Access Key** (`ai.providers.bedrock.secret_access_key`) et, si temporaire, **AWS Session Token** (`ai.providers.bedrock.session_token`) | Créer des identifiants IAM avec les droits minimaux nécessaires et configurer la région Bedrock dans l’environnement. |
| Mistral | **Clé API Mistral** (`ai.providers.mistral.key`) | Créer une clé dans le tableau de bord API Mistral. |
| DeepSeek | **Clé API DeepSeek** (`ai.providers.deepseek.key`) | Créer une clé dans la plateforme API DeepSeek. |
| Groq | **Clé API Groq** (`ai.providers.groq.key`) | Créer une clé dans la console Groq. |
| Cohere | **Clé API Cohere** (`ai.providers.cohere.key`) | Créer une clé dans le tableau de bord API Cohere. |
| ElevenLabs | **Clé API ElevenLabs** (`ai.providers.eleven.key`) | Créer une clé API depuis le profil développeur ElevenLabs. |
| Jina | **Clé API Jina** (`ai.providers.jina.key`) | Créer une clé dans la console Jina. |
| OpenRouter | **Clé API OpenRouter** (`ai.providers.openrouter.key`) | Créer une clé dans le tableau de bord OpenRouter. |
| VoyageAI | **Clé API VoyageAI** (`ai.providers.voyageai.key`) | Créer une clé API dans le tableau de bord VoyageAI. |
| xAI | **Clé API xAI** (`ai.providers.xai.key`) | Créer une clé dans la console développeur xAI. |
| Ollama | **Clé API Ollama** (`ai.providers.ollama.key`) | Facultative si l’instance locale ne demande pas d’authentification. L’URL de l’instance est définie par `OLLAMA_URL`. |
| API compatible OpenAI | **Clé API OpenAI Compatible** (`ai.providers.openai-compatible.key`) | Créer la clé chez le fournisseur puis définir son endpoint dans `OPENAI_COMPATIBLE_URL`. |

Dans le formulaire, la clé va dans **Fournisseurs IA**; le choix du fournisseur utilisé par défaut va dans **Configuration des services → Fournisseur IA par défaut**. La liste des fournisseurs sélectionnables comme défaut est OpenAI, Anthropic, Gemini, Azure OpenAI, AWS Bedrock, Cohere, DeepSeek, Groq, Mistral, Ollama, OpenRouter et xAI. Les clés ElevenLabs, Jina, VoyageAI et OpenAI Compatible servent à leurs intégrations spécialisées et ne figurent pas dans cette liste de fournisseur par défaut. Enregistrer seulement les clés utiles. Certains usages (audio, images, embeddings ou reranking) ont leur propre fournisseur par défaut dans `config/ai.php` et peuvent demander une autre clé.

### Activer la connexion Google

La connexion OAuth Google et la clé Gemini sont deux intégrations distinctes. Pour la connexion :

1. Dans [Google Cloud Console](https://console.cloud.google.com/), sélectionner ou créer un projet.
2. Configurer l’écran d’autorisation OAuth (branding, audience et utilisateurs de test si l’application est encore en mode test).
3. Créer un identifiant OAuth de type **Application Web**.
4. Dans les URI de redirection autorisées, ajouter exactement l’URL du callback GauDev : - local : `http://localhost:8000/auth/google/callback`; - production : `https://votre-domaine/auth/google/callback`.
5. Copier le **Client ID** et le **Client secret** générés.
6. Dans GauDev → **Administration → Secrets et intégrations → OAuth, services tiers & infrastructure**, les coller respectivement dans **Google Client ID** (`socialite.providers.google.client_id`) et **Google Client Secret** (`socialite.providers.google.client_secret`), puis enregistrer.
7. Vérifier que `APP_URL` correspond au domaine utilisé. L’application construit automatiquement le callback `APP_URL/auth/google/callback`; ce callback se configure dans Google Cloud, il ne se colle pas dans le champ Client ID ou Client secret.
8. Tester `/auth/google/redirect` avec un compte Google de test autorisé.

Google exige que l’URI de redirection corresponde exactement à celle de l’application OAuth, y compris le protocole, le nom d’hôte et le chemin.

### Activer la connexion GitHub

1. Dans GitHub, ouvrir **Settings → Developer settings → OAuth Apps → New OAuth App**. Une OAuth App suffit pour la connexion utilisateur GauDev; ne créer une GitHub App que si un besoin de permissions d’application le justifie.
2. Définir le **Homepage URL** à `APP_URL`.
3. Définir l’**Authorization callback URL** à : - local : `http://localhost:8000/auth/github/callback`; - production : `https://votre-domaine/auth/github/callback`.
4. Enregistrer l’application, puis générer/copier son **Client ID** et son **Client secret**.
5. Dans GauDev → **Administration → Secrets et intégrations → OAuth, services tiers & infrastructure**, saisir les valeurs dans **GitHub Client ID** (`socialite.providers.github.client_id`) et **GitHub Client Secret** (`socialite.providers.github.client_secret`), puis enregistrer.
6. Vérifier `APP_URL`, puis tester `/auth/github/redirect`.

Google et GitHub apparaissent comme fournisseurs activés dès que les deux identifiants de leur fournisseur sont présents. Les routes de callback sont générées à partir de `APP_URL`.

### Clé de vérification Web Risk

La clé **Google Web Risk** n’est ni la clé OAuth Google, ni la clé Gemini, ni l’identifiant Analytics `G-…`. Dans Google Cloud, activer Web Risk API, activer la facturation applicable et créer une clé API restreinte à cette API. Dans GauDev → **Administration → Secrets et intégrations → Protection anti-hameçonnage**, renseigner **Clé API Google Web Risk** (`security.web_risk_api_key`), activer **Activer la vérification des liens externes** (`runtime.web_risk.enabled`), puis enregistrer.

La protection est désactivée par défaut. Interrupteur désactivé : les liens ne sont pas contrôlés. Interrupteur activé : les liens externes des formulaires décrits dans [la documentation Web Risk](#protection-liens-web-risk) sont vérifiés; sans clé ou si l’API est indisponible, les nouvelles publications comportant un lien sont refusées. Vérifier les quotas et la facturation Google Cloud après activation.

### Protéger, tester et dépanner les clés

- Ne jamais envoyer les clés dans un message, une capture d’écran, un dépôt Git, un lien partagé ou une variable JavaScript publique.
- Le coffre conserve les valeurs sous chiffrement et masque leur contenu lors d’un affichage ultérieur. Si une clé est perdue, la révoquer chez le fournisseur, en créer une nouvelle et la remplacer dans Filament.
- Vérifier que la base a été migrée et que `APP_KEY` reste stable : le coffre dépend du chiffrement Laravel.
- Si un secret est présent mais le service échoue, vérifier le fournisseur sélectionné, les quotas, les restrictions de clé, les URI de callback, le domaine d’envoi, le port/protocole SMTP et les journaux du fournisseur.
- Pour les callbacks OAuth, comparer l’URL configurée chez le fournisseur à `APP_URL` et au chemin indiqué ci-dessus caractère par caractère.

### Références officielles

- [Documentation Laravel 13 — Mail](https://laravel.com/php/docs/13.x/mail)
- [Documentation Google OAuth Web Server](https://developers.google.com/identity/protocols/oauth2/web-server)
- [Documentation GitHub — créer une OAuth App](https://docs.github.com/en/apps/oauth-apps/building-oauth-apps/creating-an-oauth-app)
- [Documentation Web Risk Lookup](https://docs.cloud.google.com/web-risk/docs/lookup-api)
- [Créer une clé Gemini](https://docs.cloud.google.com/gemini/platform/models/start/api-keys)
- [Créer une clé OpenAI](https://developers.openai.com/api/docs/quickstart)
- [Créer une clé Claude API](https://platform.claude.com/docs/en/get-api-key)
- [Mots de passe d’application Google](https://support.google.com/mail/answer/185833)

# Protection anti-hameçonnage des liens externes

Cette page décrit l’intégration de Google Web Risk Lookup dans GauDev. Le contrôle porte sur les URL explicitement écrites en `http://` ou `https://` dans les contenus envoyés par les utilisateurs.

### Activation du service

1. Dans Google Cloud, sélectionnez le projet qui hébergera l’intégration.
2. Activez **Web Risk API** et la facturation du projet.
3. Créez une clé API et limitez-la à Web Risk API. Si le serveur possède une adresse IP de sortie fixe, ajoutez aussi cette restriction.
4. Connectez-vous à GauDev avec un compte `super_admin`, puis ouvrez **Administration → Secrets et intégrations → Protection anti-hameçonnage**.
5. Saisissez la clé dans **Clé API Google Web Risk**, activez **Activer la vérification des liens externes**, puis enregistrez. La clé est stockée dans `IntegrationSecrets`, dont le champ `credentials` est chiffré; sa valeur enregistrée n’est jamais réaffichée dans le formulaire.

La protection est désactivée par défaut. Tant que l’interrupteur est désactivé, les contenus suivent le processus normal : les URL ne sont ni vérifiées ni envoyées à Google, même si une clé est enregistrée. Une fois activée, elle s’applique automatiquement aux formulaires listés ci-dessous. Si elle est activée sans clé valide ou si Web Risk ne répond pas, une publication contenant un lien est refusée.

Le service peut aussi lire `GOOGLE_WEB_RISK_API_KEY` depuis l’environnement. Le coffre d’intégrations est prioritaire pour la clé; l’activation reste contrôlée par l’interrupteur de Filament. Ne placez jamais la clé dans une vue, un script client, un dépôt Git ou un paramètre d’URL public.

### Fonctionnement à la publication

`App\Services\WebRiskUrlReputation` extrait les URL des champs envoyés, retire la ponctuation finale habituelle, élimine les doublons, puis interroge `https://webrisk.googleapis.com/v1/uris:search`. La requête ne transmet à Google que l’URL à vérifier et la clé API; le texte complet, le nom de l’auteur et les données du compte ne sont pas envoyés.

Le contrôle demande les catégories `MALWARE`, `SOCIAL_ENGINEERING`, `SOCIAL_ENGINEERING_EXTENDED_COVERAGE` et `UNWANTED_SOFTWARE`. Il est appelé avant l’enregistrement dans les parcours suivants :

- publications et liens de ressource de la communauté;
- réponses et sous-réponses des discussions, commentaires et réponses aux commentaires;
- publications, annonces, événements, nom et description des groupes Campus;
- messages privés des groupes Campus, y compris les modifications de messages;
- questions et réponses dans l’espace Questions-réponses.
- liens GitHub, LinkedIn, X et site web du profil apprenant ou formateur;
- liens et notes des remises de projets de module;
- liens et descriptions des copies de concours;
- URL et notes de rendez-vous Campus, ainsi que les URL et descriptions des événements formateur.

Une soumission peut contenir au maximum cinq URL distinctes à vérifier. Les URL vérifiées sont mises en cache pendant 60 minutes afin de réduire les appels et le coût du service. Seuls les contrôles sans verdict en cache consomment les limites configurées : 30 requêtes par utilisateur et par minute, et 300 requêtes par minute pour l’application. Ces limites sont réglables dans `config/services.php` (`services.web_risk.user_requests_per_minute` et `services.web_risk.requests_per_minute`).

### Décisions et erreurs

| Résultat du contrôle | Résultat pour l’utilisateur |
| --- | --- |
| Web Risk ne retourne aucune menace | Le contenu peut être enregistré. |
| Web Risk retourne une menace | Le champ concerné reçoit une erreur; le contenu n’est pas enregistré. |
| Clé absente | La publication contenant un lien est refusée avec un message de configuration manquante. |
| Délai dépassé, erreur réseau, réponse API invalide ou statut HTTP en erreur | La publication contenant un lien est refusée temporairement. Le contenu sans URL reste publiable. |
| Plus de cinq URL distinctes | La publication est refusée et demande de réduire le nombre de liens. |

Quand la protection est activée, le mode fermé en cas d’indisponibilité évite de présenter un lien comme vérifié alors que le fournisseur n’a pas répondu. Il rend donc nécessaire une clé valide et un accès à Web Risk pour publier des liens externes.

### Exploitation et vérification

Les contrôles automatisés utilisent `Http::fake()` et ne contactent pas Google. Pour les lancer :

```powershell
php artisan test --compact tests/Feature/WebRiskUrlReputationTest.php tests/Feature/CommunityPlatformTest.php tests/Feature/IntegrationSecretsTest.php
```

La configuration runtime est appliquée par `RuntimeIntegrationSettings`. Après une modification de la clé dans Filament, la valeur est disponible dans le processus courant. Si la clé est configurée dans l’environnement et que la configuration Laravel est mise en cache, reconstruisez le cache de configuration lors du déploiement.

Les réponses sûres et dangereuses sont mises en cache pendant une heure. Une erreur du fournisseur n’est pas considérée comme un verdict sûr et n’est pas conservée comme telle. Les quotas Google Cloud et les coûts associés doivent être surveillés dans Google Cloud Console.

### Limites importantes

- Web Risk classe les URL connues comme dangereuses; ce service ne garantit pas qu’un site inconnu ou nouvellement créé est légitime.
- Le contrôle porte sur les nouvelles soumissions des formulaires listés ci-dessus. Les liens déjà enregistrés ne sont pas rescannés automatiquement à l’affichage.
- Les URL ajoutées par les formulaires Filament de gestion éditoriale et d’autres points d’écriture non listés ici ne sont pas contrôlées par ce service.
- Cette vérification ne remplace pas l’échappement HTML, la validation des entrées, les autorisations, les requêtes Eloquent paramétrées, les protections CSRF ou les en-têtes de sécurité.
- La vérification transmet chaque URL au service Google Web Risk. Évitez d’insérer dans un lien des jetons, des identifiants ou des paramètres privés.

### Fichiers principaux

| Fichier | Rôle |
| --- | --- |
| `app/Services/WebRiskUrlReputation.php` | Extraction, normalisation, cache, appel Web Risk et refus en cas d’incertitude |
| `config/services.php` | Clé d’environnement, clé runtime et endpoint Web Risk |
| `app/Settings/IntegrationSecrets.php` | Stockage chiffré des identifiants d’intégration |
| `app/Support/RuntimeIntegrationSettings.php` | Application de la clé du coffre dans la configuration runtime |
| `app/Filament/Pages/ManageIntegrationSecrets.php` | Formulaire d’administration pour enregistrer ou remplacer la clé |
| `tests/Feature/WebRiskUrlReputationTest.php` | Menaces, verdict sûr, cache, absence de clé, erreur fournisseur et limite de liens |

### Filtre des formations du suivi apprenant

Sur `/trainer/learners`, le filtre de formation utilise un menu radio FluxUI plutôt qu’une liste native du navigateur. Les libellés longs restent lisibles, le menu possède une hauteur défilable et sa largeur est limitée à celle de l’écran. La grille des filtres passe sur plusieurs lignes aux tailles tablette et mobile; la valeur continue d’être synchronisée avec le paramètre `formation` de l’URL.

# Déploiement continu de GauDev avec GitHub Actions et Hostinger

Ce guide décrit le pipeline CI/CD du dépôt GauDev, depuis une modification dans VS Code jusqu’à sa mise en production sur Hostinger. Un push sur la branche **main** déclenche les contrôles automatiques. Le déploiement attend la réussite de la matrice CI PHP 8.4/8.5; GitHub Actions met ensuite à jour le code sur Hostinger, installe les dépendances PHP de production, applique les migrations, transfère les assets Vite et optimise Laravel.

Le serveur garde son propre fichier **.env**. Le pipeline ne copie pas la configuration locale ni les secrets applicatifs vers Hostinger.

### Initialiser le compte administrateur et les données

Le déploiement automatique applique les migrations, mais ne lance pas `db:seed`. Pour initialiser une base vide, configure d’abord dans le fichier **.env** de Hostinger, à la racine Laravel (le dossier qui contient `artisan`) :

```dotenv
GAUDEV_ADMIN_NAME="Administrateur GauDev"
GAUDEV_ADMIN_EMAIL="votre-adresse-administrateur@example.com"
GAUDEV_ADMIN_PASSWORD="replace-with-a-unique-secret"
```

Le nom est facultatif. Utilise une adresse que tu contrôles et un mot de passe unique d’au moins 16 caractères. Saisis ces valeurs dans le `.env` du serveur, jamais dans le dépôt ou les secrets GitHub Actions : ces derniers ne sont pas injectés dans l’application par ce workflow.

Après déploiement du code, connecte-toi au serveur par SSH, place-toi dans le dossier Laravel, puis exécute :

```bash
php artisan config:clear
php artisan config:cache
php artisan migrate --force
php artisan db:seed --force
```

Le seeder crée le compte actif et vérifié puis lui attribue le rôle `super_admin` avant les seeders de contenu. Pour une adresse déjà associée à un compte actif et vérifié, il ne remplace pas le mot de passe existant. Une base vide sans les deux variables requises arrête le seeding complet avant l’import des données géographiques et évite un résultat partiel trompeur.

Le premier seeding peut prendre plusieurs minutes à cause de l’import des pays, états et villes. Les seeders sont conçus pour être relancés sans dupliquer les contenus. Après la création initiale du compte, retire `GAUDEV_ADMIN_PASSWORD` du `.env`; configure-le à nouveau seulement si tu initialises une autre base vide.

Ne lance jamais `php artisan migrate:fresh` en production : cette commande supprime toutes les tables et leurs données. Pour appliquer des migrations sans effacer la base, utilise `php artisan migrate --force`.

### Vue d’ensemble

```
VS Code
  └─ commit et push vers main
       └─ GitHub Actions
            ├─ workflow tests : PHP 8.4 et 8.5, types, Pint et tests
            ├─ workflow lint : Pint, exécuté indépendamment
            └─ si la matrice CI passe sur main
                 └─ SSH vers Hostinger
                      ├─ git pull --ff-only
                      ├─ Composer en mode production
                      ├─ migrations Laravel
                      ├─ transfert de public/build par SCP
                      └─ php artisan optimize
```

Les workflows sont dans :

- **.github/workflows/tests.yml** : CI et déploiement Hostinger;
- **.github/workflows/lint.yml** : contrôle de qualité Pint.

### 1. Préparer le dépôt dans VS Code

#### Vérifier le projet et les changements

Ouvrir le dépôt GauDev dans VS Code, puis utiliser le terminal intégré pour contrôler la branche et l’état du dépôt :

```
git branch --show-current
git status --short
git diff --check
```

La branche de production utilisée par le pipeline est **main**. Le nom doit rester exactement **main** dans Git, même si l’interface GitHub est affichée en français.

Pour les changements frontend, garder **package.json** et **package-lock.json** cohérents. Si une dépendance a changé, mettre à jour le lockfile dans l’environnement de développement, puis committer les deux fichiers :

```
npm install
git status --short
```

Ne pas committer **node_modules**, **vendor**, **public/build**, **.env** ni une clé privée. Ces chemins sont ignorés ou doivent rester hors du dépôt.

#### Contrôler et envoyer les changements

Faire les vérifications adaptées avant l’envoi :

```
composer lint
composer types:check
php artisan test
npm run build
```

Puis stage, commit et push :

```
git add chemin/du/fichier-modifié
git commit -m "Décrire le changement"
git push origin main
```

Dans VS Code, les mêmes opérations sont disponibles dans **Contrôle de code source** : examiner les fichiers, les stage, écrire le message de commit, valider, puis pousser vers **origin/main**.

### 2. Configurer l’accès SSH dans Hostinger

#### Informations de connexion utilisées

Les valeurs de connexion configurées pour ce déploiement sont :

| Réglage | Valeur |
| --- | --- |
| Hôte SSH |  |
| Port SSH |  |
| Utilisateur SSH |  |
| Répertoire Laravel | /home//domains/cadersaasbl.com/portfolio |
| Dépôt Git distant | https://github.com/gauthierlobanga/portofolio.git |
| Branche de production | main |

Ces valeurs de connexion ne remplacent pas le fichier **.env** de production. Les mots de passe, clés API et autres credentials applicatifs ne doivent pas être ajoutés à ce guide.

#### Autoriser la clé utilisée par GitHub Actions

Dans hPanel, ouvrir **Sites web → sélectionner le site → Avancé → Accès SSH → Clés SSH**. La clé d’authentification du pipeline est enregistrée sous le nom **GitHub Actions GauDev**.

Il y a deux rôles de clé différents :

1. **Clé cliente SSH** : la partie publique est autorisée dans hPanel. La partie privée est enregistrée uniquement comme secret GitHub **HOSTINGER_SSH_PRIVATE_KEY**.
2. **Clé hôte SSH Hostinger** : elle identifie le serveur auquel le runner se connecte. Son empreinte ED25519 est vérifiée par le workflow avant toute connexion.

La clé privée cliente ne doit jamais être collée dans le dépôt, un fichier Markdown, une variable publique GitHub, une capture d’écran ou un message.

#### Vérifier le répertoire du dépôt sur le serveur

La connexion interactive au serveur a confirmé le chemin, la branche et le remote. Pour refaire ces vérifications si nécessaire :

```
ssh -p <port-ssh> <utilisateur-ssh>@<IP-SERVEUR>
cd /home/<utilisateur-ssh>/domains/cadersaasbl.com/portfolio
pwd -P
git rev-parse --is-inside-work-tree
git branch --show-current
git remote get-url origin
git status --short
```

Le déploiement attend un dépôt Git sur **main**, lié au dépôt GitHub ci-dessus. Le **git pull --ff-only** du workflow refuse une branche distante qui ne peut pas avancer sans fusion. Ne pas corriger un échec en exécutant **git reset --hard** ou en supprimant des fichiers non suivis sans en avoir vérifié le contenu.

Lors de la vérification initiale, **public/default.php** apparaissait comme fichier non suivi sur Hostinger. Le workflow ne le supprime pas. Le laisser en place tant que son origine et son rôle n’ont pas été vérifiés.

### 3. Enregistrer les variables et le secret dans GitHub

Dans le dépôt GitHub **gauthierlobanga/portofolio**, ouvrir :

**Paramètres → Secrets et variables → Actions**

Créer les éléments au niveau du dépôt. Les valeurs de connexion non privées vont dans **Variables** :

| Nom de variable | Valeur |
| --- | --- |
| HOSTINGER_HOST |  |
| HOSTINGER_PORT |  |
| HOSTINGER_USER |  |
| HOSTINGER_APP_PATH | /home//domains/cadersaasbl.com/portfolio |
| HOSTINGER_ED25519_FINGERPRINT |  |

Créer une entrée dans **Secrets** :

| Nom du secret | Contenu |
| --- | --- |
| HOSTINGER_SSH_PRIVATE_KEY | Le contenu complet de la clé privée cliente SSH autorisée dans hPanel |

Coller la clé privée complète, avec ses lignes **BEGIN** et **END** et ses retours à la ligne. Ne pas ajouter de guillemets. Ne jamais mettre la clé privée dans **Variables**.

**HOSTINGER_ED25519_FINGERPRINT** est l’empreinte publique du serveur Hostinger, pas celle de la clé cliente. Le workflow compare cette valeur à l’empreinte de la clé d’hôte qu’il épingle dans **tests.yml**.

#### Origine de l’empreinte SSH

Le **ssh-keyscan** fourni avec certaines versions de Win32-OpenSSH a signalé une méthode KEX non prise en charge. La version fournie par Git for Windows a correctement lu la clé d’hôte :

```
& 'C:\Program Files\Git\usr\bin\ssh-keyscan.exe' -T 10 -p <port-ssh> -t ed25519 <IP-SERVEUR>
```

La clé ED25519 obtenue a été épinglée dans **.github/workflows/tests.yml**. Le runner n’effectue donc pas une découverte SSH non vérifiée au moment du déploiement; il calcule l’empreinte de cette clé épinglée et la compare à **HOSTINGER_ED25519_FINGERPRINT**.

Si la clé d’hôte Hostinger est renouvelée, ne remplacez pas l’empreinte à l’aveugle. Confirmez d’abord la nouvelle clé dans hPanel ou auprès de Hostinger, puis mettez à jour ensemble la clé épinglée et la variable GitHub.

### 4. Ce que les workflows exécutent

#### Contrôles CI

**tests.yml** se lance sur les push et pull requests vers **develop**, **main**, **master** et **workos**. Le job **ci** exécute une matrice PHP 8.4 et PHP 8.5. Pour chaque version, il :

1. récupère le dépôt;
2. installe PHP, Composer et Node.js 22;
3. installe les dépendances Node avec **npm i** et les dépendances Composer;
4. copie **.env.example** vers **.env** dans le runner temporaire et génère une clé Laravel de test;
5. compile les assets avec **npm run build**;
6. prépare l’autoload Composer;
7. lance **composer lint**, **composer types:check** et **php artisan test**.

Le workflow **lint.yml** installe aussi les dépendances Node avec **npm install**, puis lance Pint sur les push et pull requests vers ces branches. Il s’exécute séparément : dans la configuration actuelle, le job de déploiement attend **ci**, mais ne déclare pas **quality** comme dépendance. Le statut du lint est donc visible dans GitHub, sans bloquer à lui seul le déploiement.

#### Conditions de déploiement

Le job **Deploy to Hostinger** dépend de la réussite du job CI. Il se lance seulement si l’événement est un **push** sur la branche littérale **main**.

- Un push sur **main** : CI, lint, puis déploiement si CI réussit.
- Une pull request : CI et lint, sans déploiement en production.
- Un push sur une autre branche suivie : CI et lint, sans déploiement en production.

#### Étapes exécutées sur le runner et Hostinger

Le job de déploiement :

1. installe les dépendances Composer de production avec **--no-dev**;
2. prépare **.env** à partir de **.env.example** uniquement dans le runner afin que les outils de build disposent du contexte attendu;
3. exécute **npm ci** et **npm run build** dans GitHub Actions; **npm ci** installe exactement les versions du lockfile;
4. vérifie que toutes les variables et le secret SSH requis sont présents;
5. installe la clé cliente dans le runner, prépare **known_hosts** avec la clé ED25519 épinglée et compare son empreinte;
6. se connecte au chemin Hostinger configuré, fait **git pull --ff-only origin main**, installe Composer en production et exécute **php artisan migrate --force**;
7. transfère le contenu de **public/build** avec **scp**;
8. exécute **php artisan optimize** sur Hostinger.

Le build Vite est effectué sur le runner GitHub parce que la compilation sur cet hébergement mutualisé a rencontré une limite de ressources. Le dossier **public/build** généré est transféré après la mise à jour du code.

Le **.env** de production reste sur Hostinger : le fichier temporaire du runner n’est pas envoyé par SSH ou SCP. Les réglages de production restent donc gérés sur le serveur et dans les systèmes de secrets déjà utilisés par l’application.

### 5. Vérifier un déploiement

Après le push depuis VS Code :

1. Ouvrir l’onglet **Actions** du dépôt GitHub.
2. Ouvrir la dernière exécution du workflow **tests**.
3. Vérifier que **ci (8.4)** et **ci (8.5)** réussissent.
4. Vérifier le contrôle **linter / qualité**. Il s’agit d’un workflow indépendant; seul le succès de **ci** est actuellement une condition déclarée du job de déploiement.
5. Sur un push vers **main**, vérifier que **Deploy to Hostinger** et **Deploy application over SSH** sont verts.
6. Ouvrir le site en production et actualiser avec **Ctrl + F5** si le navigateur conserve d’anciens assets.

Le premier déploiement complet de ce pipeline a abouti : le job SSH est passé au vert, les assets ont été publiés et les caches Laravel ont été optimisés.

### 6. Dépannage

#### Le job de déploiement n’apparaît pas

Vérifier que l’exécution vient d’un **push** sur **main**, et pas d’une pull request ou d’une autre branche. Vérifier également que le job CI a terminé avec succès : le déploiement attend ce job.

#### npm ci signale un lockfile désynchronisé

Cette erreur signifie que **package.json** et **package-lock.json** ne décrivent pas le même arbre de dépendances. Mettre à jour le lockfile dans le projet, vérifier le diff, puis committer les deux fichiers ensemble. Les entrées facultatives manquantes pour **@emnapi/core** et **@emnapi/runtime** ont été corrigées pendant la mise en place.

#### Vite ne résout pas un chemin sous vendor

Le bundle inclut des styles ou scripts publiés par Composer. Les dépendances Composer doivent être installées avant le build Vite. Le workflow installe maintenant Composer avant **npm run build**.

#### GitHub demande des identifiants Flux

Ce projet utilise FluxUI gratuit et ne nécessite pas de credentials de licence payante. Les contrôles inutiles **FLUX_USERNAME** et **FLUX_LICENSE_KEY** ont été retirés des workflows.

#### La vérification SSH échoue

- **Secret absent** : vérifier que **HOSTINGER_SSH_PRIVATE_KEY** est créé dans **Secrets**, avec tout le contenu de la clé privée.
- **Authentification refusée** : vérifier que la partie publique correspondante est autorisée dans hPanel, que l’utilisateur et le port sont exacts, et que la clé privée n’a pas été tronquée.
- **Empreinte différente** : vérifier **HOSTINGER_ED25519_FINGERPRINT** caractère par caractère. Ne pas désactiver **StrictHostKeyChecking**.
- **ssh-keyscan local signale un KEX non pris en charge** : utiliser la commande Git for Windows indiquée plus haut pour inspecter la clé; le workflow actuel utilise la clé d’hôte épinglée.

#### Le git pull --ff-only échoue

Se connecter au serveur et inspecter **git status --short**, **git branch --show-current** et **git remote -v**. Ne pas effacer de modifications ou fichiers non suivis sans les identifier. Le workflow ne force pas la branche et n’écrase pas les données de production.

### 7. Règles de sécurité et d’exploitation

- Ne jamais committer **.env**, une clé SSH privée, un mot de passe de base de données ou une clé API.
- Conserver le fichier **.env** de production et les médias utilisateurs sur Hostinger; le pipeline ne les synchronise pas depuis VS Code.
- Utiliser **Secrets** pour toute valeur privée. Les variables d’Actions servent ici aux paramètres de connexion et à l’empreinte publique.
- Garder **StrictHostKeyChecking=yes** et la vérification d’empreinte active.
- Ne pas lancer de **composer update** directement en production. Le déploiement utilise **composer.lock**.
- Les migrations sont lancées automatiquement avec **--force**. Sauvegarder la base avant une migration à risque et relire les migrations concernées.
- Ne pas modifier manuellement le code suivi sur Hostinger; faire les changements dans VS Code, les tester et les pousser dans Git.
- Ne pas supprimer de fichiers non suivis sur Hostinger sans les avoir examinés.

### Références du dépôt

- Workflow CI/CD : `../.github/workflows/tests.yml`
- Workflow Pint : `../.github/workflows/lint.yml`
- Guide serveur Hostinger : [SERVER.md](#server)
- Index des guides : [README.md](#readme)

# Guide de Déploiement et Gestion du Serveur – Portfolio gaudev.cadersaasbl.com

Ce document décrit l’intégralité des procédures de déploiement, de configuration et de dépannage du portfolio **gaudev.cadersaasbl.com**, hébergé sur un serveur mutualisé Hostinger. Il est destiné aux développeurs amenés à maintenir le site en production et couvre :

- La connexion SSH et l’accès aux ressources sensibles
- Le déploiement complet depuis un dépôt Git
- La compilation des assets front-end
- La configuration de la base de données et des variables d’environnement
- La gestion des caches Laravel
- Les problèmes rencontrés et leurs solutions détaillées
- La maintenance quotidienne et les bonnes pratiques Linux/SSH

---

### 1. Informations de connexion et ressources sensibles

> **Ces identifiants ne doivent jamais être divulgués publiquement.**\
> Changez régulièrement les mots de passe et tokens.

| Ressource | Valeur |
| --- | --- |
| **SSH** | `ssh -p <port-ssh> <utilisateur-ssh>@<IP-SERVEUR>` |
| **Mot de passe SSH** | *(secret)* |
| **Domaine principal** | `cadersaasbl.com` |
| **Sous-domaine** | `gaudev.cadersaasbl.com` |
| **Dossier racine du projet** | `~/domains/cadersaasbl.com/public_html/dev` |
| **Dossier public (point d’entrée)** | `~/domains/cadersaasbl.com/public_html/dev/public` |
| **Base de données** | `<base_ou_utilisateur_db>` |
| **Utilisateur MySQL** | `<base_ou_utilisateur_admin>` |
| **Mot de passe MySQL** | `<mot-de-passe>` |
| **Hôte MySQL** | `127.0.0.1` |
| **Chemin Node.js** | `/opt/alt/alt-nodejs22/root/usr/bin` |
| **Lien hPanel** | https://hpanel.hostinger.com/ |

---

### 2. Connexion au serveur

Depuis un terminal local (Linux, macOS, Windows avec OpenSSH) :

```bash
ssh -p <port-ssh> <utilisateur-ssh>@<IP-SERVEUR>
# Saisir le mot de passe SSH
```

Une fois connecté, placez-vous dans le dossier du projet :

```bash
cd ~/domains/cadersaasbl.com/public_html/dev
```

**Explication :**\
\- `ssh -p <port-ssh>` : le serveur SSH de Hostinger écoute sur le port (non standard).\
\- `<utilisateur-ssh>` est le nom d’utilisateur cPanel.\
\- `~/` correspond au répertoire personnel de l’utilisateur (`/home/<utilisateur-ssh>`).

---

### 3. Structure du projet et configuration DNS/SSL

Le projet est un **Laravel** classique cloné depuis `https://github.com/gauthierlobanga/portofolio.git`.\
Le sous-domaine `gaudev.cadersaasbl.com` pointe directement sur le dossier `dev` de l’hébergement.

#### 3.1 Configuration DNS

Le sous-domaine a d’abord été créé avec un **ALIAS CDN** qui bloquait l’accès direct.\
**Problème** : `ERR_SSL_PROTOCOL_ERROR`, le certificat SSL ne pouvait pas être délivré.

**Solution appliquée :**\
1\. Supprimer l’enregistrement ALIAS `gaudev.cadersaasbl.com.cdn.hstgr.net` dans la zone DNS de `cadersaasbl.com`.\
2\. Ajouter un enregistrement **A** pointant sur l’IP du serveur : - **Type** : `A` - **Nom** : `gaudev` - **Valeur** : `<IP-SERVEUR>` - **TTL** : `1800` 3. Attendre la propagation DNS (quelques minutes à quelques heures).

**Outil** : hPanel → Domaines → cadersaasbl.com → DNS / Nameservers.

#### 3.2 Certificat SSL

Une fois l’enregistrement A en place, le certificat Let’s Encrypt a été activé automatiquement par Hostinger.\
Si nécessaire, aller dans **hPanel → SSL** et forcer l’installation pour `gaudev.cadersaasbl.com`.

#### 3.3 Répertoire racine du sous-domaine

Dans **hPanel → Domaines → cadersaasbl.com → Sous-domaines**, le répertoire racine de `gaudev` est défini sur :

```
/home/<utilisateur-ssh>/domains/cadersaasbl.com/public_html/dev
```

Un fichier `.htaccess` à la racine du dossier `dev` redirige toutes les requêtes vers le sous-dossier `public` de Laravel (voir section 4).

---

### 4. Fichier .htaccess pour pointer vers `public`

Le serveur Apache doit servir le contenu du dossier `public`. Comme le sous-domaine pointe sur le dossier parent `dev`, nous avons créé un `.htaccess` de redirection.

**Contenu du fichier `~/domains/cadersaasbl.com/public_html/dev/.htaccess` :**

```apache
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteRule ^(.*)$ public/$1 [L]
</IfModule>
```

**Explication** : chaque requête entrante (ex: `http://gaudev.../css/app.css`) est réécrite en `public/css/app.css`. Cela évite de devoir pointer le sous-domaine directement sur `public` (ce qui n’est pas toujours possible dans hPanel).

---

### 5. Configuration du fichier `.env` et génération de la clé

À la racine du projet (`~/domains/cadersaasbl.com/public_html/dev`), le fichier `.env` contient les paramètres sensibles.

**Création / modification :**

```bash
cp .env.example .env
nano .env
```

**Paramètres essentiels :**

```
APP_NAME=Gaudev
APP_ENV=production
APP_DEBUG=false
APP_URL=https://gaudev.cadersaasbl.com

DB_CONNECTION=mysql
DB_HOST=<hote-mysql>
DB_PORT=3306
DB_DATABASE=<nom-de-la-base>
DB_USERNAME=<utilisateur-de-la-base>
DB_PASSWORD=<secret-a-definir-hors-du-depot>

CACHE_STORE=database
SESSION_DRIVER=database
QUEUE_CONNECTION=database
```

**Génération de la clé d’application :**

```bash
php artisan key:generate
```

Cette commande remplit `APP_KEY` dans `.env`, indispensable pour le chiffrement des sessions.

**Problème rencontré :** Les lignes `DB_*` étaient commentées (`#`), donc Laravel utilisait les valeurs par défaut (`root` sans mot de passe).\
**Solution :** Décommenter toutes les lignes avec `sed` ou manuellement.

---

### 6. Base de données et migrations

#### 6.1 Création de la base et de l’utilisateur

Via **hPanel → Bases de données MySQL** : - Base : `<base_ou_utilisateur_db>` - Utilisateur : `<base_ou_utilisateur_admin>` - Mot de passe : `<mot-de-passe>`

#### 6.2 Exécution des migrations et seeders

```bash
php artisan migrate --seed --force
```

L’option `--force` évite la confirmation en environnement de production.\
Toutes les tables ont été créées, y compris celles de Spatie/laravel-settings, Livewire, Filament, etc.

**Problème rencontré** : la table `cache` était absente malgré la migration `0001_01_01_000001_create_cache_table` marquée comme exécutée.\
**Cause possible** : la table a été supprimée manuellement ou une contrainte a empêché sa création.\
**Solution** : recréation manuelle via le client MySQL.

```bash
mysql -u <base_ou_utilisateur_admin> -p -h 127.0.0.1 <base_ou_utilisateur_db>
```

```sql
CREATE TABLE IF NOT EXISTS `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

#### 6.3 Liaison symbolique du stockage

```bash
ln -sfn ../storage/app/public public/storage
```

**Pourquoi ?** La commande `php artisan storage:link` utilise `exec()`, fonction désactivée sur l’hébergement. Le lien symbolique manuel résout le problème.\
**Vérification :** `ls -la public/storage` doit afficher `public/storage -> ../storage/app/public`.

---

### 7. Compilation des assets (Vite)

Le projet utilise **Vite** pour compiler les assets (CSS, JS). Sur le serveur mutualisé, la compilation échouait systématiquement avec une erreur de thread pool :

> `The global thread pool has not been initialized.: ThreadPoolBuildError ... Resource temporarily unavailable`

**Cause :** limitations de l’hébergement partagé qui empêchent l’utilisation de threads multiples par Rolldown (Vite).

**Solution appliquée :** compiler en local puis transférer le dossier `public/build` via SCP.

#### 7.1 Build local (sur votre PC)

```bash
npm install
npm run build
```

#### 7.2 Transfert vers le serveur

```bash
scp -P <port-ssh> -r public/build <utilisateur-ssh>@<IP-SERVEUR>:~/domains/cadersaasbl.com/public_html/dev/public/
```

**Alternative :** si vous disposez d’un environnement CI/CD, le build peut y être effectué puis publié de la même manière.

**Permissions finales sur le serveur :**

```bash
chmod -R 755 public/build
```

---

### 8. Erreurs rencontrées et solutions

#### 8.1 Erreur 500 – `Route [#] not defined`

**Symptôme :** page blanche ou erreur 500 avec dans les logs `Route [#] not defined`.\
**Cause :** un paramètre de configuration Spatie (`about.impact_highlight_cta_url`) contient la valeur `#`. Un composant Livewire appelle `route('#')`, ce qui provoque une exception car aucune route nommée `#` n’existe.

**Diagnostic :**

```bash
tail -n 50 storage/logs/laravel.log | grep -A 2 "production.ERROR"
```

**Solution appliquée :**\
1\. Ajouter temporairement une route nommée `#` dans `routes/web.php` pour absorber l’erreur : `php Route::get('/#', fn() => redirect('/'))->name('#');` 2. Modifier la valeur en base de données pour pointer vers une route existante (`contact` par exemple).

**Mise à jour du paramètre Spatie :**

```bash
php artisan tinker --execute="setting(['about.impact_highlight_cta_url' => 'contact']);"
```

Ou via SQL direct (si contrainte JSON) :

```bash
php artisan tinker --execute="DB::table('settings')->where('group','about')->where('name','impact_highlight_cta_url')->update(['payload' => json_encode('contact')]);"
```

3. Supprimer la route `#` du fichier `web.php` après vérification.

**Pour éviter la réapparition** : modifier le seeder source (`database/seeders/AboutSettingsSeeder.php`) pour y mettre `'contact'` à la place de `'#'`.

#### 8.2 `Call to undefined function Illuminate\Filesystem\exec()`

**Lors de** `php artisan storage:link`.\
**Cause :** la fonction PHP `exec()` est désactivée pour des raisons de sécurité sur l’hébergement.\
**Solution :** créer le lien symbolique manuellement :

```bash
ln -sfn ../storage/app/public public/storage
```

#### 8.3 Contrainte SQL `settings.payload` lors d’un UPDATE avec chaîne vide

**Message :** `CONSTRAINT settings.payload failed ... update 'settings' set 'payload' = ...`\
**Cause :** une contrainte CHECK empêche de mettre un champ vide dans la colonne `payload`.\
**Solution :** utiliser `json_encode('contact')` pour insérer une valeur non vide au format JSON, respectant ainsi la contrainte.

#### 8.4 Fichiers d’images manquants (logo, favicon, images du portfolio)

**Symptômes :** erreurs 404 dans la console navigateur.\
**Cause :** les fichiers n’avaient pas été transférés depuis le dépôt local.\
**Solution :** transférer le dossier `storage/app/public/images` via `scp` :

```bash
scp -P <port-ssh> -r storage/app/public/images <utilisateur-ssh>@<IP-SERVEUR>:~/domains/cadersaasbl.com/public_html/dev/storage/app/public/
```

Et copier les fichiers statiques (logo, favicon) directement dans `public/images/` si nécessaire.

#### 8.5 Erreur DNS / CDN (ERR_SSL_PROTOCOL_ERROR)

**Cause :** l’ALIAS CDN pointait sur un proxy qui ne délivrait pas de certificat pour le sous-domaine.\
**Solution :** remplacer l’ALIAS par un enregistrement A vers l’IP du serveur (voir section 3).

---

### 9. Gestion des caches Laravel

Après chaque modification (code, configuration, migrations), il est impératif de vider les caches :

```bash
php artisan optimize:clear
```

Cette commande unique regroupe : - `config:clear` : vide le cache de configuration - `cache:clear` : vide le cache applicatif - `view:clear` : supprime les vues compilées - `route:clear` : vide le cache des routes - `event:clear` : vide le cache des événements - `filament:clear` (si Filament est installé) - etc.

**Reconstruction des caches (optionnelle mais recommandée) :**

```bash
php artisan optimize
```

Cela crée un cache de configuration et de routes pour améliorer les performances.

**Attention :** si vous utilisez `config:cache`, toute modification du `.env` nécessitera un `config:clear` puis un nouveau `config:cache`.

---

### 10. Commandes utiles pour la maintenance via SSH

#### 10.1 Navigation et fichiers

- `ls -la` : liste détaillée des fichiers.
- `cd ~/domains/...` : se déplacer dans les répertoires.
- `tail -n 100 storage/logs/laravel.log` : voir les 100 dernières lignes des logs.
- `grep "production.ERROR" storage/logs/laravel.log` : filtrer les erreurs.
- `nano .env` : éditer un fichier.

#### 10.2 Base de données

- `php artisan tinker` : shell interactif pour exécuter du code Laravel.
- `mysql -u user -p -h 127.0.0.1 dbname` : se connecter à MySQL.
- `SHOW TABLES;` : lister les tables.
- `DESCRIBE nom_table;` : structure d’une table.
- `SELECT * FROM settings WHERE ...` : interroger la table settings.

#### 10.3 Git

- `git status` : voir les modifications locales.
- `git stash` / `git stash pop` : mettre de côté / restaurer des changements.
- `git pull origin main` : récupérer les derniers commits.
- `git log --oneline -5` : derniers commits.

#### 10.4 Permissions

- `chmod -R 755 public/build` : droits de lecture/exécution pour le serveur web.
- `chmod -R 775 storage bootstrap/cache` : droits d’écriture pour l’application.

#### 10.5 Processus et ressources

- `top` ou `htop` : surveillance de la charge CPU/mémoire.
- `df -h` : espace disque disponible.
- `free -m` : mémoire vive.

---

### 11. Bonnes pratiques de déploiement

1. **Toujours pousser le code sur GitHub** et ne jamais modifier directement les fichiers sur le serveur.
2. **Avant un déploiement :**\
   \- En local : `git add`, `commit`, `push`. - Sur le serveur : `git stash` (sécurité), `git pull`, puis les commandes de build/cache.
3. **Après un déploiement** : vider les caches (`optimize:clear`), vérifier les logs, tester les pages critiques.
4. **Sauvegardes** : exporter régulièrement la base de données et les fichiers uploadés (dossier `storage/app/public`).\
   Exemple de backup DB : `bash mysqldump -u <base_ou_utilisateur_admin> -p -h 127.0.0.1 <base_ou_utilisateur_db> > ~/backups/db_$(date +%Y%m%d_%H%M).sql`
5. **Variables d’environnement** : ne versionnez jamais le fichier `.env`. Gardez un `.env.example` à jour.
6. **Mode production** : une fois stable, mettez `APP_DEBUG=false` et `APP_ENV=production` dans le `.env`. Lancez `php artisan optimize` pour le cache des routes et de config.

---

### 12. Résumé des commandes pour un déploiement complet

```bash
# 1. Connexion
ssh -p <port-ssh> <utilisateur-ssh>@<IP-SERVEUR>
cd ~/domains/cadersaasbl.com/public_html/dev

# 2. Récupérer le code
git stash push -m "sauvegarde"
git pull origin main

# 3. Installer les dépendances PHP (si composer.lock a changé)
composer install --no-dev --optimize-autoloader

# 4. Build des assets (à faire en local puis transférer, car le build serveur échoue)
# En local :
npm run build
scp -P <port-ssh> -r public/build <utilisateur-ssh>@<IP-SERVEUR>:~/domains/cadersaasbl.com/public_html/dev/public/

# 5. Mise à jour de la base de données
php artisan migrate --force

# 6. Permissions
chmod -R 775 storage bootstrap/cache
chmod -R 755 public/build

# 7. Vider les caches
php artisan optimize:clear
php artisan optimize   # optionnel

# 8. Vérifier les logs
tail -n 50 storage/logs/laravel.log
```

---

### 13. Maintenance continue

- **Surveiller les logs** régulièrement : `tail -f storage/logs/laravel.log`.
- **Espace disque** : supprimer les anciens logs (`storage/logs/laravel-*.log`) si l’espace devient critique.
- **Mettre à jour les dépendances** uniquement après test en local ; ne jamais lancer `composer update` en production.
- **Renouveler le certificat SSL** : normalement automatique, vérifier avec `https://gaudev.cadersaasbl.com` de temps en temps.
- **Sauvegardes hebdomadaires** de la base et des fichiers utilisateurs.

---

Ce document constitue la référence pour la gestion du portfolio **gaudev.cadersaasbl.com**. En cas de problème non couvert, se référer aux logs Laravel et aux outils d’administration Hostinger.

---

## Animations interactives des héros

Les pages publiques `/skills`, `/aide`, `/about` et `/gallery` affichent un canvas décoratif interactif. Le mode **Alternance** fait tourner les motifs **Trame**, **Constellation** et **Ondes** toutes les 30 secondes, avec une transition de 3,5 secondes. Le pointeur déforme ou attire le motif actif; un clic déclenche une onde de propagation adaptée au motif.

### Implémentation et accessibilité

- Les héros Blade portent `data-mouse-follow` et `data-hero-animation="alternance"`.
- `resources/js/hero-pointer-glow.js` crée et nettoie les canvas, alterne les motifs et gère le pointeur, les clics, la navigation Livewire, la visibilité de l’onglet et la réduction des animations.
- `resources/css/app.css` définit le canvas et le halo du pointeur; `resources/js/app.js` charge le module.
- Le canvas est décoratif (`aria-hidden`) et l’animation est désactivée lorsque `prefers-reduced-motion: reduce` est demandé.
- `tests/Feature/PublicPagesTest.php` vérifie la présence de l’animation sur les quatre pages; `tests/Feature/FaqPageTest.php` vérifie aussi le retrait du panneau de statistiques vide dans `/aide`.

### Documentation administrative privée

La documentation complète en HTML se trouve dans `resources/docs/platform-documentation.html`. Elle est servie par la route nommée `admin.documentation` (`/admin/documentation`), protégée par le middleware `admin`, qui n’autorise que le rôle `super_admin`. Un lien est également disponible dans le panneau Filament, sous **Paramètres → Documentation de la plateforme**.

La réponse est privée et non mise en cache (`Cache-Control: private, no-store`), et interdit l’indexation (`X-Robots-Tag: noindex, nofollow`). Les tests de redirection et d’accès sont dans `tests/Feature/Admin/PlatformDocumentationTest.php`.