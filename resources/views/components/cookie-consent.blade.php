<?php

use Carbon\Carbon;
use Illuminate\Support\Facades\Cookie;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Volt\Component;

new class extends Component
{
    public const CONSENT_VERSION = '2.0';

    public bool $showBanner = true;

    public bool $showPreferences = false;

    public ?string $consentUpdatedAt = null;

    public array $consents = [
        'necessary' => true,
        'analytics' => false,
        'media' => false,
        'marketing' => false,
    ];

    public string $analyticsChoice = 'deny';

    public string $mediaChoice = 'deny';

    public string $marketingChoice = 'deny';

    public function mount(): void
    {
        $savedConsents = json_decode((string) request()->cookie('cookie_consent'), true);

        if (! is_array($savedConsents) || ! array_key_exists('necessary', $savedConsents)) {
            return;
        }

        $this->consents = $this->sanitizeConsents($savedConsents);
        $this->syncChoicesFromConsents();
        $this->consentUpdatedAt = is_string($savedConsents['updated_at'] ?? null)
            ? $savedConsents['updated_at']
            : null;
        $this->showBanner = false;
    }

    public function acceptAll(): void
    {
        $this->consents = [
            'necessary' => true,
            'analytics' => true,
            'media' => true,
            'marketing' => true,
        ];
        $this->syncChoicesFromConsents();

        $this->completeConsentChoice();
    }

    public function rejectAll(): void
    {
        $this->consents = [
            'necessary' => true,
            'analytics' => false,
            'media' => false,
            'marketing' => false,
        ];
        $this->syncChoicesFromConsents();

        $this->completeConsentChoice();
    }

    public function savePreferences(): void
    {
        $this->consents = $this->sanitizeConsents([
            'analytics' => $this->analyticsChoice === 'allow',
            'media' => $this->mediaChoice === 'allow',
            'marketing' => $this->marketingChoice === 'allow',
        ]);
        $this->completeConsentChoice();
    }

    public function openPreferences(): void
    {
        $this->showPreferences = true;
    }

    #[On('open-cookie-preferences')]
    public function openCookiePreferences(): void
    {
        $this->showPreferences = true;
    }

    public function closePreferences(): void
    {
        $this->showPreferences = false;
    }

    #[Computed]
    public function activeCategoriesCount(): int
    {
        return 1
            + (int) ($this->analyticsChoice === 'allow')
            + (int) ($this->mediaChoice === 'allow')
            + (int) ($this->marketingChoice === 'allow');
    }

    #[Computed]
    public function formattedUpdatedAt(): ?string
    {
        if (! filled($this->consentUpdatedAt)) {
            return null;
        }

        try {
            return Carbon::parse($this->consentUpdatedAt)->translatedFormat('d M Y · H:i');
        } catch (Throwable) {
            return null;
        }
    }

    private function completeConsentChoice(): void
    {
        $updatedAt = now()->toIso8601String();
        $this->consentUpdatedAt = $updatedAt;

        $payload = [
            ...$this->consents,
            'version' => self::CONSENT_VERSION,
            'updated_at' => $updatedAt,
        ];

        Cookie::queue('cookie_consent', json_encode($payload, JSON_THROW_ON_ERROR), 60 * 24 * 180);

        if (($this->consents['analytics'] ?? false) !== true) {
            Cookie::expire('portfolio_analytics_id');
        }

        $this->showBanner = false;
        $this->showPreferences = false;
        $this->dispatch('cookie-consent-updated', consents: $this->consents);
    }

    private function syncChoicesFromConsents(): void
    {
        $this->analyticsChoice = ($this->consents['analytics'] ?? false) ? 'allow' : 'deny';
        $this->mediaChoice = ($this->consents['media'] ?? false) ? 'allow' : 'deny';
        $this->marketingChoice = ($this->consents['marketing'] ?? false) ? 'allow' : 'deny';
    }

    /** @param array<string, mixed> $consents */
    private function sanitizeConsents(array $consents): array
    {
        return [
            'necessary' => true,
            'analytics' => ($consents['analytics'] ?? false) === true,
            'media' => ($consents['media'] ?? false) === true,
            'marketing' => ($consents['marketing'] ?? false) === true,
        ];
    }
};
?>

<div data-no-global-animations>
    @if ($showBanner)
        <div class="pointer-events-none fixed inset-x-0 bottom-0 z-[95] flex justify-center px-3 pb-[calc(0.85rem+env(safe-area-inset-bottom))] sm:px-6 sm:pb-6">
            <section role="dialog" aria-labelledby="cookie-consent-title"
                class="pointer-events-auto relative w-full max-w-5xl overflow-hidden rounded-md border border-emerald-950/10 bg-[#f8fbf9]/[0.98] p-4 shadow-[0_14px_42px_-20px_rgba(5,35,25,0.3)] backdrop-blur-md dark:border-white/[0.09] dark:bg-[#08120e]/[0.98] sm:p-5">
                <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 top-0 h-px bg-emerald-600/60 dark:bg-emerald-400/50"></div>

                <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div class="flex min-w-0 items-start gap-3">
                        <span class="grid size-10 shrink-0 place-items-center rounded-sm border border-emerald-700/10 bg-emerald-700/[0.06] text-emerald-800 dark:border-emerald-300/10 dark:bg-emerald-300/[0.07] dark:text-emerald-200">
                            <flux:icon.shield-check class="size-[1.125rem]" />
                        </span>
                        <div class="min-w-0 space-y-1">
                            <span class="text-[10px] font-semibold uppercase tracking-[0.16em] text-emerald-800 dark:text-emerald-300">{{ __('Confidentialité GauDev') }}</span>
                            <h2 id="cookie-consent-title" class="text-base font-semibold tracking-tight text-[#10231c] dark:text-white sm:text-lg">
                                {{ __('Vous gardez le contrôle sur vos données') }}
                            </h2>
                            <p class="max-w-3xl text-xs leading-5 text-[#566b62] dark:text-[#a4b9b1] sm:text-[13px]">
                                {{ __('Les cookies nécessaires assurent le fonctionnement de GauDev. Les autres peuvent mesurer l’audience, charger des médias ou améliorer nos communications. Ils restent désactivés sans votre accord.') }}
                            </p>
                            <div class="flex flex-wrap gap-x-4 gap-y-1 pt-1 text-xs font-medium text-emerald-800 dark:text-emerald-300">
                                <a href="{{ route('privacy') }}" wire:navigate class="underline decoration-emerald-700/30 underline-offset-4 hover:decoration-current focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600">{{ __('Politique de confidentialité') }}</a>
                                <a href="{{ route('cookies') }}" wire:navigate class="underline decoration-emerald-700/30 underline-offset-4 hover:decoration-current focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600">{{ __('Registre des cookies') }}</a>
                            </div>
                        </div>
                    </div>

                    <div class="grid shrink-0 gap-2 sm:grid-cols-3 lg:flex lg:flex-wrap lg:items-center">
                        <flux:button wire:click="rejectAll" variant="outline" size="sm" class="w-full border-emerald-950/10 bg-transparent text-[#30443b] hover:bg-emerald-950/[0.04] dark:border-white/10 dark:text-[#d2e1d9] dark:hover:bg-white/[0.04] sm:w-auto">
                            {{ __('Tout refuser') }}
                        </flux:button>
                        <flux:button wire:click="openPreferences" variant="outline" size="sm" icon="adjustments-horizontal" class="w-full border-emerald-950/10 bg-transparent text-[#30443b] hover:bg-emerald-950/[0.04] dark:border-white/10 dark:text-[#d2e1d9] dark:hover:bg-white/[0.04] sm:w-auto">
                            {{ __('Personnaliser') }}
                        </flux:button>
                        <flux:button wire:click="acceptAll" variant="primary" size="sm" class="w-full text-[#06251a] dark:text-[#06251a] sm:w-auto">
                            {{ __('Tout accepter') }}
                        </flux:button>
                    </div>
                </div>
            </section>
        </div>
    @endif

    <flux:modal wire:model="showPreferences" variant="floating" class="max-h-[calc(100dvh-1rem)] w-[calc(100vw-1rem)] max-w-3xl overflow-hidden">
        <div class="flex max-h-[calc(100dvh-2.5rem)] min-w-0 flex-col space-y-4 sm:space-y-5">
            <div class="min-w-0 shrink-0 space-y-2 border-b border-zinc-200/80 pb-4 dark:border-zinc-800">
                <div class="flex min-w-0 flex-wrap items-center justify-between gap-2">
                    <div class="flex min-w-0 items-center gap-2">
                        <span class="grid size-8 shrink-0 place-items-center rounded-sm bg-emerald-500/10 text-emerald-700 dark:text-emerald-300">
                            <flux:icon.shield-check class="size-4" />
                        </span>
                        <span class="min-w-0 text-[11px] font-semibold uppercase tracking-[0.12em] text-emerald-700 dark:text-emerald-300 sm:text-xs">
                            {{ __('Centre de préférences') }}
                        </span>
                    </div>
                    <div class="flex min-w-0 flex-wrap items-center gap-x-2 gap-y-1">
                        <flux:badge size="sm" color="emerald">
                            {{ __(':count / 4 actives', ['count' => $this->activeCategoriesCount]) }}
                        </flux:badge>
                        @if ($this->formattedUpdatedAt)
                            <span class="text-[11px] text-zinc-500 dark:text-zinc-400">
                                {{ __('Maj : :date', ['date' => $this->formattedUpdatedAt]) }}
                            </span>
                        @endif
                    </div>
                </div>
                <flux:heading size="lg" class="text-balance text-lg sm:text-xl">{{ __('Personnaliser mes choix de confidentialité') }}</flux:heading>
                <p class="text-[13px] leading-5 text-zinc-600 dark:text-zinc-400">
                    {{ __('Aucune catégorie facultative n’est activée par défaut. Vos préférences restent mémorisées pendant 6 mois et sont modifiables à tout moment depuis le pied de page.') }}
                </p>
            </div>

            <div class="min-h-0 min-w-0 flex-1 space-y-3 overflow-x-hidden overflow-y-auto overscroll-contain pr-1 sm:space-y-4">
                <article class="min-w-0 rounded-sm border border-emerald-500/25 bg-emerald-50/45 p-3 dark:border-emerald-500/20 dark:bg-emerald-950/20 sm:p-4">
                    <div class="flex items-start justify-between gap-4">
                        <div class="min-w-0 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-sm font-semibold text-zinc-950 dark:text-white">{{ __('Cookies nécessaires') }}</h3>
                                <flux:badge size="sm" color="emerald">{{ __('Toujours actifs') }}</flux:badge>
                            </div>
                            <p class="text-xs leading-5 text-zinc-600 dark:text-zinc-300">
                                {{ __('Authentification, protection CSRF, sécurité de session et mémorisation de votre thème ou consentement.') }}
                            </p>
                            <details class="pt-1 text-[11px] text-zinc-500 dark:text-zinc-400">
                                <summary class="cursor-pointer font-medium text-emerald-700 dark:text-emerald-300">{{ __('Détails techniques (3 cookies)') }}</summary>
                                <p class="mt-1.5 leading-5 [overflow-wrap:anywhere]">
                                    <span class="font-mono">gaudev_session</span> (session) · <span class="font-mono">XSRF-TOKEN</span> (session) · <span class="font-mono">cookie_consent</span> (180 jours).
                                </p>
                            </details>
                        </div>
                        <flux:switch checked disabled aria-label="{{ __('Cookies nécessaires toujours actifs') }}" />
                    </div>
                </article>

                <article class="min-w-0 rounded-sm border border-zinc-200/90 bg-white p-3 dark:border-zinc-800 dark:bg-zinc-900/50 sm:p-4">
                    <flux:radio.group wire:model.live="analyticsChoice" :label="__('Mesure d’audience')" :description="__('Mesure des pages publiques pour améliorer la plateforme. Google Analytics est limité aux pages publiques et n’envoie ni identité de compte, ni recherche, ni saisie de formulaire.')" variant="cards" class="grid w-full min-w-0 grid-cols-1 gap-2 sm:grid-cols-2">
                        <flux:radio value="deny" :label="__('Désactivée')" :description="__('Aucune mesure d’audience facultative.')" icon="x-circle" />
                        <flux:radio value="allow" :label="__('Activée')" :description="__('Autoriser la mesure des pages publiques.')" icon="chart-bar" />
                    </flux:radio.group>
                    <details class="mt-3 min-w-0 text-xs text-zinc-500 dark:text-zinc-400">
                        <summary class="cursor-pointer font-medium text-emerald-700 dark:text-emerald-300">{{ __('Détails de rétention') }}</summary>
                        <p class="mt-1.5 leading-5">{{ __('Les cookies Google Analytics et l’identifiant d’audience interne sont limités à 30 jours et supprimés si vous retirez votre consentement. Les événements internes GauDev sont purgés après 90 jours; la conservation des données Google dépend du réglage de la propriété Analytics.') }}</p>
                    </details>
                </article>

                <article class="min-w-0 rounded-sm border border-zinc-200/90 bg-white p-3 dark:border-zinc-800 dark:bg-zinc-900/50 sm:p-4">
                    <flux:radio.group wire:model.live="mediaChoice" :label="__('Médias et lecteurs vidéo')" :description="__('Chargement interactif des vidéos pédagogiques et aperçus externes hébergés hors plateforme.')" variant="cards" class="grid w-full min-w-0 grid-cols-1 gap-2 sm:grid-cols-2">
                        <flux:radio value="deny" :label="__('Désactivés')" :description="__('Les contenus externes restent bloqués.')" icon="x-circle" />
                        <flux:radio value="allow" :label="__('Activés')" :description="__('Autoriser le chargement des vidéos et aperçus.')" icon="video-camera" />
                    </flux:radio.group>
                </article>

                <article class="min-w-0 rounded-sm border border-zinc-200/90 bg-white p-3 dark:border-zinc-800 dark:bg-zinc-900/50 sm:p-4">
                    <flux:radio.group wire:model.live="marketingChoice" :label="__('Marketing & campagnes')" :description="__('Mesure d’efficacité de nos annonces et recommandations de parcours adaptées.')" variant="cards" class="grid w-full min-w-0 grid-cols-1 gap-2 sm:grid-cols-2">
                        <flux:radio value="deny" :label="__('Désactivé')" :description="__('Aucun cookie marketing facultatif.')" icon="x-circle" />
                        <flux:radio value="allow" :label="__('Activé')" :description="__('Autoriser la mesure des campagnes.')" icon="megaphone" />
                    </flux:radio.group>
                </article>
            </div>

            <div class="shrink-0 border-t border-zinc-200/80 pt-4 dark:border-zinc-800">
                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <div class="grid grid-cols-2 gap-2">
                        <flux:button wire:click="rejectAll" variant="outline" size="sm" class="w-full sm:w-auto">
                            {{ __('Refuser les optionnels') }}
                        </flux:button>
                        <flux:button wire:click="acceptAll" variant="outline" size="sm" class="w-full sm:w-auto">
                            {{ __('Tout accepter') }}
                        </flux:button>
                    </div>
                    <flux:button wire:click="savePreferences" variant="primary" size="sm" class="w-full sm:w-auto">
                        {{ __('Enregistrer mes préférences') }}
                    </flux:button>
                </div>
            </div>
        </div>
    </flux:modal>
</div>
