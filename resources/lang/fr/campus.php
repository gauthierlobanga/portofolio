<?php

return [
    'access_action' => [
        'trainer_viewed_profile' => 'Consultation du profil par un formateur',
        'verification_proof_downloaded' => 'Téléchargement du justificatif de scolarité',
        'verification_approve' => 'Validation du profil Campus',
        'verification_reject' => 'Demande de correction du dossier Campus',
        'project_progress_updated' => 'Mise à jour de l’avancement du TFC',
        'trainer_note_added' => 'Ajout d’un commentaire d’encadrement',
        'meeting_updated' => 'Mise à jour d’un rendez-vous d’accompagnement',
        'privacy_request_resolved' => 'Traitement d’une demande de confidentialité',
    ],
    'privacy_request' => [
        'export' => 'Export des données Campus',
        'deletion' => 'Suppression des données Campus',
        'correction' => 'Rectification des informations Campus',
    ],
    'request_status' => [
        'pending' => 'En attente',
        'completed' => 'Traitée',
        'rejected' => 'Refusée',
    ],
    'meeting_status' => [
        'requested' => 'Demandé',
        'confirmed' => 'Confirmé',
        'completed' => 'Terminé',
        'cancelled' => 'Annulé',
    ],
    'meeting_calendar' => [
        'google' => 'Google Agenda',
        'microsoft' => 'Microsoft Outlook',
        'duration' => 'Durée proposée : 1 heure',
        'mode' => 'Mode : :modality',
        'pending' => 'Horaire à confirmer par le formateur.',
        'join_link' => 'Lien de la séance : :url',
    ],
    'meeting_access' => [
        'upcoming_heading' => 'Accès à la séance et rappels',
        'upcoming_message' => 'Le lien de visioconférence sera accessible le jour du rendez-vous. Des rappels seront envoyés 1 h avant, 30 min avant, puis à l’heure prévue.',
        'available_heading' => 'Votre séance est disponible',
        'available_message' => 'Le rendez-vous commence à :time. Utilisez le bouton pour rejoindre la séance.',
        'waiting_heading' => 'Le lien de la séance n’est pas encore disponible',
        'waiting_message' => 'Le formateur n’a pas encore communiqué le lien. Revenez sur cette page le jour du rendez-vous.',
    ],
    'meeting_reminders' => [
        'one_hour' => [
            'title' => 'Votre rendez-vous commence dans 1 heure',
            'message' => '« :topic » est prévu à :time. Consultez votre espace Campus pour les informations de séance.',
        ],
        'thirty_minutes' => [
            'title' => 'Votre rendez-vous commence dans 30 minutes',
            'message' => '« :topic » est prévu à :time. Le lien est accessible le jour du rendez-vous dans votre espace Campus.',
        ],
        'at_time' => [
            'title' => 'Votre rendez-vous commence maintenant',
            'message' => '« :topic » commence à :time. Ouvrez votre espace Campus pour rejoindre la séance.',
        ],
    ],
    'modality' => [
        'online' => 'En ligne',
        'in_person' => 'En présentiel',
        'hybrid' => 'Hybride',
    ],
    'project_phase' => [
        'proposal' => 'Proposition',
        'research' => 'Recherche',
        'development' => 'Réalisation',
        'writing' => 'Rédaction',
        'defense' => 'Soutenance',
    ],
    'project_status' => [
        'active' => 'En cours',
        'submitted' => 'Déposé',
        'completed' => 'Terminé',
        'paused' => 'En pause',
    ],
];
