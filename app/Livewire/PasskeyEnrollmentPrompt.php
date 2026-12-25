<?php

namespace App\Livewire;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class PasskeyEnrollmentPrompt extends Component
{
    private const PENDING_SESSION_KEY = 'passkey-enrollment-prompt-user-id';

    public bool $visible = false;

    public bool $showEnrollmentForm = false;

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

        $this->showEnrollmentForm = true;
    }

    public function loadPasskeys(): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        if (! $user->passkeys()->exists()) {
            return;
        }

        session()->forget(self::PENDING_SESSION_KEY);
        $this->visible = false;
        $this->showEnrollmentForm = false;
    }

    public function dismiss(): void
    {
        session()->forget(self::PENDING_SESSION_KEY);
        $this->visible = false;
        $this->showEnrollmentForm = false;
    }

    public function render(): View
    {
        return view('livewire.passkey-enrollment-prompt');
    }
}
