<?php

return [
    'access_action' => [
        'trainer_viewed_profile' => 'Profile viewed by trainer',
        'verification_proof_downloaded' => 'Academic proof downloaded',
        'verification_approve' => 'Campus profile verified',
        'verification_reject' => 'Campus verification correction requested',
        'project_progress_updated' => 'Thesis project progress updated',
        'trainer_note_added' => 'Mentor feedback note added',
        'meeting_updated' => 'Mentoring meeting updated',
        'privacy_request_resolved' => 'Privacy request processed',
    ],
    'privacy_request' => [
        'export' => 'Campus data export',
        'deletion' => 'Campus data deletion',
        'correction' => 'Campus data rectification',
    ],
    'request_status' => [
        'pending' => 'Pending',
        'completed' => 'Completed',
        'rejected' => 'Rejected',
    ],
    'meeting_status' => [
        'requested' => 'Requested',
        'confirmed' => 'Confirmed',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ],
    'meeting_calendar' => [
        'google' => 'Google Calendar',
        'microsoft' => 'Microsoft Outlook',
        'duration' => 'Suggested duration: 1 hour',
        'mode' => 'Format: :modality',
        'pending' => 'The trainer has not confirmed this time yet.',
        'join_link' => 'Meeting link: :url',
    ],
    'meeting_access' => [
        'upcoming_heading' => 'Session access and reminders',
        'upcoming_message' => 'The video meeting link will be available on the day of your appointment. Reminders will be sent 1 hour before, 30 minutes before, and at the scheduled time.',
        'available_heading' => 'Your session is available',
        'available_message' => 'Your appointment starts at :time. Use the button to join the session.',
        'waiting_heading' => 'The session link is not available yet',
        'waiting_message' => 'The trainer has not shared the link yet. Return to this page on the day of your appointment.',
    ],
    'meeting_reminders' => [
        'one_hour' => [
            'title' => 'Your appointment starts in 1 hour',
            'message' => '“:topic” is scheduled for :time. Check your Campus space for session details.',
        ],
        'thirty_minutes' => [
            'title' => 'Your appointment starts in 30 minutes',
            'message' => '“:topic” is scheduled for :time. The link is available in your Campus space on the day of the appointment.',
        ],
        'at_time' => [
            'title' => 'Your appointment starts now',
            'message' => '“:topic” starts at :time. Open your Campus space to join the session.',
        ],
    ],
    'modality' => [
        'online' => 'Online',
        'in_person' => 'In person',
        'hybrid' => 'Hybrid',
    ],
    'project_phase' => [
        'proposal' => 'Proposal',
        'research' => 'Research',
        'development' => 'Development',
        'writing' => 'Writing',
        'defense' => 'Defense',
    ],
    'project_status' => [
        'active' => 'Active',
        'submitted' => 'Submitted',
        'completed' => 'Completed',
        'paused' => 'Paused',
    ],
];
