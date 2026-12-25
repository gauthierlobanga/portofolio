<?php

namespace App\Livewire;

use App\Models\LearningRelease;
use App\Models\LearningReleaseStep;
use App\Models\LearningReleaseUserState;
use App\Models\User;
use App\Services\LearningReleaseService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class LearningReleaseGuide extends Component
{
    #[Locked]
    public ?string $activeReleaseId = null;

    public bool $showToast = false;

    public bool $showGuide = false;

    public bool $showCenter = false;

    public bool $targetMissing = false;

    public function mount(): void
    {
        $activeReleaseId = session()->get($this->activeSessionKey());

        if (is_string($activeReleaseId)) {
            $release = $this->findVisibleRelease($activeReleaseId);
            $state = $release?->userStates->first();

            if ($release !== null && $state?->status === LearningReleaseUserState::STATUS_STARTED) {
                $state->current_step = min(max(0, $state->current_step), max(0, $release->steps->count() - 1));
                $state->save();
                $this->activeReleaseId = $release->getKey();
                $this->showGuide = true;
                $this->focusCurrentStep($release, $state);

                return;
            }

            session()->forget($this->activeSessionKey());
        }

        $this->checkForNewReleases();
    }

    public function checkForNewReleases(): void
    {
        if ($this->showToast || $this->showGuide || $this->isLearningActivity()) {
            return;
        }

        $sessionKey = $this->toastSessionKey();

        if (session()->get($sessionKey, false)) {
            return;
        }

        $release = app(LearningReleaseService::class)->nextToastFor($this->authenticatedUser());

        if ($release === null) {
            return;
        }

        $this->activeReleaseId = $release->getKey();
        $this->showToast = true;
        session()->put($sessionKey, true);
    }

    #[On('learning-release-guide-refresh')]
    public function refreshForNavigation(): void
    {
        if (! $this->showToast && ! $this->showGuide) {
            $this->checkForNewReleases();
        }
    }

    public function openCenter(): void
    {
        if ($this->isLearningActivity()) {
            return;
        }

        $this->showCenter = true;
        $this->showToast = false;
    }

    public function closeCenter(): void
    {
        $this->showCenter = false;
    }

    #[On('learning-release-tour-target-missing')]
    public function markTargetMissing(): void
    {
        $this->targetMissing = true;
    }

    public function continueWithoutTarget(): void
    {
        $this->targetMissing = false;
        $this->nextStep();
    }

    public function start(string $releaseId): void
    {
        if ($this->isLearningActivity()) {
            return;
        }

        $release = $this->findVisibleRelease($releaseId);

        if ($release === null) {
            return;
        }

        $state = LearningReleaseUserState::query()->firstOrNew([
            'user_id' => $this->authenticatedUser()->getKey(),
            'learning_release_id' => $release->getKey(),
        ]);
        $wasInProgress = $state->status === LearningReleaseUserState::STATUS_STARTED;
        $state->status = LearningReleaseUserState::STATUS_STARTED;
        $state->current_step = $wasInProgress
            ? min(max(0, (int) $state->current_step), max(0, $release->steps->count() - 1))
            : 0;
        $state->completed_at = null;
        $state->save();

        $this->activeReleaseId = $release->getKey();
        $this->showCenter = false;
        $this->showToast = false;
        $this->showGuide = true;
        $this->targetMissing = false;
        session()->put($this->activeSessionKey(), $release->getKey());
        $this->focusCurrentStep($release, $state);
    }

    public function previousStep(): void
    {
        [$release, $state] = $this->activeReleaseAndState();

        if ($release === null || $state === null || $release->steps->isEmpty()) {
            return;
        }

        $state->current_step = max(0, $state->current_step - 1);
        $state->save();
        $this->focusCurrentStep($release, $state);
    }

    public function nextStep(): void
    {
        [$release, $state] = $this->activeReleaseAndState();

        if ($release === null || $state === null) {
            return;
        }

        if ($release->steps->isEmpty() || $state->current_step + 1 >= $release->steps->count()) {
            $this->complete();

            return;
        }

        $state->current_step++;
        $state->save();
        $this->focusCurrentStep($release, $state);
    }

    public function pause(): void
    {
        [$release, $state] = $this->activeReleaseAndState();

        if ($release !== null && $state !== null) {
            $state->status = LearningReleaseUserState::STATUS_STARTED;
            $state->save();
        }

        $this->showGuide = false;
        session()->forget($this->activeSessionKey());
    }

    public function snooze(): void
    {
        [$release, $state] = $this->activeReleaseAndState();

        if ($release !== null) {
            $state ??= LearningReleaseUserState::query()->firstOrNew([
                'user_id' => $this->authenticatedUser()->getKey(),
                'learning_release_id' => $release->getKey(),
            ]);
            $state->snoozes = min(2, $state->snoozes + 1);
            $state->save();
        }

        $this->showToast = false;
        session()->forget($this->activeSessionKey());
    }

    public function dismiss(): void
    {
        [$release, $state] = $this->activeReleaseAndState();

        if ($release !== null) {
            $state ??= LearningReleaseUserState::query()->firstOrNew([
                'user_id' => $this->authenticatedUser()->getKey(),
                'learning_release_id' => $release->getKey(),
            ]);
            $state->status = LearningReleaseUserState::STATUS_DISMISSED;
            $state->save();
        }

        $this->showToast = false;
        $this->showGuide = false;
        session()->forget($this->activeSessionKey());
    }

    public function complete(): void
    {
        [, $state] = $this->activeReleaseAndState();

        if ($state !== null) {
            $state->status = LearningReleaseUserState::STATUS_DONE;
            $state->completed_at = now();
            $state->save();
        }

        $this->showGuide = false;
        $this->showToast = false;
        session()->forget($this->activeSessionKey());
    }

    public function recordFeedback(string $releaseId, string $feedback): void
    {
        if (! in_array($feedback, ['useful', 'not_useful'], true)) {
            return;
        }

        $release = $this->findVisibleRelease($releaseId);
        $state = $release?->userStates->first();

        if ($state?->status === LearningReleaseUserState::STATUS_DONE) {
            $state->feedback = $feedback;
            $state->save();
        }
    }

    public function render(): View
    {
        $user = $this->authenticatedUser();
        $releases = app(LearningReleaseService::class)->visibleTo($user);
        $activeRelease = $this->activeReleaseId !== null
            ? $releases->firstWhere('id', $this->activeReleaseId)
            : null;
        $activeState = $activeRelease?->userStates->first();
        $activeStep = $activeRelease?->steps->get($activeState?->current_step ?? 0);

        return view('livewire.learning-release-guide', [
            'releases' => $releases,
            'activeRelease' => $activeRelease,
            'activeState' => $activeState,
            'activeStep' => $activeStep,
            'canDisplay' => ! $this->isLearningActivity(),
        ]);
    }

    private function authenticatedUser(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }

    private function findVisibleRelease(string $releaseId): ?LearningRelease
    {
        return app(LearningReleaseService::class)->findVisibleTo($this->authenticatedUser(), $releaseId);
    }

    /** @return array{0: LearningRelease|null, 1: LearningReleaseUserState|null} */
    private function activeReleaseAndState(): array
    {
        if ($this->activeReleaseId === null) {
            return [null, null];
        }

        $release = $this->findVisibleRelease($this->activeReleaseId);
        $state = $release?->userStates->first();

        return [$release, $state];
    }

    private function focusCurrentStep(LearningRelease $release, LearningReleaseUserState $state): void
    {
        $step = $release->steps->get($state->current_step);

        $this->targetMissing = false;

        if (! $step instanceof LearningReleaseStep) {
            return;
        }

        $safeRoutePath = $step->safeRoutePath();

        if ($safeRoutePath !== null && parse_url($safeRoutePath, PHP_URL_PATH) !== request()->getPathInfo()) {
            $this->redirect($safeRoutePath, navigate: true);

            return;
        }

        if (filled($step->target)) {
            $this->dispatch('learning-release-tour-target', target: $step->target);
        }
    }

    private function isLearningActivity(): bool
    {
        return request()->routeIs([
            'assessments.take',
            'assessments.exams.show',
            'concours.exam.start',
            'formations.learn',
        ]);
    }

    private function toastSessionKey(): string
    {
        return 'learning-release-toast-shown-'.$this->authenticatedUser()->getKey();
    }

    private function activeSessionKey(): string
    {
        return 'learning-release-guide-active-'.$this->authenticatedUser()->getKey();
    }
}
