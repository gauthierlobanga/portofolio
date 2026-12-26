<div
    x-data="pwaStatus"
    x-cloak
    class="pointer-events-none fixed inset-x-3 bottom-[max(0.75rem,env(safe-area-inset-bottom))] z-[80] flex flex-col items-end gap-2 sm:inset-x-auto sm:right-4 sm:w-[min(23rem,calc(100vw-2rem))]"
>
    <div x-show="offline" x-transition.opacity.duration.200ms
        class="pointer-events-auto flex w-full items-center gap-3 rounded-sm border border-amber-600/20 bg-white/95 px-3 py-3 text-[#173d31] shadow-xl backdrop-blur-xl dark:border-amber-300/20 dark:bg-[#10221b]/95 dark:text-[#eaf5f1]"
        role="status" aria-live="polite">
        <span class="grid size-9 shrink-0 place-items-center rounded-sm bg-amber-500/15 text-amber-800 dark:text-amber-300">
            <flux:icon.wifi class="size-4" aria-hidden="true" />
        </span>
        <div class="min-w-0 flex-1">
            <p class="text-sm font-bold">{{ __('Connexion interrompue') }}</p>
            <p class="mt-0.5 text-xs leading-5 text-[#64776f] dark:text-[#a7bcb1]">{{ __('Vos échanges reprendront dès que la connexion sera rétablie.') }}</p>
        </div>
    </div>

    <div x-show="updateAvailable" x-transition.opacity.duration.200ms
        class="pointer-events-auto flex w-full items-center gap-3 rounded-sm border border-emerald-600/20 bg-white/95 px-3 py-3 text-[#173d31] shadow-xl backdrop-blur-xl dark:border-emerald-300/20 dark:bg-[#10221b]/95 dark:text-[#eaf5f1]"
        role="status" aria-live="polite">
        <span class="grid size-9 shrink-0 place-items-center rounded-sm bg-emerald-500/15 text-emerald-800 dark:text-emerald-300">
            <flux:icon.arrow-path class="size-4" aria-hidden="true" />
        </span>
        <div class="min-w-0 flex-1">
            <p class="text-sm font-bold">{{ __('Nouvelle version disponible') }}</p>
            <p class="mt-0.5 text-xs leading-5 text-[#64776f] dark:text-[#a7bcb1]">{{ __('Actualiser pour appliquer les dernières améliorations.') }}</p>
        </div>
        <button type="button" x-on:click="applyUpdate"
            class="inline-flex min-h-9 shrink-0 items-center justify-center rounded-sm bg-emerald-700 px-3 text-xs font-bold text-white hover:bg-emerald-800 dark:bg-emerald-500 dark:text-[#062118]">
            {{ __('Mettre à jour') }}
        </button>
    </div>

    <div x-show="installCardVisible && (installAvailable || iosInstallAvailable)"
        x-transition:enter="transition-[opacity,transform] duration-[380ms] ease-[cubic-bezier(0.2,0.8,0.2,1)] motion-reduce:duration-0"
        x-transition:enter-start="translate-y-3 scale-95 opacity-0"
        x-transition:enter-end="translate-y-0 scale-100 opacity-100"
        x-transition:leave="transition-[opacity,transform] duration-[180ms] ease-in motion-reduce:duration-0"
        x-transition:leave-start="translate-y-0 scale-100 opacity-100"
        x-transition:leave-end="translate-y-2 scale-95 opacity-0"
        class="pointer-events-auto relative flex w-full items-start gap-2.5 overflow-hidden border border-emerald-950/10 bg-white/95 px-3 py-2.5 text-[#173d31] shadow-[0_8px_24px_-14px_rgba(2,44,34,0.25)] backdrop-blur-xl transition-colors duration-200 hover:border-emerald-700/25 motion-reduce:transition-none dark:border-white/10 dark:bg-[#0b1713]/95 dark:text-[#eaf5f1]"
        role="status" aria-live="polite">
        <span aria-hidden="true" class="pointer-events-none absolute inset-y-0 left-0 w-0.5 bg-emerald-600/70 dark:bg-emerald-400/70"></span>
        <img src="{{ asset('pwa-192.png') }}" alt=""
            class="relative mt-0.5 size-9 shrink-0 border border-emerald-950/10 bg-white p-1 dark:border-white/10">
        <div class="relative min-w-0 flex-1">
            <p class="text-[0.8rem] font-semibold leading-5 tracking-tight">{{ __('Gardez GauDev à portée de main') }}</p>
            <p x-show="installAvailable" class="mt-0.5 text-[0.6875rem] leading-4 text-[#64776f] dark:text-[#a7bcb1]">
                {{ __('Retrouvez rapidement vos formations, le Campus et vos ressources depuis l’écran d’accueil.') }}
            </p>
            <p x-show="iosInstallAvailable" class="mt-0.5 text-[0.6875rem] leading-4 text-[#64776f] dark:text-[#a7bcb1]">
                {{ __('Ajoutez GauDev à votre écran d’accueil pour y revenir en un geste.') }}
            </p>
        </div>
        <button type="button" x-on:click="openInstallDialog" aria-haspopup="dialog" aria-controls="pwa-install-dialog"
            class="relative inline-flex min-h-8 shrink-0 items-center justify-center gap-1.5 border border-emerald-700/15 bg-emerald-600/[0.08] px-2.5 text-[0.6875rem] font-semibold text-emerald-800 transition-colors hover:bg-emerald-600/[0.13] focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 motion-reduce:transition-none dark:border-emerald-300/15 dark:bg-emerald-400/[0.08] dark:text-emerald-300 dark:hover:bg-emerald-400/[0.14]">
            <span x-show="installAvailable">{{ __('Installer') }}</span>
            <span x-show="iosInstallAvailable && !installAvailable">{{ __('Voir les étapes') }}</span>
        </button>
        <button type="button" x-on:click="dismissInstall"
            class="relative grid size-8 shrink-0 place-items-center border border-transparent text-[#64776f] transition-colors hover:border-emerald-950/10 hover:bg-emerald-950/[0.035] hover:text-emerald-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 motion-reduce:transition-none dark:text-[#a7bcb1] dark:hover:border-white/10 dark:hover:bg-white/[0.05] dark:hover:text-white"
            aria-label="{{ __('Fermer') }}">
            <flux:icon.x-mark class="size-4" aria-hidden="true" />
        </button>
    </div>

    <dialog id="pwa-install-dialog" x-ref="installDialog" x-show="installDialogOpen"
        x-on:cancel.prevent="closeInstallDialog" x-on:click.self="closeInstallDialog"
        aria-labelledby="pwa-install-title" aria-describedby="pwa-install-description" aria-modal="true"
        class="pwa-install-dialog pointer-events-auto flex max-h-[calc(100dvh-2rem)] w-[min(36rem,calc(100vw-2rem))] max-w-none flex-col overflow-hidden rounded-sm border border-emerald-950/10 bg-white p-0 text-[#173d31] shadow-[0_24px_80px_-24px_rgba(2,20,15,0.45)] backdrop:bg-[#02110d]/65 backdrop:backdrop-blur-[3px] dark:border-white/10 dark:bg-[#0b1713] dark:text-[#eaf5f1]">
        <div class="relative shrink-0 border-b border-emerald-950/[0.08] bg-[#f1f8f5] px-5 py-5 sm:px-6 sm:py-5 dark:border-white/[0.08] dark:bg-[#10221b]">
            <button type="button" x-on:click="closeInstallDialog"
                class="absolute right-4 top-4 z-10 grid size-8 place-items-center border border-emerald-950/10 text-[#64776f] transition-colors hover:bg-emerald-950/[0.04] hover:text-emerald-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 motion-reduce:transition-none dark:border-white/10 dark:text-[#a7bcb1] dark:hover:bg-white/[0.05] dark:hover:text-white"
                aria-label="{{ __('Fermer') }}">
                <flux:icon.x-mark class="size-4" aria-hidden="true" />
            </button>
            <div class="relative flex items-center gap-3 pr-10">
                <img src="{{ asset('pwa-192.png') }}" alt=""
                    class="size-11 shrink-0 border border-emerald-950/10 bg-white p-1.5 dark:border-white/10 sm:size-12">
                <div class="min-w-0">
                    <p class="text-[0.65rem] font-semibold uppercase tracking-[0.16em] text-emerald-800 dark:text-emerald-300">
                        {{ __('Votre espace GauDev, toujours à portée de main') }}
                    </p>
                    <h2 id="pwa-install-title" class="mt-1 text-xl font-semibold tracking-tight text-[#10251d] dark:text-white sm:text-2xl">
                        {{ __('Accéder plus facilement à GauDev') }}
                    </h2>
                </div>
            </div>
            <p id="pwa-install-description" class="relative mt-3 max-w-lg text-sm leading-6 text-[#526b60] dark:text-[#a7bcb1]">
                {{ __('Ajoutez GauDev à votre écran d’accueil pour retrouver rapidement vos formations, le Campus et vos ressources.') }}
            </p>
        </div>

        <div class="min-h-0 flex-1 space-y-3 overflow-y-auto p-4 sm:p-5">
            <div class="grid gap-2.5 sm:grid-cols-2">
                <div class="flex items-start gap-3 border border-emerald-950/[0.08] bg-[#f7faf8] p-3 dark:border-white/[0.08] dark:bg-white/[0.025]">
                    <span class="grid size-8 shrink-0 place-items-center border border-emerald-700/10 bg-emerald-500/[0.08] text-emerald-700 dark:border-emerald-300/10 dark:text-emerald-300">
                        <flux:icon.device-phone-mobile class="size-4" aria-hidden="true" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-zinc-900 dark:text-white">{{ __('Vos espaces en un geste') }}</p>
                        <p class="mt-1 text-xs leading-5 text-zinc-600 dark:text-zinc-400">{{ __('Ouvrez directement vos formations, la communauté et vos ressources.') }}</p>
                    </div>
                </div>
                <div class="flex items-start gap-3 border border-emerald-950/[0.08] bg-[#f7faf8] p-3 dark:border-white/[0.08] dark:bg-white/[0.025]">
                    <span class="grid size-8 shrink-0 place-items-center border border-indigo-700/10 bg-indigo-500/[0.06] text-indigo-700 dark:border-indigo-300/10 dark:text-indigo-300">
                        <flux:icon.wifi class="size-4" aria-hidden="true" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-zinc-900 dark:text-white">{{ __('Vos ressources restent proches') }}</p>
                        <p class="mt-1 text-xs leading-5 text-zinc-600 dark:text-zinc-400">{{ __('Les contenus déjà consultés peuvent rester accessibles selon votre connexion.') }}</p>
                    </div>
                </div>
            </div>

            <div x-show="installAvailable" class="border border-emerald-600/15 bg-emerald-500/[0.045] px-3.5 py-3 dark:border-emerald-400/15 dark:bg-emerald-400/[0.045]">
                <p class="text-sm font-semibold text-emerald-950 dark:text-emerald-100">
                    {{ __('Une installation guidée par votre navigateur') }}
                </p>
                <p class="mt-1 text-xs leading-5 text-emerald-900/75 dark:text-emerald-100/75">
                    {{ __('Votre navigateur affichera ensuite sa propre confirmation d’installation.') }}
                </p>
            </div>

            <div x-show="iosInstallAvailable" class="border border-indigo-600/15 bg-indigo-500/[0.04] p-3.5 dark:border-indigo-400/15 dark:bg-indigo-400/[0.04]">
                <p class="mb-3 text-sm font-semibold text-zinc-900 dark:text-white">
                    {{ __('Sur iPhone ou iPad') }}
                </p>
                <ol class="space-y-2.5 text-xs leading-5 text-zinc-700 dark:text-zinc-300">
                    <li class="flex items-start gap-2.5">
                        <span class="grid size-5 shrink-0 place-items-center border border-indigo-600/15 bg-indigo-600/[0.06] text-[10px] font-bold text-indigo-800 dark:text-indigo-200">1</span>
                        <span>{{ __('Dans Safari, appuyez sur le bouton Partager.') }}</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="grid size-5 shrink-0 place-items-center border border-indigo-600/15 bg-indigo-600/[0.06] text-[10px] font-bold text-indigo-800 dark:text-indigo-200">2</span>
                        <span>{{ __('Choisissez « Sur l’écran d’accueil ».') }}</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="grid size-5 shrink-0 place-items-center border border-indigo-600/15 bg-indigo-600/[0.06] text-[10px] font-bold text-indigo-800 dark:text-indigo-200">3</span>
                        <span>{{ __('Confirmez avec « Ajouter ».') }}</span>
                    </li>
                </ol>
            </div>

            <div x-show="installError" role="alert"
                class="border border-rose-600/20 bg-rose-50 px-3.5 py-3 text-xs leading-5 text-rose-900 dark:border-rose-400/20 dark:bg-rose-950/30 dark:text-rose-100">
                {{ __('Impossible d’ouvrir la fenêtre d’installation. Utilisez le menu de votre navigateur pour installer GauDev.') }}
            </div>

            <div x-show="!installAvailable && !iosInstallAvailable" class="border border-zinc-200 bg-zinc-50 px-3.5 py-3 text-xs leading-5 text-zinc-700 dark:border-white/10 dark:bg-white/[0.025] dark:text-zinc-300">
                {{ __('Ouvrez le menu de votre navigateur, puis choisissez « Installer l’application » ou « Ajouter à l’écran d’accueil ».') }}
            </div>
        </div>

        <div class="sticky bottom-0 flex shrink-0 flex-col-reverse gap-2 border-t border-zinc-200/80 bg-white/95 p-4 sm:flex-row sm:justify-end sm:px-5 dark:border-white/[0.08] dark:bg-[#0b1713]/95">
            <button type="button" x-on:click="closeInstallDialog"
                class="inline-flex min-h-10 w-full items-center justify-center border border-zinc-300 px-4 text-sm font-medium text-zinc-700 transition-colors hover:bg-zinc-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 motion-reduce:transition-none sm:w-auto dark:border-white/15 dark:text-zinc-200 dark:hover:bg-white/[0.045]">
                {{ __('Plus tard') }}
            </button>
            <button type="button" x-show="installAvailable" x-on:click="installApplication"
                class="inline-flex min-h-10 w-full items-center justify-center gap-2 border border-emerald-700/20 bg-emerald-600/[0.1] px-4 text-sm font-semibold text-emerald-900 transition-colors hover:bg-emerald-600/[0.16] focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 motion-reduce:transition-none sm:w-auto dark:border-emerald-300/20 dark:bg-emerald-400/[0.1] dark:text-emerald-200 dark:hover:bg-emerald-400/[0.16]">
                <flux:icon.arrow-down-tray class="size-4" aria-hidden="true" />
                {{ __('Continuer vers l’installation') }}
            </button>
            <button type="button" x-show="iosInstallAvailable" x-on:click="closeInstallDialog"
                class="inline-flex min-h-10 w-full items-center justify-center border border-emerald-700/20 bg-emerald-600/[0.1] px-4 text-sm font-semibold text-emerald-900 transition-colors hover:bg-emerald-600/[0.16] focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 motion-reduce:transition-none sm:w-auto dark:border-emerald-300/20 dark:bg-emerald-400/[0.1] dark:text-emerald-200 dark:hover:bg-emerald-400/[0.16]">
                {{ __('Compris') }}
            </button>
        </div>
    </dialog>
</div>
