# Bilan pédagogique et recommandations de la galerie

## Bilan automatique des évaluations

Lorsqu’une tentative d’évaluation de module ou d’examen final est corrigée, GauDev enregistre un bilan pédagogique dans `user_assessment_attempts.automated_feedback`. Le bilan est distinct du champ `feedback`, réservé au commentaire manuel du formateur. Les tests d’admission et les évaluations de concours ne reçoivent pas ce bilan.

`App\Actions\Assessments\BuildAssessmentFeedback` construit le bilan à partir du résultat et du contexte de la tentative :

- titre de l’évaluation, de la formation et du module lorsqu’ils existent ;
- score obtenu et seuil de réussite ;
- nombre de réponses correctes lorsque toutes les réponses sont corrigées ;
- jusqu’à trois questions à retravailler pour un résultat insuffisant ;
- prochaine étape adaptée à la réussite, au type d’évaluation et au nombre de tentatives restantes.

Un résultat réussi produit un message de félicitations adapté au score. En cas d’échec, le message indique l’écart au seuil et les possibilités de reprise. Le bilan apparaît dans le résultat de l’évaluation et dans le détail de la notification. La notification reprend aussi le commentaire manuel lorsqu’il existe et le présente séparément.

Les anciennes tentatives corrigées sans bilan enregistré peuvent le calculer à l’affichage du résultat. Le champ étant persistant, les tentatives corrigées après la mise à jour le conservent pour les consultations suivantes.

### Mise à jour de la base

Après déploiement, appliquer la migration qui ajoute la colonne JSON nullable :

```powershell
php artisan migrate --no-interaction
```

La migration est `database/migrations/2026_12_18_114501_add_automated_feedback_to_user_assessment_attempts_table.php`.

## Galerie et recommandations

La galerie rassemble projets, formations, articles et services. Pour un utilisateur connecté, `App\Actions\Recommendations\BuildLearningRecommendations` classe les contenus selon ses compétences et intérêts, sa progression et ses contenus favoris. Les services sont évalués à partir de leur titre, de leurs expertises et de leur contenu. La galerie alterne les catégories recommandées et explique les suggestions personnalisées avec un motif associé.

Quand aucun signal personnalisé n’est disponible, la galerie répartit les contenus récents entre les catégories disponibles. Le filtre **Recommandé pour vous** permet de retrouver ce classement; les filtres de type, la recherche et le tri restent utilisables.

La liste s’affiche par groupes de neuf cartes. **Voir plus** demande le groupe suivant sans recharger la page. Le compteur est protégé côté serveur avec `#[Locked]`; le nombre demandé augmente uniquement par l’action Livewire `showMore()`. À chaque recherche, changement de type ou de tri, l’affichage revient au premier groupe. Les cartes qui entrent dans la page utilisent une animation légère, désactivée lorsque le navigateur préfère réduire les mouvements.

## Fichiers principaux

- `app/Actions/Assessments/BuildAssessmentFeedback.php` : contenu du bilan de résultat.
- `app/Observers/UserAssessmentAttemptObserver.php` : enregistrement du bilan lors de la correction.
- `app/Notifications/AssessmentAttemptReviewed.php` : bilan et commentaire manuel dans les notifications.
- `resources/views/livewire/assessments/take-assessment.blade.php` : affichage du bilan, des réponses et du commentaire du formateur.
- `app/Actions/Recommendations/BuildLearningRecommendations.php` : classement des recommandations pour l’apprenant.
- `resources/views/pages/site/⚡gallery.blade.php` : filtres, suggestions et affichage progressif de la galerie.
- `resources/css/app.css` : animation d’apparition des cartes de la galerie.
