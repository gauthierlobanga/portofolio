# Questions et évaluations

## Introduction

Les évaluations Gaudev utilisent des questions rattachées à une évaluation et des réponses rattachées à une tentative. Le formateur configure les questions dans Filament. Le composant Livewire de passation valide et sauvegarde les réponses, puis calcule le résultat à la soumission.

Cette évolution ajoute les choix multiples, les justifications facultatives ou obligatoires et leur restitution dans le détail des résultats. Les questions à réponse rédigée et l’éditeur de code restent disponibles.

Elle ajoute aussi une fenêtre d’ouverture et de clôture aux évaluations. Les dates des évaluations de formations en présentiel sont gérées dans Filament et leur passation a lieu en ligne dans l’espace d’apprentissage.

## Types de questions

Le champ `assessment_questions.type` prend en charge :

- `multiple_choice` : choix parmi des options préparées par le formateur ;
- `text` : réponse rédigée par l’apprenant ;
- `code_editor` : réponse produite dans l’éditeur de code.

Les anciens alias `qcm` et `code` sont normalisés par le modèle `AssessmentQuestion`.

## Nombre de tentatives

Une évaluation de formation permet au plus deux tentatives par apprenant. Une configuration inférieure à deux reste possible; une valeur supérieure ne dépasse pas la limite serveur de deux. La migration `2026_12_15_175658_enforce_two_attempts_for_assessments` met le défaut à deux et plafonne les évaluations déjà configurées au-dessus.

Chaque tentative commencée compte, y compris si elle est interrompue puis finalisée par échéance ou inactivité. Après la deuxième soumission, le résultat reste consultable mais une nouvelle tentative n’est pas créée. Pour une difficulté ou une demande de revue, l’apprenant doit contacter son formateur ou le support; il ne peut pas contourner la limite en rechargeant la page.

## Configuration dans Filament

Dans une fiche d’évaluation, l’onglet **Questions** contient un formulaire répétable. Une question à choix propose les options et un indicateur pour autoriser plusieurs réponses correctes. Le formateur doit cocher l’ensemble des options correctes.

Pour tous les types de questions, le formateur peut activer **Demander une justification**. Le champ associé permet ensuite de choisir si cette justification est obligatoire. La règle métier du modèle désactive automatiquement l’obligation lorsque la justification est désactivée, et désactive le choix multiple pour les questions qui ne sont pas des QCM.

Le formulaire autonome de questions reprend les mêmes paramètres. Les options QCM continuent d’être gérées par la relation `AssessmentQuestion::options()` et par le formulaire répétable de la fiche d’évaluation.

## Stockage des réponses

`UserAssessmentAnswer` conserve la réponse principale dans `answer_text` et l’explication dans `justification_text`.

- Un choix unique conserve l’identifiant de l’option dans `answer_text`.
- Plusieurs choix conservent une liste JSON d’identifiants d’options dans `answer_text`.
- Une réponse rédigée est conservée comme texte brut.
- Le code soumis est lié à son enregistrement `CodeSubmission` comme auparavant.
- La justification est conservée dans `justification_text` et ne participe pas au calcul automatique de la note.

La migration `2026_12_12_183528_add_choice_and_justification_fields_to_assessments_tables` ajoute les trois indicateurs de configuration à `assessment_questions` et le texte de justification à `user_assessment_answers`. Les valeurs par défaut gardent le comportement existant pour les questions déjà enregistrées.

## Validation et correction

Le composant `App\Livewire\Assessments\TakeAssessment` valide côté serveur que chaque identifiant d’option appartient bien à la question. Pour un QCM à sélection multiple, la réponse est correcte si l’ensemble sélectionné correspond exactement à l’ensemble des options déclarées correctes. Sélectionner seulement une partie des bonnes réponses ou ajouter une mauvaise option ne donne pas les points.

Les justifications obligatoires sont validées avant la soumission normale. Le système conserve la réponse et la justification séparément. Le détail du résultat affiche les libellés des options choisies et la justification enregistrée.

## Fin automatique d’une tentative

Le compte à rebours demande la soumission lorsque le temps atteint zéro. Le serveur vérifie aussi l’échéance lors du chargement de la page : une tentative déjà expirée est finalisée même si le navigateur n’a pas exécuté le compte à rebours.

### Rappels de temps pendant l’évaluation

Pour les évaluations chronométrées, la vue Livewire affiche un rappel temporaire centré en haut de l’écran lorsque le temps passe sous les seuils de 10 minutes, 5 minutes, 1 minute et 30 secondes. Le rappel disparaît après 6,5 secondes, peut être fermé immédiatement et utilise `role="status"` avec `aria-live="polite"` pour les technologies d’assistance. Si l’apprenant ouvre une tentative déjà proche de sa limite, le premier rappel correspondant à son temps restant s’affiche dès le chargement.

Le compte à rebours et les rappels partagent la même valeur Alpine `remainingSeconds`. Chaque seuil n’est annoncé qu’une fois pendant l’affichage de la tentative. À zéro, l’intervalle s’arrête et la méthode Livewire `submit()` envoie les réponses enregistrées. Les questions laissées sans réponse sont acceptées comme telles et comptent zéro point; une justification obligatoire reste requise pour une réponse renseignée tant que l’échéance n’est pas atteinte. Après l’échéance, les réponses sauvegardées sont soumises même si une justification manque. Lors d’un départ ou d’une fermeture de page, `finishOnLeave()` arrête aussi l’intervalle et le délai de fermeture du rappel pour éviter de conserver des minuteries côté navigateur.

Quand l’apprenant quitte l’évaluation avec la navigation Livewire ou ferme/recharge l’onglet, le navigateur envoie une requête de fermeture en arrière-plan. La route `assessments.finish-on-leave` exige une session authentifiée, vérifie que la tentative appartient à l’utilisateur, applique une limite de débit et utilise une transaction avec verrouillage. Elle complète les réponses manquantes, corrige les choix et réponses acceptées, conserve les réponses rédigées pour correction manuelle, et rend le résultat accessible lors du prochain affichage de l’évaluation.

### Soumettre manuellement

Le bouton final ouvre la fenêtre de confirmation commune. Elle reçoit l’identifiant Livewire exact du composant `TakeAssessment`, récupère son proxy public `component.$wire`, puis appelle `submit()` avec l’API Livewire 4 `component.$wire.$call(method, ...params)`. L’objet interne renvoyé par `Livewire.find(id)` n’expose pas les actions serveur directement : appeler `component[method]()` faisait donc échouer la confirmation avant l’envoi. Si le composant ou l’API d’action est introuvable, la fenêtre reste ouverte et affiche une erreur; l’exception est aussi inscrite dans la console pour faciliter le diagnostic. La fenêtre ne se ferme qu’après la résolution réussie de l’action. L’examen et l’exercice de module utilisent le même composant et le même chemin d’envoi.

#### Dépannage du bouton « Soumettre l’évaluation »

Les pages d’examen et d’exercice utilisent le composant `App\Livewire\Assessments\TakeAssessment`. Leur bouton final transmet l’identifiant de cette instance à `resources/views/components/confirm-modal.blade.php`. Le composant partagé lance ensuite `submit()` par `$wire.$call`, API publique de l’objet proxy Livewire. Ne pas appeler l’action sur le résultat direct de `Livewire.find()` : il s’agit de l’objet interne du composant, pas de son proxy d’actions.

Après une confirmation, la fenêtre attend la fin de l’action avant de se fermer. Les questions sans réponse ne bloquent pas l’envoi : elles sont enregistrées sans réponse et reçoivent zéro point. Une justification obligatoire demeure contrôlée pour toute réponse fournie, sauf lorsque le temps est écoulé. Une fois l’envoi enregistré, `TakeAssessment::submit()` revient sur la route de l’évaluation, qui affiche alors le résultat. Si une requête est répétée après la soumission, le composant affiche directement ce résultat au lieu de renvoyer l’apprenant au tableau de bord. En cas de problème JavaScript, consulter la console du navigateur pour l’entrée `Gaudev confirmation action failed` et le panneau réseau pour la réponse Livewire. Ce diagnostic s’applique aux deux routes `/assessments/{assessment}/take`, qu’il s’agisse d’un examen ou d’une évaluation de module.

## Fenêtre d’accès et formations en présentiel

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

### Départ, interruption et expiration côté serveur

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

### Notifications d’ouverture des évaluations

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

### Organisation de l’espace `/apprendre`

Le contenu complet du cours reste dans `resources/views/pages/formations/⚡learn.blade.php`, après l’inscription et le contrôle d’accès. Le programme sert à choisir une leçon; il ne remplace pas le contenu de cette page. L’en-tête affiche la progression et propose un mode focus qui masque le sommaire sur grand écran.

La leçon regroupe ses informations dans des onglets : aperçu et objectifs, cours et résumé, remise de projet, notes personnelles, ressources de la formation et discussion du module. La section d’évaluation reste distincte sous la leçon pour rendre visibles les dates, le statut et l’action suivante sans mélanger le sujet du cours avec l’examen. La liste récupère les évaluations des modules et celles rattachées directement à la formation; elle ne présente une évaluation en présentiel qu’aux membres inscrits qui ont encore accès à la formation.

Dans Filament, ouvrir **Évaluations → modifier → Détails**, sélectionner la formation ou son module et définir l’ouverture ainsi que la clôture. Le formulaire détermine aussi la formation depuis le module sélectionné. Pour les formations en présentiel, ces deux champs sont requis; pour les autres modes, ils restent facultatifs. Une date de clôture doit être postérieure à l’ouverture.

### Déploiement

Après publication du code, exécuter la migration qui ajoute `opens_at` et `closes_at` :

```powershell
php artisan migrate --no-interaction
```

Ensuite, ouvrir **Filament → Évaluations**, renseigner une ouverture et une clôture pour chaque évaluation de formation en présentiel, puis vérifier les dates et les inscriptions concernées avant la session. La migration est additive; le retour arrière supprime ces deux champs et donc les dates configurées.

L’envoi déclenché par le navigateur est une requête « best effort » : le navigateur peut être fermé brutalement ou hors connexion avant de l’envoyer. La limite de temps est donc aussi appliquée côté serveur au prochain chargement.

## Mise à jour de la base

Après déploiement du code, appliquer la migration Laravel :

```powershell
php artisan migrate --no-interaction
```

Les questions existantes obtiennent `false` pour les nouvelles options. Elles restent donc en choix unique sans justification jusqu’à ce qu’un formateur les modifie.

## Fichiers principaux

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

## Vérifications de la tranche de rappels

- Compilation des vues avec `php artisan view:cache --no-interaction`.
- Le rappel est rendu uniquement pour une tentative chronométrée.
- Les seuils de 10 minutes, 5 minutes, 1 minute et 30 secondes sont gérés côté client depuis le temps restant calculé côté serveur.
- Le même compte à rebours déclenche la soumission lorsque le temps atteint zéro.
- La compilation des vues passe après l’ajout de l’état des fenêtres programmées dans `/apprendre`.
