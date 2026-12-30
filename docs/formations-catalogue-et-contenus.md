# Catalogue des formations et séparation des contenus

## Introduction

Les pages publiques d’une formation présentent son offre et son programme. Elles ne remplacent pas l’espace de cours : le texte intégral des leçons, les consignes complètes des projets et les ressources pédagogiques sont consultés dans l’espace d’apprentissage, après contrôle des droits de l’apprenant.

Cette séparation rend le catalogue lisible pour les visiteurs et évite de publier le contenu pédagogique complet dans le programme public. Les pages utilisent le thème clair ou sombre de l’application et s’adaptent aux petits écrans.

## Parcours et routes

| Route | Usage |
| --- | --- |
| `/formations` | Catalogue et filtres des formations publiées |
| `/formations/{slug}` | Présentation publique et programme synthétique d’une formation |
| `/formations/{slug}/apprendre` | Leçons complètes, vidéos, projets, notes et évaluations accessibles à l’apprenant |
| `/formations/{slug}/apprendre?module={slug}` | Ouvre un module précis dans l’espace d’apprentissage |

Les routes nommées correspondantes sont `formations.index`, `formations.show` et `formations.learn` dans `routes/web.php`.

## Où administrer les contenus dans Filament

### Fiche de formation — `FormationResource`

La ressource `app/Filament/Resources/Formations/FormationResource.php` s’appuie sur `FormationForm`. Elle gère le contenu global affiché sur la page de présentation :

- titre, slug et catégorie ;
- sous-titre, extrait et texte éditorial de la formation ;
- traductions par langue ;
- couverture, galerie et vidéos ;
- format (en ligne, présentiel ou hybride), lieu, durée et dates ;
- publication, capacité, prix, devise et modalités d’accès ;
- tags, paramètres de classement et éventuel test d’admission.

Le contenu du champ `content` sert à l’extrait de la fiche publique. Il ne remplace pas les descriptions détaillées des modules.

### Modules et leçons — `FormationModuleResource`

La ressource `FormationModuleResource` utilise `FormationModuleForm`. Elle permet de choisir la formation, le titre, le slug, l’ordre et l’état du module, puis d’éditer la vidéo et le champ riche `description` de la leçon. Les descriptions traduites sont gérées dans la section de traduction du même formulaire.

Les modules sont également modifiables depuis le relation manager **Modules** de `FormationResource`. Le détail complet du champ `description` reste rendu dans `/formations/{slug}/apprendre`.

### Projets — `ModuleProjectResource`

La ressource `ModuleProjectResource` gère les projets liés aux modules et leurs remises. Les titres et consignes détaillées restent dans l’espace d’apprentissage. Le programme public peut afficher un titre et un résumé court, sans restituer la consigne intégrale.

### Évaluations — `AssessmentResource`

La ressource `AssessmentResource` utilise `AssessmentForm`. Les évaluations des formations en présentiel exigent une date d’ouverture et une date de clôture. La clôture doit suivre l’ouverture. Pour les autres formats, la période demeure facultative.

## Présentation publique du programme

Les pages de catalogue et de détail sont organisées par les composants suivants :

- `resources/views/pages/formations/⚡index.blade.php` : catalogue ;
- `resources/views/pages/formations/⚡show.blade.php` : données de la fiche, droits d’accès et sélection d’un module ou projet ;
- `resources/views/components/formations/online-show.blade.php` : fiche et programme des formations en ligne ou hybrides ;
- `resources/views/components/formations/in-person-show.blade.php` : fiche et programme des formations en présentiel ;
- `resources/views/components/formations-banner.blade.php` : bannière du catalogue ;
- `resources/views/components/project-assessment-row.blade.php` : résumé d’une activité d’évaluation ou de projet.

Le programme affiche les titres, l’ordre des modules, les objectifs, les compétences et les types d’activités. Les descriptions des modules sont converties en texte brut et limitées à un aperçu de 220 caractères. Le panneau d’un module sélectionné affiche un résumé limité à 240 caractères et propose, lorsque l’accès est valide, d’ouvrir l’espace d’apprentissage. Le panneau de projet suit le même principe pour son résumé.

Les aperçus utilisent `localizedPlainText()` pour retirer le balisage riche avant l’affichage, puis `Str::limit()` pour en borner la longueur. Les pages ne rendent donc pas le champ riche intégral avec du HTML dans le programme, y compris pour les formations gratuites ou les apprenants déjà inscrits.

## Contrôle d’accès à l’espace d’apprentissage

Le composant Volt `resources/views/pages/formations/⚡learn.blade.php` vérifie côté serveur `Formation::canAccessLearningContent()`. Si l’utilisateur n’a pas accès, il est redirigé vers la fiche publique. L’accès aux modules est aussi contrôlé avec `Formation::canAccessModuleContent()`, qui tient compte de l’inscription active, de la réussite au test d’admission et, le cas échéant, de l’achat d’un module.

Cette vérification est appliquée dans les actions Livewire et le chargement du cours ; masquer un bouton dans le programme ne constitue pas une autorisation. Les vidéos et médias pédagogiques utilisent leurs contrôles d’accès dédiés.

### Modules payants dans une formation gratuite

Une formation dont le prix global est nul peut contenir des modules individuellement payants. Dans ce cas :

1. l’apprenant doit d’abord être inscrit et approuvé pour la formation gratuite ;
2. il peut ouvrir la modale d’achat depuis la page publique ou avec le bouton **Acheter ce module** dans l’espace d’apprentissage ;
3. après acceptation des conditions, sa commande est créée et il est redirigé vers **Paiements & Factures** pour choisir Mobile Money, virement bancaire ou Stripe si celui-ci est configuré ;
4. pour Mobile Money ou virement, il indique sa référence de transaction ; Stripe et un coupon ramenant le prix à zéro ne nécessitent pas de référence manuelle ;
5. les paiements manuels restent à l’état `pending` jusqu’à validation administrative ; un paiement Stripe confirmé ou un coupon valide à 100 % peut régler la commande automatiquement ;
6. seuls les achats au statut `paid` débloquent le contenu, les projets et les évaluations du module.

Le prix et la devise du module doivent être configurés dans Filament. Les instructions globales de paiement de la formation ne sont pas requises : le checkout commun fournit les moyens de paiement. Si l’utilisateur n’est pas encore inscrit, le parcours redirige vers la page d’inscription gratuite avant d’autoriser la demande d’achat. Les prérequis du module restent obligatoires même après le paiement.

## Évaluations en présentiel

Les dates sont configurées dans Filament, dans `AssessmentForm`. `Assessment::availabilityState()` distingue une évaluation à programmer, à venir, ouverte ou clôturée. `Assessment::isAvailableFor()` exige une fenêtre ouverte et, pour une évaluation liée à une formation en présentiel, une inscription avec accès actif.

La page `/formations/{slug}/apprendre` affiche la période, l’état et l’action adaptée. `TakeAssessment` répète les contrôles côté serveur avant d’autoriser une nouvelle tentative ; après la date de clôture, aucune nouvelle tentative ne démarre. L’échéance de chaque remise reste visible pour l’apprenant concerné.

## Alertes de nouveaux modules et évaluations

`FormationModuleObserver` avertit les apprenants quand un module actif est créé ou activé dans une formation publiée. Le service cible les inscriptions qui donnent actuellement accès au cours, puis écarte les personnes qui ne peuvent pas encore ouvrir le module à cause d’un achat requis ou d’un prérequis non terminé. Le lien de la notification ouvre `/formations/{slug}/apprendre` en sélectionnant le module concerné.

Les évaluations sont notifiées à leur ouverture selon les règles décrites dans [la documentation des évaluations](evaluations-questionnaires.md#notifications-douverture-des-évaluations). Les deux types d’alertes utilisent `LearningActivityAvailable`, sont enregistrés dans les notifications Laravel et peuvent être diffusés en temps réel. La notification respecte les préférences d’application de sa catégorie : **Annonces** pour un module et **Évaluations** pour un examen ou un exercice.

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

## Vérification après modification

Après une modification du formulaire Filament ou des composants de présentation, compiler les vues Blade :

```powershell
php artisan view:cache --no-interaction
```

Vérifier ensuite les trois parcours avec une formation en ligne, une formation gratuite et une formation en présentiel : la page publique doit rester un aperçu, `/apprendre` doit afficher les leçons complètes uniquement à un utilisateur autorisé, et l’évaluation en présentiel doit respecter ses dates et l’inscription active.
