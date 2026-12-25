<?php

namespace App\Support;

use App\Models\User;

final class LearningGuideCatalog
{
    /**
     * @return list<array{
     *     id: string,
     *     version: int,
     *     audience: 'shared'|'learner'|'trainer',
     *     category: string,
     *     duration: string,
     *     title: string,
     *     summary: string,
     *     steps: list<string>,
     *     outcome: string,
     *     url: string,
     *     action: string,
     *     audience_label: string,
     *     completion_key: string
     * }>
     */
    public function forUser(User $user): array
    {
        $audiences = ['shared'];

        if ($user->canAccessLearnerDashboard()) {
            $audiences[] = 'learner';
        }

        if ($user->canAccessTrainerDashboard()) {
            $audiences[] = 'trainer';
        }

        return array_values(array_map(
            fn (array $guide): array => [
                ...$guide,
                'audience_label' => match ($guide['audience']) {
                    'learner' => __('Apprenant'),
                    'trainer' => __('Formateur'),
                    default => __('Tous les espaces'),
                },
                'completion_key' => sprintf('learning-guide:%s:v%d', $guide['id'], $guide['version']),
            ],
            array_filter(
                $this->guides(),
                fn (array $guide): bool => in_array($guide['audience'], $audiences, true),
            ),
        ));
    }

    /** @return list<string> */
    public function completionKeysFor(User $user): array
    {
        return array_column($this->forUser($user), 'completion_key');
    }

    public function defaultAudienceFor(User $user): string
    {
        if ($user->canAccessLearnerDashboard() && $user->canAccessTrainerDashboard()) {
            return 'all';
        }

        return $user->canAccessTrainerDashboard() ? 'trainer' : 'learner';
    }

    public function canSelectAudience(User $user, string $audience): bool
    {
        return match ($audience) {
            'all' => $user->canAccessLearnerDashboard() && $user->canAccessTrainerDashboard(),
            'learner' => $user->canAccessLearnerDashboard(),
            'trainer' => $user->canAccessTrainerDashboard(),
            default => false,
        };
    }

    /**
     * @return list<array{
     *     id: string,
     *     version: int,
     *     audience: 'shared'|'learner'|'trainer',
     *     category: string,
     *     duration: string,
     *     title: string,
     *     summary: string,
     *     steps: list<string>,
     *     outcome: string,
     *     url: string,
     *     action: string
     * }>
     */
    private function guides(): array
    {
        return [
            [
                'id' => 'dashboard-and-tasks',
                'version' => 1,
                'audience' => 'shared',
                'category' => __('Repères'),
                'duration' => __('2 min'),
                'title' => __('Organiser sa journée depuis le tableau de bord'),
                'summary' => __('Repérez rapidement les priorités, les échéances et les prochaines actions de votre espace.'),
                'steps' => [
                    __('Ouvrez la vue d’ensemble pour retrouver vos informations et raccourcis principaux.'),
                    __('Consultez « Tâches à suivre » pour voir les remises, évaluations ou étapes qui attendent une action.'),
                    __('Ouvrez une tâche pour continuer dans la fonctionnalité concernée, puis revenez vérifier son état.'),
                ],
                'outcome' => __('Vous savez quoi faire ensuite et où reprendre votre travail.'),
                'url' => route('learning.tasks'),
                'action' => __('Ouvrir mes tâches'),
            ],
            [
                'id' => 'notifications-and-follow-up',
                'version' => 1,
                'audience' => 'shared',
                'category' => __('Suivi'),
                'duration' => __('2 min'),
                'title' => __('Suivre les notifications importantes'),
                'summary' => __('Les retours, changements de statut et rappels sont regroupés dans votre centre de notifications.'),
                'steps' => [
                    __('Ouvrez « Notifications » depuis le menu de votre espace.'),
                    __('Lisez le contexte et utilisez le lien associé pour rejoindre directement la formation ou le dossier concerné.'),
                    __('Activez les notifications push dans les réglages du navigateur si vous souhaitez recevoir les alertes hors de GauDev.'),
                ],
                'outcome' => __('Les changements de statut et les retours ne restent pas cachés dans une page isolée.'),
                'url' => route('notifications'),
                'action' => __('Voir les notifications'),
            ],
            [
                'id' => 'resume-a-formation',
                'version' => 1,
                'audience' => 'learner',
                'category' => __('Apprendre'),
                'duration' => __('3 min'),
                'title' => __('Reprendre une formation et suivre sa progression'),
                'summary' => __('Retrouvez vos parcours actifs, les modules disponibles et les éléments déjà terminés.'),
                'steps' => [
                    __('Ouvrez « Mes formations » et choisissez le parcours que vous souhaitez poursuivre.'),
                    __('Entrez dans le module disponible, puis avancez dans les leçons et ressources dans l’ordre conseillé.'),
                    __('Validez les leçons et activités demandées afin que votre progression soit enregistrée.'),
                ],
                'outcome' => __('Votre parcours reprend au bon endroit et votre progression reste visible.'),
                'url' => route('formations.suivi'),
                'action' => __('Ouvrir mes formations'),
            ],
            [
                'id' => 'submit-practical-work',
                'version' => 1,
                'audience' => 'learner',
                'category' => __('Travaux pratiques'),
                'duration' => __('4 min'),
                'title' => __('Rendre un TP, un TD ou un projet'),
                'summary' => __('Préparez une remise complète et suivez son statut jusqu’au retour du formateur.'),
                'steps' => [
                    __('Depuis « Tâches à suivre », ouvrez le travail demandé et relisez la consigne ainsi que les critères.'),
                    __('Préparez votre fichier ou votre lien de démonstration, puis vérifiez qu’il est accessible et lisible.'),
                    __('Envoyez votre travail et revenez consulter son statut, les remarques et la correction publiée.'),
                ],
                'outcome' => __('Votre remise est rattachée au bon travail et vous pouvez suivre la correction.'),
                'url' => route('learning.tasks'),
                'action' => __('Ouvrir les travaux à suivre'),
            ],
            [
                'id' => 'assessments-and-results',
                'version' => 1,
                'audience' => 'learner',
                'category' => __('Évaluations'),
                'duration' => __('3 min'),
                'title' => __('Passer une évaluation et comprendre son résultat'),
                'summary' => __('Préparez une tentative, vérifiez sa remise et utilisez les retours pour progresser.'),
                'steps' => [
                    __('Ouvrez « Évaluations » et vérifiez les consignes, le temps disponible et le nombre de tentatives.'),
                    __('Répondez aux questions, contrôlez vos réponses, puis confirmez l’envoi avant de quitter la page.'),
                    __('Consultez le résultat et les explications disponibles; demandez une précision dans Questions-réponses si nécessaire.'),
                ],
                'outcome' => __('Votre tentative est envoyée et vous savez comment interpréter le résultat ou demander un éclaircissement.'),
                'url' => route('assessments.index'),
                'action' => __('Ouvrir les évaluations'),
            ],
            [
                'id' => 'ask-for-learning-help',
                'version' => 1,
                'audience' => 'learner',
                'category' => __('Entraide'),
                'duration' => __('2 min'),
                'title' => __('Poser une question utile au formateur'),
                'summary' => __('Donnez assez de contexte pour obtenir une réponse claire sans exposer de données privées.'),
                'steps' => [
                    __('Choisissez la formation, le module ou l’évaluation concernée.'),
                    __('Expliquez ce que vous avez essayé et ajoutez une capture ou un extrait sans information sensible.'),
                    __('Suivez la réponse dans Questions-réponses et reprenez votre travail à partir des indications reçues.'),
                ],
                'outcome' => __('Votre demande est compréhensible, rattachée au bon contexte et facile à traiter.'),
                'url' => route('questions.index'),
                'action' => __('Ouvrir Questions-réponses'),
            ],
            [
                'id' => 'review-submissions',
                'version' => 1,
                'audience' => 'trainer',
                'category' => __('Pédagogie'),
                'duration' => __('4 min'),
                'title' => __('Corriger une remise et publier un retour utile'),
                'summary' => __('Traitez les travaux dans un ordre clair et donnez à l’apprenant des indications exploitables.'),
                'steps' => [
                    __('Ouvrez « Remises et corrections » et commencez par les travaux en attente.'),
                    __('Comparez la remise aux critères annoncés; distinguez les points réussis des éléments à retravailler.'),
                    __('Enregistrez la note et un retour concret, puis publiez la correction ou la démonstration lorsqu’elle est destinée à tous.'),
                ],
                'outcome' => __('L’apprenant reçoit un résultat compréhensible, une prochaine action et une notification.'),
                'url' => route('trainer.submissions.index'),
                'action' => __('Ouvrir les remises'),
            ],
            [
                'id' => 'manage-assessments',
                'version' => 1,
                'audience' => 'trainer',
                'category' => __('Évaluations'),
                'duration' => __('3 min'),
                'title' => __('Suivre les évaluations et les tentatives'),
                'summary' => __('Repérez les tentatives à examiner et sécurisez la publication des résultats.'),
                'steps' => [
                    __('Ouvrez « Examens finaux » et consultez les évaluations ou tentatives en attente.'),
                    __('Vérifiez les réponses, le barème et les éléments nécessitant une correction manuelle.'),
                    __('Publiez le résultat avec une explication lorsque c’est utile; l’apprenant retrouve le retour dans son espace.'),
                ],
                'outcome' => __('Les tentatives sont traitées de façon cohérente et les apprenants savent quoi faire ensuite.'),
                'url' => route('trainer.exams'),
                'action' => __('Ouvrir les examens'),
            ],
            [
                'id' => 'follow-learners',
                'version' => 1,
                'audience' => 'trainer',
                'category' => __('Accompagnement'),
                'duration' => __('3 min'),
                'title' => __('Repérer les apprenants qui ont besoin d’un suivi'),
                'summary' => __('Utilisez les indicateurs de progression pour proposer une aide ciblée et respectueuse.'),
                'steps' => [
                    __('Ouvrez « Suivi des apprenants » et filtrez le groupe ou la formation concernés.'),
                    __('Repérez les retards, demandes en attente et remises à corriger avant de contacter un apprenant.'),
                    __('Donnez une prochaine étape précise et vérifiez ensuite l’évolution depuis le même espace.'),
                ],
                'outcome' => __('Votre suivi est priorisé, contextualisé et orienté vers une action réalisable.'),
                'url' => route('trainer.learners'),
                'action' => __('Ouvrir le suivi'),
            ],
            [
                'id' => 'manage-competitions',
                'version' => 1,
                'audience' => 'trainer',
                'category' => __('Concours'),
                'duration' => __('4 min'),
                'title' => __('Préparer un concours et publier ses corrections'),
                'summary' => __('Cadrez les étapes du concours, surveillez les participations et communiquez les résultats.'),
                'steps' => [
                    __('Ouvrez « Gestion des concours » et vérifiez les dates, règles et informations visibles par les participants.'),
                    __('Suivez les participations et ouvrez la correction du concours concerné après la clôture.'),
                    __('Vérifiez les résultats avant publication et rendez accessible la démonstration prévue pour les apprenants.'),
                ],
                'outcome' => __('Les participants comprennent le déroulement et peuvent consulter les résultats publiés.'),
                'url' => route('trainer.competitions'),
                'action' => __('Ouvrir les concours'),
            ],
        ];
    }
}
