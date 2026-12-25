<?php

namespace App\Livewire;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class PasskeyEnrollmentPrompt extends Component
{
    public bool $visible = false;

    public function mount(): void
    {
        $user = auth()->user();
        $pendingUserId = session()->get('passkey-enrollment-prompt-user-id');

        if (! $user instanceof User || (string) $pendingUserId !== (string) $user->getKey()) {
            return;
        }

        if ($user->passkeys()->exists()) {
            session()->forget('passkey-enrollment-prompt-user-id');

            return;
        }

        $this->visible = true;
    }

    public function openSecuritySettings(): void
    {
        abort_unless(auth()->user() instanceof User, 403);

        session()->forget('passkey-enrollment-prompt-user-id');
        $this->redirectRoute('security.edit', navigate: true);
    }

    public function dismiss(): void
    {
        session()->forget('passkey-enrollment-prompt-user-id');
        $this->visible = false;
    }

    public function render(): View
    {
        return view('livewire.passkey-enrollment-prompt');
    }
}
