<?php

namespace App\Support\Notifications;

class NotificationBadge
{
    /**
     * @param  array<string, mixed>  $data
     * @return array{label: string, color: string, icon: string}
     */
    public static function forData(array $data): array
    {
        $type = (string) ($data['type'] ?? '');

        if ($type === 'project_submission_received') {
            return match ($data['workflow_status'] ?? 'submitted') {
                'graded' => ['label' => 'Note publiée', 'color' => 'green', 'icon' => 'check-circle'],
                'rejected' => ['label' => 'Reprise demandée', 'color' => 'amber', 'icon' => 'arrow-path'],
                default => ['label' => 'Projet à corriger', 'color' => 'orange', 'icon' => 'pencil-square'],
            };
        }

        if ($type === 'campus_update' && ($data['update_type'] ?? null) === 'meeting_reminder') {
            return ['label' => 'Rappel de rendez-vous', 'color' => 'emerald', 'icon' => 'calendar-days'];
        }

        if ($type === 'campus_update' && ($data['update_type'] ?? null) === 'group_invitation') {
            return ['label' => 'Invitation à un groupe', 'color' => 'emerald', 'icon' => 'user-plus'];
        }

        return match ($type) {
            'account_created' => ['label' => 'Compte créé', 'color' => 'zinc', 'icon' => 'user-plus'],
            'announcement_published' => ['label' => 'Nouvelle annonce', 'color' => 'indigo', 'icon' => 'megaphone'],
            'announcement_access_available' => ['label' => 'Accès événement', 'color' => 'emerald', 'icon' => 'ticket'],
            'announcement_registration_paid' => ['label' => 'Paiement confirmé', 'color' => 'emerald', 'icon' => 'banknotes'],
            'campus_update' => ['label' => 'Mise à jour Campus', 'color' => 'sky', 'icon' => 'chat-bubble-left-right'],
            'assessment_attempt_reviewed' => ['label' => 'Résultat d’évaluation', 'color' => 'blue', 'icon' => 'clipboard-document-check'],
            'assessment_attempt_submitted' => ['label' => 'Évaluation à corriger', 'color' => 'amber', 'icon' => 'clipboard-document-check'],
            'certificate_published' => ['label' => 'Certificat publié', 'color' => 'violet', 'icon' => 'trophy'],
            'certificate_ready_for_publication' => ['label' => 'Certificat à publier', 'color' => 'purple', 'icon' => 'academic-cap'],
            'contact_received' => ['label' => 'Nouveau contact', 'color' => 'pink', 'icon' => 'envelope'],
            'formation_module_purchase_admin_alert' => ['label' => 'Achat de module à traiter', 'color' => 'orange', 'icon' => 'banknotes'],
            'formation_module_purchase_status_changed' => ['label' => 'Statut du paiement mis à jour', 'color' => 'teal', 'icon' => 'banknotes'],
            'formation_module_purchase_submitted' => ['label' => 'Achat de module reçu', 'color' => 'sky', 'icon' => 'credit-card'],
            'formation_payment_receipt' => ['label' => 'Paiement confirmé', 'color' => 'emerald', 'icon' => 'banknotes'],
            'formation_question_asked' => ['label' => 'Nouvelle question', 'color' => 'cyan', 'icon' => 'chat-bubble-left-right'],
            'formation_question_answered' => ['label' => 'Réponse reçue', 'color' => 'sky', 'icon' => 'chat-bubble-left-right'],
            'formation_registration_admin_alert' => ['label' => 'Inscription à traiter', 'color' => 'blue', 'icon' => 'user-plus'],
            'formation_registration_status_changed' => ['label' => 'Statut d’inscription mis à jour', 'color' => 'green', 'icon' => 'user-plus'],
            'formation_registration_submitted' => ['label' => 'Demande d’inscription reçue', 'color' => 'lime', 'icon' => 'user-plus'],
            'inactive_learner_reminder' => ['label' => 'Apprenant inactif', 'color' => 'red', 'icon' => 'user-minus'],
            'in_person_session_reminder' => ['label' => 'Rappel de session présentielle', 'color' => 'fuchsia', 'icon' => 'calendar-days'],
            'learning_access_expiring' => ['label' => 'Accès bientôt expiré', 'color' => 'orange', 'icon' => 'clock'],
            'learning_activity_available' => ['label' => 'Activité de formation', 'color' => 'emerald', 'icon' => 'academic-cap'],
            'module_project_submission_reminder' => ['label' => 'Projet de module à remettre', 'color' => 'amber', 'icon' => 'clipboard-document-check'],
            'project_deadline_reminder' => ['label' => 'Échéance à venir', 'color' => 'rose', 'icon' => 'clock'],
            'project_submission_reviewed' => ['label' => 'Projet corrigé', 'color' => 'green', 'icon' => 'check-circle'],
            'trainer_daily_summary' => ['label' => 'Résumé quotidien', 'color' => 'zinc', 'icon' => 'chart-bar'],
            default => ['label' => 'Information', 'color' => 'zinc', 'icon' => 'bell-alert'],
        };
    }
}
