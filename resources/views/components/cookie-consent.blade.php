<?php

use Illuminate\Support\Facades\Cookie;
use Livewire\Attributes\On;
use Livewire\Volt\Component;

new class extends Component
{
    public bool $showBanner = true;

    public bool $showPreferences = false;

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

    private function completeConsentChoice(): void
    {
        Cookie::queue('cookie_consent', json_encode($this->consents, JSON_THROW_ON_ERROR), 60 * 24 * 180);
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

<div>
    @if ($showBanner)
        <div class="pointer-events-none fixed inset-x-0 bottom-0 z-[100] flex justify-center px-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] sm:px-6 sm:pb-6">
            <section role="dialog" aria-labelledby="cookie-consent-title" class="pointer-events-auto relative w-full max-w-5xl overflow-hidden rounded-3xl border border-[#cfe3dc] bg-white/95 p-5 shadow-[0_20px_70px_-25px_rgba(5,35,25,0.35)] backdrop-blur-xl dark:border-[#1a332c] dark:bg-[#0c1815]/95 sm:p-6 lg:p-7">
                <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-emerald-700 via-emerald-400 to-teal-300 dark:from-emerald-600 dark:via-emerald-400 dark:to-teal-500"></div>
                <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-center">
                    <div class="flex items-start gap-4">
                        <span class="grid size-11 shrink-0 place-items-center rounded-2xl border border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900/70 dark:bg-emerald-950/50 dark:text-emerald-300">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3a9 9 0 1 0 9 9 3.5 3.5 0 0 1-4.7-4.7A3.5 3.5 0 0 1 12 3Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M8 9h.01M14 7h.01M16 13h.01M10 16h.01"/></svg>
                        </span>
                        <div class="min-w-0">
                            <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-emerald-800 dark:text-emerald-300">{{ __('Votre confidentialité') }}</p>
                            <h2 id="cookie-consent-title" class="mt-1 text-lg font-semibold tracking-tight text-[#0b1a16] dark:text-[#e8f2ef] sm:text-xl">{{ __('Votre vie privée, votre choix') }}</h2>
                            <p class="mt-2 max-w-3xl text-sm leading-6 text-[#587068] dark:text-[#a6b9b1]">{{ __('Les cookies nécessaires assurent le fonctionnement du site. Avec votre accord, nous pouvons aussi mesurer l’audience, afficher des médias et améliorer nos campagnes. Vous pouvez modifier vos choix à tout moment.') }}</p>
                            <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-xs font-medium text-emerald-800 dark:text-emerald-300">
                                <a href="{{ route('privacy') }}" class="underline-offset-4 hover:underline">{{ __('Politique de confidentialité') }}</a>
                                <a href="{{ route('cookies') }}" class="underline-offset-4 hover:underline">{{ __('Détail des cookies') }}</a>
                            </div>
                        </div>
                    </div>

                    <div class="grid gap-2 sm:grid-cols-3 lg:min-w-[25rem] lg:grid-cols-1 xl:grid-cols-3">
                        <flux:button wire:click="rejectAll" variant="outline" class="w-full">{{ __('Tout refuser') }}</flux:button>
                        <flux:button wire:click="openPreferences" variant="outline" class="w-full">{{ __('Personnaliser') }}</flux:button>
                        <flux:button wire:click="acceptAll" variant="primary" class="w-full">{{ __('Tout accepter') }}</flux:button>
                    </div>
                </div>
            </section>
        </div>
    @elseif (! $showPreferences)
        <button type="button" wire:click="openPreferences" class="fixed bottom-4 left-4 z-[90] inline-flex min-h-10 items-center gap-2 rounded-full border border-[#cfe3dc] bg-white/95 px-4 py-2 text-xs font-semibold text-[#20362f] shadow-lg shadow-emerald-950/10 backdrop-blur transition hover:border-emerald-500 hover:text-emerald-800 dark:border-[#1a332c] dark:bg-[#0c1815]/95 dark:text-[#d5e1dc] dark:hover:border-emerald-700 dark:hover:text-emerald-300" aria-label="{{ __('Gérer mes préférences de cookies') }}">
            <flux:icon.adjustments-horizontal class="size-4 text-emerald-700 dark:text-emerald-300" /> {{ __('Cookies') }}
        </button>
    @endif

    @if ($showPreferences)
        <div class="fixed inset-0 z-[110] grid place-items-center p-3 sm:p-6" x-on:keydown.escape.window="$wire.closePreferences()">
            <button type="button" class="absolute inset-0 cursor-default bg-[#06120e]/65 backdrop-blur-sm" wire:click="closePreferences" aria-label="{{ __('Fermer les préférences') }}"></button>
            <section role="dialog" aria-modal="true" aria-labelledby="cookie-preferences-title" class="relative flex max-h-[min(92dvh,55rem)] w-full max-w-2xl flex-col overflow-hidden rounded-3xl border border-[#cfe3dc] bg-white shadow-2xl dark:border-[#1a332c] dark:bg-[#0c1815]">
                <header class="flex items-start justify-between gap-4 border-b border-[#dce9e4] px-5 py-5 dark:border-[#203a32] sm:px-7">
                    <div><p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-emerald-800 dark:text-emerald-300">{{ __('Centre de préférences') }}</p><h2 id="cookie-preferences-title" class="mt-1 text-xl font-semibold tracking-tight text-[#0b1a16] dark:text-[#e8f2ef]">{{ __('Personnaliser mes choix') }}</h2></div>
                    <button type="button" wire:click="closePreferences" class="grid size-10 shrink-0 place-items-center rounded-xl border border-[#cfe3dc] text-[#587068] transition hover:bg-[#eaf5f1] dark:border-[#1a332c] dark:text-[#a6b9b1] dark:hover:bg-[#12251f]" aria-label="{{ __('Fermer') }}"><flux:icon.x-mark class="size-5" /></button>
                </header>
                <div class="overflow-y-auto px-5 py-5 sm:px-7">
                    <p class="mb-4 text-sm leading-6 text-[#587068] dark:text-[#a6b9b1]">{{ __('Les catégories facultatives sont désactivées tant que vous ne les activez pas. Les cookies nécessaires restent actifs pour protéger votre session et mémoriser vos choix.') }}</p>
                    <div class="divide-y divide-[#dce9e4] dark:divide-[#203a32]">
                        <article class="flex items-start justify-between gap-5 py-4">
                            <div class="min-w-0"><div class="flex flex-wrap items-center gap-2"><h3 class="font-semibold text-[#0b1a16] dark:text-[#e8f2ef]">{{ __('Cookies nécessaires') }}</h3><span class="rounded-full bg-[#eaf5f1] px-2.5 py-1 text-[10px] font-semibold uppercase tracking-wide text-[#587068] dark:bg-[#12251f] dark:text-[#a6b9b1]">{{ __('Toujours actifs') }}</span></div><p class="mt-1.5 text-sm leading-5 text-[#587068] dark:text-[#a6b9b1]">{{ __('Session, sécurité, mémorisation de votre thème et de vos préférences.') }}</p></div>
                            <flux:switch checked disabled aria-label="{{ __('Cookies nécessaires toujours actifs') }}" />
                        </article>
                        <article class="flex items-start justify-between gap-5 py-4">
                            <div class="min-w-0"><h3 class="font-semibold text-[#0b1a16] dark:text-[#e8f2ef]">{{ __('Mesure d’audience') }}</h3><p class="mt-1.5 text-sm leading-5 text-[#587068] dark:text-[#a6b9b1]">{{ __('Statistiques de fréquentation pour comprendre quelles pages et formations sont utiles.') }}</p><details class="mt-2 text-xs text-[#587068] dark:text-[#a6b9b1]"><summary class="cursor-pointer font-medium text-emerald-800 dark:text-emerald-300">{{ __('À propos de cette catégorie') }}</summary><p class="mt-2">{{ __('Avec votre accord, GauDev mesure les pages consultées, les appareils, les sources de visite, la présence en ligne et les actions des comptes connectés. Les formulaires et le contenu saisi ne sont pas conservés.') }}</p></details></div>
                            <flux:switch wire:model="consents.analytics" aria-label="{{ __('Autoriser la mesure d’audience') }}" />
                        </article>
                        <article class="flex items-start justify-between gap-5 py-4">
                            <div class="min-w-0"><h3 class="font-semibold text-[#0b1a16] dark:text-[#e8f2ef]">{{ __('Médias et vidéos') }}</h3><p class="mt-1.5 text-sm leading-5 text-[#587068] dark:text-[#a6b9b1]">{{ __('Lecture des vidéos et aperçus fournis par des plateformes tierces.') }}</p><details class="mt-2 text-xs text-[#587068] dark:text-[#a6b9b1]"><summary class="cursor-pointer font-medium text-emerald-800 dark:text-emerald-300">{{ __('À propos de cette catégorie') }}</summary><p class="mt-2">{{ __('Les contenus externes peuvent transmettre des données techniques à leur fournisseur.') }}</p></details></div>
                            <flux:switch wire:model="consents.media" aria-label="{{ __('Autoriser les médias et vidéos') }}" />
                        </article>
                        <article class="flex items-start justify-between gap-5 py-4">
                            <div class="min-w-0"><h3 class="font-semibold text-[#0b1a16] dark:text-[#e8f2ef]">{{ __('Marketing') }}</h3><p class="mt-1.5 text-sm leading-5 text-[#587068] dark:text-[#a6b9b1]">{{ __('Mesure des campagnes et personnalisation éventuelle des contenus promotionnels.') }}</p><details class="mt-2 text-xs text-[#587068] dark:text-[#a6b9b1]"><summary class="cursor-pointer font-medium text-emerald-800 dark:text-emerald-300">{{ __('À propos de cette catégorie') }}</summary><p class="mt-2">{{ __('Les services publicitaires restent bloqués tant que vous n’avez pas activé cette catégorie.') }}</p></details></div>
                            <flux:switch wire:model="consents.marketing" aria-label="{{ __('Autoriser les cookies marketing') }}" />
                        </article>
                    </div>
                    <p class="mt-4 text-xs leading-5 text-[#587068] dark:text-[#a6b9b1]">{{ __('Votre préférence est enregistrée sur cet appareil pendant six mois. Consultez la') }} <a href="{{ route('privacy') }}" class="font-medium text-emerald-800 underline-offset-4 hover:underline dark:text-emerald-300">{{ __('politique de confidentialité') }}</a> {{ __('et le') }} <a href="{{ route('cookies') }}" class="font-medium text-emerald-800 underline-offset-4 hover:underline dark:text-emerald-300">{{ __('détail des cookies') }}</a>.</p>
                </div>
                <footer class="grid gap-2 border-t border-[#dce9e4] bg-[#f7fbf9] px-5 py-4 dark:border-[#203a32] dark:bg-[#091410] sm:flex sm:justify-end sm:px-7">
                    <flux:button wire:click="rejectAll" variant="outline" class="w-full sm:w-auto">{{ __('Tout refuser') }}</flux:button>
                    <flux:button wire:click="acceptAll" variant="outline" class="w-full sm:w-auto">{{ __('Tout accepter') }}</flux:button>
                    <flux:button wire:click="savePreferences" variant="primary" class="w-full sm:w-auto">{{ __('Enregistrer mes choix') }}</flux:button>
                </footer>
            </section>
        </div>
    @endif
</div>
