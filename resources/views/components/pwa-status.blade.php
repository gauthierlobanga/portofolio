<div
    x-data="pwaStatus"
    x-cloak
    class="pointer-events-none fixed inset-x-3 bottom-[max(0.75rem,env(safe-area-inset-bottom))] z-[80] flex flex-col items-end gap-2 sm:inset-x-auto sm:right-4 sm:w-[min(23rem,calc(100vw-2rem))]"
>
    <div x-show="offline" x-transition.opacity.duration.200ms
        class="pointer-events-auto flex w-full items-center gap-3 rounded-2xl border border-amber-600/20 bg-white/95 px-3 py-3 text-[#173d31] shadow-xl backdrop-blur-xl dark:border-amber-300/20 dark:bg-[#10221b]/95 dark:text-[#eaf5f1]"
        role="status" aria-live="polite">
        <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-amber-500/15 text-amber-800 dark:text-amber-300">
            <flux:icon.wifi class="size-4" aria-hidden="true" />
        </span>
        <div class="min-w-0 flex-1">
            <p class="text-sm font-bold">{{ __('Connexion interrompue') }}</p>
            <p class="mt-0.5 text-xs leading-5 text-[#64776f] dark:text-[#a7bcb1]">{{ __('La synchronisation reprendra automatiquement en ligne.') }}</p>
        </div>
    </div>

    <div x-show="updateAvailable" x-transition.opacity.duration.200ms
        class="pointer-events-auto flex w-full items-center gap-3 rounded-2xl border border-emerald-600/20 bg-white/95 px-3 py-3 text-[#173d31] shadow-xl backdrop-blur-xl dark:border-emerald-300/20 dark:bg-[#10221b]/95 dark:text-[#eaf5f1]"
        role="status" aria-live="polite">
        <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-emerald-500/15 text-emerald-800 dark:text-emerald-300">
            <flux:icon.arrow-path class="size-4" aria-hidden="true" />
        </span>
        <div class="min-w-0 flex-1">
            <p class="text-sm font-bold">{{ __('Nouvelle version disponible') }}</p>
            <p class="mt-0.5 text-xs leading-5 text-[#64776f] dark:text-[#a7bcb1]">{{ __('Actualiser pour appliquer les dernières améliorations.') }}</p>
        </div>
        <button type="button" x-on:click="applyUpdate"
            class="inline-flex min-h-9 shrink-0 items-center justify-center rounded-xl bg-emerald-700 px-3 text-xs font-bold text-white hover:bg-emerald-800 dark:bg-emerald-500 dark:text-[#062118]">
            {{ __('Mettre à jour') }}
        </button>
    </div>

    <div x-show="installAvailable" x-transition.opacity.duration.200ms
        class="pointer-events-auto flex w-full items-center gap-3 rounded-2xl border border-emerald-600/20 bg-white/95 px-3 py-3 text-[#173d31] shadow-xl backdrop-blur-xl dark:border-emerald-300/20 dark:bg-[#10221b]/95 dark:text-[#eaf5f1]"
        role="dialog" aria-label="{{ __('Installer GauDev') }}">
        <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-emerald-500/15 text-emerald-800 dark:text-emerald-300">
            <flux:icon.arrow-down-tray class="size-4" aria-hidden="true" />
        </span>
        <div class="min-w-0 flex-1">
            <p class="text-sm font-bold">{{ __('Installer GauDev') }}</p>
            <p class="mt-0.5 text-xs leading-5 text-[#64776f] dark:text-[#a7bcb1]">{{ __('Accès rapide, écran dédié et synchronisation hors ligne.') }}</p>
        </div>
        <button type="button" x-on:click="installApplication"
            class="inline-flex min-h-9 shrink-0 items-center justify-center rounded-xl bg-emerald-700 px-3 text-xs font-bold text-white hover:bg-emerald-800 dark:bg-emerald-500 dark:text-[#062118]">
            {{ __('Installer') }}
        </button>
        <button type="button" x-on:click="dismissInstall"
            class="grid size-9 shrink-0 place-items-center rounded-xl text-[#64776f] hover:bg-emerald-50 dark:text-[#a7bcb1] dark:hover:bg-white/[0.07]"
            aria-label="{{ __('Fermer') }}">
            <flux:icon.x-mark class="size-4" aria-hidden="true" />
        </button>
    </div>

    <div x-show="iosInstallAvailable" x-transition.opacity.duration.200ms
        class="pointer-events-auto flex w-full items-center gap-3 rounded-2xl border border-emerald-600/20 bg-white/95 px-3 py-3 text-[#173d31] shadow-xl backdrop-blur-xl dark:border-emerald-300/20 dark:bg-[#10221b]/95 dark:text-[#eaf5f1]"
        role="dialog" aria-label="{{ __('Installer GauDev sur iPhone') }}">
        <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-emerald-500/15 text-emerald-800 dark:text-emerald-300">
            <flux:icon.device-phone-mobile class="size-4" aria-hidden="true" />
        </span>
        <div class="min-w-0 flex-1">
            <p class="text-sm font-bold">{{ __('Ajouter à l’écran d’accueil') }}</p>
            <p class="mt-0.5 text-xs leading-5 text-[#64776f] dark:text-[#a7bcb1]">{{ __('Dans Safari, appuyez sur Partager puis « Sur l’écran d’accueil ».') }}</p>
        </div>
        <button type="button" x-on:click="dismissInstall"
            class="grid size-9 shrink-0 place-items-center rounded-xl text-[#64776f] hover:bg-emerald-50 dark:text-[#a7bcb1] dark:hover:bg-white/[0.07]"
            aria-label="{{ __('Fermer') }}">
            <flux:icon.x-mark class="size-4" aria-hidden="true" />
        </button>
    </div>
</div>
