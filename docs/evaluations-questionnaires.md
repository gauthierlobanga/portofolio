# Questions et évaluations

## Introduction

Les évaluations Gaudev utilisent des questions rattachées à une évaluation et des réponses rattachées à une tentative. Le formateur configure les questions dans Filament. Le composant Livewire de passation valide et sauvegarde les réponses, puis calcule le résultat à la soumission.

Cette évolution ajoute les choix multiples, les justifications facultatives ou obligatoires et leur restitution dans le détail des résultats. Les questions à réponse rédigée et l’éditeur de code restent disponibles.

## Types de questions

Le champ `assessment_questions.type` prend en charge :

- `multiple_choice` : choix parmi des options préparées par le formateur ;
- `text` : réponse rédigée par l’apprenant ;
- `code_editor` : réponse produite dans l’éditeur de code.

Les anciens alias `qcm` et `code` sont normalisés par le modèle `AssessmentQuestion`.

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

## Mise à jour de la base

Après déploiement du code, appliquer la migration Laravel :

```powershell
php artisan migrate --no-interaction
```

Les questions existantes obtiennent `false` pour les nouvelles options. Elles restent donc en choix unique sans justification jusqu’à ce qu’un formateur les modifie.

## Fichiers principaux

- `app/Models/AssessmentQuestion.php` : types, attributs configurables et invariants du modèle.
- `app/Models/UserAssessmentAnswer.php` : attributs de réponse et de justification.
- `app/Livewire/Assessments/TakeAssessment.php` : sauvegarde, validation et correction automatique.
- `app/Filament/Resources/Assessments/Schemas/AssessmentForm.php` : configuration des questions dans une évaluation.
- `app/Filament/Resources/AssessmentQuestions/Schemas/AssessmentQuestionForm.php` : configuration d’une question autonome.
- `resources/views/livewire/assessments/take-assessment.blade.php` : saisie des choix, justification et détail du résultat.
