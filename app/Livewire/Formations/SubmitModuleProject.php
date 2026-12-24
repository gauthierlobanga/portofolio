<?php

namespace App\Livewire\Formations;

use App\Actions\Formations\SubmitProjectWork as SubmitProjectWorkAction;
use App\Models\FormationRegistration;
use App\Models\ModuleProject;
use App\Models\User;
use App\Models\UserProjectSubmission;
use App\Services\WebRiskUrlReputation;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class SubmitModuleProject extends Component
{
    use WithFileUploads;

    #[Locked]
    public string $projectId;

    public string $submissionUrl = '';

    public string $sourceCode = '';

    public array $evidenceFiles = [];

    public string $notes = '';

    public function mount(ModuleProject $project): void
    {
        $this->projectId = (string) $project->getKey();
    }

    #[Computed]
    public function project(): ModuleProject
    {
        return ModuleProject::query()
            ->with(['module.prerequisiteModule', 'module.formation'])
            ->findOrFail($this->projectId);
    }

    #[Computed]
    public function registration(): ?FormationRegistration
    {
        $user = Auth::user();

        if (! $user instanceof User || ! $user->hasVerifiedEmail()) {
            return null;
        }

        return FormationRegistration::query()
            ->where('user_id', $user->getKey())
            ->where('formation_id', $this->project->module->formation_id)
            ->withActiveAccess()
            ->first();
    }

    #[Computed]
    public function submission(): ?UserProjectSubmission
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return null;
        }

        return $user->projectSubmissions()
            ->where('module_project_id', $this->projectId)
            ->with(['media', 'versions', 'reviews'])
            ->first();
    }

    #[Computed]
    public function canSubmit(): bool
    {
        $user = Auth::user();
        $module = $this->project->module;
        $formation = $module->formation;

        if (! $user instanceof User
            || ! $user->hasVerifiedEmail()
            || ! $module->is_active
            || ! $formation->is_active
            || ! $formation->published_at?->isPast()
            || ! $formation->canAccessModuleContent($module, $user)
            || ! $module->prerequisitesSatisfiedFor((string) $user->getKey())) {
            return false;
        }

        return ! $this->submission || in_array($this->submission->status, [
            UserProjectSubmission::STATUS_PENDING,
            UserProjectSubmission::STATUS_REJECTED,
        ], true);
    }

    /** @return array<string, array<int, string>> */
    protected function rules(): array
    {
        return [
            'submissionUrl' => ['nullable', 'string', 'url:http,https', 'max:2048'],
            'sourceCode' => ['nullable', 'string', 'max:100000'],
            'evidenceFiles' => ['array', 'max:5'],
            'evidenceFiles.*' => ['file', 'max:10240', 'mimes:jpg,jpeg,png,webp,pdf,doc,docx,xls,xlsx,ppt,pptx,txt,php,py,js,zip'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function updatedEvidenceFiles(): void
    {
        $this->validateOnly('evidenceFiles');
        $this->validateOnly('evidenceFiles.*');
    }

    public function removeEvidenceFile(int $index): void
    {
        if (array_key_exists($index, $this->evidenceFiles)) {
            unset($this->evidenceFiles[$index]);
            $this->evidenceFiles = array_values($this->evidenceFiles);
        }
    }

    public function submit(SubmitProjectWorkAction $submitProjectWork): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);
        abort_unless($this->canSubmit, 403);

        $validated = $this->validate();

        app(WebRiskUrlReputation::class)->assertContentLinksAreSafe([
            'submissionUrl' => $validated['submissionUrl'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);

        if (blank($validated['submissionUrl']) && blank($validated['sourceCode']) && $this->evidenceFiles === []) {
            throw ValidationException::withMessages([
                'evidenceFiles' => 'Ajoutez au moins un lien, du code source ou un fichier de preuve.',
            ]);
        }

        $submission = $submitProjectWork(
            $this->project,
            $user,
            $validated['submissionUrl'] ?: null,
            $validated['sourceCode'] ?: null,
            $validated['notes'] ?: null,
        );

        foreach ($this->evidenceFiles as $file) {
            $safeName = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'preuve';
            $extension = strtolower($file->getClientOriginalExtension());

            $submission
                ->addMedia($file->getRealPath())
                ->usingFileName($safeName.'.'.$extension)
                ->withCustomProperties(['submission_attempt' => $submission->attempt_number])
                ->toMediaCollection('evidence');
        }

        $this->submissionUrl = '';
        $this->sourceCode = '';
        $this->evidenceFiles = [];
        $this->notes = '';
        unset($this->submission);

        Flux::toast(
            heading: 'Projet envoyé',
            text: 'Votre travail a été transmis au formateur.',
            variant: 'success',
        );

        $this->dispatch('project-submitted');
    }

    public function render()
    {
        return view('livewire.formations.submit-module-project', [
            'project' => $this->project,
            'submission' => $this->submission,
            'canSubmit' => $this->canSubmit,
            'registration' => $this->registration,
        ]);
    }
}
