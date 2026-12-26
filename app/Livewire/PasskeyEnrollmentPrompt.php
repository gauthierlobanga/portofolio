<?php

namespace App\Livewire;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class PasskeyEnrollmentPrompt extends Component
{
    private const PENDING_SESSION_KEY = 'passkey-enrollment-prompt-user-id';

    #[Locked]
    public bool $visible = false;

    #[Locked]
    public bool $showEnrollmentForm = false;

    #[Locked]
    public bool $registrationCompleted = false;

    #[Locked]
    public string $stage = 'intro';

    public function mount(): void
    {
        $user = auth()->user();
        $pendingUserId = session()->get(self::PENDING_SESSION_KEY);

        if (! $user instanceof User || (string) $pendingUserId !== (string) $user->getKey()) {
            return;
        }

        if ($user->passkeys()->exists()) {
            session()->forget(self::PENDING_SESSION_KEY);

            return;
        }

        $this->visible = true;
    }

    public function beginEnrollment(): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        if ((string) session()->get(self::PENDING_SESSION_KEY) !== (string) $user->getKey()
            || $user->passkeys()->exists()) {
            $this->visible = false;
            $this->showEnrollmentForm = false;

            return;
        }

        $this->stage = 'form';
        $this->showEnrollmentForm = true;
    }

    public function loadPasskeys(): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        if ((string) session()->get(self::PENDING_SESSION_KEY) !== (string) $user->getKey()
            || ! $user->passkeys()->exists()) {
            return;
        }

        session()->forget(self::PENDING_SESSION_KEY);
        $this->stage = 'done';
        $this->registrationCompleted = true;
        $this->showEnrollmentForm = false;
    }

    public function registrationFailed(): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);
        abort_unless((string) session()->get(self::PENDING_SESSION_KEY) === (string) $user->getKey(), 403);

        $this->stage = 'error';
        $this->showEnrollmentForm = false;
    }

    public function continueWithoutPasskey(): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);
        abort_unless((string) session()->get(self::PENDING_SESSION_KEY) === (string) $user->getKey(), 403);

        session()->forget(self::PENDING_SESSION_KEY);
        $this->stage = 'later';
        $this->showEnrollmentForm = false;
    }

    public function closePrompt(): void
    {
        if ($this->registrationCompleted || $this->stage === 'later') {
            $this->dismiss();

            return;
        }

        $this->continueWithoutPasskey();
    }

    public function dismiss(): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);
        abort_unless($this->registrationCompleted || $this->stage === 'later', 403);

        $this->visible = false;
        $this->showEnrollmentForm = false;
    }

    public function render(): View
    {
        return view('livewire.passkey-enrollment-prompt');
    }
}
