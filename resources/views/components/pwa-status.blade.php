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

    <div x-show="installAvailable || iosInstallAvailable"
        x-transition:enter="transition-[opacity,transform] duration-300 ease-out motion-reduce:duration-0"
        x-transition:enter-start="translate-y-2 scale-[0.98] opacity-0"
        x-transition:enter-end="translate-y-0 scale-100 opacity-100"
        x-transition:leave="transition-[opacity,transform] duration-200 ease-in motion-reduce:duration-0"
        x-transition:leave-start="translate-y-0 scale-100 opacity-100"
        x-transition:leave-end="translate-y-1 scale-[0.98] opacity-0"
        class="pointer-events-auto group relative isolate flex w-full items-center gap-3 overflow-hidden rounded-[1.125rem] border border-emerald-950/[0.08] bg-white/95 p-3 text-[#173d31] shadow-[0_16px_44px_-18px_rgba(2,44,34,0.32)] ring-1 ring-white/70 backdrop-blur-xl transition-[border-color,box-shadow,transform] duration-300 hover:-translate-y-0.5 hover:border-emerald-600/20 hover:shadow-[0_20px_48px_-18px_rgba(2,44,34,0.36)] motion-reduce:transition-none motion-reduce:hover:translate-y-0 dark:border-white/10 dark:bg-[#10221b]/95 dark:text-[#eaf5f1] dark:ring-white/[0.04]"
        role="status" aria-live="polite">
        <span aria-hidden="true"
            class="pointer-events-none absolute -right-10 -top-14 size-36 rounded-full bg-emerald-400/10 blur-2xl"></span>
        <img src="{{ asset('pwa-192.png') }}" alt=""
            class="relative size-11 shrink-0 rounded-xl border border-emerald-950/10 bg-white p-1 shadow-md ring-1 ring-black/[0.04] transition-transform duration-300 group-hover:scale-[1.03] motion-reduce:transition-none dark:border-white/10">
        <div class="relative min-w-0 flex-1">
            <p class="text-sm font-bold leading-5 tracking-tight">{{ __('Application GauDev') }}</p>
            <p x-show="installAvailable" class="mt-0.5 text-xs leading-5 text-[#64776f] dark:text-[#a7bcb1]">
                {{ __('Accès rapide depuis l’écran d’accueil.') }}
            </p>
            <p x-show="iosInstallAvailable" class="mt-0.5 text-xs leading-5 text-[#64776f] dark:text-[#a7bcb1]">
                {{ __('Suivez les étapes pour l’ajouter à votre écran d’accueil.') }}
            </p>
        </div>
        <button type="button" x-on:click="openInstallDialog" aria-haspopup="dialog"
            class="relative inline-flex min-h-10 shrink-0 items-center justify-center gap-2 rounded-xl bg-emerald-700 px-3.5 text-xs font-bold text-white shadow-sm shadow-emerald-950/15 transition-[background-color,box-shadow,transform] duration-200 hover:-translate-y-0.5 hover:bg-emerald-800 hover:shadow-md focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 active:translate-y-0 active:scale-[0.98] motion-reduce:transition-none motion-reduce:hover:translate-y-0 dark:bg-emerald-500 dark:text-[#062118] dark:hover:bg-emerald-400">
            <span x-show="installAvailable">{{ __('Installer') }}</span>
            <span x-show="iosInstallAvailable">{{ __('Voir les étapes') }}</span>
        </button>
        <button type="button" x-on:click="dismissInstall"
            class="relative grid size-9 shrink-0 place-items-center rounded-full bg-emerald-950/[0.03] text-[#64776f] ring-1 ring-emerald-950/[0.06] transition-[background-color,color,transform] duration-200 hover:rotate-90 hover:bg-emerald-50 hover:text-emerald-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 motion-reduce:transition-none motion-reduce:hover:rotate-0 dark:bg-white/[0.04] dark:text-[#a7bcb1] dark:ring-white/[0.08] dark:hover:bg-white/[0.09] dark:hover:text-white"
            aria-label="{{ __('Fermer') }}">
            <flux:icon.x-mark class="size-4" aria-hidden="true" />
        </button>
    </div>

    <dialog x-ref="installDialog" x-show="installDialogOpen"
        x-on:cancel.prevent="closeInstallDialog" x-on:click.self="closeInstallDialog"
        aria-labelledby="pwa-install-title" aria-describedby="pwa-install-description" aria-modal="true"
        class="pwa-install-dialog pointer-events-auto flex max-h-[calc(100dvh-2rem)] w-[min(36rem,calc(100vw-2rem))] max-w-none flex-col overflow-hidden rounded-[1.5rem] border border-emerald-950/10 bg-white p-0 text-[#173d31] shadow-2xl ring-1 ring-white/70 backdrop:bg-[#02110d]/70 backdrop:backdrop-blur-sm dark:border-white/10 dark:bg-[#0b1713] dark:text-[#eaf5f1] dark:ring-white/[0.04]">
        <div class="relative isolate shrink-0 overflow-hidden bg-gradient-to-br from-emerald-800 via-teal-800 to-indigo-900 px-5 py-5 text-white sm:px-7 sm:py-6 dark:from-[#102b22] dark:via-[#113c3a] dark:to-indigo-950">
            <div aria-hidden="true" class="absolute -right-10 -top-20 size-56 rounded-full border border-white/15"></div>
            <div aria-hidden="true" class="absolute -bottom-28 right-16 size-48 rounded-full bg-cyan-300/20 blur-3xl"></div>
            <button type="button" x-on:click="closeInstallDialog"
                class="absolute right-4 top-4 z-10 grid size-9 place-items-center rounded-full bg-white/10 text-white ring-1 ring-white/15 transition hover:rotate-90 hover:bg-white/20 focus:outline-none focus-visible:ring-2 focus-visible:ring-white motion-reduce:transition-none motion-reduce:hover:rotate-0"
                aria-label="{{ __('Fermer') }}">
                <flux:icon.x-mark class="size-4" aria-hidden="true" />
            </button>
            <div class="relative flex items-center gap-4">
                <img src="{{ asset('pwa-192.png') }}" alt=""
                    class="size-12 shrink-0 rounded-xl border border-white/25 bg-white p-1.5 shadow-lg sm:size-14">
                <div class="min-w-0">
                    <p class="text-[0.65rem] font-semibold uppercase tracking-[0.18em] text-emerald-100">
                        {{ __('Application GauDev') }}
                    </p>
                    <h2 id="pwa-install-title" class="mt-1 text-xl font-bold tracking-tight sm:text-[1.65rem]">
                        {{ __('Installer GauDev') }}
                    </h2>
                </div>
            </div>
            <p id="pwa-install-description" class="relative mt-4 max-w-lg text-sm leading-6 text-white/85">
                {{ __('Retrouvez GauDev dans une fenêtre dédiée, depuis votre écran d’accueil.') }}
            </p>
        </div>

        <div class="min-h-0 flex-1 space-y-4 overflow-y-auto p-4 sm:p-6">
            <div class="grid gap-2.5 sm:grid-cols-2">
                <div class="flex items-start gap-3 rounded-xl border border-emerald-950/[0.07] bg-[#f7faf8] p-3.5 dark:border-white/[0.08] dark:bg-white/[0.035]">
                    <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-emerald-500/10 text-emerald-700 ring-1 ring-emerald-700/10 dark:text-emerald-300 dark:ring-emerald-300/10">
                        <flux:icon.device-phone-mobile class="size-4" aria-hidden="true" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-zinc-900 dark:text-white">{{ __('Un accès direct') }}</p>
                        <p class="mt-1 text-xs leading-5 text-zinc-600 dark:text-zinc-400">{{ __('Retrouvez vos formations, le campus et vos ressources depuis l’écran d’accueil.') }}</p>
                    </div>
                </div>
                <div class="flex items-start gap-3 rounded-xl border border-emerald-950/[0.07] bg-[#f7faf8] p-3.5 dark:border-white/[0.08] dark:bg-white/[0.035]">
                    <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-indigo-500/10 text-indigo-700 ring-1 ring-indigo-700/10 dark:text-indigo-300 dark:ring-indigo-300/10">
                        <flux:icon.wifi class="size-4" aria-hidden="true" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-zinc-900 dark:text-white">{{ __('Un mode hors ligne utile') }}</p>
                        <p class="mt-1 text-xs leading-5 text-zinc-600 dark:text-zinc-400">{{ __('Certaines pages déjà mises en cache restent accessibles hors ligne.') }}</p>
                    </div>
                </div>
            </div>

            <div x-show="installAvailable" class="rounded-2xl border border-emerald-600/15 bg-emerald-500/[0.06] px-4 py-3 dark:border-emerald-400/15 dark:bg-emerald-400/[0.07]">
                <p class="text-sm font-semibold text-emerald-950 dark:text-emerald-100">
                    {{ __('Une installation guidée par votre navigateur') }}
                </p>
                <p class="mt-1 text-xs leading-5 text-emerald-900/75 dark:text-emerald-100/75">
                    {{ __('Votre navigateur affichera ensuite sa propre confirmation d’installation.') }}
                </p>
            </div>

            <div x-show="iosInstallAvailable" class="rounded-2xl border border-indigo-600/15 bg-indigo-500/[0.05] p-4 dark:border-indigo-400/15 dark:bg-indigo-400/[0.06]">
                <p class="mb-3 text-sm font-semibold text-zinc-900 dark:text-white">
                    {{ __('Sur iPhone ou iPad') }}
                </p>
                <ol class="space-y-2.5 text-xs leading-5 text-zinc-700 dark:text-zinc-300">
                    <li class="flex items-start gap-2.5">
                        <span class="grid size-5 shrink-0 place-items-center rounded-full bg-indigo-600/10 text-[10px] font-bold text-indigo-800 dark:text-indigo-200">1</span>
                        <span>{{ __('Dans Safari, appuyez sur le bouton Partager.') }}</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="grid size-5 shrink-0 place-items-center rounded-full bg-indigo-600/10 text-[10px] font-bold text-indigo-800 dark:text-indigo-200">2</span>
                        <span>{{ __('Choisissez « Sur l’écran d’accueil ».') }}</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="grid size-5 shrink-0 place-items-center rounded-full bg-indigo-600/10 text-[10px] font-bold text-indigo-800 dark:text-indigo-200">3</span>
                        <span>{{ __('Confirmez avec « Ajouter ».') }}</span>
                    </li>
                </ol>
            </div>

            <div x-show="installError" role="alert"
                class="rounded-xl border border-rose-600/20 bg-rose-50 px-4 py-3 text-xs leading-5 text-rose-900 dark:border-rose-400/20 dark:bg-rose-950/30 dark:text-rose-100">
                {{ __('Impossible d’ouvrir la fenêtre d’installation. Utilisez le menu de votre navigateur pour installer GauDev.') }}
            </div>

            <div x-show="!installAvailable && !iosInstallAvailable" class="rounded-2xl border border-zinc-200 bg-zinc-50 px-4 py-3 text-xs leading-5 text-zinc-700 dark:border-white/10 dark:bg-white/[0.04] dark:text-zinc-300">
                {{ __('Pour installer GauDev, ouvrez le menu de votre navigateur et choisissez « Installer l’application » ou « Ajouter à l’écran d’accueil ».') }}
            </div>
        </div>

        <div class="sticky bottom-0 flex shrink-0 flex-col-reverse gap-2 border-t border-zinc-200/80 bg-white/95 p-4 backdrop-blur-xl sm:flex-row sm:justify-end sm:px-7 dark:border-white/[0.08] dark:bg-[#0b1713]/95">
            <button type="button" x-on:click="closeInstallDialog"
                class="inline-flex min-h-11 w-full items-center justify-center rounded-xl border border-zinc-300 px-5 text-sm font-semibold text-zinc-700 transition hover:bg-zinc-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 motion-reduce:transition-none sm:w-auto dark:border-white/15 dark:text-zinc-200 dark:hover:bg-white/[0.06]">
                {{ __('Plus tard') }}
            </button>
            <button type="button" x-show="installAvailable" x-on:click="installApplication"
                class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-emerald-700 px-5 text-sm font-semibold text-white shadow-sm shadow-emerald-950/15 transition-[background-color,box-shadow,transform] duration-200 hover:-translate-y-0.5 hover:bg-emerald-800 hover:shadow-md focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 active:translate-y-0 motion-reduce:transition-none motion-reduce:hover:translate-y-0 sm:w-auto dark:bg-emerald-500 dark:text-[#062118] dark:hover:bg-emerald-400">
                <flux:icon.arrow-down-tray class="size-4" aria-hidden="true" />
                {{ __('Continuer vers l’installation') }}
            </button>
            <button type="button" x-show="iosInstallAvailable" x-on:click="closeInstallDialog"
                class="inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-emerald-700 px-5 text-sm font-semibold text-white transition hover:bg-emerald-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 motion-reduce:transition-none sm:w-auto dark:bg-emerald-500 dark:text-[#062118] dark:hover:bg-emerald-400">
                {{ __('Compris') }}
            </button>
        </div>
    </dialog>
</div>
