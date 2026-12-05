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

    public function mount(): void
    {
        $savedConsents = json_decode((string) request()->cookie('cookie_consent'), true);

        if (! is_array($savedConsents) || ! array_key_exists('necessary', $savedConsents)) {
            return;
        }

        $this->consents = $this->sanitizeConsents($savedConsents);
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

        $this->completeConsentChoice();
    }

    public function savePreferences(): void
    {
        $this->consents = $this->sanitizeConsents($this->consents);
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
            + (int) ($this->consents['analytics'] ?? false)
            + (int) ($this->consents['media'] ?? false)
            + (int) ($this->consents['marketing'] ?? false);
    }

    #[Computed]
    public function formattedUpdatedAt(): ?string
    {
        if (! filled($this->consentUpdatedAt)) {
            return null;
        }

        try {
            return Carbon::parse($this->consentUpdatedAt)->locale('fr')->translatedFormat('d M Y · H:i');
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
        $this->showBanner = false;
        $this->showPreferences = false;
        $this->dispatch('cookie-consent-updated', consents: $this->consents);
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
                class="pointer-events-auto relative w-full max-w-4xl overflow-hidden rounded-3xl border border-zinc-200/90 bg-white/95 p-5 shadow-[0_24px_70px_-18px_rgba(5,35,25,0.28)] ring-1 ring-black/5 backdrop-blur-xl dark:border-zinc-800 dark:bg-[#0b1713]/95 dark:ring-white/10 sm:p-6">
                <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-emerald-600 via-teal-400 to-cyan-400"></div>

                <div class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                    <div class="flex min-w-0 items-start gap-3.5">
                        <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-gradient-to-br from-emerald-500/15 to-teal-500/15 text-emerald-700 ring-1 ring-emerald-600/20 dark:text-emerald-300 dark:ring-emerald-400/20">
                            <flux:icon.shield-check class="size-5" />
                        </span>
                        <div class="min-w-0 space-y-1.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-[11px] font-semibold uppercase tracking-[0.15em] text-emerald-700 dark:text-emerald-300">{{ __('Confidentialité GauDev') }}</span>
                                <span class="rounded-full bg-zinc-100 px-2 py-0.5 font-mono text-[10px] font-medium text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">RGPD v{{ self::CONSENT_VERSION }}</span>
                            </div>
                            <h2 id="cookie-consent-title" class="text-base font-semibold tracking-tight text-zinc-950 dark:text-white sm:text-lg">
                                {{ __('Votre vie privée, votre choix') }}
                            </h2>
                            <p class="max-w-2xl text-xs leading-5 text-zinc-600 dark:text-zinc-300 sm:text-[13px]">
                                {{ __('Les cookies essentiels sécurisent votre session. Les catégories optionnelles (audience, médias, campagnes) ne sont activées qu’avec votre accord explicite.') }}
                            </p>
                            <div class="flex flex-wrap gap-x-4 gap-y-1 pt-0.5 text-xs font-medium text-emerald-700 dark:text-emerald-300">
                                <a href="{{ route('privacy') }}" wire:navigate class="underline-offset-4 hover:underline">{{ __('Politique de confidentialité') }}</a>
                                <a href="{{ route('cookies') }}" wire:navigate class="underline-offset-4 hover:underline">{{ __('Registre des cookies') }}</a>
                            </div>
                        </div>
                    </div>

                    <div class="grid shrink-0 gap-2 sm:grid-cols-3 lg:flex lg:flex-wrap lg:items-center">
                        <flux:button wire:click="rejectAll" variant="outline" size="sm" class="w-full sm:w-auto">
                            {{ __('Tout refuser') }}
                        </flux:button>
                        <flux:button wire:click="openPreferences" variant="outline" size="sm" icon="adjustments-horizontal" class="w-full sm:w-auto">
                            {{ __('Personnaliser') }}
                        </flux:button>
                        <flux:button wire:click="acceptAll" variant="primary" size="sm" class="w-full sm:w-auto">
                            {{ __('Tout accepter') }}
                        </flux:button>
                    </div>
                </div>
            </section>
        </div>
    @endif

    <flux:modal wire:model="showPreferences" variant="floating" class="w-full max-w-2xl">
        <div class="space-y-5">
            <div class="space-y-2 border-b border-zinc-200/80 pb-4 dark:border-zinc-800">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="grid size-8 place-items-center rounded-xl bg-emerald-500/15 text-emerald-700 dark:text-emerald-300">
                            <flux:icon.shield-check class="size-4" />
                        </span>
                        <span class="text-xs font-semibold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-300">
                            {{ __('Centre de préférences') }}
                        </span>
                    </div>
                    <div class="flex items-center gap-2">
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
                <flux:heading size="lg">{{ __('Personnaliser mes choix de confidentialité') }}</flux:heading>
                <p class="text-xs leading-5 text-zinc-600 dark:text-zinc-400">
                    {{ __('Aucune catégorie facultative n’est activée par défaut. Vos préférences restent mémorisées pendant 6 mois et sont modifiables à tout moment depuis le pied de page.') }}
                </p>
            </div>

            <div class="max-h-[55dvh] space-y-3 overflow-y-auto pr-1">
                <article class="rounded-2xl border border-emerald-500/25 bg-emerald-50/45 p-4 dark:border-emerald-500/20 dark:bg-emerald-950/20">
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
                                <p class="mt-1.5 leading-5">
                                    <span class="font-mono">gaudev_session</span> (session) · <span class="font-mono">XSRF-TOKEN</span> (session) · <span class="font-mono">cookie_consent</span> (180 jours).
                                </p>
                            </details>
                        </div>
                        <flux:switch checked disabled aria-label="{{ __('Cookies nécessaires toujours actifs') }}" />
                    </div>
                </article>

                <article class="rounded-2xl border border-zinc-200/90 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-900/50">
                    <div class="flex items-start justify-between gap-4">
                        <div class="min-w-0 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-sm font-semibold text-zinc-950 dark:text-white">{{ __('Mesure d’audience') }}</h3>
                                <flux:badge size="sm" :color="($consents['analytics'] ?? false) ? 'emerald' : 'zinc'">
                                    {{ ($consents['analytics'] ?? false) ? __('Activée') : __('Désactivée') }}
                                </flux:badge>
                            </div>
                            <p class="text-xs leading-5 text-zinc-600 dark:text-zinc-300">
                                {{ __('Statistiques anonymisées sur les pages, recherches et formations les plus utiles (sans revente ni profil publicitaire).') }}
                            </p>
                            <details class="pt-1 text-[11px] text-zinc-500 dark:text-zinc-400">
                                <summary class="cursor-pointer font-medium text-emerald-700 dark:text-emerald-300">{{ __('Détails de rétention') }}</summary>
                                <p class="mt-1.5 leading-5">
                                    {{ __('Identifiant pseudonymisé conservé 30 jours, journaux d’événements purgés automatiquement après 90 jours.') }}
                                </p>
                            </details>
                        </div>
                        <flux:switch wire:model.live="consents.analytics" aria-label="{{ __('Autoriser la mesure d’audience') }}" />
                    </div>
                </article>

                <article class="rounded-2xl border border-zinc-200/90 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-900/50">
                    <div class="flex items-start justify-between gap-4">
                        <div class="min-w-0 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-sm font-semibold text-zinc-950 dark:text-white">{{ __('Médias et lecteurs vidéo') }}</h3>
                                <flux:badge size="sm" :color="($consents['media'] ?? false) ? 'emerald' : 'zinc'">
                                    {{ ($consents['media'] ?? false) ? __('Activés') : __('Désactivés') }}
                                </flux:badge>
                            </div>
                            <p class="text-xs leading-5 text-zinc-600 dark:text-zinc-300">
                                {{ __('Chargement interactif des vidéos pédagogiques et aperçus externes hébergés hors plateforme.') }}
                            </p>
                        </div>
                        <flux:switch wire:model.live="consents.media" aria-label="{{ __('Autoriser les médias et vidéos') }}" />
                    </div>
                </article>

                <article class="rounded-2xl border border-zinc-200/90 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-900/50">
                    <div class="flex items-start justify-between gap-4">
                        <div class="min-w-0 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-sm font-semibold text-zinc-950 dark:text-white">{{ __('Marketing & campagnes') }}</h3>
                                <flux:badge size="sm" :color="($consents['marketing'] ?? false) ? 'emerald' : 'zinc'">
                                    {{ ($consents['marketing'] ?? false) ? __('Activé') : __('Désactivé') }}
                                </flux:badge>
                            </div>
                            <p class="text-xs leading-5 text-zinc-600 dark:text-zinc-300">
                                {{ __('Mesure d’efficacité de nos annonces et recommandations de parcours adaptées.') }}
                            </p>
                        </div>
                        <flux:switch wire:model.live="consents.marketing" aria-label="{{ __('Autoriser les cookies marketing') }}" />
                    </div>
                </article>
            </div>

            <div class="flex flex-col-reverse gap-2 border-t border-zinc-200/80 pt-4 dark:border-zinc-800 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex flex-wrap gap-2">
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
    </flux:modal>
</div>
