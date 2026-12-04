<?php

use Livewire\Component;
use Livewire\Attributes\Title;
use App\Models\User;
use App\ValueObjects\UserPreferences;
use Illuminate\Validation\Rule;

new #[Title('Préférences d’apparence')] class extends Component {
    public string $language = 'fr';

    public bool $languageSaved = false;

    public function mount(): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        $this->language = $user->getPreferencesObject()->getLanguage();
    }

    public function updatedLanguage(): void
    {
        $this->languageSaved = false;
    }

    public function saveLanguage(): void
    {
        $validated = $this->validate([
            'language' => ['required', 'string', Rule::in(UserPreferences::AVAILABLE_LANGUAGES)],
        ]);

        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        $user->setPreference(UserPreferences::KEY_LANGUAGE, $validated['language']);
        session(['locale' => $validated['language']]);
        app()->setLocale($validated['language']);
        $this->languageSaved = true;
    }
}; ?>

<x-pages::settings.layout :heading="__('Apparence')" :subheading="__('Choisissez le thème qui vous convient. Votre préférence est conservée sur cet appareil.')">
    <section class="rounded-xl border border-zinc-200 bg-zinc-50/70 p-4 dark:border-zinc-800 dark:bg-zinc-950/60 sm:p-5">
        <h2 class="text-sm font-semibold text-zinc-900 dark:text-white">{{ __('Thème de l’interface') }}</h2>
        <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Le mode système suit automatiquement les préférences de votre appareil.') }}</p>

        <flux:radio.group x-data variant="segmented" x-model="$flux.appearance" aria-label="{{ __('Choisir le thème') }}" class="mt-5 w-full">
            <flux:radio value="light" icon="sun">{{ __('Clair') }}</flux:radio>
            <flux:radio value="dark" icon="moon">{{ __('Sombre') }}</flux:radio>
            <flux:radio value="system" icon="computer-desktop">{{ __('Système') }}</flux:radio>
        </flux:radio.group>
    </section>

    <form wire:submit="saveLanguage" class="mt-4 rounded-xl border border-zinc-200 bg-zinc-50/70 p-4 dark:border-zinc-800 dark:bg-zinc-950/60 sm:p-5">
        <h2 class="text-sm font-semibold text-zinc-900 dark:text-white">{{ __('Langue de l’interface') }}</h2>
        <p class="mt-1 text-sm leading-6 text-zinc-600 dark:text-zinc-400">{{ __('Cette préférence s’applique aux libellés traduits et aux notifications. Le contenu des formations reste dans la langue publiée par le formateur.') }}</p>

        <label for="language" class="mt-4 block text-sm font-medium text-zinc-800 dark:text-zinc-200">{{ __('Langue') }}</label>
        <select id="language" wire:model="language" class="mt-2 min-h-11 w-full max-w-md rounded-lg border border-zinc-300 bg-white px-3 text-sm text-zinc-900 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20 dark:border-zinc-700 dark:bg-zinc-900 dark:text-white">
            <option value="fr">{{ __('Français') }}</option>
            <option value="en">{{ __('English') }}</option>
        </select>

        <div class="mt-4 flex flex-wrap items-center gap-3">
            <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="saveLanguage">{{ __('Enregistrer la langue') }}</flux:button>
            @if ($languageSaved)
                <p role="status" class="text-sm font-medium text-emerald-700 dark:text-emerald-300">{{ __('Préférence de langue enregistrée.') }}</p>
            @endif
        </div>
    </form>
</x-pages::settings.layout>
