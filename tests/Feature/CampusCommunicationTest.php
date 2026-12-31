<?php

use App\Livewire\Dashboard\CommunityManagement;
use App\Models\Announcement;
use App\Models\CampusAcademicSession;
use App\Models\CampusCohort;
use App\Models\CampusCohortMember;
use App\Models\CampusGroup;
use App\Models\CampusGroupConversation;
use App\Models\CampusGroupMessage;
use App\Models\CampusGroupTopic;
use App\Models\CampusGroupUpdate;
use App\Models\CampusJournalEntry;
use App\Models\CampusMeeting;
use App\Models\CampusProject;
use App\Models\CareerOpportunity;
use App\Models\CommunityPost;
use App\Models\LearnerPortfolio;
use App\Models\LearningCredential;
use App\Models\PlatformAiRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;

function verifiedCampusLearner(): User
{
    $learner = User::factory()->create([
        'campus_status' => 'verified',
        'campus_verified_at' => now(),
        'campus_university' => 'Université GauDev',
        'campus_consent_at' => now(),
    ]);

    return User::query()->findOrFail($learner->getKey());
}

function campusTrainer(): User
{
    $trainer = User::factory()->create();
    $trainer->assignRole(Role::findOrCreate('trainer', 'web'));

    return $trainer;
}

it('notifies assigned supervisors when a learner shares a Campus journal update', function (): void {
    $learner = verifiedCampusLearner();
    $supervisor = campusTrainer();
    $project = CampusProject::factory()->create([
        'user_id' => $learner->getKey(),
        'academic_supervisor_id' => $supervisor->getKey(),
    ]);

    Livewire::actingAs($learner)
        ->test('pages::campus')
        ->set('journalContent', 'La première version du prototype est prête.')
        ->set('journalVisibility', 'shared')
        ->call('addJournalEntry')
        ->assertHasNoErrors();

    expect(CampusJournalEntry::query()->where('campus_project_id', $project->getKey())->count())->toBe(1)
        ->and($supervisor->notifications()->where('data->update_type', 'journal_entry')->count())->toBe(1)
        ->and($supervisor->notifications()->where('data->update_type', 'journal_entry')->first()->data['update_type'])->toBe('journal_entry');

    Livewire::actingAs($learner)
        ->test('pages::campus')
        ->set('journalContent', 'Cette note reste privée pour mon suivi personnel.')
        ->set('journalVisibility', 'private')
        ->call('addJournalEntry')
        ->assertHasNoErrors();

    expect($supervisor->notifications()->where('data->update_type', 'journal_entry')->count())->toBe(1);
});

it('notifies the selected trainer when a learner requests a Campus meeting', function (): void {
    $learner = verifiedCampusLearner();
    $trainer = campusTrainer();

    Livewire::actingAs($learner)
        ->test('pages::campus')
        ->set('meetingTrainerId', (string) $trainer->getKey())
        ->set('meetingTopic', 'Relecture du plan de mémoire')
        ->set('meetingModality', 'online')
        ->set('meetingStartsAt', now()->addDays(2)->format('Y-m-d\TH:i'))
        ->set('meetingNote', 'Je souhaite valider la structure du chapitre deux.')
        ->call('requestMeeting')
        ->assertHasNoErrors();

    expect(CampusMeeting::query()->where('student_id', $learner->getKey())->count())->toBe(1)
        ->and($trainer->notifications()->where('data->update_type', 'meeting_requested')->count())->toBe(1)
        ->and($trainer->notifications()->where('data->update_type', 'meeting_requested')->first()->data['update_type'])->toBe('meeting_requested');
});

it('notifies a learner when their trainer adds a shared Campus note', function (): void {
    $learner = verifiedCampusLearner();
    $trainer = campusTrainer();
    CampusProject::factory()->create(['user_id' => $learner->getKey()]);

    Livewire::actingAs($trainer)
        ->test('pages::trainer-campus')
        ->set('filter', 'verified')
        ->call('selectStudent', (string) $learner->getKey())
        ->set('journalContent', 'Ajoutez une courte synthèse des tests réalisés cette semaine.')
        ->call('addTrainerNote')
        ->assertHasNoErrors();

    expect($learner->notifications()->where('data->update_type', 'trainer_note')->count())->toBe(1)
        ->and($learner->notifications()->where('data->update_type', 'trainer_note')->first()->data['update_type'])->toBe('trainer_note')
        ->and(CampusJournalEntry::query()->where('author_id', $trainer->getKey())->count())->toBe(1);
});

it('lets a trainer add a shared note while the learner profile is awaiting verification', function (): void {
    $learner = User::factory()->create([
        'campus_status' => 'pending',
        'campus_university' => 'Université GauDev',
    ]);
    $trainer = campusTrainer();

    Livewire::actingAs($trainer)
        ->test('pages::trainer-campus')
        ->set('filter', 'all')
        ->call('selectStudent', (string) $learner->getKey())
        ->set('journalContent', 'Votre dossier est reçu ; nous vérifions les informations transmises.')
        ->call('addTrainerNote')
        ->assertSee($trainer->initials())
        ->assertHasNoErrors();

    expect(CampusJournalEntry::query()->where('student_id', $learner->getKey())->where('author_id', $trainer->getKey())->exists())->toBeTrue()
        ->and($learner->notifications()->whereJsonContains('data->update_type', 'trainer_note')->exists())->toBeTrue();
});

it('opens a local confirmation before verifying a Campus profile', function (): void {
    Storage::fake('local');
    $proofPath = 'campus-verification/pending-learner/proof.pdf';
    Storage::disk('local')->put($proofPath, 'private proof');
    $learner = User::factory()->create([
        'campus_status' => 'pending',
        'campus_verification_proof_path' => $proofPath,
    ]);
    $trainer = campusTrainer();

    Livewire::actingAs($trainer)
        ->test('pages::trainer-campus')
        ->set('filter', 'all')
        ->call('selectStudent', (string) $learner->getKey())
        ->call('openVerificationConfirmation')
        ->assertSet('showVerificationModal', true)
        ->assertSee('Vérifier le profil de')
        ->call('reviewVerification', 'approve')
        ->assertSet('showVerificationModal', false)
        ->assertSet('saved', true)
        ->assertSee('Fermer le message')
        ->call('dismissSavedMessage')
        ->assertSet('saved', false)
        ->assertHasNoErrors();

    $learner->refresh();

    expect($learner->campus_status)->toBe('verified')
        ->and((string) $learner->campus_verified_by)->toBe((string) $trainer->getKey())
        ->and($learner->campus_verification_proof_path)->toBeNull()
        ->and(Storage::disk('local')->exists($proofPath))->toBeFalse();
});

it('creates and updates Campus group details with avatar and cover images', function (): void {
    Storage::fake('public');
    $learner = verifiedCampusLearner();
    $trainer = campusTrainer();
    $avatar = UploadedFile::fake()->image('avatar.png', 400, 400);
    $cover = UploadedFile::fake()->image('cover.png', 3840, 2160);

    Livewire::actingAs($trainer)
        ->test('pages::trainer-campus')
        ->set('filter', 'all')
        ->call('selectStudent', (string) $learner->getKey())
        ->call('startNewGroup')
        ->set('groupName', 'Atelier Laravel')
        ->set('groupDescription', 'Un espace d’entraide pour les projets Laravel.')
        ->set('groupStartsAt', now()->addDays(7)->format('Y-m-d\\TH:i'))
        ->set('groupAvatar', $avatar)
        ->set('groupCover', $cover)
        ->set('groupCoverPosition', CampusGroup::COVER_POSITION_TOP)
        ->assertSee('Aperçu de la couverture du groupe')
        ->assertSee('Aperçu de l’avatar du groupe')
        ->assertSeeHtml('size-[4.5rem] rounded-full border-4 border-white/90 object-cover shadow-sm')
        ->assertSee('Progression du chargement de la couverture')
        ->assertSee('Progression du chargement de l’avatar')
        ->assertSee('livewire-upload-progress', false)
        ->assertSee('Atelier Laravel')
        ->assertSee('Un espace d’entraide pour les projets Laravel.')
        ->assertSeeHtml('object-contain object-top')
        ->call('saveGroup')
        ->assertSee('Atelier Laravel')
        ->assertSee('Modifier')
        ->assertHasNoErrors();

    $group = CampusGroup::query()->where('name', 'Atelier Laravel')->firstOrFail();
    $oldAvatarPath = $group->avatar_path;
    $oldCoverPath = $group->cover_path;

    expect($oldAvatarPath)->not->toBeNull()
        ->and($oldCoverPath)->not->toBeNull()
        ->and($group->cover_position)->toBe(CampusGroup::COVER_POSITION_TOP)
        ->and(Storage::disk('local')->exists($oldAvatarPath))->toBeTrue()
        ->and(Storage::disk('local')->exists($oldCoverPath))->toBeTrue();

    Livewire::actingAs($learner)
        ->test('pages::campus')
        ->set('tab', 'groups')
        ->assertSee('Atelier Laravel')
        ->assertSee((string) $group->avatarUrl(), false)
        ->assertSee((string) $group->coverUrl(), false)
        ->assertSeeHtml('aspect-video')
        ->assertSeeHtml('object-contain object-top')
        ->assertSeeHtml('rounded-full border-4 border-white object-cover')
        ->assertSeeHtml('rounded-full');

    $this->get(route('campus.groups.assets', ['group' => $group, 'asset' => 'avatar']))->assertOk();
    $this->get(route('campus.groups.assets', ['group' => $group, 'asset' => 'cover']))->assertOk();

    Livewire::actingAs($trainer)
        ->test('pages::trainer-campus')
        ->assertSee('Aucun profil Campus dans cette liste.')
        ->assertSee('Groupes Campus')
        ->assertSeeHtml('aspect-video')
        ->assertSee('Atelier Laravel');

    Livewire::actingAs($trainer)
        ->test('pages::trainer-campus')
        ->set('filter', 'all')
        ->call('selectStudent', (string) $learner->getKey())
        ->call('editGroup', (string) $group->getKey())
        ->set('groupDescription', 'Les projets et échanges du groupe sont mis à jour.')
        ->set('groupCover', UploadedFile::fake()->image('new-cover.png', 1400, 600))
        ->call('removeGroupAvatar')
        ->call('saveGroup')
        ->assertHasNoErrors();

    $group->refresh();

    expect($group->description)->toBe('Les projets et échanges du groupe sont mis à jour.')
        ->and($group->avatar_path)->toBeNull()
        ->and($group->cover_path)->not->toBe($oldCoverPath)
        ->and(Storage::disk('local')->exists($oldAvatarPath))->toBeFalse()
        ->and(Storage::disk('local')->exists($oldCoverPath))->toBeFalse()
        ->and(Storage::disk('local')->exists((string) $group->cover_path))->toBeTrue();
});

it('renders a responsive Campus group cover without cropping it', function (): void {
    $owner = verifiedCampusLearner();
    $group = CampusGroup::factory()->create([
        'created_by' => $owner->getKey(),
        'name' => 'Communauté Filament',
        'cover_path' => 'campus/groups/cover.jpg',
        'avatar_path' => 'campus/groups/avatar.png',
        'cover_position' => CampusGroup::COVER_POSITION_TOP,
    ]);
    $group->members()->attach($owner, ['status' => 'active', 'joined_at' => now()]);

    Livewire::actingAs($owner)
        ->test('pages::campus-group', ['group' => $group])
        ->assertSeeHtml('aspect-video min-h-32')
        ->assertSeeHtml('sm:aspect-[16/7]')
        ->assertSeeHtml('lg:aspect-[16/5]')
        ->assertSeeHtml('relative z-10 -mt-10 grid size-20 shrink-0 place-items-center overflow-hidden rounded-full')
        ->assertSeeHtml('size-full rounded-full object-cover')
        ->assertSeeHtml('object-contain object-top')
        ->assertSee('Publier la première contribution')
        ->assertDontSee('Ressources épinglées');
});

it('rejects low-resolution Campus group covers with a clear upload requirement', function (): void {
    $learner = verifiedCampusLearner();
    $trainer = campusTrainer();

    Livewire::actingAs($trainer)
        ->test('pages::trainer-campus')
        ->set('filter', 'all')
        ->call('selectStudent', (string) $learner->getKey())
        ->call('startNewGroup')
        ->set('groupName', 'Atelier accessible')
        ->assertSee('800 × 450 px minimum')
        ->assertSee('1200 × 675 px recommandé')
        ->assertSee('4096 × 2304 px maximum')
        ->set('groupCover', UploadedFile::fake()->image('low-resolution-cover.png', 640, 360))
        ->call('saveGroup')
        ->assertHasErrors(['groupCover' => 'dimensions'])
        ->assertSee('La couverture doit faire au moins 800 × 450 px et ne pas dépasser 4096 × 2304 px.')
        ->set('groupCover', UploadedFile::fake()->image('valid-cover.png', 800, 450))
        ->assertHasNoErrors();

    expect(CampusGroup::query()->where('name', 'Atelier accessible')->exists())->toBeFalse();
});

it('lets group members publish with a topic that belongs to that group only', function (): void {
    $learner = verifiedCampusLearner();
    $group = CampusGroup::factory()->create([
        'created_by' => $learner->getKey(),
        'name' => 'Groupe cybersécurité',
    ]);
    $group->members()->attach($learner, ['status' => 'active', 'joined_at' => now()]);
    $topic = CampusGroupTopic::factory()->create([
        'campus_group_id' => $group->getKey(),
        'name' => 'Sécurité',
    ]);
    $otherGroup = CampusGroup::factory()->create(['name' => 'Groupe externe']);
    $otherTopic = CampusGroupTopic::factory()->create([
        'campus_group_id' => $otherGroup->getKey(),
        'name' => 'Linux',
    ]);

    Livewire::actingAs($learner)
        ->test('pages::campus-group', ['group' => $group])
        ->assertSee('Sécurité')
        ->set('postTitle', 'Conseils pour sécuriser une API')
        ->set('postBody', 'Quelles vérifications sont prioritaires avant la mise en production ?')
        ->set('postTopicId', (string) $topic->getKey())
        ->call('publishPost')
        ->assertHasNoErrors()
        ->set('postTitle', 'Question hors groupe')
        ->set('postBody', 'Cette tentative ne doit pas pouvoir rattacher un thème externe.')
        ->set('postTopicId', (string) $otherTopic->getKey())
        ->call('publishPost')
        ->assertHasErrors(['postTopicId' => 'exists']);

    expect($group->posts()->count())->toBe(1)
        ->and($group->posts()->firstOrFail()->campus_group_topic_id)->toBe($topic->getKey());
});

it('limits the first-momentum prompt to managers of groups without active members', function (): void {
    $manager = campusTrainer();
    $visitor = verifiedCampusLearner();
    $group = CampusGroup::factory()->create([
        'created_by' => $manager->getKey(),
        'name' => 'Groupe à lancer',
    ]);

    Livewire::actingAs($manager)
        ->test('pages::campus-group', ['group' => $group])
        ->assertSee('Donnez le premier élan')
        ->assertSee('Inviter des apprenants')
        ->call('setTab', 'announcements')
        ->assertSee('Aucune annonce publiée pour le moment.')
        ->call('setTab', 'events')
        ->assertSee('Aucun événement programmé pour le moment.')
        ->call('setTab', 'members')
        ->assertSee('Aucun membre actif pour le moment.');

    Livewire::actingAs($visitor)
        ->test('pages::campus-group', ['group' => $group])
        ->assertDontSee('Donnez le premier élan');
});

it('allows community managers to create and remove group topics', function (): void {
    $manager = campusTrainer();
    $group = CampusGroup::factory()->create(['name' => 'Groupe de thèmes']);

    Livewire::actingAs($manager)
        ->test(CommunityManagement::class)
        ->call('setTab', 'groups')
        ->set('selectedGroupId', (string) $group->getKey())
        ->set('topicName', 'Pest')
        ->call('saveGroupTopic')
        ->assertHasNoErrors()
        ->assertSee('Pest');

    $topic = $group->topics()->firstOrFail();
    $post = $group->posts()->create([
        'user_id' => $manager->getKey(),
        'campus_group_topic_id' => $topic->getKey(),
        'category' => CommunityPost::CATEGORY_DISCUSSION,
        'title' => 'Exemple de publication',
        'body' => 'Publication liée au thème avant sa suppression.',
    ]);

    Livewire::actingAs($manager)
        ->test(CommunityManagement::class)
        ->call('setTab', 'groups')
        ->set('selectedGroupId', (string) $group->getKey())
        ->call('deleteGroupTopic', (string) $topic->getKey())
        ->assertHasNoErrors();

    expect(CampusGroupTopic::query()->whereKey($topic->getKey())->exists())->toBeFalse()
        ->and($post->fresh()->campus_group_topic_id)->toBeNull();
});

it('searches and filters paginated Campus groups while keeping the counters global', function (): void {
    $trainer = campusTrainer();

    for ($index = 1; $index <= 9; $index++) {
        CampusGroup::factory()->create([
            'name' => sprintf('Atelier actif %02d', $index),
            'is_active' => true,
        ]);
    }

    for ($index = 1; $index <= 3; $index++) {
        CampusGroup::factory()->create([
            'name' => sprintf('Atelier pause %02d', $index),
            'is_active' => false,
            'visibility' => CampusGroup::VISIBILITY_PRIVATE,
            'join_policy' => CampusGroup::JOIN_POLICY_APPROVAL,
        ]);
    }

    Livewire::actingAs($trainer)
        ->test('pages::trainer-campus')
        ->assertSee('12 groupes')
        ->assertSee('9 actifs')
        ->assertSee('3 en pause')
        ->assertSee('Affichage de')
        ->set('groupStatusFilter', 'paused')
        ->assertSee('Atelier pause 01')
        ->assertDontSee('Atelier actif 01')
        ->set('groupVisibilityFilter', CampusGroup::VISIBILITY_PRIVATE)
        ->set('groupJoinPolicyFilter', CampusGroup::JOIN_POLICY_APPROVAL)
        ->call('setPage', 2, 'groupsPage')
        ->set('groupSearch', 'Atelier pause 03')
        ->assertSee('Atelier pause 03')
        ->assertDontSee('Atelier pause 01')
        ->assertHasNoErrors();
});

it('opens community management with the requested Campus group selected', function (): void {
    $trainer = campusTrainer();
    $group = CampusGroup::factory()->create(['name' => 'Groupe ciblé depuis le suivi']);

    Livewire::actingAs($trainer)
        ->withQueryParams([
            'groupe' => (string) $group->getKey(),
            'onglet' => 'groups',
        ])
        ->test(CommunityManagement::class)
        ->assertSet('selectedGroupId', (string) $group->getKey())
        ->assertSet('tab', 'groups')
        ->assertSee($group->name);
});

it('shows real content counts on every Campus group tab', function (): void {
    $sender = verifiedCampusLearner();
    $recipient = verifiedCampusLearner();
    $group = CampusGroup::factory()->create([
        'created_by' => $sender->getKey(),
        'name' => 'Groupe des badges',
    ]);

    $group->members()->attach($sender, ['status' => 'active', 'joined_at' => now()]);
    $group->members()->attach($recipient, ['status' => 'active', 'joined_at' => now()]);

    $group->updates()->create([
        'author_id' => $sender->getKey(),
        'type' => CampusGroupUpdate::TYPE_ANNOUNCEMENT,
        'title' => 'Annonce badge',
        'body' => 'Une première annonce.',
        'is_active' => true,
    ]);
    $group->updates()->create([
        'author_id' => $sender->getKey(),
        'type' => CampusGroupUpdate::TYPE_EVENT,
        'title' => 'Événement badge',
        'body' => 'Une première activité.',
        'event_starts_at' => now()->addDay(),
        'event_format' => 'online',
        'is_active' => true,
    ]);

    $conversation = CampusGroupConversation::query()->create([
        'campus_group_id' => $group->getKey(),
        'participant_one_id' => $sender->getKey(),
        'participant_two_id' => $recipient->getKey(),
    ]);
    $conversation->messages()->create([
        'sender_id' => $sender->getKey(),
        'body' => 'Premier message privé',
        'type' => CampusGroupMessage::TYPE_TEXT,
    ]);

    Livewire::actingAs($sender)
        ->test('pages::campus-group', ['group' => $group])
        ->assertSeeHtml('data-tab-count="announcements"')
        ->assertSeeHtml('data-tab-count="events"')
        ->assertSeeHtml('data-tab-count="members"')
        ->assertSeeHtml('data-tab-count="messages"')
        ->assertSeeHtml('>1</span>')
        ->assertSeeHtml('>2</span>');
});

it('creates cohorts, academic sessions, credentials, career opportunities and AI requests', function (): void {
    $trainer = campusTrainer();
    $learner = verifiedCampusLearner();

    Livewire::actingAs($trainer)
        ->test('pages::campus')
        ->set('cohortName', 'Promotion Dev 2026')
        ->set('cohortAcademicYear', '2026-2027')
        ->set('cohortSemester', 'S1')
        ->call('createCohort')
        ->assertSet('cohortSaved', true)
        ->assertHasNoErrors();

    $cohort = CampusCohort::query()->where('name', 'Promotion Dev 2026')->firstOrFail();
    expect(CampusCohortMember::query()
        ->where('campus_cohort_id', $cohort->getKey())
        ->where('user_id', $trainer->getKey())
        ->where('role', 'responsible')
        ->exists())->toBeTrue();

    Livewire::actingAs($trainer)
        ->test('pages::campus')
        ->set('sessionTitle', 'Atelier Laravel avancé')
        ->set('sessionStartsAt', now()->addDays(2)->format('Y-m-d\TH:i'))
        ->set('sessionEndsAt', now()->addDays(2)->addHours(2)->format('Y-m-d\TH:i'))
        ->set('sessionLocation', 'Campus Kinshasa')
        ->set('sessionMeetingUrl', 'https://meet.example.com/campus')
        ->call('createAcademicSession', (string) $cohort->getKey())
        ->assertSet('sessionSaved', true)
        ->assertHasNoErrors();

    $session = CampusAcademicSession::query()->where('title', 'Atelier Laravel avancé')->firstOrFail();
    expect($session->meeting_url)->toBe('https://meet.example.com/campus');

    $portfolio = LearnerPortfolio::query()->firstOrCreate(
        ['user_id' => $learner->getKey()],
        ['slug' => 'learner-'.Str::lower(Str::random(12)), 'headline' => 'Apprenant Campus'],
    );
    expect($portfolio->slug)->not->toBeEmpty();

    LearningCredential::query()->create([
        'user_id' => $learner->getKey(),
        'credential_number' => 'GAUDEV-TEST-'.Str::upper(Str::random(8)),
        'title' => 'Laravel professionnel',
        'issued_at' => now(),
    ]);

    $opportunity = CareerOpportunity::query()->create([
        'created_by' => $trainer->getKey(),
        'title' => 'Développeur Laravel junior',
        'company' => 'GauDev Partner',
        'type' => 'internship',
        'published_at' => now(),
    ]);

    Livewire::actingAs($learner)
        ->test('pages::campus')
        ->call('applyCareerOpportunity', (string) $opportunity->getKey())
        ->set('aiQuestion', 'Comment améliorer mon projet de fin d’études ?')
        ->call('requestAiHelp')
        ->assertSet('aiRequestSaved', true)
        ->assertHasNoErrors();

    expect(PlatformAiRequest::query()
        ->where('user_id', $learner->getKey())
        ->where('feature', 'campus_tutor')
        ->exists())->toBeTrue();
});

it('displays clear Livewire validation messages and modern Campus perks on verification form', function (): void {
    $learner = User::factory()->create([
        'campus_status' => 'not_requested',
        'email_verified_at' => now(),
    ])->fresh();

    Livewire::actingAs($learner)
        ->test('pages::campus')
        ->call('saveVerification')
        ->assertHasErrors(['university', 'faculty', 'program', 'promotion', 'verificationProof', 'consent'])
        ->assertSee('Choisissez votre établissement.')
        ->assertSee('Ce que débloque Campus')
        ->assertDontSee('✓ Suivi du TFC et jalons');
});

it('saves Campus privacy options cleanly', function (): void {
    $learner = verifiedCampusLearner();

    Livewire::actingAs($learner)
        ->test('pages::campus')
        ->set('showInDirectory', true)
        ->set('shareProgress', true)
        ->call('savePrivacyOptions')
        ->assertHasNoErrors();

    $learner->refresh();

    expect($learner->campus_show_in_directory)->toBeTrue()
        ->and($learner->campus_share_progress)->toBeTrue();
});

it('renders category icons and single-line large-screen alignment on the calendar board', function (): void {
    $learner = User::factory()->create(['email_verified_at' => now()])->fresh();

    $this->actingAs($learner)
        ->withoutVite()
        ->get(route('dashboard.events'))
        ->assertOk()
        ->assertSee("cat.key === 'mentorat'", false)
        ->assertSee("cat.key === 'atelier'", false)
        ->assertSee("cat.key === 'visioconference'", false)
        ->assertSee("cat.key === 'presentation'", false)
        ->assertSee("cat.key === 'formation'", false)
        ->assertSee('xl:grid-cols-[minmax(0,1fr)_minmax(0,32rem)]', false);
});

it('renders the public concours detail and authenticated registration flow', function (): void {
    $competition = Announcement::query()->create([
        'target_audience' => 'all',
        'type' => 'info',
        'event_type' => 'competition',
        'competition_format' => 'hackathon',
        'event_format' => 'online',
        'event_starts_at' => now()->addDays(4),
        'event_ends_at' => now()->addDays(5),
        'requires_paid_registration' => true,
        'price' => 0,
        'currency' => 'USD',
        'title' => 'Hackathon Architecture Soft',
        'message' => 'Concevez une solution modulaire et élégante.',
        'competition_rules' => 'Code original uniquement.',
        'competition_judging_criteria' => 'Clarté et qualité UX.',
        'is_active' => true,
    ]);

    $this->withoutVite()
        ->get(route('concours.show', $competition))
        ->assertOk()
        ->assertSee('Hackathon Architecture Soft')
        ->assertSee('M’inscrire au concours')
        ->assertSee('Inscriptions ouvertes');

    $learner = User::factory()->create(['email_verified_at' => now()]);
    $this->actingAs($learner);

    $redirect = $this->get(route('announcements.registration.start', $competition));
    $redirect->assertRedirect();

    $this->withoutVite()
        ->get($redirect->headers->get('Location'))
        ->assertOk()
        ->assertSee('Inscription sécurisée')
        ->assertSee('Réservez votre place')
        ->assertSee('Réserver ma place')
        ->assertSee('Hackathon Architecture Soft');
});

it('offers Google and Microsoft calendar links for active Campus meetings in both spaces', function (): void {
    $learner = verifiedCampusLearner();
    $trainer = campusTrainer();
    $project = CampusProject::factory()->create([
        'user_id' => $learner->getKey(),
        'academic_supervisor_id' => $trainer->getKey(),
    ]);
    $meeting = CampusMeeting::query()->create([
        'student_id' => $learner->getKey(),
        'trainer_id' => $trainer->getKey(),
        'campus_project_id' => $project->getKey(),
        'topic' => 'Relecture du prototype',
        'modality' => 'online',
        'requested_at' => now(),
        'starts_at' => now()->addDays(3)->startOfMinute(),
        'status' => 'confirmed',
        'meeting_url' => 'https://meet.example.test/campus-room',
        'student_note' => 'Contexte privé de l’apprenant.',
        'trainer_note' => 'Note privée du formateur.',
    ]);
    app()->setLocale('fr');
    $calendarUrls = $meeting->calendarUrls();

    expect($calendarUrls)->not->toBeNull();

    parse_str((string) parse_url($calendarUrls['google'], PHP_URL_QUERY), $googleParameters);
    parse_str((string) parse_url($calendarUrls['microsoft'], PHP_URL_QUERY), $microsoftParameters);
    $learnerCalendarUrls = $meeting->calendarUrls(false);

    expect($learnerCalendarUrls)->not->toBeNull();

    parse_str((string) parse_url($learnerCalendarUrls['google'], PHP_URL_QUERY), $learnerGoogleParameters);
    parse_str((string) parse_url($learnerCalendarUrls['microsoft'], PHP_URL_QUERY), $learnerMicrosoftParameters);

    expect($googleParameters['action'])->toBe('TEMPLATE')
        ->and($googleParameters['text'])->toBe('Relecture du prototype')
        ->and($googleParameters['dates'])->toBe(
            $meeting->starts_at->copy()->utc()->format('Ymd\\THis\\Z').'/'.$meeting->starts_at->copy()->addMinutes(60)->utc()->format('Ymd\\THis\\Z'),
        )
        ->and($googleParameters['details'])->toContain('Durée proposée : 1 heure')
        ->and($googleParameters['details'])->toContain('https://meet.example.test/campus-room')
        ->and($googleParameters['details'])->not->toContain('Contexte privé', 'Note privée')
        ->and($microsoftParameters['rru'])->toBe('addevent')
        ->and($microsoftParameters['subject'])->toBe('Relecture du prototype')
        ->and($microsoftParameters['startdt'])->toBe($meeting->starts_at->format('Y-m-d\\TH:i:s'))
        ->and($microsoftParameters['enddt'])->toBe($meeting->starts_at->copy()->addMinutes(60)->format('Y-m-d\\TH:i:s'))
        ->and($microsoftParameters['body'])->toContain('https://meet.example.test/campus-room')
        ->and($learnerGoogleParameters['details'])->not->toContain('https://meet.example.test/campus-room')
        ->and($learnerMicrosoftParameters['body'])->not->toContain('https://meet.example.test/campus-room')
        ->and($learnerGoogleParameters['location'])->toBe('')
        ->and($learnerMicrosoftParameters['location'])->toBe('');

    Livewire::actingAs($learner)
        ->test('pages::campus')
        ->set('tab', 'meetings')
        ->assertSee('Google Agenda')
        ->assertSee('Microsoft Outlook')
        ->assertDontSee('https://meet.example.test/campus-room', false)
        ->assertSee('calendar.google.com/calendar/render?', false)
        ->assertSee('outlook.office.com/calendar/0/deeplink/compose', false);

    Livewire::actingAs($trainer)
        ->test('pages::trainer-campus')
        ->set('filter', 'verified')
        ->call('selectStudent', (string) $learner->getKey())
        ->assertSee('Google Agenda')
        ->assertSee('Microsoft Outlook');
});

it('does not offer calendar links for unscheduled or closed Campus meetings', function (): void {
    $unscheduledMeeting = new CampusMeeting(['status' => 'requested']);
    $cancelledMeeting = new CampusMeeting([
        'starts_at' => now()->addDay(),
        'status' => 'cancelled',
    ]);
    $completedMeeting = new CampusMeeting([
        'starts_at' => now()->subDay(),
        'status' => 'completed',
    ]);

    expect($unscheduledMeeting->calendarUrls())->toBeNull()
        ->and($cancelledMeeting->calendarUrls())->toBeNull()
        ->and($completedMeeting->calendarUrls())->toBeNull();
});

it('shows the Campus session link and reminder information only on the appointment day', function (): void {
    $learner = verifiedCampusLearner();
    $trainer = campusTrainer();
    $startsAt = now()->addDay()->startOfDay()->addHours(14);
    $meetingUrl = 'https://meet.example.test/campus-session';

    CampusMeeting::query()->create([
        'student_id' => $learner->getKey(),
        'trainer_id' => $trainer->getKey(),
        'topic' => 'Suivi du projet',
        'modality' => 'online',
        'starts_at' => $startsAt,
        'status' => 'confirmed',
        'meeting_url' => $meetingUrl,
    ]);

    app()->setLocale('fr');

    Livewire::actingAs($learner)
        ->test('pages::campus')
        ->set('tab', 'meetings')
        ->assertSee('Accès à la séance et rappels')
        ->assertSee('1 h avant, 30 min avant, puis à l’heure prévue.')
        ->assertDontSee($meetingUrl, false)
        ->assertDontSee('Rejoindre la séance');

    $this->travelTo($startsAt->copy()->startOfDay());

    Livewire::actingAs($learner)
        ->test('pages::campus')
        ->set('tab', 'meetings')
        ->assertSee('Votre séance est disponible')
        ->assertSee('Rejoindre la séance')
        ->assertSee($meetingUrl, false);

    $this->travelBack();
});

it('sends Campus meeting reminders one hour, thirty minutes, and at the scheduled time without duplicates', function (): void {
    $learner = verifiedCampusLearner();
    $trainer = campusTrainer();
    $startsAt = now()->addHours(2)->startOfMinute();

    CampusMeeting::query()->create([
        'student_id' => $learner->getKey(),
        'trainer_id' => $trainer->getKey(),
        'topic' => 'Revue de la maquette',
        'modality' => 'online',
        'starts_at' => $startsAt,
        'status' => 'confirmed',
        'meeting_url' => 'https://meet.example.test/maquette',
    ]);

    app()->setLocale('fr');
    $this->travelTo($startsAt->copy()->subHour()->addSeconds(15));
    $this->artisan('app:send-campus-meeting-reminders')->assertSuccessful();
    $this->artisan('app:send-campus-meeting-reminders')->assertSuccessful();

    expect($learner->notifications()->where('data->update_type', 'meeting_reminder')->count())->toBe(1)
        ->and($learner->notifications()->where('data->context->reminder_type', 'one_hour')->exists())->toBeTrue();

    $this->travelTo($startsAt->copy()->subMinutes(30)->addSeconds(15));
    $this->artisan('app:send-campus-meeting-reminders')->assertSuccessful();

    expect($learner->notifications()->where('data->update_type', 'meeting_reminder')->count())->toBe(2)
        ->and($learner->notifications()->where('data->context->reminder_type', 'thirty_minutes')->exists())->toBeTrue();

    $this->travelTo($startsAt->copy()->addSeconds(15));
    $this->artisan('app:send-campus-meeting-reminders')->assertSuccessful();

    $latestReminder = $learner->notifications()->latest()->first();

    expect($learner->notifications()->where('data->update_type', 'meeting_reminder')->count())->toBe(3)
        ->and($learner->notifications()->where('data->context->reminder_type', 'at_time')->exists())->toBeTrue()
        ->and($latestReminder?->data['url'])->toBe(route('dashboard.campus'));

    $this->travelBack();
});

it('does not send Campus meeting reminders before a meeting is confirmed or after cancellation', function (): void {
    $learner = verifiedCampusLearner();
    $trainer = campusTrainer();
    $startsAt = now()->addMinutes(30)->startOfMinute();

    foreach (['requested', 'cancelled'] as $status) {
        CampusMeeting::query()->create([
            'student_id' => $learner->getKey(),
            'trainer_id' => $trainer->getKey(),
            'topic' => 'Point Campus',
            'modality' => 'online',
            'starts_at' => $startsAt,
            'status' => $status,
        ]);
    }

    $this->travelTo($startsAt->copy()->subMinutes(30)->addSeconds(15));
    $this->artisan('app:send-campus-meeting-reminders')->assertSuccessful();

    expect($learner->notifications()->where('data->update_type', 'meeting_reminder')->exists())->toBeFalse();

    $this->travelBack();
});
