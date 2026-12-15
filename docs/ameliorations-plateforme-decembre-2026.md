# Améliorations de la plateforme — décembre 2026

Ce guide récapitule les changements fonctionnels de cette livraison, leur comportement opérationnel et les actions à réaliser après mise à jour. Les procédures de configuration détaillées sont liées par domaine.

## Mise à jour après récupération du code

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

## Inscriptions aux événements et concours

Les réservations d’événements payants ou gratuits exigent une session authentifiée et une adresse e-mail vérifiée. Une signature d’URL temporaire ne permet pas de contourner ces contrôles. Les tentatives de réservation sont limitées, et lorsqu’un compte possède déjà une réservation pour le même événement, l’application le redirige vers celle-ci au lieu d’en créer une seconde.

Les inscriptions aux concours et les accès à leurs épreuves passent par les mêmes contrôles d’identité. Une inscription existante est réutilisée; l’utilisateur ne doit pas être compté ou facturé deux fois pour une réservation répétée.

## Évaluations : deux tentatives au maximum

La limite globale est désormais de deux tentatives au maximum par évaluation de formation. Une limite d’évaluation plus basse reste respectée; une valeur Filament supérieure à deux est ramenée à deux côté serveur. Les anciennes évaluations configurées à trois ou plus sont plafonnées par la migration `2026_12_15_175658_enforce_two_attempts_for_assessments`.

Après chaque soumission, l’apprenant voit le résultat et les réponses selon le statut de correction. Après deux tentatives consommées, une troisième tentative ne peut pas être ouverte : l’apprenant conserve l’accès à ses résultats et doit contacter le formateur ou le support pour demander une revue ou une suite pédagogique. L’interface ne dévoile pas la bonne réponse au moment du choix.

Détails du déroulement, de l’expiration et des évaluations en présentiel : [Questions et évaluations](evaluations-questionnaires.md).

## Coupons et prix

Un bon de réduction est admissible si son état actif, sa période de validité, sa portée, son éventuelle restriction d’utilisateur, son minimum d’achat et son nombre maximal d’utilisations sont respectés. `starts_at` marque le début; `expires_at` marque la date et l’heure de fin. Au moment exact de `expires_at`, le bon est expiré et ne peut plus être appliqué. Un bon sans `expires_at` n’expire pas par date, mais reste soumis aux autres limites, notamment `is_active` et `max_uses`.

Le montant du coupon est limité au total payé : une réduction fixe ne peut pas produire un montant négatif. Les coupons peuvent viser tous les paiements, les abonnements, les formations ou les modules payants. La ressource Filament **Bons de réduction** expose les dates de début et d’expiration, la devise, le nombre d’utilisations, la portée et l’état.

## Devises

Les nouveaux montants de formations, inscriptions, achats de modules et événements utilisent **USD** par défaut. Les sélecteurs métier proposent **USD** et **CDF**. Les devises historiques encore présentes restent visibles pour permettre de consulter les anciennes lignes. La migration `2026_12_15_071522_set_usd_as_default_for_monetary_records` change les valeurs par défaut; elle ne convertit pas les montants déjà enregistrés et ne réalise pas de conversion de taux.

## Formation complète MySQL 8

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

## Administration Filament

Les ressources Formation, Modules, Inscriptions, Achats de modules, Projets, Remises, Évaluations, Questions, Options, Tentatives, Réponses, Coupons, Abonnements, Événements, Communauté, Commentaires, Newsletters, Compétences, Récompenses et autres ressources métier exposent davantage les propriétés persistées dans leurs formulaires, fiches, tables, filtres ou onglets. Les nouvelles actions d’administration doivent continuer à appliquer les politiques et à conserver les relations/contraintes définies par les modèles.

Les devises et dates importantes sont visibles dans les tables, et les relations fréquentes disposent de filtres ou onglets lorsque cela convient au cycle de gestion. Pour les nouveaux champs d’un modèle, consulter aussi sa ressource Filament correspondante avant de considérer l’administration complète.

## Interface apprenant et formateur

- Le filtre des formations dans **Suivi des apprenants** est un menu radio FluxUI, lisible sur mobile et avec des titres longs. La recherche et le filtre s’empilent aux petits écrans.
- Les tableaux de bord chargent leurs graphiques depuis des modules JavaScript dédiés; les vues d’apprenant et formateur comprennent leurs propres graphiques de progression et de remises.
- Les pages de cours, remises, examens, concours, communauté, événements et espaces Campus ont reçu des ajustements d’alignement, d’espacement et de mise en page responsive.
- Les composants de navigation, les actions, les callouts et les formulaires doivent rester utilisables en thème clair et sombre et avec une largeur tactile réduite.

## Intégrations externes

Configurer le transport e-mail, les clés IA et les connexions Google/GitHub avant d’activer ces services : [Configurer les secrets et intégrations](configurer-secrets-integrations.md). La clé Google pour l’authentification OAuth, la clé de l’API Gemini et la clé Web Risk sont trois secrets distincts.

La protection des liens externes utilise Web Risk avec refus en cas de clé absente, menace détectée ou service indisponible. Les champs concernés et ses limites sont décrits dans [Protection anti-hameçonnage des liens externes](protection-liens-web-risk.md). Ce contrôle ne constitue pas une garantie absolue et ne rescane pas le contenu historique.

## Vérifications avant mise en ligne

Exécuter les tests couvrant les changements touchés, puis vérifier les scripts générés :

```powershell
php artisan test --compact tests/Feature/AnnouncementRegistrationSecurityTest.php tests/Feature/PaymentCouponExpiryTest.php tests/Feature/AssessmentSecurityTest.php tests/Feature/WebRiskUrlReputationTest.php tests/Feature/TrainerLearnersResponsiveFilterTest.php
vendor/bin/pint --dirty --format agent
npm run build
```

Pour l’ensemble des ressources et parcours, exécuter aussi la suite Pest complète sur une base dédiée. Ne pas lancer les seeders de démonstration sur une base de production sans vérifier les enregistrements qu’ils ajoutent ou mettent à jour.
