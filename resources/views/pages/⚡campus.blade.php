<?php

use App\Models\CampusGroup;
use App\Models\CampusJournalEntry;
use App\Models\CampusMeeting;
use App\Models\CampusPrivacyRequest;
use App\Models\CampusProject;
use App\Models\CampusCohort;
use App\Models\CampusCohortMember;
use App\Models\CampusAcademicSession;
use App\Models\CampusAcademicAttendance;
use App\Models\LearnerPortfolio;
use App\Models\LearnerPortfolioEntry;
use App\Models\LearningCredential;
use App\Models\CareerOpportunity;
use App\Models\CareerOpportunityApplication;
use App\Models\PlatformAiRequest;
use App\Models\User;
use App\Support\SearchTerm;
use App\Notifications\CampusUpdateNotification;
use App\Services\CampusService;
use App\Jobs\ProcessCampusAiRequest;
use App\Support\CampusInstitutionCatalog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

new #[Title('Espace Campus')] #[Layout('layouts::app.sidebar')] class extends Component
{
    use WithFileUploads, WithPagination;

    private const OTHER_OPTION = '__other__';

    #[Url]
    public string $tab = 'home';

    public string $directorySearch = '';

    public string $university = '';

    public string $customUniversity = '';

    public string $faculty = '';

    public string $customFaculty = '';

    public string $program = '';

    public string $customProgram = '';

    public string $promotion = '';

    public string $customPromotion = '';

    public string $campusEmail = '';

    public string $semesterGoal = '';

    public bool $consent = false;

    public bool $showInDirectory = false;

    public bool $shareProgress = false;

    public bool $verificationSaved = false;

    public ?TemporaryUploadedFile $verificationProof = null;

    public string $projectTitle = '';

    public string $projectAbstract = '';

    public string $academicSupervisorId = '';

    public string $technicalSupervisorId = '';

    public string $journalContent = '';

    public string $journalVisibility = 'shared';

    public string $meetingTrainerId = '';

    public string $meetingTopic = '';

    public string $meetingModality = 'online';

    public string $meetingStartsAt = '';

    public string $meetingNote = '';

    public bool $projectSaved = false;

    public bool $journalSaved = false;

    public bool $meetingSaved = false;

    public bool $privacyRequestSaved = false;

    public string $cohortName = '';

    public string $cohortAcademicYear = '';

    public string $cohortSemester = '';

    public string $sessionTitle = '';

    public string $sessionStartsAt = '';

    public string $sessionEndsAt = '';

    public string $sessionLocation = '';

    public string $sessionMeetingUrl = '';

    public string $aiQuestion = '';

    public bool $cohortSaved = false;

    public bool $sessionSaved = false;

    public bool $aiRequestSaved = false;

    public function mount(): void
    {
        $user = $this->authorizedUser();
        $userAttributes = $user->getAttributes();
        $storedUniversity = (string) ($userAttributes['campus_university'] ?? '');
        $storedFaculty = (string) ($userAttributes['campus_faculty'] ?? '');
        $storedProgram = (string) ($userAttributes['campus_program'] ?? '');
        $storedPromotion = (string) ($userAttributes['campus_promotion'] ?? '');

        $this->university = $this->selectionOrOther($storedUniversity, $this->institutionOptions());
        $this->customUniversity = $this->university === self::OTHER_OPTION ? $storedUniversity : '';
        $this->faculty = $this->selectionOrOther($storedFaculty, $this->facultyOptions());
        $this->customFaculty = $this->faculty === self::OTHER_OPTION ? $storedFaculty : '';
        $this->program = $this->selectionOrOther($storedProgram, $this->programOptions());
        $this->customProgram = $this->program === self::OTHER_OPTION ? $storedProgram : '';
        $this->promotion = $this->selectionOrOther($storedPromotion, $this->promotionOptions());
        $this->customPromotion = $this->promotion === self::OTHER_OPTION ? $storedPromotion : '';
        $this->campusEmail = (string) ($userAttributes['campus_email'] ?? '');
        $this->semesterGoal = (string) ($userAttributes['campus_semester_goal'] ?? '');
        $this->consent = ($userAttributes['campus_consent_at'] ?? null) !== null;
        $this->showInDirectory = (bool) ($userAttributes['campus_show_in_directory'] ?? false);
        $this->shareProgress = (bool) ($userAttributes['campus_share_progress'] ?? false);

        $project = $user->campusProject;
        if ($project instanceof CampusProject) {
            $this->projectTitle = (string) ($project->title ?? '');
            $this->projectAbstract = (string) ($project->abstract ?? '');
            $this->academicSupervisorId = (string) ($project->academic_supervisor_id ?? '');
            $this->technicalSupervisorId = (string) ($project->technical_supervisor_id ?? '');
        }
    }

    public function setTab(string $tab): void
    {
        abort_unless(in_array($tab, ['home', 'project', 'meetings', 'groups', 'directory', 'privacy', 'cohorts', 'sessions', 'wallet', 'career', 'ai'], true), 404);
        $this->tab = $tab;
    }

    public function updatedDirectorySearch(): void
    {
        $this->directorySearch = Str::limit(Str::squish($this->directorySearch), 120, '');
        $this->resetPage(pageName: 'campusDirectoryPage');
    }

    public function updatedUniversity(): void
    {
        $this->faculty = '';
        $this->customFaculty = '';
        $this->program = '';
        $this->customProgram = '';
    }

    public function updatedFaculty(): void
    {
        $this->program = '';
        $this->customProgram = '';
    }

    public function saveVerification(): void
    {
        $this->verificationSaved = false;
        $user = $this->authorizedUser();
        $userAttributes = $user->getAttributes();
        $requiresProof = blank($userAttributes['campus_verification_proof_path'] ?? null);
        $validated = $this->validate([
            'university' => ['required', 'string', Rule::in(array_keys($this->institutionOptions()))],
            'customUniversity' => ['nullable', 'required_if:university,'.self::OTHER_OPTION, 'string', 'max:180'],
            'faculty' => ['required', 'string', Rule::in(array_keys($this->facultyOptions()))],
            'customFaculty' => ['nullable', 'required_if:faculty,'.self::OTHER_OPTION, 'string', 'max:180'],
            'program' => ['required', 'string', Rule::in(array_keys($this->programOptions()))],
            'customProgram' => ['nullable', 'required_if:program,'.self::OTHER_OPTION, 'string', 'max:180'],
            'promotion' => ['required', 'string', Rule::in(array_keys($this->promotionOptions()))],
            'customPromotion' => ['nullable', 'required_if:promotion,'.self::OTHER_OPTION, 'string', 'max:80'],
            'campusEmail' => ['nullable', 'email:rfc', 'max:255'],
            'semesterGoal' => ['nullable', 'string', 'max:1000'],
            'verificationProof' => [$requiresProof ? 'required' : 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'consent' => ['accepted'],
        ], [
            'university.required' => __('Choisissez votre établissement.'),
            'customUniversity.required_if' => __('Saisissez le nom de votre établissement.'),
            'faculty.required' => __('Choisissez votre faculté.'),
            'customFaculty.required_if' => __('Saisissez le nom de votre faculté ou département.'),
            'program.required' => __('Choisissez votre filière ou programme.'),
            'customProgram.required_if' => __('Saisissez votre filière ou programme.'),
            'promotion.required' => __('Choisissez votre promotion et votre année académique.'),
            'customPromotion.required_if' => __('Saisissez votre promotion et votre année académique.'),
            'campusEmail.email' => __('Saisissez une adresse e-mail valide.'),
            'verificationProof.required' => __('Ajoutez un justificatif de scolarité pour envoyer votre demande.'),
            'verificationProof.mimes' => __('Le justificatif doit être au format PDF, JPG ou PNG.'),
            'verificationProof.max' => __('Le justificatif ne doit pas dépasser 5 Mo.'),
            'consent.accepted' => __('Veuillez confirmer l’utilisation de ces informations pour vérifier votre statut Campus.'),
        ]);

        $identity = [
            'campus_university' => Str::squish($validated['university'] === self::OTHER_OPTION ? $validated['customUniversity'] : $validated['university']),
            'campus_faculty' => Str::squish($validated['faculty'] === self::OTHER_OPTION ? $validated['customFaculty'] : $validated['faculty']),
            'campus_program' => Str::squish($validated['program'] === self::OTHER_OPTION ? $validated['customProgram'] : $validated['program']),
            'campus_promotion' => Str::squish($validated['promotion'] === self::OTHER_OPTION ? $validated['customPromotion'] : $validated['promotion']),
            'campus_email' => filled($validated['campusEmail'] ?? null) ? Str::lower(trim($validated['campusEmail'])) : null,
        ];
        $identityChanged = collect($identity)->contains(fn (mixed $value, string $key): bool => (string) ($user->{$key} ?? '') !== (string) ($value ?? ''));
        $proofChanged = $this->verificationProof instanceof TemporaryUploadedFile;
        $proofPath = $userAttributes['campus_verification_proof_path'] ?? null;

        if ($proofChanged) {
            $proofPath = $this->verificationProof->storeAs(
                'campus-verification/'.$user->getKey(),
                Str::uuid().'.'.$this->verificationProof->getClientOriginalExtension(),
                'local',
            );
        }

        if ($proofChanged && filled($userAttributes['campus_verification_proof_path'] ?? null)) {
            Storage::disk('local')->delete((string) $userAttributes['campus_verification_proof_path']);
        }

        $status = $userAttributes['campus_status'] ?? 'not_requested';
        if ($identityChanged || $proofChanged || ! in_array($status, ['pending', 'verified'], true)) {
            $status = 'pending';
        }

        $user->forceFill([
            ...$identity,
            'campus_semester_goal' => Str::squish((string) ($validated['semesterGoal'] ?? '')),
            'campus_verification_proof_path' => $proofPath,
            'campus_status' => $status,
            'campus_consent_at' => now(),
            'campus_verified_at' => $status === 'verified' ? ($userAttributes['campus_verified_at'] ?? null) : null,
            'campus_verified_by' => $status === 'verified' ? ($userAttributes['campus_verified_by'] ?? null) : null,
            'campus_rejection_reason' => null,
        ])->save();

        $this->verificationProof = null;
        $this->verificationSaved = true;
        $this->resetValidation();
    }

    /** @return array<string, array{label: string, description: string, image: ?string, image_fit?: string, icon?: string}> */
    private function institutionOptions(): array
    {
        $institutions = collect(CampusInstitutionCatalog::all())
            ->map(fn (array $institution): array => [
                'label' => $institution['label'],
                'description' => __($institution['description']),
                'image' => $institution['image'] ?? $this->institutionImage($institution['logo'] ?? ''),
                'image_fit' => 'contain',
                'icon' => 'building-library',
            ])
            ->all();

        return [...$institutions, self::OTHER_OPTION => [
            'label' => __('Autre établissement'),
            'description' => __('Votre établissement n’est pas dans la liste ? Saisissez son nom.'),
            'image' => null,
            'icon' => 'building-library',
        ]];
    }

    /** @return array<string, string> */
    private function facultyOptions(): array
    {
        $faculties = [
            'Sciences et technologies',
            'Polytechnique et ingénierie',
            'Sciences économiques et de gestion',
            'Droit et sciences politiques',
            'Médecine et sciences de la santé',
            'Sciences agronomiques et environnementales',
            'Lettres, langues et arts',
            'Sciences sociales et humaines',
            'Psychologie et sciences de l’éducation',
            'Communication et information',
            'Architecture et urbanisme',
            'Sciences pharmaceutiques',
            'Théologie et sciences religieuses',
            'Sciences administratives',
        ];

        return [...array_combine($faculties, $faculties), self::OTHER_OPTION => __('Autre faculté / département')];
    }

    /** @return array<string, string> */
    private function programOptions(): array
    {
        $programsByFaculty = [
            'Sciences et technologies' => [
                'Informatique', 'Génie logiciel', 'Réseaux et télécommunications', 'Cybersécurité',
                'Intelligence artificielle et science des données', 'Mathématiques et informatique',
                'Électronique', 'Sciences informatiques',
            ],
            'Polytechnique et ingénierie' => [
                'Génie civil', 'Génie électrique', 'Génie mécanique', 'Génie industriel',
                'Génie informatique', 'Électromécanique', 'Télécommunications', 'Mécatronique',
            ],
            'Sciences économiques et de gestion' => [
                'Gestion financière', 'Comptabilité et audit', 'Marketing', 'Économie',
                'Finance et banque', 'Gestion des entreprises', 'Entrepreneuriat', 'Ressources humaines',
            ],
            'Droit et sciences politiques' => [
                'Droit public', 'Droit privé et judiciaire', 'Droit économique et social',
                'Relations internationales', 'Sciences politiques', 'Administration publique',
            ],
            'Médecine et sciences de la santé' => [
                'Médecine générale', 'Soins infirmiers', 'Santé publique', 'Biologie médicale',
                'Nutrition et diététique', 'Kinésithérapie', 'Sage-femme',
            ],
            'Sciences agronomiques et environnementales' => [
                'Agronomie générale', 'Production végétale', 'Production animale',
                'Gestion de l’environnement', 'Développement rural', 'Agroéconomie',
            ],
            'Lettres, langues et arts' => [
                'Lettres françaises', 'Langues et cultures africaines', 'Anglais et informatique',
                'Traduction et interprétation', 'Histoire', 'Arts et design',
            ],
            'Sciences sociales et humaines' => [
                'Sociologie', 'Anthropologie', 'Philosophie', 'Géographie',
                'Sciences du travail', 'Développement communautaire',
            ],
            'Psychologie et sciences de l’éducation' => [
                'Psychologie', 'Pédagogie générale', 'Administration et planification de l’éducation',
                'Orientation scolaire', 'Didactique des disciplines',
            ],
            'Communication et information' => [
                'Journalisme', 'Communication des organisations', 'Relations publiques',
                'Documentation et archives', 'Communication numérique',
            ],
            'Architecture et urbanisme' => [
                'Architecture', 'Urbanisme', 'Aménagement du territoire', 'Architecture d’intérieur',
            ],
            'Sciences pharmaceutiques' => [
                'Pharmacie', 'Pharmacologie', 'Sciences pharmaceutiques',
            ],
            'Théologie et sciences religieuses' => [
                'Théologie', 'Sciences bibliques', 'Philosophie et religion',
            ],
            'Sciences administratives' => [
                'Administration des affaires', 'Gestion des projets', 'Administration publique',
                'Secrétariat de direction', 'Gestion des ressources humaines',
            ],
        ];

        $programs = $programsByFaculty[$this->faculty] ?? array_values(array_unique(array_merge(...array_values($programsByFaculty))));
        $options = array_combine($programs, $programs);

        return [...$options, self::OTHER_OPTION => __('Autre filière / programme')];
    }

    /** @return array<string, string> */
    private function promotionOptions(): array
    {
        $academicYearStart = now()->month >= 8 ? now()->year : now()->year - 1;
        $levels = [
            'Préparatoire', 'Bac 1', 'Bac 2', 'Bac 3',
            'Graduat 1', 'Graduat 2', 'Graduat 3',
            'L1', 'L2', 'L3', 'Master 1', 'Master 2',
            'Doctorat 1', 'Doctorat 2', 'Doctorat 3',
        ];
        $options = [];

        foreach ([$academicYearStart - 1, $academicYearStart, $academicYearStart + 1] as $year) {
            $academicYear = $year.'–'.($year + 1);

            foreach ($levels as $level) {
                $value = $level.' · '.$academicYear;
                $options[$value] = $value;
            }
        }

        return [...$options, self::OTHER_OPTION => __('Autre promotion / année')];
    }

    /**
     * @param  array<string, mixed>  $options
     */
    private function selectionOrOther(string $value, array $options): string
    {
        if (blank($value)) {
            return '';
        }

        return array_key_exists($value, $options) ? $value : self::OTHER_OPTION;
    }

    private function institutionImage(string $slug): ?string
    {
        foreach (['webp', 'png', 'jpg', 'jpeg', 'svg'] as $extension) {
            $path = 'campus/institutions/'.$slug.'.'.$extension;

            if (Storage::disk('public')->exists($path)) {
                return Storage::disk('public')->url($path);
            }
        }

        return null;
    }

    public function saveProject(): void
    {
        $this->projectSaved = false;
        $user = $this->verifiedCampusUser();
        $validated = $this->validate([
            'projectTitle' => ['required', 'string', 'max:180'],
            'projectAbstract' => ['nullable', 'string', 'max:5000'],
            'academicSupervisorId' => ['nullable', 'uuid', 'exists:users,id'],
            'technicalSupervisorId' => ['nullable', 'uuid', 'exists:users,id'],
        ], [
            'projectTitle.required' => __('Indiquez le titre de votre projet de fin d’études.'),
            'projectTitle.max' => __('Le titre du projet ne peut pas dépasser 180 caractères.'),
            'projectAbstract.max' => __('Le résumé ne peut pas dépasser 5 000 caractères.'),
            'academicSupervisorId.exists' => __('L’encadrant académique sélectionné est introuvable.'),
            'technicalSupervisorId.exists' => __('L’encadrant technique sélectionné est introuvable.'),
        ]);
        $academicSupervisor = $this->trainerById($validated['academicSupervisorId'] ?? null);
        $technicalSupervisor = $this->trainerById($validated['technicalSupervisorId'] ?? null);
        $project = app(CampusService::class)->projectFor($user);

        $project->forceFill([
            'title' => Str::squish($validated['projectTitle']),
            'abstract' => trim((string) ($validated['projectAbstract'] ?? '')) ?: null,
            'academic_supervisor_id' => $academicSupervisor?->getKey(),
            'technical_supervisor_id' => $technicalSupervisor?->getKey(),
        ])->save();

        $this->projectSaved = true;
    }

    public function toggleMilestone(int $index): void
    {
        $user = $this->verifiedCampusUser();
        $project = $user->campusProject()->firstOrFail();
        $milestones = $project->milestones ?? app(CampusService::class)->defaultMilestones();
        abort_unless(isset($milestones[$index]), 404);

        $milestones[$index]['completed'] = ! (bool) ($milestones[$index]['completed'] ?? false);
        $project->forceFill(['milestones' => array_values($milestones)])->save();
    }

    public function addJournalEntry(): void
    {
        $this->journalSaved = false;
        $user = $this->verifiedCampusUser();
        $validated = $this->validate([
            'journalContent' => ['required', 'string', 'min:3', 'max:5000'],
            'journalVisibility' => ['required', 'in:shared,private'],
        ], [
            'journalContent.required' => __('Rédigez une note avant de l’ajouter au journal.'),
            'journalContent.min' => __('La note doit contenir au moins 3 caractères.'),
            'journalContent.max' => __('La note ne peut pas dépasser 5 000 caractères.'),
            'journalVisibility.in' => __('Choisissez une visibilité valide pour cette note.'),
        ]);

        $project = $user->campusProject()->with(['academicSupervisor', 'technicalSupervisor'])->first();
        CampusJournalEntry::query()->create([
            'student_id' => $user->getKey(),
            'author_id' => $user->getKey(),
            'campus_project_id' => $project?->getKey(),
            'content' => trim($validated['journalContent']),
            'visibility' => $validated['journalVisibility'],
        ]);

        if ($validated['journalVisibility'] === 'shared') {
            collect([$project?->academicSupervisor, $project?->technicalSupervisor])
                ->filter(fn (?User $supervisor): bool => $supervisor instanceof User && $supervisor->isNot($user))
                ->unique(fn (User $supervisor): string => (string) $supervisor->getKey())
                ->each(fn (User $supervisor) => $supervisor->notify(new CampusUpdateNotification(
                    'Nouvelle note de suivi Campus',
                    $user->name.' a partagé une nouvelle note dans son journal Campus.',
                    route('trainer.campus'),
                    'journal_entry',
                )));
        }

        $this->journalContent = '';
        $this->journalSaved = true;
    }

    public function requestMeeting(): void
    {
        $this->meetingSaved = false;
        $user = $this->verifiedCampusUser();
        $validated = $this->validate([
            'meetingTrainerId' => ['required', 'uuid', 'exists:users,id'],
            'meetingTopic' => ['required', 'string', 'max:180'],
            'meetingModality' => ['required', 'in:online,in_person,hybrid'],
            'meetingStartsAt' => ['required', 'date', 'after:now'],
            'meetingNote' => ['nullable', 'string', 'max:2000'],
        ], [
            'meetingTrainerId.required' => __('Sélectionnez un formateur pour votre rendez-vous.'),
            'meetingTrainerId.uuid' => __('Le formateur sélectionné est invalide.'),
            'meetingTrainerId.exists' => __('Le formateur sélectionné est introuvable.'),
            'meetingTopic.required' => __('Précisez le motif de votre demande de rendez-vous.'),
            'meetingTopic.max' => __('Le motif ne peut pas dépasser 180 caractères.'),
            'meetingModality.required' => __('Choisissez un mode de rencontre.'),
            'meetingModality.in' => __('Le mode de rencontre sélectionné est invalide.'),
            'meetingStartsAt.required' => __('Indiquez la date et l’heure souhaitées.'),
            'meetingStartsAt.date' => __('Saisissez une date et une heure valides.'),
            'meetingStartsAt.after' => __('Choisissez un créneau dans le futur.'),
            'meetingNote.max' => __('Votre message ne peut pas dépasser 2 000 caractères.'),
        ]);
        $trainer = $this->trainerById($validated['meetingTrainerId']);
        abort_unless($trainer instanceof User, 422);
        $requestedStart = now()->parse($validated['meetingStartsAt']);
        $requestedEnd = $requestedStart->copy()->addHour();
        $overlapping = $trainer->campusMeetingsAsTrainer()
            ->whereIn('status', ['requested', 'confirmed'])
            ->whereNotNull('starts_at')
            ->get(['starts_at'])
            ->contains(fn (CampusMeeting $meeting): bool =>
                $meeting->starts_at !== null
                && $meeting->starts_at->copy()->addHour()->isAfter($requestedStart)
                && $meeting->starts_at->copy()->subHour()->isBefore($requestedEnd));
        abort_if($overlapping, 422, __('Ce formateur a déjà une demande ou une séance prévue sur ce créneau.'));

        CampusMeeting::query()->create([
            'student_id' => $user->getKey(),
            'trainer_id' => $trainer->getKey(),
            'campus_project_id' => $user->campusProject()->value('id'),
            'topic' => Str::squish($validated['meetingTopic']),
            'modality' => $validated['meetingModality'],
            'requested_at' => now(),
            'starts_at' => $validated['meetingStartsAt'],
            'status' => 'requested',
            'student_note' => trim((string) ($validated['meetingNote'] ?? '')) ?: null,
        ]);

        $trainer->notify(new CampusUpdateNotification(
            'Nouvelle demande de rendez-vous Campus',
            $user->name.' demande un rendez-vous « '.Str::squish($validated['meetingTopic']).' » le '.now()->parse($validated['meetingStartsAt'])->translatedFormat('j F à H:i').'.',
            route('trainer.campus'),
            'meeting_requested',
        ));

        $this->meetingSaved = true;
        $this->meetingTopic = '';
        $this->meetingNote = '';
    }

    public function cancelMeeting(string $meetingId): void
    {
        $user = $this->verifiedCampusUser();
        $meeting = $user->campusMeetings()->whereKey($meetingId)->firstOrFail();
        abort_unless(in_array($meeting->status, ['requested', 'confirmed'], true) && ($meeting->starts_at === null || $meeting->starts_at->isFuture()), 403);
        $meeting->forceFill(['status' => 'cancelled', 'cancelled_at' => now()])->save();
    }

    public function joinGroup(string $groupId): void
    {
        $user = $this->verifiedCampusUser();
        $group = CampusGroup::query()->where('is_active', true)->findOrFail($groupId);
        abort_unless($group->visibility === CampusGroup::VISIBILITY_PUBLIC, 403);

        $existingMembership = $group->members()->whereKey($user->getKey())->first();

        if ($existingMembership && $existingMembership->pivot->status !== 'rejected') {
            return;
        }

        $membership = [
            'status' => $group->join_policy === CampusGroup::JOIN_POLICY_APPROVAL ? 'pending' : 'active',
            'joined_at' => $group->join_policy === CampusGroup::JOIN_POLICY_APPROVAL ? null : now(),
        ];

        if ($existingMembership) {
            $group->members()->updateExistingPivot($user->getKey(), $membership);

            return;
        }

        $group->members()->attach($user->getKey(), $membership);
    }

    public function leaveGroup(string $groupId): void
    {
        $user = $this->verifiedCampusUser();
        $user->campusGroups()->detach($groupId);
    }

    public function createCohort(): void
    {
        $user = $this->authorizedUser();
        abort_unless($user->canAccessTrainerDashboard(), 403);

        $validated = $this->validate([
            'cohortName' => ['required', 'string', 'min:3', 'max:180'],
            'cohortAcademicYear' => ['required', 'string', 'min:4', 'max:40'],
            'cohortSemester' => ['nullable', 'string', 'max:40'],
        ]);

        $cohort = CampusCohort::query()->create([
            'name' => Str::squish($validated['cohortName']),
            'academic_year' => Str::squish($validated['cohortAcademicYear']),
            'semester' => filled($validated['cohortSemester'] ?? null) ? Str::squish($validated['cohortSemester']) : null,
            'status' => 'active',
            'starts_at' => now(),
        ]);
        CampusCohortMember::query()->create([
            'campus_cohort_id' => $cohort->getKey(),
            'user_id' => $user->getKey(),
            'role' => 'responsible',
            'status' => 'active',
            'joined_at' => now(),
        ]);

        $this->reset('cohortName', 'cohortAcademicYear', 'cohortSemester');
        $this->cohortSaved = true;
    }

    public function joinCohort(string $cohortId): void
    {
        $user = $this->verifiedCampusUser();
        $cohort = CampusCohort::query()->where('status', 'active')->findOrFail($cohortId);

        CampusCohortMember::query()->updateOrCreate(
            ['campus_cohort_id' => $cohort->getKey(), 'user_id' => $user->getKey()],
            ['role' => 'learner', 'status' => 'active', 'joined_at' => now()],
        );
    }

    public function createAcademicSession(string $cohortId): void
    {
        $user = $this->authorizedUser();
        abort_unless($user->canAccessTrainerDashboard(), 403);
        $cohort = CampusCohort::query()->findOrFail($cohortId);

        $validated = $this->validate([
            'sessionTitle' => ['required', 'string', 'min:3', 'max:180'],
            'sessionStartsAt' => ['required', 'date', 'after:now'],
            'sessionEndsAt' => ['nullable', 'date', 'after:sessionStartsAt'],
            'sessionLocation' => ['nullable', 'string', 'max:255'],
            'sessionMeetingUrl' => ['nullable', 'url', 'max:255'],
        ]);

        $session = CampusAcademicSession::query()->create([
            'campus_cohort_id' => $cohort->getKey(),
            'trainer_id' => $user->getKey(),
            'title' => Str::squish($validated['sessionTitle']),
            'modality' => filled($validated['sessionMeetingUrl'] ?? null) ? 'hybrid' : 'in_person',
            'location' => filled($validated['sessionLocation'] ?? null) ? Str::squish($validated['sessionLocation']) : null,
            'meeting_url' => $validated['sessionMeetingUrl'] ?: null,
            'starts_at' => $validated['sessionStartsAt'],
            'ends_at' => $validated['sessionEndsAt'] ?: null,
        ]);

        foreach ($cohort->members()->where('status', 'active')->get(['user_id']) as $member) {
            CampusAcademicAttendance::query()->updateOrCreate(
                ['campus_academic_session_id' => $session->getKey(), 'user_id' => $member->user_id],
                ['status' => 'registered'],
            );
        }

        $this->reset('sessionTitle', 'sessionStartsAt', 'sessionEndsAt', 'sessionLocation', 'sessionMeetingUrl');
        $this->sessionSaved = true;
    }

    public function updateSessionAttendance(string $sessionId, string $status): void
    {
        $user = $this->verifiedCampusUser();
        abort_unless(in_array($status, ['registered', 'present', 'absent', 'late', 'excused'], true), 422);

        $session = CampusAcademicSession::query()->findOrFail($sessionId);
        $attendance = CampusAcademicAttendance::query()
            ->where('campus_academic_session_id', $session->getKey())
            ->where('user_id', $user->getKey())
            ->firstOrFail();

        $attendance->forceFill([
            'status' => $status,
            'checked_in_at' => in_array($status, ['present', 'late'], true) ? now() : null,
            'checkin_method' => in_array($status, ['present', 'late'], true) ? 'manual' : null,
        ])->save();
    }

    public function requestAiHelp(): void
    {
        $user = $this->verifiedCampusUser();
        $validated = $this->validate([
            'aiQuestion' => ['required', 'string', 'min:8', 'max:5000'],
        ]);

        $aiRequest = PlatformAiRequest::query()->create([
            'user_id' => $user->getKey(),
            'feature' => 'campus_tutor',
            'prompt' => trim($validated['aiQuestion']),
            'status' => 'pending',
        ]);
        ProcessCampusAiRequest::dispatch((string) $aiRequest->getKey());
        $this->reset('aiQuestion');
        $this->aiRequestSaved = true;
    }

    public function applyCareerOpportunity(string $opportunityId): void
    {
        $user = $this->verifiedCampusUser();
        $opportunity = CareerOpportunity::query()
            ->whereNotNull('published_at')
            ->where(function ($query): void {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->findOrFail($opportunityId);

        CareerOpportunityApplication::query()->updateOrCreate(
            ['career_opportunity_id' => $opportunity->getKey(), 'user_id' => $user->getKey()],
            ['status' => 'applied', 'message' => __('Candidature envoyée depuis le portefeuille Campus.')],
        );
    }

    public function savePrivacyOptions(): void
    {
        $this->privacyRequestSaved = false;
        $user = $this->verifiedCampusUser();
        $validated = $this->validate([
            'showInDirectory' => ['boolean'],
            'shareProgress' => ['boolean'],
        ]);

        $user->forceFill([
            'campus_show_in_directory' => (bool) $validated['showInDirectory'],
            'campus_share_progress' => (bool) $validated['shareProgress'],
        ])->save();

        $this->privacyRequestSaved = true;
    }

    public function requestDeletion(): void
    {
        $user = $this->authorizedUser();
        $pendingRequestExists = $user->campusPrivacyRequests()
            ->where('request_type', 'deletion')
            ->where('status', 'pending')
            ->exists();

        if (! $pendingRequestExists) {
            CampusPrivacyRequest::query()->create([
                'user_id' => $user->getKey(),
                'request_type' => 'deletion',
                'status' => 'pending',
                'message' => __('Demande de suppression des données Campus.'),
            ]);
        }

        $this->privacyRequestSaved = true;
    }

    public function downloadCampusData(): mixed
    {
        $user = $this->authorizedUser();
        $userAttributes = $user->getAttributes();
        $project = $user->campusProject()->first();
        $journal = $user->campusJournalEntries()->latest()->get(['content', 'visibility', 'created_at']);
        $meetings = $user->campusMeetings()->latest()->get(['topic', 'modality', 'starts_at', 'status', 'created_at']);

        CampusPrivacyRequest::query()->create([
            'user_id' => $user->getKey(),
            'request_type' => 'export',
            'status' => 'completed',
            'resolved_at' => now(),
        ]);

        return response()->streamDownload(function () use ($user, $project, $journal, $meetings): void {
            echo json_encode([
                'profile' => [
                    'university' => $userAttributes['campus_university'] ?? null,
                    'faculty' => $userAttributes['campus_faculty'] ?? null,
                    'program' => $userAttributes['campus_program'] ?? null,
                    'promotion' => $userAttributes['campus_promotion'] ?? null,
                    'campus_email' => $userAttributes['campus_email'] ?? null,
                    'semester_goal' => $userAttributes['campus_semester_goal'] ?? null,
                    'status' => $userAttributes['campus_status'] ?? 'not_requested',
                    'consent_at' => filled($userAttributes['campus_consent_at'] ?? null)
                        ? now()->parse($userAttributes['campus_consent_at'])->toIso8601String()
                        : null,
                ],
                'project' => $project,
                'journal' => $journal,
                'meetings' => $meetings,
                'exported_at' => now()->toIso8601String(),
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        }, 'campus-data-'.now()->format('Ymd-His').'.json', ['Content-Type' => 'application/json']);
    }

    /** @return array<string, mixed> */
    public function with(): array
    {
        $user = $this->authorizedUser();
        $project = $user->campusProject()->with([
            'academicSupervisor.media' => fn ($query) => $query->where('collection_name', 'avatar'),
            'technicalSupervisor.media' => fn ($query) => $query->where('collection_name', 'avatar'),
        ])->first();
        $trainers = User::query()
            ->where('is_active', true)
            ->where(function ($query): void {
                $query->whereHas('roles', fn ($roles) => $roles->whereIn('name', ['super_admin', 'admin', 'Manager', 'trainer', 'formateur']))
                    ->orWhereHas('permissions', fn ($permissions) => $permissions->where('name', 'view_trainer_dashboard'));
            })
            ->with(['media' => fn ($query) => $query->where('collection_name', 'avatar')])
            ->orderBy('first_name')
            ->limit(100)
            ->get(['id', 'first_name', 'last_name', 'name', 'professional_title']);
        $meetings = $user->campusMeetings()
            ->with(['trainer.media' => fn ($query) => $query->where('collection_name', 'avatar')])
            ->latest('starts_at')
            ->limit(8)
            ->get();
        $groups = CampusGroup::query()
            ->where(function ($query) use ($user): void {
                $query->where('is_active', true)
                    ->orWhereHas('members', fn ($members) => $members
                        ->where('users.id', $user->getKey())
                        ->whereIn('campus_group_members.status', ['active', 'pending']));
            })
            ->where(function ($query) use ($user): void {
                $query->where('visibility', CampusGroup::VISIBILITY_PUBLIC)
                    ->orWhereHas('members', fn ($members) => $members
                        ->where('users.id', $user->getKey())
                        ->whereIn('campus_group_members.status', ['active', 'pending']));
            })
            ->withCount(['activeMembers', 'pendingMembers'])
            ->latest()
            ->limit(30)
            ->get();
        $joinedGroupIds = $user->campusGroups()->wherePivot('status', 'active')->pluck('campus_groups.id')->all();
        $pendingGroupIds = $user->campusGroups()->wherePivot('status', 'pending')->pluck('campus_groups.id')->all();
        $journalEntries = $user->campusJournalEntries()
            ->where(fn ($query) => $query->where('visibility', 'shared')->orWhere('author_id', $user->getKey()))
            ->with('author')
            ->latest()
            ->limit(12)
            ->get();
        $privacyRequests = $user->campusPrivacyRequests()->latest()->limit(5)->get();
        $accessHistory = $user->campusAccessLogs()->with('actor')->latest()->limit(10)->get();
        $campusDirectoryMembers = null;

        if ($this->tab === 'directory' && $user->isCampusVerified()) {
            $campusDirectoryMembers = $this->campusDirectoryQuery($user)
                ->paginate(12, pageName: 'campusDirectoryPage');
        }

        $campusCohorts = CampusCohort::query()
            ->withCount(['members as active_members_count' => fn (Builder $members): Builder => $members
                ->where('status', 'active')])
            ->whereHas('members', fn (Builder $members): Builder => $members
                ->where('user_id', $user->getKey()))
            ->latest('starts_at')
            ->limit(12)
            ->get();
        $campusSessions = CampusAcademicSession::query()
            ->with(['cohort', 'trainer'])
            ->where(function (Builder $query) use ($campusCohorts, $user): void {
                $query
                    ->whereIn('campus_cohort_id', $campusCohorts->modelKeys())
                    ->orWhereHas('attendance', fn (Builder $attendance): Builder => $attendance
                        ->where('user_id', $user->getKey()));
            })
            ->orderBy('starts_at')
            ->limit(30)
            ->get();
        $learnerPortfolio = LearnerPortfolio::query()
            ->with('entries')
            ->firstOrCreate(
                ['user_id' => $user->getKey()],
                [
                    'slug' => 'portfolio-'.Str::lower(Str::random(12)),
                    'headline' => $user->professional_title,
                    'is_public' => false,
                ],
            );
        $learningCredentials = LearningCredential::query()
            ->where('user_id', $user->getKey())
            ->latest('issued_at')
            ->limit(12)
            ->get();
        $careerOpportunities = CareerOpportunity::query()
            ->whereNotNull('published_at')
            ->where(function (Builder $query): void {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->latest('published_at')
            ->limit(20)
            ->get();
        $careerApplications = CareerOpportunityApplication::query()
            ->where('user_id', $user->getKey())
            ->pluck('career_opportunity_id')
            ->all();
        $aiRequests = PlatformAiRequest::query()
            ->where('user_id', $user->getKey())
            ->latest()
            ->limit(10)
            ->get();

        return [
            'user' => $user,
            'campusInstitutionOptions' => $this->institutionOptions(),
            'campusFacultyOptions' => $this->facultyOptions(),
            'campusProgramOptions' => $this->programOptions(),
            'campusPromotionOptions' => $this->promotionOptions(),
            'campusProject' => $project,
            'campusStatusLabel' => User::campusStatuses()[($user->getAttributes()['campus_status'] ?? 'not_requested')] ?? __('Aucune demande'),
            'campusIsVerified' => $user->isCampusVerified(),
            'trainers' => $trainers,
            'meetings' => $meetings,
            'campusGroups' => $groups,
            'campusDirectoryMembers' => $campusDirectoryMembers,
            'joinedGroupIds' => $joinedGroupIds,
            'pendingGroupIds' => $pendingGroupIds,
            'journalEntries' => $journalEntries,
            'privacyRequests' => $privacyRequests,
            'accessHistory' => $accessHistory,
            'pendingMeetingCount' => $meetings->where('status', 'requested')->count(),
            'activeMeetingCount' => $meetings->where('status', 'confirmed')->count(),
            'campusCohorts' => $campusCohorts,
            'campusSessions' => $campusSessions,
            'learnerPortfolio' => $learnerPortfolio,
            'learningCredentials' => $learningCredentials,
            'careerOpportunities' => $careerOpportunities,
            'careerApplications' => $careerApplications,
            'aiRequests' => $aiRequests,
        ];
    }

    private function authorizedUser(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->is_active && $user->hasVerifiedEmail(), 403);

        return $user;
    }

    private function verifiedCampusUser(): User
    {
        $user = $this->authorizedUser();
        abort_unless($user->isCampusVerified(), 403, __('Votre statut Campus doit être vérifié pour accéder à cette fonction.'));

        return $user;
    }

    private function trainerById(?string $trainerId): ?User
    {
        if (blank($trainerId)) {
            return null;
        }

        $trainer = User::query()->where('is_active', true)->findOrFail($trainerId);
        abort_unless($trainer->canAccessTrainerDashboard(), 422, __('Choisissez un formateur actif.'));

        return $trainer;
    }

    private function campusDirectoryQuery(User $viewer): Builder
    {
        $query = User::query()
            ->where('is_active', true)
            ->whereNotNull('email_verified_at')
            ->where('campus_status', 'verified')
            ->whereNotNull('campus_verified_at')
            ->where('campus_show_in_directory', true)
            ->where('id', '!=', $viewer->getKey())
            ->select(['id', 'name', 'professional_title', 'campus_university', 'public_learning_profile'])
            ->with('media');

        if (SearchTerm::normalize($this->directorySearch) !== '') {
            SearchTerm::whereLike($query, ['name', 'first_name', 'last_name', 'campus_university', 'professional_title'], $this->directorySearch);
        }

        return $query
            ->orderBy('campus_university')
            ->orderBy('name');
    }
};
?>

<flux:main data-no-global-animations class="competition-interface min-h-dvh w-full min-w-0 overflow-x-clip bg-[#f4faf8] px-3 py-5 text-[#10231c] dark:bg-[#050d0b] dark:text-[#e8f2ef] sm:px-7 sm:py-6 lg:px-10">
    @php
        $campusUserAttributes = $user->getAttributes();
        $trainerOption = static fn (User $trainer): array => [
            'value' => (string) $trainer->getKey(),
            'label' => $trainer->name,
            'description' => $trainer->professional_title ?: null,
            'image' => $trainer->hasMedia('avatar') ? $trainer->getFirstMediaUrl('avatar', 'thumb') : null,
            'initials' => $trainer->initials(),
        ];
        $supervisorOptions = collect(['' => __('À définir')])
            ->merge($trainers->mapWithKeys(fn (User $trainer) => [(string) $trainer->getKey() => $trainerOption($trainer)]))
            ->all();
        $meetingTrainerOptions = $trainers->map($trainerOption)->values()->all();
    @endphp
    <div class="mx-auto w-full min-w-0 max-w-7xl space-y-6">
        <header class="relative overflow-hidden rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-8">
            <div class="pointer-events-none absolute inset-0 bg-[linear-gradient(to_right,rgba(16,185,129,0.035)_1px,transparent_1px),linear-gradient(to_bottom,rgba(16,185,129,0.035)_1px,transparent_1px)] bg-[size:28px_28px]"></div>
            <div class="relative flex flex-col justify-between gap-5 lg:flex-row lg:items-end">
                <div class="max-w-3xl">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <p class="inline-flex items-center gap-2 font-mono text-xs font-semibold uppercase tracking-[0.16em] text-emerald-700 dark:text-emerald-400">
                            <flux:icon.academic-cap class="size-4" aria-hidden="true" />
                            {{ __('Campus GauDev') }}
                        </p>
                        <span class="inline-flex items-center gap-1.5 rounded-xs border px-2.5 py-1 text-xs font-semibold {{ $campusIsVerified ? 'border-emerald-600/25 bg-emerald-500/10 text-emerald-800 dark:border-emerald-400/25 dark:text-emerald-300' : 'border-amber-600/25 bg-amber-500/10 text-amber-800 dark:border-amber-400/25 dark:text-amber-200' }}">
                            <flux:icon :name="$campusIsVerified ? 'check-badge' : 'clock'" class="size-3.5 shrink-0" />
                            {{ $campusStatusLabel }}
                        </span>
                    </div>
                    <h1 class="mt-3 text-2xl font-bold tracking-tight sm:text-4xl">{{ __('Votre parcours étudiant, au même endroit') }}</h1>
                    <p class="mt-2 text-sm leading-6 text-[#566b62] dark:text-[#a4b9b1] sm:text-base">{{ __('Suivez votre projet de fin d’études, échangez avec vos encadrants et rejoignez la communauté Campus.') }}</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <flux:button :href="route('community')" wire:navigate variant="outline" icon="chat-bubble-left-right">{{ __('Communauté') }}</flux:button>
                    @if ($campusIsVerified)
                        <flux:button type="button" wire:click="setTab('meetings')" variant="primary" color="emerald" icon="calendar-days">{{ __('Prendre rendez-vous') }}</flux:button>
                    @else
                        <flux:button href="#verification" variant="primary" color="emerald" icon="shield-check">{{ __('Vérifier mon profil') }}</flux:button>
                    @endif
                </div>
            </div>

            <div class="relative mt-6 grid min-w-0 gap-3 border-t border-emerald-950/[0.08] pt-5 dark:border-white/[0.08] sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-3.5 py-3 dark:border-white/[0.08] dark:bg-[#08120f]">
                    <p class="text-[11px] font-medium text-[#64776f] dark:text-[#91a89f]">{{ __('Avancement TFC') }}</p>
                    <p class="mt-1 text-xl font-bold tracking-tight text-emerald-700 dark:text-emerald-300">{{ $campusProject ? $campusProject->progressPercentage().'%' : '0%' }}</p>
                </div>
                <div class="rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-3.5 py-3 dark:border-white/[0.08] dark:bg-[#08120f]">
                    <p class="text-[11px] font-medium text-[#64776f] dark:text-[#91a89f]">{{ __('Rendez-vous') }}</p>
                    <p class="mt-1 text-xl font-bold tracking-tight">{{ $meetings->count() }} <span class="text-xs font-normal text-[#64776f] dark:text-[#91a89f]">({{ $pendingMeetingCount }} {{ __('en attente') }})</span></p>
                </div>
                <div class="rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-3.5 py-3 dark:border-white/[0.08] dark:bg-[#08120f]">
                    <p class="text-[11px] font-medium text-[#64776f] dark:text-[#91a89f]">{{ __('Groupes rejoints') }}</p>
                    <p class="mt-1 text-xl font-bold tracking-tight">{{ count($joinedGroupIds) }}</p>
                </div>
                <div class="rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-3.5 py-3 dark:border-white/[0.08] dark:bg-[#08120f]">
                    <p class="text-[11px] font-medium text-[#64776f] dark:text-[#91a89f]">{{ __('Établissement') }}</p>
                    <p class="mt-1 truncate text-sm font-semibold text-[#10231c] dark:text-white">{{ $campusUserAttributes['campus_university'] ?? __('À renseigner') }}</p>
                </div>
            </div>
        </header>

        <nav class="flex flex-nowrap gap-1.5 overflow-x-auto rounded-sm border border-emerald-950/[0.08] bg-white p-1.5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:flex-wrap sm:overflow-visible" aria-label="{{ __('Navigation Campus') }}">
            @foreach ([
                'home' => ['label' => __('Accueil'), 'icon' => 'home'],
                'project' => ['label' => __('Suivi TFC'), 'icon' => 'clipboard-document-check'],
                'meetings' => ['label' => __('Soutien et rendez-vous'), 'icon' => 'calendar-days'],
                'groups' => ['label' => __('Groupes'), 'icon' => 'user-group'],
                'cohorts' => ['label' => __('Cohortes'), 'icon' => 'academic-cap'],
                'sessions' => ['label' => __('Sessions'), 'icon' => 'calendar-days'],
                'wallet' => ['label' => __('Portefeuille'), 'icon' => 'briefcase'],
                'career' => ['label' => __('Carrière'), 'icon' => 'trophy'],
                'ai' => ['label' => __('Assistant Campus'), 'icon' => 'sparkles'],
                'directory' => ['label' => __('Annuaire'), 'icon' => 'users'],
                'privacy' => ['label' => __('Confidentialité'), 'icon' => 'shield-check'],
            ] as $key => $tabMeta)
                <button
                    type="button"
                    wire:click="setTab('{{ $key }}')"
                    @class([
                        'inline-flex shrink-0 items-center gap-2 whitespace-nowrap rounded-xs px-3 py-2 text-sm font-semibold transition-colors',
                        'bg-emerald-600/10 text-emerald-800 ring-1 ring-inset ring-emerald-600/20 dark:bg-emerald-400/12 dark:text-emerald-300 dark:ring-emerald-400/20' => $tab === $key,
                        'text-[#566b62] hover:bg-[#f4faf8] hover:text-[#10231c] dark:text-[#a4b9b1] dark:hover:bg-white/[0.04] dark:hover:text-white' => $tab !== $key,
                    ])
                >
                    <flux:icon :name="$tabMeta['icon']" class="size-4 shrink-0" aria-hidden="true" />
                    <span>{{ $tabMeta['label'] }}</span>
                </button>
            @endforeach
        </nav>

        @if ($tab === 'home')
            <div class="grid gap-5 xl:grid-cols-[minmax(0,1.4fr)_minmax(18rem,.8fr)]">
                <section class="space-y-5">
                    <article class="rounded-sm border border-emerald-950/[0.08] dark:border-white/[0.08] bg-white dark:bg-[#0c1815] p-5 sm:p-7">
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div><p class="font-mono text-xs uppercase tracking-[0.16em] text-[#64776f] dark:text-[#91a89f]">{{ __('Projet de fin d’études') }}</p><h2 class="mt-2 text-2xl font-bold">{{ $campusProject?->title ?: __('Votre TFC commence ici') }}</h2><p class="mt-2 max-w-2xl text-sm leading-6 text-[#566b62] dark:text-[#a4b9b1]">{{ $campusProject?->abstract ?: __('Ajoutez votre sujet, vos encadrants et avancez étape par étape.') }}</p></div>
                            @if ($campusProject)
                                <div class="min-w-36 text-right"><strong class="text-2xl text-emerald-800 dark:text-emerald-300">{{ $campusProject->progressPercentage() }}%</strong><p class="text-xs text-[#64776f] dark:text-[#91a89f]">{{ __('avancement') }}</p></div>
                            @endif
                        </div>
                        @if ($campusProject)
                            <x-progress-bar :value="$campusProject->progressPercentage()" :label="__('Progression du projet de fin d’études')" height="h-2" animated class="mt-5" />
                            <div class="mt-5 grid min-w-0 gap-3 sm:grid-cols-2">
                                <x-campus-supervisor-card :user="$campusProject->academicSupervisor" :label="__('Encadrant académique')" />
                                <x-campus-supervisor-card :user="$campusProject->technicalSupervisor" :label="__('Encadrant technique')" />
                            </div>
                            <div class="mt-5">
                                <flux:checkbox.group :label="__('Jalons du TFC')" variant="cards" class="flex-col">
                                    @foreach ($campusProject->milestones ?? [] as $index => $milestone)
                                        @php $isCompleted = (bool) ($milestone['completed'] ?? false); @endphp
                                        <flux:checkbox
                                            wire:key="tfc-milestone-{{ $index }}-{{ $isCompleted ? 'done' : 'todo' }}"
                                            wire:change="toggleMilestone({{ $index }})"
                                            :checked="$isCompleted"
                                            value="{{ $index }}"
                                            :label="$milestone['label']"
                                            :description="$isCompleted ? __('Étape validée') : __('En attente de validation')"
                                        />
                                    @endforeach
                                </flux:checkbox.group>
                            </div>
                            @if ($campusProject->defense_at)
                                <flux:callout class="mt-4" variant="secondary" color="emerald" icon="calendar-days" :heading="__('Soutenance planifiée')">
                                    <flux:callout.text>{{ $campusProject->defense_at->translatedFormat('d F Y · H:i') }}</flux:callout.text>
                                </flux:callout>
                            @endif
                        @else
                            <flux:button type="button" wire:click="setTab('project')" variant="primary" color="emerald" class="mt-5 w-full sm:w-auto">{{ __('Créer mon suivi TFC') }}</flux:button>
                        @endif
                    </article>

                    <article class="rounded-sm border border-emerald-950/[0.08] dark:border-white/[0.08] bg-white dark:bg-[#0c1815] p-5 sm:p-6">
                        <div class="flex items-center justify-between gap-4"><div><p class="font-mono text-xs uppercase tracking-[0.16em] text-[#64776f] dark:text-[#91a89f]">{{ __('Prochain rendez-vous') }}</p><h2 class="mt-2 text-lg font-bold sm:text-xl">{{ $meetings->where('status', 'confirmed')->first()?->topic ?? __('Aucun rendez-vous confirmé') }}</h2></div><flux:button type="button" wire:click="setTab('meetings')" variant="ghost" size="sm" icon-trailing="arrow-right">{{ __('Voir le calendrier') }}</flux:button></div>
                        @if ($meetings->where('status', 'confirmed')->first())
                            <p class="mt-2 text-sm text-[#566b62] dark:text-[#a4b9b1]">{{ $meetings->where('status', 'confirmed')->first()->starts_at?->translatedFormat('d F · H:i') }} · {{ $meetings->where('status', 'confirmed')->first()->trainer?->name }}</p>
                        @else
                            <p class="mt-2 text-sm text-[#64776f] dark:text-[#91a89f]">{{ __('Vous avez :count demande(s) en attente.', ['count' => $pendingMeetingCount]) }}</p>
                        @endif
                    </article>
                </section>

                <aside class="space-y-5">
                    <article class="rounded-sm border border-emerald-950/[0.08] dark:border-white/[0.08] bg-white dark:bg-[#0c1815] p-5 sm:p-6">
                        <p class="font-mono text-xs uppercase tracking-[0.16em] text-[#64776f] dark:text-[#91a89f]">{{ __('Mon profil Campus') }}</p>
                        <h2 class="mt-2.5 text-lg font-bold sm:text-xl">{{ $campusUserAttributes['campus_university'] ?? __('Profil à compléter') }}</h2>
                        <p class="mt-1.5 text-sm text-[#566b62] dark:text-[#a4b9b1]">{{ collect([$campusUserAttributes['campus_faculty'] ?? null, $campusUserAttributes['campus_program'] ?? null, $campusUserAttributes['campus_promotion'] ?? null])->filter()->join(' · ') }}</p>
                        <p class="mt-4 rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] p-3.5 text-sm leading-6 text-[#566b62] dark:border-white/[0.08] dark:bg-[#08120f] dark:text-[#a4b9b1]">{{ $campusUserAttributes['campus_semester_goal'] ?? __('Ajoutez votre objectif de semestre pour le retrouver ici.') }}</p>
                        <flux:button type="button" wire:click="setTab('privacy')" variant="outline" size="sm" icon="cog-6-tooth" class="mt-4">{{ __('Gérer mes informations') }}</flux:button>
                    </article>
                    <article class="rounded-sm border border-emerald-600/20 dark:border-emerald-300/15 bg-white dark:bg-[#0c1815] p-5 sm:p-6">
                        <p class="font-mono text-xs uppercase tracking-[0.16em] text-emerald-700 dark:text-emerald-300">{{ __('À découvrir') }}</p>
                        <h2 class="mt-2 text-lg font-bold sm:text-xl">{{ __('Les concours de la saison') }}</h2>
                        <p class="mt-2 text-sm leading-6 text-[#566b62] dark:text-[#a4b9b1]">{{ __('Participez aux défis, consultez le classement et suivez les résultats publiés.') }}</p>
                        <flux:button :href="route('concours.index')" wire:navigate variant="primary" color="emerald" icon="trophy" class="mt-4">{{ __('Voir les concours') }}</flux:button>
                    </article>
                </aside>
            </div>
        @endif

        @if ($tab === 'project')
            @if ($campusIsVerified)
                <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(18rem,.7fr)]">
                    <section class="min-w-0 rounded-sm border border-emerald-950/[0.08] dark:border-white/[0.08] bg-white dark:bg-[#0c1815] p-5 sm:p-7">
                        <h2 class="text-xl font-bold sm:text-2xl">{{ __('Suivi de votre TFC') }}</h2>
                        <p class="mt-2 text-sm leading-6 text-[#566b62] dark:text-[#a4b9b1]">{{ __('Définissez le sujet et les encadrants. Cochez les étapes au fil de votre travail.') }}</p>
                        @if ($projectSaved)
                            <flux:callout class="mt-4" variant="success" icon="check-circle" :heading="__('Votre dossier a été enregistré.')" role="status" />
                        @endif
                        <form wire:submit="saveProject" novalidate class="mt-5 min-w-0 space-y-4">
                            @if ($errors->hasAny(['projectTitle', 'projectAbstract', 'academicSupervisorId', 'technicalSupervisorId']))
                                <flux:callout variant="danger" icon="x-circle" :heading="__('Vérifiez les informations du TFC')">
                                    <flux:callout.text>{{ $errors->first() }}</flux:callout.text>
                                </flux:callout>
                            @endif
                            <flux:field>
                                <flux:label>{{ __('Titre du projet') }}</flux:label>
                                <flux:input wire:model="projectTitle" maxlength="180" required />
                                <flux:error name="projectTitle" />
                            </flux:field>
                            <flux:field>
                                <flux:label>{{ __('Résumé') }}</flux:label>
                                <flux:textarea wire:model="projectAbstract" rows="4" maxlength="5000" />
                                <flux:error name="projectAbstract" />
                            </flux:field>
                            <div class="grid min-w-0 gap-4 sm:grid-cols-2">
                                <x-listbox-select wire:model="academicSupervisorId" :label="__('Encadrant académique')" :placeholder="__('À définir')" :options="$supervisorOptions" />
                                <x-listbox-select wire:model="technicalSupervisorId" :label="__('Encadrant technique')" :placeholder="__('À définir')" :options="$supervisorOptions" />
                            </div>
                            <flux:button type="submit" variant="primary" color="emerald" class="w-full sm:w-auto">{{ __('Enregistrer le dossier') }}</flux:button>
                        </form>
                        @if ($campusProject)
                            <div class="mt-7 border-t border-[#d7e4dd] dark:border-white/10 pt-6">
                                <h3 class="font-bold">{{ __('Journal de suivi') }}</h3>
                                <form wire:submit="addJournalEntry" novalidate class="mt-3 space-y-4">
                                    <flux:field>
                                        <flux:textarea wire:model="journalContent" rows="3" maxlength="5000" placeholder="{{ __('Notez une avancée, une question ou un blocage…') }}" />
                                        <flux:error name="journalContent" />
                                    </flux:field>
                                    <flux:radio.group wire:model="journalVisibility" :label="__('Visibilité de la note')" variant="cards" class="grid grid-cols-1 sm:grid-cols-2">
                                        <flux:radio value="shared" :label="__('Visible par mes encadrants')" :description="__('Partagé avec vos superviseurs Campus')" />
                                        <flux:radio value="private" :label="__('Privé')" :description="__('Visible uniquement par vous')" />
                                    </flux:radio.group>
                                    <flux:error name="journalVisibility" />
                                    <flux:button type="submit" variant="outline" class="w-full sm:w-auto">{{ __('Ajouter au journal') }}</flux:button>
                                </form>
                                @if ($journalSaved)
                                    <flux:callout class="mt-3" variant="success" icon="check-circle" :heading="__('Note ajoutée au journal.')" role="status" />
                                @endif
                                <div class="mt-4 space-y-2.5">@forelse ($journalEntries as $entry)<div wire:key="campus-journal-{{ $entry->id }}" class="rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] dark:border-white/[0.08] dark:bg-[#08120f] p-4"><div class="flex justify-between gap-3 text-xs text-[#64776f] dark:text-[#91a89f]"><span>{{ $entry->visibility === 'private' ? __('Privé') : __('Partagé') }}</span><time>{{ $entry->created_at->translatedFormat('d/m/Y · H:i') }}</time></div><p class="mt-2 whitespace-pre-line text-sm">{{ $entry->content }}</p></div>@empty<p class="mt-4 text-sm text-[#64776f] dark:text-[#91a89f]">{{ __('Votre journal est encore vide.') }}</p>@endforelse</div>
                            </div>
                        @endif
                    </section>
                    <aside class="min-w-0 space-y-5">
                        @php
                            $currentPhase = $campusProject?->phase ?? 'proposal';
                            $phaseSteps = [
                                'proposal' => ['label' => __('Proposition'), 'icon' => 'light-bulb', 'hint' => __('Définition du sujet et problématique')],
                                'research' => ['label' => __('Recherche'), 'icon' => 'magnifying-glass', 'hint' => __('État de l’art et conception')],
                                'development' => ['label' => __('Réalisation'), 'icon' => 'wrench-screwdriver', 'hint' => __('Développement et tests')],
                                'writing' => ['label' => __('Rédaction'), 'icon' => 'document-text', 'hint' => __('Synthèse et mise en forme')],
                                'defense' => ['label' => __('Soutenance'), 'icon' => 'academic-cap', 'hint' => __('Présentation devant jury')],
                            ];
                            $phaseKeys = array_keys($phaseSteps);
                            $currentPhaseIndex = array_search($currentPhase, $phaseKeys, true);
                            $currentPhaseIndex = $currentPhaseIndex === false ? 0 : $currentPhaseIndex;
                        @endphp
                        @if ($campusProject)
                            <article class="rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-6">
                                <h3 class="font-bold">{{ __('Vos encadrants') }}</h3>
                                <div class="mt-4 space-y-3">
                                    <x-campus-supervisor-card :user="$campusProject->academicSupervisor" :label="__('Encadrant académique')" />
                                    <x-campus-supervisor-card :user="$campusProject->technicalSupervisor" :label="__('Encadrant technique')" />
                                </div>
                            </article>
                        @endif
                        <article class="rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-6">
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="font-bold">{{ __('Phases du projet') }}</h3>
                                <flux:badge size="sm" color="emerald">{{ $phaseSteps[$currentPhase]['label'] ?? __('Proposition') }}</flux:badge>
                            </div>
                            <ol class="mt-4 space-y-2">
                                @foreach ($phaseSteps as $phaseKey => $phaseMeta)
                                    @php
                                        $stepIndex = array_search($phaseKey, $phaseKeys, true);
                                        $isDone = $stepIndex < $currentPhaseIndex;
                                        $isCurrent = $stepIndex === $currentPhaseIndex;
                                    @endphp
                                    <li @class([
                                        'flex items-center gap-3 rounded-xs border px-3 py-2.5 transition',
                                        'border-emerald-500/40 bg-emerald-500/10 text-emerald-950 dark:border-emerald-400/40 dark:bg-emerald-950/35 dark:text-white' => $isCurrent,
                                        'border-emerald-600/15 bg-[#f8fbf9] text-emerald-800 dark:border-emerald-400/15 dark:bg-[#08120f] dark:text-emerald-200' => $isDone,
                                        'border-transparent bg-[#f8fbf9] text-[#566b62] dark:bg-[#08120f] dark:text-[#91a89f]' => ! $isCurrent && ! $isDone,
                                    ])>
                                        <span @class([
                                            'grid size-7 shrink-0 place-items-center rounded-xs',
                                            'bg-emerald-600 text-white dark:bg-emerald-400 dark:text-[#04120c]' => $isCurrent,
                                            'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300' => $isDone,
                                            'bg-zinc-200/70 text-zinc-500 dark:bg-white/10 dark:text-zinc-400' => ! $isCurrent && ! $isDone,
                                        ])>
                                            <flux:icon :name="$isDone ? 'check' : $phaseMeta['icon']" class="size-3.5" />
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-sm font-semibold">{{ $phaseMeta['label'] }}</p>
                                            <p class="truncate text-xs opacity-75">{{ $phaseMeta['hint'] }}</p>
                                        </div>
                                        @if ($isCurrent)
                                            <span class="size-2 shrink-0 rounded-full bg-emerald-500" aria-hidden="true"></span>
                                        @endif
                                    </li>
                                @endforeach
                            </ol>
                        </article>
                        <article class="rounded-sm border border-sky-600/20 bg-white p-5 dark:border-sky-300/15 dark:bg-[#0c1815] sm:p-6">
                            <h3 class="font-bold">{{ __('Intégrité académique') }}</h3>
                            <p class="mt-2 text-sm leading-6 text-[#566b62] dark:text-[#a4b9b1]">{{ __('Citez vos sources, expliquez vos choix et gardez une trace de votre travail. Le taux de similarité est un signal de vérification, pas une décision automatique.') }}</p>
                            @if ($campusProject?->similarity_percent !== null)
                                <flux:callout class="mt-4" variant="secondary" color="emerald" icon="shield-check" :heading="__('Similarité : :percent%', ['percent' => $campusProject->similarity_percent])" />
                            @endif
                        </article>
                    </aside>
                </div>
            @else
                <flux:callout variant="warning" icon="exclamation-triangle" :heading="__('La vérification Campus est requise')">
                    <flux:callout.text>{{ __('Complétez votre demande dans l’onglet Accueil. Les outils de suivi seront ouverts après validation.') }}</flux:callout.text>
                    <x-slot name="actions">
                        <flux:button type="button" wire:click="setTab('home')" variant="primary" color="emerald" size="sm">{{ __('Compléter ma demande') }}</flux:button>
                    </x-slot>
                </flux:callout>
            @endif
        @endif

        @if ($tab === 'meetings')
            <div class="grid gap-5 xl:grid-cols-[minmax(0,.8fr)_minmax(0,1.2fr)]">
                @if ($campusIsVerified)
                    <section class="rounded-sm border border-emerald-950/[0.08] dark:border-white/[0.08] bg-white dark:bg-[#0c1815] p-5 sm:p-7">
                        <h2 class="text-xl font-bold sm:text-2xl">{{ __('Demander un rendez-vous') }}</h2>
                        <p class="mt-2 text-sm leading-6 text-[#566b62] dark:text-[#a4b9b1]">{{ __('Choisissez un formateur, un créneau et un mode de rencontre. La demande sera confirmée par l’équipe.') }}</p>
                        @if ($meetingSaved)
                            <flux:callout class="mt-4" variant="success" icon="check-circle" :heading="__('Votre demande de rendez-vous est envoyée.')" />
                        @endif
                        @if ($errors->hasAny(['meetingTrainerId', 'meetingTopic', 'meetingModality', 'meetingStartsAt', 'meetingNote']))
                            <flux:callout class="mt-4" variant="danger" icon="x-circle" :heading="__('Certains champs sont à corriger')">
                                <flux:callout.text>{{ __('Vérifiez les champs signalés avant d’envoyer la demande.') }}</flux:callout.text>
                            </flux:callout>
                        @endif
                        <form wire:submit="requestMeeting" novalidate class="mt-5 min-w-0 space-y-5">
                            <x-listbox-select
                                wire:model="meetingTrainerId"
                                :label="__('Formateur')"
                                :placeholder="__('Choisir')"
                                :options="$meetingTrainerOptions"
                                required
                            />

                            <flux:input wire:model="meetingTopic" :label="__('Motif')" :placeholder="__('Ex. point d’avancement du projet')" maxlength="180" required />
                            <flux:error name="meetingTopic" />

                            <flux:radio.group wire:model="meetingModality" :label="__('Mode de rencontre')" :description="__('Choisissez le format qui vous convient le mieux.')" variant="cards" class="max-sm:flex-col">
                                <flux:radio value="online" :label="__('En ligne')" :description="__('Échange en visioconférence')" />
                                <flux:radio value="in_person" :label="__('En présentiel')" :description="__('Rendez-vous sur place')" />
                                <flux:radio value="hybrid" :label="__('Hybride')" :description="__('En ligne ou sur place')" />
                            </flux:radio.group>
                            <flux:error name="meetingModality" />

                            <x-date-picker
                                wire:model="meetingStartsAt"
                                mode="datetime"
                                :min="now()->format('Y-m-d\TH:i')"
                                :label="__('Date et heure souhaitées')"
                                required
                            />

                            <flux:textarea wire:model="meetingNote" :label="__('Message facultatif')" :placeholder="__('Ajoutez un contexte utile au formateur…')" rows="3" maxlength="2000" />
                            <flux:error name="meetingNote" />

                            <flux:button type="submit" variant="primary" color="emerald" class="min-h-12 w-full sm:w-auto" wire:loading.attr="disabled" wire:target="requestMeeting">
                                <span wire:loading.remove wire:target="requestMeeting">{{ __('Envoyer la demande') }}</span>
                                <span wire:loading wire:target="requestMeeting">{{ __('Envoi en cours…') }}</span>
                            </flux:button>
                        </form>
                    </section>
                @else
                    <section class="rounded-sm border border-amber-600/20 dark:border-amber-300/20 bg-white dark:bg-[#0c1815] p-6"><flux:callout variant="warning" icon="exclamation-triangle" :heading="__('Accès après vérification')"><flux:callout.text>{{ __('Validez votre profil Campus pour demander un rendez-vous.') }}</flux:callout.text></flux:callout></section>
                @endif
                <section class="rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-7">
                    <h2 class="text-xl font-bold sm:text-2xl">{{ __('Mes rendez-vous') }}</h2>
                    <div class="mt-5 space-y-3">
                        @forelse ($meetings as $meeting)
                            <article wire:key="campus-meeting-{{ $meeting->id }}" class="min-w-0 space-y-4 rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-4 dark:border-white/[0.08] dark:bg-[#08120f]">
                                <div class="flex min-w-0 items-start gap-3">
                                    @if ($meeting->trainer)
                                        <x-user-avatar :user="$meeting->trainer" size="size-11" shape="rounded-full" :alt="$meeting->trainer->name" />
                                    @else
                                        <span class="grid size-11 shrink-0 place-items-center rounded-full bg-white text-emerald-700 ring-1 ring-emerald-950/10 dark:bg-[#0b1713] dark:text-emerald-300 dark:ring-white/10">
                                            <flux:icon.user class="size-5" aria-hidden="true" />
                                        </span>
                                    @endif
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h3 class="font-semibold">{{ $meeting->topic }}</h3>
                                            <span class="rounded-xs border border-emerald-600/20 bg-emerald-500/10 px-2 py-0.5 text-xs font-medium text-emerald-800 dark:border-emerald-400/20 dark:text-emerald-300">{{ __('campus.meeting_status.'.$meeting->status) }}</span>
                                        </div>
                                        <p class="mt-1 text-sm font-semibold">{{ $meeting->trainer?->name ?? __('Formateur à confirmer') }}</p>
                                        @if (filled($meeting->trainer?->professional_title))
                                            <p class="mt-0.5 text-xs text-[#64776f] dark:text-[#91a89f]">{{ $meeting->trainer->professional_title }}</p>
                                        @endif
                                        <p class="mt-1 text-sm text-[#566b62] dark:text-[#a4b9b1]">
                                            {{ $meeting->starts_at?->translatedFormat('d F Y · H:i') ?? __('Date à définir') }}
                                        </p>
                                        <p class="mt-1 text-xs text-[#64776f] dark:text-[#91a89f]">{{ __('Mode') }}: {{ __('campus.modality.'.$meeting->modality) }}</p>
                                        @if ($meeting->status === 'confirmed' && in_array($meeting->modality, ['online', 'hybrid'], true) && $meeting->starts_at)
                                            @if ($meeting->starts_at->isSameDay(now()) && $meeting->meeting_url)
                                                <flux:callout class="mt-4 w-full" variant="success" icon="video-camera" :heading="__('campus.meeting_access.available_heading')">
                                                    <flux:callout.text>{{ __('campus.meeting_access.available_message', ['time' => $meeting->starts_at->translatedFormat('H:i')]) }}</flux:callout.text>
                                                    <x-slot name="actions">
                                                        <flux:button :href="$meeting->meeting_url" target="_blank" rel="noopener noreferrer" variant="primary" color="emerald" size="sm" icon="arrow-top-right-on-square" class="w-full sm:w-auto">{{ __('Rejoindre la séance') }}</flux:button>
                                                    </x-slot>
                                                </flux:callout>
                                            @elseif ($meeting->starts_at->isSameDay(now()))
                                                <flux:callout class="mt-4 w-full" variant="warning" icon="clock" :heading="__('campus.meeting_access.waiting_heading')">
                                                    <flux:callout.text>{{ __('campus.meeting_access.waiting_message') }}</flux:callout.text>
                                                </flux:callout>
                                            @else
                                                <flux:callout class="mt-4 w-full" variant="secondary" icon="calendar-days" :heading="__('campus.meeting_access.upcoming_heading')">
                                                    <flux:callout.text>{{ __('campus.meeting_access.upcoming_message') }}</flux:callout.text>
                                                </flux:callout>
                                            @endif
                                        @endif
                                    </div>
                                </div>

                                <div class="flex min-w-0 flex-col gap-2 border-t border-[#d7e4dd]/70 pt-3 dark:border-white/10 sm:flex-row sm:flex-wrap sm:items-center">
                                    <x-campus-meeting-calendar-links :meeting="$meeting" :include-meeting-link="$meeting->starts_at?->isSameDay(now()) ?? false" />
                                    @if (in_array($meeting->status, ['requested', 'confirmed'], true) && ($meeting->starts_at === null || $meeting->starts_at->isFuture()))
                                        <flux:button type="button" wire:click="cancelMeeting('{{ $meeting->id }}')" variant="outline" color="red" size="sm" icon="x-mark" class="w-full sm:w-44">{{ __('Annuler') }}</flux:button>
                                    @endif
                                </div>
                            </article>
                        @empty
                            <p class="rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] p-4 text-sm text-[#566b62] dark:border-white/[0.08] dark:bg-[#08120f] dark:text-[#a4b9b1]">{{ __('Vous n’avez encore aucun rendez-vous.') }}</p>
                        @endforelse
                    </div>
                </section>
            </div>
        @endif

        @if ($tab === 'groups')
            <section class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-7">
                <div class="flex flex-wrap items-end justify-between gap-4"><div><p class="font-mono text-xs uppercase tracking-[0.16em] text-[#64776f] dark:text-[#91a89f]">{{ __('Communauté Campus') }}</p><h2 class="mt-2 text-2xl font-bold">{{ __('Apprendre et construire ensemble') }}</h2></div><p class="max-w-xl text-sm leading-6 text-[#566b62] dark:text-[#a4b9b1]">{{ __('Rejoignez des groupes de travail et des séances d’entraide proposés par les formateurs.') }}</p></div>
                @if (! $campusIsVerified)
                    <flux:callout class="mt-5" variant="warning" icon="exclamation-triangle" :heading="__('Vérification requise')">
                        <flux:callout.text>{{ __('La validation de votre statut est nécessaire pour rejoindre les groupes.') }}</flux:callout.text>
                    </flux:callout>
                @endif
                <div class="mt-6 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    @forelse ($campusGroups as $group)
                        <article wire:key="campus-group-{{ $group->id }}" class="min-w-0 overflow-hidden rounded-lg border border-emerald-950/[0.08] bg-white transition-colors hover:border-emerald-700/25 dark:border-white/[0.08] dark:bg-[#08120f] dark:hover:border-emerald-300/20">
                            <div class="relative aspect-video min-h-28 overflow-hidden bg-[#eaf4ef] dark:bg-[#08120e]">
                                @if ($group->coverUrl())
                                    <img src="{{ $group->coverUrl() }}" alt="{{ __('Couverture du groupe :name', ['name' => $group->name]) }}" class="absolute inset-0 size-full object-contain {{ $group->coverPositionClass() }}" />
                                @else
                                    <div aria-hidden="true" class="absolute inset-0 bg-linear-to-br from-[#e6f7f0] via-[#dcefe6] to-[#e5eef8] dark:from-[#10251d] dark:via-[#123629] dark:to-[#10243a]"></div>
                                    <div aria-hidden="true" class="absolute inset-0 opacity-60 [background-image:linear-gradient(to_right,rgba(16,110,78,.08)_1px,transparent_1px),linear-gradient(to_bottom,rgba(16,110,78,.08)_1px,transparent_1px)] [background-size:24px_24px] dark:opacity-40"></div>
                                    <div aria-hidden="true" class="absolute -right-8 -top-14 size-48 rounded-full border border-emerald-800/10 dark:border-emerald-200/10"></div>
                                    <flux:icon.user-group class="absolute right-8 top-1/2 size-10 -translate-y-1/2 text-emerald-800/35 dark:text-emerald-200/30" aria-hidden="true" />
                                @endif
                                @if ($group->visibility === \App\Models\CampusGroup::VISIBILITY_PUBLIC)
                                    <span class="absolute left-3 top-3 inline-flex min-h-7 items-center gap-1.5 rounded-sm border border-white/25 bg-[#07140f]/70 px-2.5 text-xs font-semibold text-white shadow-sm backdrop-blur-sm">
                                        <flux:icon.globe-alt class="size-3.5" aria-hidden="true" />
                                        {{ __('Groupe public') }}
                                    </span>
                                @endif
                            </div>
                            <div class="p-4 sm:p-5">
                                <div class="-mt-10 flex min-w-0 items-end gap-3">
                                    @if ($group->avatarUrl())
                                        <img src="{{ $group->avatarUrl() }}" alt="{{ __('Avatar du groupe :name', ['name' => $group->name]) }}" class="size-16 shrink-0 rounded-full border-4 border-white object-cover shadow-sm dark:border-[#08120f]" />
                                    @else
                                        <span class="grid size-16 shrink-0 place-items-center rounded-full border-4 border-white bg-emerald-100 text-xl font-bold text-emerald-800 shadow-sm dark:border-[#08120f] dark:bg-emerald-950 dark:text-emerald-200">{{ mb_strtoupper(mb_substr($group->name, 0, 1)) }}</span>
                                    @endif
                                    <div class="min-w-0 flex-1 pb-1">
                                        <h3 class="break-words font-bold text-[#10231c] dark:text-white">{{ $group->name }}</h3>
                                        <p class="mt-1 line-clamp-2 min-h-10 text-sm leading-5 text-[#566b62] dark:text-[#a4b9b1]">{{ $group->description ?: __('Groupe d’entraide Campus.') }}</p>
                                    </div>
                                </div>
                                <div class="mt-3 flex flex-wrap gap-1.5">
                                    <span class="inline-flex min-h-7 items-center gap-1.5 rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] px-2.5 text-xs text-[#566b62] dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-[#a4b9b1]">
                                        <flux:icon.user-group class="size-3.5" aria-hidden="true" />
                                        {{ $group->active_members_count }} {{ __('membres') }}
                                    </span>
                                    @if (! $group->is_active)
                                        <flux:badge size="sm" color="zinc" icon="pause">{{ __('Inscriptions fermées') }}</flux:badge>
                                    @endif
                                    @if ($group->join_policy === \App\Models\CampusGroup::JOIN_POLICY_APPROVAL)
                                        <flux:badge size="sm" color="amber" icon="shield-check">{{ __('Sur demande') }}</flux:badge>
                                    @endif
                                </div>
                                <flux:button :href="route('dashboard.community.groups.show', ['group' => $group->getKey()])" variant="outline" size="sm" class="mt-4 w-full">
                                    {{ __('Découvrir le groupe') }}
                                </flux:button>
                                @if ($group->starts_at)
                                    <p class="mt-3 flex items-center gap-1.5 text-xs text-[#64776f] dark:text-[#91a89f]"><flux:icon.calendar-days class="size-3.5" />{{ $group->starts_at->translatedFormat('d F Y · H:i') }}</p>
                                @endif
                                @if (in_array($group->id, $joinedGroupIds, true))
                                    <flux:button type="button" wire:click="leaveGroup('{{ $group->id }}')" variant="outline" size="sm" class="mt-5 w-full sm:w-auto">{{ __('Quitter le groupe') }}</flux:button>
                                @elseif (in_array($group->id, $pendingGroupIds, true))
                                    <div class="mt-5 flex flex-wrap items-center gap-2">
                                        <flux:badge color="amber" icon="clock">{{ __('Demande en attente') }}</flux:badge>
                                        <flux:button type="button" wire:click="leaveGroup('{{ $group->id }}')" variant="ghost" size="sm">{{ __('Annuler') }}</flux:button>
                                    </div>
                                @elseif ($campusIsVerified)
                                    <flux:button type="button" wire:click="joinGroup('{{ $group->id }}')" variant="primary" size="sm" class="mt-5 w-full sm:w-auto">
                                        {{ $group->join_policy === \App\Models\CampusGroup::JOIN_POLICY_APPROVAL ? __('Demander à rejoindre') : __('Rejoindre') }}
                                    </flux:button>
                                @endif
                            </div>
                        </article>
                    @empty
                        <flux:callout variant="secondary" icon="user-group" :heading="__('Aucun groupe n’est ouvert pour le moment.')" />
                    @endforelse
                </div>
            </section>
        @endif

        @if ($tab === 'cohorts')
            <section class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-7">
                <header class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="font-mono text-xs uppercase tracking-[0.16em] text-[#64776f] dark:text-[#91a89f]">{{ __('Académique') }}</p>
                        <h2 class="mt-2 text-2xl font-bold">{{ __('Cohortes et promotions') }}</h2>
                    </div>
                    @if ($cohortSaved)
                        <flux:badge color="emerald" icon="check">{{ __('Cohorte créée') }}</flux:badge>
                    @endif
                </header>

                @if ($user->canAccessTrainerDashboard())
                    <form wire:submit="createCohort" class="mt-5 grid gap-3 rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-4 dark:border-white/[0.08] dark:bg-[#08120f] sm:grid-cols-[1fr_10rem_10rem_auto]">
                        <flux:input wire:model="cohortName" :label="__('Nom de la cohorte')" maxlength="180" />
                        <flux:input wire:model="cohortAcademicYear" :label="__('Année académique')" :placeholder="__('2026-2027')" maxlength="40" />
                        <flux:input wire:model="cohortSemester" :label="__('Semestre')" :placeholder="__('S1')" maxlength="40" />
                        <flux:button type="submit" variant="primary" icon="plus" class="sm:self-end">{{ __('Créer') }}</flux:button>
                    </form>
                @endif

                <div class="mt-6 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    @forelse ($campusCohorts as $cohort)
                        <article wire:key="campus-cohort-{{ $cohort->id }}" class="rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-5 dark:border-white/[0.08] dark:bg-[#08120f]">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <flux:badge color="emerald" size="sm">{{ __('Cohorte') }}</flux:badge>
                                    <h3 class="mt-3 font-bold">{{ $cohort->name }}</h3>
                                </div>
                                <span class="font-mono text-xs text-emerald-700 dark:text-emerald-300">{{ $cohort->active_members_count }}</span>
                            </div>
                            <p class="mt-2 text-sm text-[#64776f] dark:text-[#91a89f]">{{ $cohort->academic_year }} · {{ $cohort->semester ?: __('Semestre à définir') }}</p>
                            @if ($cohort->description)
                                <p class="mt-3 text-sm leading-6 text-[#566b62] dark:text-[#a4b9b1]">{{ $cohort->description }}</p>
                            @endif
                        </article>
                    @empty
                        <flux:callout variant="secondary" icon="academic-cap" :heading="__('Aucune cohorte disponible')" />
                    @endforelse
                </div>
            </section>
        @endif

        @if ($tab === 'sessions')
            <section class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-7">
                <header class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="font-mono text-xs uppercase tracking-[0.16em] text-[#64776f] dark:text-[#91a89f]">{{ __('Planning académique') }}</p>
                        <h2 class="mt-2 text-2xl font-bold">{{ __('Cours, examens et soutenances') }}</h2>
                    </div>
                    @if ($sessionSaved)
                        <flux:badge color="emerald" icon="check">{{ __('Session planifiée') }}</flux:badge>
                    @endif
                </header>

                @if ($user->canAccessTrainerDashboard() && $campusCohorts->isNotEmpty())
                    <form wire:submit="createAcademicSession('{{ $campusCohorts->first()->getKey() }}')" class="mt-5 grid gap-3 rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-4 dark:border-white/[0.08] dark:bg-[#08120f] sm:grid-cols-2">
                        <flux:input wire:model="sessionTitle" :label="__('Titre')" maxlength="180" />
                        <flux:input wire:model="sessionLocation" :label="__('Lieu')" maxlength="255" />
                        <flux:input wire:model="sessionStartsAt" type="datetime-local" :label="__('Début')" />
                        <flux:input wire:model="sessionEndsAt" type="datetime-local" :label="__('Fin')" />
                        <flux:input wire:model="sessionMeetingUrl" type="url" :label="__('Lien de visioconférence')" maxlength="255" />
                        <flux:button type="submit" variant="primary" icon="calendar-days" class="sm:self-end">{{ __('Planifier') }}</flux:button>
                    </form>
                @endif

                <div class="mt-6 space-y-3">
                    @forelse ($campusSessions as $session)
                        <article wire:key="campus-session-{{ $session->id }}" class="flex flex-col gap-4 rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-4 dark:border-white/[0.08] dark:bg-[#08120f] sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0">
                                <p class="font-mono text-[10px] uppercase tracking-[0.12em] text-emerald-700 dark:text-emerald-300">{{ $session->starts_at->translatedFormat('l d F Y · H:i') }}</p>
                                <h3 class="mt-1 font-bold">{{ $session->title }}</h3>
                                <p class="mt-1 text-xs text-[#64776f] dark:text-[#91a89f]">{{ $session->location ?: __('Lieu à définir') }} · {{ $session->cohort?->name ?? __('Cohorte') }}</p>
                            </div>
                            @if ($session->meeting_url)
                                <flux:button :href="$session->meeting_url" target="_blank" rel="noopener noreferrer" variant="outline" size="sm" icon="video-camera">{{ __('Rejoindre') }}</flux:button>
                            @endif
                        </article>
                    @empty
                        <flux:callout variant="secondary" icon="calendar-days" :heading="__('Aucune session planifiée')" />
                    @endforelse
                </div>
            </section>
        @endif

        @if ($tab === 'wallet')
            <section class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-7">
                <header>
                    <p class="font-mono text-xs uppercase tracking-[0.16em] text-[#64776f] dark:text-[#91a89f]">{{ __('Proof of Learning') }}</p>
                    <h2 class="mt-2 text-2xl font-bold">{{ __('Mon portefeuille de preuves') }}</h2>
                </header>

                <article class="mt-5 rounded-sm border border-emerald-600/20 bg-emerald-500/[0.05] p-5">
                    <p class="text-xs font-bold uppercase tracking-[0.12em] text-emerald-800 dark:text-emerald-300">{{ __('Portefeuille public') }}</p>
                    <h3 class="mt-2 text-lg font-bold">{{ $learnerPortfolio->headline ?: $user->name }}</h3>
                    <p class="mt-2 text-sm leading-6 text-[#566b62] dark:text-[#a4b9b1]">{{ $learnerPortfolio->bio ?: __('Ajoutez vos objectifs, preuves de projets et compétences vérifiées.') }}</p>
                    @if ($learnerPortfolio->career_ready)
                        <flux:badge class="mt-4" color="emerald" icon="check">{{ __('Career Ready') }}</flux:badge>
                    @endif
                </article>

                <div class="mt-5 grid gap-3 md:grid-cols-2">
                    @forelse ($learningCredentials as $credential)
                        <article wire:key="learning-credential-{{ $credential->id }}" class="rounded-sm border border-emerald-950/[0.08] p-4 dark:border-white/[0.08]">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="text-xs text-[#64776f] dark:text-[#91a89f]">{{ $credential->issued_at->translatedFormat('d F Y') }}</p>
                                    <h3 class="mt-1 font-bold">{{ $credential->title }}</h3>
                                </div>
                                @if ($credential->isValid())
                                    <flux:badge color="emerald" size="sm">{{ __('Valide') }}</flux:badge>
                                @else
                                    <flux:badge color="rose" size="sm">{{ __('Révoqué') }}</flux:badge>
                                @endif
                            </div>
                            <p class="mt-3 break-all font-mono text-[10px] text-[#64776f] dark:text-[#91a89f]">{{ $credential->credential_number }}</p>
                        </article>
                    @empty
                        <flux:callout variant="secondary" icon="shield-check" :heading="__('Aucun certificat vérifiable pour le moment')" />
                    @endforelse
                </div>
            </section>
        @endif

        @if ($tab === 'career')
            <section class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-7">
                <header>
                    <p class="font-mono text-xs uppercase tracking-[0.16em] text-[#64776f] dark:text-[#91a89f]">{{ __('Employabilité') }}</p>
                    <h2 class="mt-2 text-2xl font-bold">{{ __('Stages, emplois et missions') }}</h2>
                </header>
                <div class="mt-5 grid gap-4 lg:grid-cols-2">
                    @forelse ($careerOpportunities as $opportunity)
                        @php $hasApplied = in_array($opportunity->id, $careerApplications, true); @endphp
                        <article wire:key="career-opportunity-{{ $opportunity->id }}" class="rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-5 dark:border-white/[0.08] dark:bg-[#08120f]">
                            <flux:badge size="sm" color="emerald">{{ __('career.opportunity_type.'.$opportunity->type) }}</flux:badge>
                            <h3 class="mt-3 font-bold">{{ $opportunity->title }}</h3>
                            <p class="mt-1 text-sm text-[#64776f] dark:text-[#91a89f]">{{ $opportunity->company }} · {{ $opportunity->location ?: __('Télétravail') }}</p>
                            @if ($opportunity->description)
                                <p class="mt-3 line-clamp-3 text-sm leading-6 text-[#566b62] dark:text-[#a4b9b1]">{{ $opportunity->description }}</p>
                            @endif
                            <flux:button type="button" wire:click="applyCareerOpportunity('{{ $opportunity->id }}')" variant="{{ $hasApplied ? 'ghost' : 'primary' }}" size="sm" class="mt-4 w-full" :disabled="$hasApplied">
                                {{ $hasApplied ? __('Candidature envoyée') : __('Postuler') }}
                            </flux:button>
                        </article>
                    @empty
                        <flux:callout variant="secondary" icon="briefcase" :heading="__('Aucune opportunité publiée')" />
                    @endforelse
                </div>
            </section>
        @endif

        @if ($tab === 'ai')
            <section class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-7">
                <header>
                    <p class="font-mono text-xs uppercase tracking-[0.16em] text-[#64776f] dark:text-[#91a89f]">{{ __('Intelligence pédagogique') }}</p>
                    <h2 class="mt-2 text-2xl font-bold">{{ __('Assistant Campus vérifié') }}</h2>
                </header>
                @if ($aiRequestSaved)
                    <flux:callout class="mt-5" variant="success" icon="check-circle" :heading="__('Demande envoyée pour traitement')" />
                @endif
                <form wire:submit="requestAiHelp" class="mt-5 space-y-3">
                    <flux:textarea wire:model="aiQuestion" :label="__('Votre question')" :description="__('Les réponses devront être vérifiées et limitées aux contenus pédagogiques disponibles.')" rows="5" maxlength="5000" />
                    <flux:error name="aiQuestion" />
                    <flux:button type="submit" variant="primary" icon="sparkles">{{ __('Demander une aide') }}</flux:button>
                </form>
                <div class="mt-6 space-y-2">
                    @forelse ($aiRequests as $aiRequest)
                        <article wire:key="campus-ai-request-{{ $aiRequest->id }}" class="rounded-sm border border-emerald-950/[0.08] p-4 dark:border-white/[0.08]">
                            <p class="text-xs text-[#64776f] dark:text-[#91a89f]">{{ $aiRequest->created_at->diffForHumans() }} · {{ __($aiRequest->status) }}</p>
                            <p class="mt-2 whitespace-pre-line text-sm">{{ $aiRequest->prompt }}</p>
                            @if ($aiRequest->response)
                                <p class="mt-3 border-l-2 border-emerald-600 pl-3 text-sm leading-6">{{ $aiRequest->response }}</p>
                            @endif
                        </article>
                    @empty
                        <flux:callout variant="secondary" icon="sparkles" :heading="__('Aucune demande assistée')" />
                    @endforelse
                </div>
            </section>
        @endif

        @if ($tab === 'directory')
            <section class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-7">
                <header class="flex flex-col gap-4 border-b border-[#d7e4dd] pb-5 dark:border-white/10 sm:flex-row sm:items-end sm:justify-between">
                    <div class="min-w-0">
                        <p class="font-mono text-xs uppercase tracking-[0.16em] text-emerald-700 dark:text-emerald-300">{{ __('Réseau Campus') }}</p>
                        <h2 class="mt-2 text-2xl font-bold">{{ __('Annuaire étudiant') }}</h2>
                        <p class="mt-2 max-w-2xl text-sm leading-6 text-[#566b62] dark:text-[#a4b9b1]">{{ __('Découvrez les membres vérifiés qui ont choisi de partager leur nom et leur établissement avec la communauté Campus.') }}</p>
                    </div>
                    @if ($campusDirectoryMembers !== null)
                        <flux:badge color="emerald" icon="users">{{ __('Membres visibles : :count', ['count' => $campusDirectoryMembers->total()]) }}</flux:badge>
                    @endif
                </header>

                @if (! $campusIsVerified)
                    <flux:callout class="mt-5" variant="warning" icon="exclamation-triangle" :heading="__('Accès après vérification')">
                        <flux:callout.text>{{ __('Validez votre statut Campus pour rechercher les étudiants qui ont activé leur visibilité dans l’annuaire.') }}</flux:callout.text>
                        <x-slot name="actions">
                            <flux:button type="button" wire:click="setTab('home')" variant="primary" color="emerald" size="sm">{{ __('Compléter mon dossier') }}</flux:button>
                        </x-slot>
                    </flux:callout>
                @else
                    <div class="mt-5 flex flex-col gap-3 sm:flex-row sm:items-end">
                        <div class="min-w-0 flex-1">
                            <flux:input wire:model.live.debounce.300ms="directorySearch" maxlength="120" icon="magnifying-glass" :label="__('Rechercher dans l’annuaire')" :placeholder="__('Nom, établissement ou domaine professionnel…')" autocomplete="off" />
                        </div>
                        @if (filled($directorySearch))
                            <flux:button type="button" wire:click="$set('directorySearch', '')" variant="outline" icon="x-mark" class="w-full sm:w-auto">{{ __('Effacer') }}</flux:button>
                        @endif
                    </div>

                    <div class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                        @forelse ($campusDirectoryMembers as $campusMember)
                            <article wire:key="campus-directory-member-{{ $campusMember->getKey() }}" class="flex min-w-0 flex-col justify-between gap-4 rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-4 dark:border-white/[0.08] dark:bg-[#08120f]">
                                <div class="flex min-w-0 items-center gap-3">
                                    <x-user-avatar :user="$campusMember" size="size-12" shape="rounded-full" :alt="$campusMember->name" />
                                    <div class="min-w-0">
                                        <h3 class="truncate font-semibold text-[#10231c] dark:text-white">{{ $campusMember->name }}</h3>
                                        <p class="mt-0.5 truncate text-xs text-[#64776f] dark:text-[#91a89f]">{{ $campusMember->professional_title ?: __('Étudiant Campus vérifié') }}</p>
                                    </div>
                                    <flux:icon.check-badge class="size-5 shrink-0 text-emerald-700 dark:text-emerald-300" aria-label="{{ __('Profil Campus vérifié') }}" />
                                </div>

                                <div class="flex min-w-0 items-start gap-2 rounded-xs border border-emerald-950/[0.08] bg-white px-3 py-2 text-sm text-[#566b62] dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-[#a4b9b1]">
                                    <flux:icon.building-library class="mt-0.5 size-4 shrink-0 text-emerald-700 dark:text-emerald-300" />
                                    <span class="min-w-0 break-words">{{ $campusMember->campus_university }}</span>
                                </div>

                                @if ($campusMember->public_learning_profile)
                                    <flux:button :href="route('learners.show', ['user' => $campusMember->getKey()])" variant="outline" size="sm" icon="arrow-top-right-on-square" class="w-full">{{ __('Voir le profil public') }}</flux:button>
                                @else
                                    <p class="text-xs leading-5 text-[#64776f] dark:text-[#91a89f]">{{ __('Ce membre partage uniquement ses informations Campus.') }}</p>
                                @endif
                            </article>
                        @empty
                            <div class="sm:col-span-2 xl:col-span-3">
                                <flux:callout variant="secondary" icon="user-group" :heading="filled($directorySearch) ? __('Aucun résultat pour cette recherche.') : __('Aucun membre ne s’affiche dans l’annuaire pour le moment.')">
                                    <flux:callout.text>{{ filled($directorySearch) ? __('Essayez un autre nom, établissement ou domaine professionnel.') : __('Les étudiants apparaissent ici après vérification et uniquement s’ils ont activé leur visibilité Campus.') }}</flux:callout.text>
                                    @if (! filled($directorySearch))
                                        <x-slot name="actions">
                                            <flux:button type="button" wire:click="setTab('privacy')" variant="outline" size="sm">{{ __('Gérer ma visibilité') }}</flux:button>
                                        </x-slot>
                                    @endif
                                </flux:callout>
                            </div>
                        @endforelse
                    </div>

                    @if ($campusDirectoryMembers->hasPages())
                        <div class="mt-6 border-t border-[#d7e4dd] pt-4 dark:border-white/10">
                            {{ $campusDirectoryMembers->links() }}
                        </div>
                    @endif
                @endif
            </section>
        @endif

        @if ($tab === 'privacy')
            <div class="grid min-w-0 gap-5 xl:grid-cols-[minmax(0,1fr)_minmax(18rem,.7fr)]">
                <section class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-7">
                    <p class="font-mono text-xs uppercase tracking-[0.16em] text-[#64776f] dark:text-[#91a89f]">{{ __('Confidentialité') }}</p>
                    <h2 class="mt-2 text-xl font-bold sm:text-2xl">{{ __('Vous gardez le contrôle de vos données') }}</h2>
                    <p class="mt-2 max-w-2xl text-sm leading-6 text-[#566b62] dark:text-[#a4b9b1]">{{ __('Votre établissement et vos justificatifs sont réservés à l’équipe de vérification. Les informations de votre dossier ne sont pas publiées sur votre profil public.') }}</p>
                    @if ($campusIsVerified)
                        <form wire:submit="savePrivacyOptions" novalidate class="mt-6 min-w-0 space-y-4">
                            <flux:checkbox.group :label="__('Préférences de confidentialité Campus')" variant="cards" class="flex-col">
                                <flux:checkbox wire:model="showInDirectory" :label="__('Apparaître dans l’annuaire étudiant')" :description="__('Votre nom et votre établissement peuvent être vus par les autres membres Campus.')" />
                                <flux:checkbox wire:model="shareProgress" :label="__('Partager ma progression TFC')" :description="__('Les membres autorisés de Campus voient votre phase et votre avancement.')" />
                            </flux:checkbox.group>
                            <flux:button type="submit" variant="primary" color="emerald" class="w-full sm:w-auto">{{ __('Enregistrer mes choix') }}</flux:button>
                        </form>
                        @if ($privacyRequestSaved)
                            <flux:callout class="mt-4" variant="success" icon="check-circle" :heading="__('Vos préférences ont été enregistrées.')" role="status" />
                        @endif
                    @endif
                    <div class="mt-8 border-t border-[#d7e4dd] pt-6 dark:border-white/10">
                        <h3 class="font-bold">{{ __('Historique des accès') }}</h3>
                        <div class="mt-3 space-y-2">
                            @forelse ($accessHistory as $access)
                                <div wire:key="campus-access-{{ $access->id }}" class="flex min-w-0 flex-col justify-between gap-1.5 rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-4 py-3 text-sm dark:border-white/[0.08] dark:bg-[#08120f] sm:flex-row sm:items-center sm:gap-3">
                                    <span class="min-w-0 break-words">{{ $access->actor?->name ?? __('Équipe GauDev') }} · {{ __('campus.access_action.'.$access->action) }}</span>
                                    <time class="shrink-0 text-xs text-[#64776f] dark:text-[#91a89f] sm:text-sm">{{ $access->created_at->translatedFormat('d/m/Y · H:i') }}</time>
                                </div>
                            @empty
                                <p class="text-sm text-[#64776f] dark:text-[#91a89f]">{{ __('Aucun accès de l’équipe n’a été enregistré.') }}</p>
                            @endforelse
                        </div>
                    </div>
                    <div class="mt-8 border-t border-[#d7e4dd] pt-6 dark:border-white/10">
                        <h3 class="font-bold">{{ __('Demandes liées à mes données') }}</h3>
                        <div class="mt-3 space-y-2">
                            @forelse ($privacyRequests as $request)
                                <div wire:key="campus-privacy-{{ $request->id }}" class="flex min-w-0 flex-wrap items-center justify-between gap-2 rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-4 py-3 text-sm dark:border-white/[0.08] dark:bg-[#08120f]">
                                    <span class="min-w-0 break-words font-medium">{{ __('campus.privacy_request.'.$request->request_type) }}</span>
                                    <flux:badge size="sm" :color="$request->status === 'completed' ? 'emerald' : ($request->status === 'rejected' ? 'rose' : 'amber')">{{ __('campus.request_status.'.$request->status) }}</flux:badge>
                                </div>
                            @empty
                                <p class="text-sm text-[#64776f] dark:text-[#91a89f]">{{ __('Aucune demande en cours.') }}</p>
                            @endforelse
                        </div>
                    </div>
                </section>
                <aside class="min-w-0 space-y-4">
                    <article class="rounded-sm border border-sky-600/20 bg-white p-5 dark:border-sky-300/15 dark:bg-[#0c1815] sm:p-6">
                        <h3 class="font-bold">{{ __('Télécharger mes données') }}</h3>
                        <p class="mt-2 text-sm leading-6 text-[#566b62] dark:text-[#a4b9b1]">{{ __('Récupérez une copie JSON de votre profil Campus, de votre journal et de vos rendez-vous.') }}</p>
                        <flux:button type="button" wire:click="downloadCampusData" variant="outline" icon="arrow-down-tray" class="mt-4 w-full sm:w-auto">{{ __('Télécharger l’export') }}</flux:button>
                    </article>

                    <flux:callout variant="danger" icon="exclamation-triangle" :heading="__('Quitter Campus')" class="rounded-sm p-4 sm:p-5">
                        <flux:callout.text>
                            {{ __('Vous pouvez demander la suppression des données Campus. L’équipe vous contactera avant le traitement des éléments qui doivent être conservés pour le suivi des récompenses ou des obligations de service.') }}
                        </flux:callout.text>
                        <x-slot name="actions">
                            <flux:button
                                type="button"
                                x-data
                                @click="$dispatch('gaudev-confirm', {
                                    componentId: $el.closest('[wire\\:id]')?.getAttribute('wire:id'),
                                    method: 'requestDeletion',
                                    kicker: @js(__('Données personnelles')),
                                    title: @js(__('Demander la suppression ?')),
                                    message: @js(__('Envoyer une demande de suppression des données Campus ?')),
                                    note: @js(__('L’équipe examinera votre demande et vous contactera avant tout traitement définitif.')),
                                    confirmLabel: @js(__('Envoyer la demande')),
                                    variant: 'danger',
                                    icon: 'trash',
                                })"
                                variant="danger"
                                icon="trash"
                                size="sm"
                                class="w-full sm:w-auto"
                            >
                                {{ __('Demander la suppression') }}
                            </flux:button>
                        </x-slot>
                    </flux:callout>
                    @if ($privacyRequestSaved)
                        <flux:callout variant="success" icon="check-circle" :heading="__('Votre demande est enregistrée.')" role="status" />
                    @endif

                    <article class="rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-6">
                        <h3 class="font-bold">{{ __('Conservation') }}</h3>
                        <p class="mt-2 text-sm leading-6 text-[#566b62] dark:text-[#a4b9b1]">{{ __('Les informations de vérification restent accessibles uniquement aux personnes chargées du Campus. Les journaux d’accès et demandes de suppression sont conservés dans votre historique.') }}</p>
                    </article>
                </aside>
            </div>
        @endif

        @if (! $campusIsVerified)
            <section id="verification" class="rounded-sm border border-amber-600/20 bg-white p-5 dark:border-amber-300/20 dark:bg-[#0c1815] sm:p-7">
                <div class="grid min-w-0 gap-8 xl:grid-cols-[minmax(0,1fr)_minmax(18rem,.65fr)]">
                    <div class="min-w-0">
                        <p class="font-mono text-xs uppercase tracking-[0.16em] text-amber-700 dark:text-amber-300">{{ __('Vérification étudiant') }}</p>
                        <h2 class="mt-2 text-xl font-bold sm:text-2xl">{{ __('Activez votre accès Campus') }}</h2>
                        <p class="mt-2 text-sm leading-6 text-[#566b62] dark:text-[#a4b9b1]">{{ __('Renseignez votre établissement et joignez une attestation, une carte étudiante ou un certificat de scolarité. Les justificatifs sont stockés en privé et supprimés après vérification.') }}</p>
                        @if ($verificationSaved)
                            <flux:callout class="mt-4" variant="success" icon="check-circle" :heading="__('Demande enregistrée')" role="status">
                                <flux:callout.text>{{ __('Votre demande Campus a été enregistrée. Le statut sera actualisé après vérification.') }}</flux:callout.text>
                            </flux:callout>
                        @endif
                        @if ($campusUserAttributes['campus_rejection_reason'] ?? null)
                            <flux:callout class="mt-4" variant="danger" icon="x-circle" :heading="__('À corriger')">
                                <flux:callout.text>{{ $campusUserAttributes['campus_rejection_reason'] }}</flux:callout.text>
                            </flux:callout>
                        @endif
                        @if ($errors->hasAny(['university', 'customUniversity', 'faculty', 'customFaculty', 'program', 'customProgram', 'promotion', 'customPromotion', 'campusEmail', 'semesterGoal', 'verificationProof', 'consent']))
                            <flux:callout class="mt-4" variant="danger" icon="exclamation-triangle" :heading="__('Complétez les champs obligatoires')">
                                <flux:callout.text>{{ __('Certains champs du dossier sont manquants ou invalides. Vérifiez les indications ci-dessous.') }}</flux:callout.text>
                            </flux:callout>
                        @endif
                        <form wire:submit="saveVerification" novalidate class="mt-5 space-y-4">
                            <div class="grid min-w-0 gap-4 sm:grid-cols-2">
                                <div class="space-y-3 sm:col-span-2">
                                    @php($selectedInstitution = $campusInstitutionOptions[$university] ?? null)
                                    <x-listbox-select
                                        wire:model.live="university"
                                        :options="$campusInstitutionOptions"
                                        :label="__('Établissement')"
                                        :description="__('Choisissez votre établissement ; son logo s’affiche lorsqu’il est disponible.')"
                                        :placeholder="__('Rechercher un établissement…')"
                                        searchable
                                        required
                                    />
                                    @if ($university === '__other__')
                                        <flux:field>
                                            <flux:label>{{ __('Nom de l’établissement') }}</flux:label>
                                            <flux:input wire:model="customUniversity" maxlength="180" required />
                                            <flux:error name="customUniversity" />
                                        </flux:field>
                                    @elseif ($selectedInstitution !== null)
                                        <div class="flex min-w-0 items-center gap-3 rounded-xs border border-emerald-600/15 bg-emerald-50/70 p-3 dark:border-emerald-300/15 dark:bg-emerald-950/20">
                                            @if (filled($selectedInstitution['image'] ?? null))
                                                <img src="{{ $selectedInstitution['image'] }}" alt="" class="size-11 shrink-0 rounded-xs border border-emerald-950/10 bg-white object-contain p-1 dark:border-white/10 dark:bg-white/5" />
                                            @else
                                                <span class="grid size-11 shrink-0 place-items-center rounded-xs bg-white text-emerald-700 dark:bg-white/5 dark:text-emerald-300">
                                                    <flux:icon name="building-library" class="size-5" aria-hidden="true" />
                                                </span>
                                            @endif
                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-semibold text-[#10231c] dark:text-white">{{ $selectedInstitution['label'] }}</p>
                                                <p class="mt-0.5 truncate text-xs text-[#566b62] dark:text-[#a4b9b1]">{{ $selectedInstitution['description'] }}</p>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                                <div class="space-y-3">
                                    <x-listbox-select
                                        wire:model.live="faculty"
                                        :options="$campusFacultyOptions"
                                        :label="__('Faculté')"
                                        :placeholder="__('Rechercher une faculté…')"
                                        searchable
                                        required
                                    />
                                    @if ($faculty === '__other__')
                                        <flux:field>
                                            <flux:label>{{ __('Nom de la faculté ou du département') }}</flux:label>
                                            <flux:input wire:model="customFaculty" maxlength="180" required />
                                            <flux:error name="customFaculty" />
                                        </flux:field>
                                    @endif
                                </div>
                                <div class="space-y-3">
                                    <x-listbox-select
                                        wire:key="campus-program-{{ $faculty ?: 'all' }}"
                                        wire:model.live="program"
                                        :options="$campusProgramOptions"
                                        :label="__('Filière / programme')"
                                        :placeholder="__('Rechercher une filière…')"
                                        searchable
                                        required
                                    />
                                    @if ($program === '__other__')
                                        <flux:field>
                                            <flux:label>{{ __('Nom de la filière ou du programme') }}</flux:label>
                                            <flux:input wire:model="customProgram" maxlength="180" required />
                                            <flux:error name="customProgram" />
                                        </flux:field>
                                    @endif
                                </div>
                                <div class="space-y-3">
                                    <x-listbox-select
                                        wire:model.live="promotion"
                                        :options="$campusPromotionOptions"
                                        :label="__('Promotion / année académique')"
                                        :placeholder="__('Choisir une promotion…')"
                                        searchable
                                        required
                                    />
                                    @if ($promotion === '__other__')
                                        <flux:field>
                                            <flux:label>{{ __('Promotion et année académique') }}</flux:label>
                                            <flux:input wire:model="customPromotion" maxlength="80" required placeholder="L2 · 2026–2027" />
                                            <flux:error name="customPromotion" />
                                        </flux:field>
                                    @endif
                                </div>
                                <flux:field>
                                    <flux:label>{{ __('E-mail étudiant (facultatif)') }}</flux:label>
                                    <flux:input type="email" wire:model="campusEmail" maxlength="255" />
                                    <flux:error name="campusEmail" />
                                </flux:field>
                                <flux:field class="sm:col-span-2">
                                    <flux:label>{{ __('Objectif du semestre (facultatif)') }}</flux:label>
                                    <flux:textarea wire:model="semesterGoal" rows="2" maxlength="1000" />
                                    <flux:error name="semesterGoal" />
                                </flux:field>
                            </div>
                            <flux:field>
                                <flux:label>{{ __('Justificatif de scolarité (PDF, JPG ou PNG · 5 Mo maximum)') }}</flux:label>
                                <input type="file" wire:model="verificationProof" accept=".pdf,.jpg,.jpeg,.png" class="mt-1 block w-full rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] p-3 text-sm dark:border-white/[0.08] dark:bg-[#08120f]" />
                                @if ($campusUserAttributes['campus_verification_proof_path'] ?? null)
                                    <flux:description>{{ __('Un justificatif est déjà enregistré. Vous pouvez le remplacer.') }}</flux:description>
                                @endif
                                <flux:error name="verificationProof" />
                            </flux:field>
                            <flux:checkbox.group :label="__('Consentement')" variant="cards" class="flex-col">
                                <flux:checkbox wire:model="consent" :label="__('J’accepte l’utilisation de ces informations et du justificatif uniquement pour vérifier mon statut et gérer mon accès Campus.')" :description="__('Aucun relevé de notes ni document d’identité n’est demandé. Le justificatif sera supprimé après vérification.')" />
                            </flux:checkbox.group>
                            <flux:error name="consent" />
                            <flux:button type="submit" variant="primary" color="emerald" class="w-full sm:w-auto" wire:loading.attr="disabled" wire:target="saveVerification,verificationProof">
                                <span wire:loading.remove wire:target="saveVerification">{{ __('Envoyer ma demande de vérification') }}</span>
                                <span wire:loading wire:target="saveVerification">{{ __('Envoi du dossier…') }}</span>
                            </flux:button>
                        </form>
                    </div>
                    <aside class="self-start rounded-sm border border-emerald-600/20 bg-[#f8fbf9] p-5 dark:border-emerald-400/20 dark:bg-[#08120f] sm:p-6">
                        <p class="font-mono text-[11px] font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">{{ __('Avantages inclus') }}</p>
                        <h3 class="mt-1 text-lg font-bold">{{ __('Ce que débloque Campus') }}</h3>
                        <ul class="mt-4 space-y-2.5">
                            @foreach ([
                                ['icon' => 'clipboard-document-check', 'title' => __('Suivi du TFC et jalons'), 'desc' => __('Progressez étape par étape avec vos encadrants')],
                                ['icon' => 'calendar-days', 'title' => __('Rendez-vous avec les formateurs'), 'desc' => __('Réservez des créneaux de mentorat ciblés')],
                                ['icon' => 'user-group', 'title' => __('Groupes de travail étudiants'), 'desc' => __('Collaborez et échangez avec votre promotion')],
                                ['icon' => 'chat-bubble-left-right', 'title' => __('Journal et échanges avec les encadrants'), 'desc' => __('Conservez l’historique clair de vos retours')],
                            ] as $perk)
                                <li class="flex items-start gap-3 rounded-xs border border-emerald-950/[0.08] bg-white p-3 dark:border-white/[0.08] dark:bg-[#0c1815]">
                                    <span class="grid size-8 shrink-0 place-items-center rounded-xs bg-emerald-500/12 text-emerald-700 dark:text-emerald-300">
                                        <flux:icon :name="$perk['icon']" class="size-4" aria-hidden="true" />
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-sm font-semibold text-[#10231c] dark:text-white">{{ $perk['title'] }}</p>
                                        <p class="mt-0.5 text-xs text-[#566b62] dark:text-[#91a89f]">{{ $perk['desc'] }}</p>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </aside>
                </div>
            </section>
        @endif
    </div>
</flux:main>
