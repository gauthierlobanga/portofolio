<div>
    @if ($visible)
        <div
            x-data="{
                focusFirst() {
                    this.$nextTick(() => this.$refs.passkeyDialog.querySelector('button:not([disabled])')?.focus());
                },
                trapFocus(event) {
                    const controls = [...this.$refs.passkeyDialog.querySelectorAll('button:not([disabled]), a[href], input:not([disabled])')]
                        .filter((control) => control.offsetParent !== null);
                    const first = controls[0];
                    const last = controls[controls.length - 1];

                    if (event.shiftKey && document.activeElement === first) {
                        event.preventDefault();
                        last?.focus();
                    } else if (!event.shiftKey && document.activeElement === last) {
                        event.preventDefault();
                        first?.focus();
                    }
                },
            }"
            x-init="focusFirst()"
            x-effect="$wire.stage; $wire.showEnrollmentForm; $nextTick(() => $refs.passkeyDialog.querySelector('button:not([disabled])')?.focus())"
            x-on:keydown.escape.window="$wire.closePrompt()"
            x-on:keydown.tab="trapFocus($event)"
            class="fixed inset-0 z-[120] grid place-items-center overflow-y-auto bg-slate-950/55 p-3 backdrop-blur-sm sm:p-6"
            role="dialog"
            aria-modal="true"
            aria-labelledby="passkey-dialog-title"
            wire:key="passkey-enrollment-prompt"
        >
            <section
                x-ref="passkeyDialog"
                tabindex="-1"
                class="w-full max-w-4xl overflow-hidden rounded-[1.35rem] border border-emerald-950/10 bg-white text-[#14231c] shadow-[0_28px_90px_-28px_rgba(3,20,13,0.55)] outline-none dark:border-emerald-100/10 dark:bg-[#0b1914] dark:text-zinc-100"
            >
                <div class="grid lg:grid-cols-[minmax(0,0.88fr)_minmax(0,1.12fr)]">
                    <aside class="relative flex min-h-52 flex-col justify-between overflow-hidden border-b border-emerald-900/10 bg-[#edf7f2] p-5 sm:p-8 lg:min-h-[34rem] lg:border-b-0 lg:border-r dark:border-emerald-100/10 dark:bg-[#08150f]">
                        <div aria-hidden="true" class="pointer-events-none absolute -right-24 -top-24 size-72 rounded-full border border-emerald-700/10 dark:border-emerald-200/10"></div>
                        <div aria-hidden="true" class="pointer-events-none absolute -right-12 -top-12 size-48 rounded-full border border-emerald-700/10 dark:border-emerald-200/10"></div>

                        <div class="relative z-10 flex items-center justify-between gap-3">
                            <span class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-[0.14em] text-emerald-900 dark:text-emerald-200">
                                <span class="grid size-8 place-items-center rounded-lg bg-white text-emerald-700 shadow-sm dark:bg-white/[0.06] dark:text-emerald-300">
                                    <x-lucide-shield-check class="size-4" aria-hidden="true" />
                                </span>
                                GauDev · sécurité
                            </span>
                            <span class="hidden items-center gap-1.5 rounded-full border border-emerald-800/10 bg-white/70 px-2.5 py-1 text-[11px] font-medium text-emerald-900/70 sm:inline-flex dark:border-white/10 dark:bg-white/[0.04] dark:text-emerald-100/70">
                                @if ($stage === 'done')
                                    <x-lucide-check class="size-3.5" aria-hidden="true" />
                                    {{ __('Terminé') }}
                                @elseif ($stage === 'later')
                                    <x-lucide-clock-3 class="size-3.5" aria-hidden="true" />
                                    {{ __('À votre rythme') }}
                                @else
                                    {{ $showEnrollmentForm ? __('Étape 2 sur 3') : __('Étape 1 sur 3') }}
                                @endif
                            </span>
                        </div>

                        <div class="relative mx-auto my-2 grid w-full max-w-[17rem] place-items-center sm:max-w-[19rem] lg:my-auto">
                            <svg viewBox="0 0 320 300" class="h-auto w-full" fill="none" role="img" aria-labelledby="passkey-illustration-title">
                                <title id="passkey-illustration-title">{{ __('Une clé d’accès protégée par votre appareil') }}</title>
                                <circle cx="160" cy="150" r="112" fill="currentColor" class="text-emerald-900/[0.04] dark:text-emerald-300/[0.07]" />
                                <circle cx="160" cy="150" r="132" stroke="currentColor" stroke-dasharray="3 9" class="text-emerald-700/15 dark:text-emerald-200/15" />
                                <rect x="105" y="49" width="110" height="195" rx="22" fill="currentColor" class="text-white dark:text-[#10251b]" stroke="currentColor" stroke-width="2" />
                                <rect x="145" y="60" width="30" height="5" rx="2.5" fill="currentColor" class="text-emerald-900/15 dark:text-emerald-100/20" />
                                <rect x="119" y="79" width="82" height="145" rx="13" fill="currentColor" class="text-emerald-50 dark:text-[#0a1912]" />
                                <path d="M140 147v-13a20 20 0 0 1 40 0v13" stroke="currentColor" stroke-width="5" stroke-linecap="round" class="text-emerald-700 dark:text-emerald-300" />
                                <rect x="133" y="143" width="54" height="42" rx="12" fill="currentColor" class="text-emerald-700 dark:text-emerald-400" />
                                <circle cx="160" cy="159" r="4" fill="currentColor" class="text-white dark:text-[#062014]" />
                                <path d="M160 163v8" stroke="currentColor" stroke-width="3" stroke-linecap="round" class="text-white dark:text-[#062014]" />
                                <rect x="197" y="176" width="70" height="56" rx="15" fill="currentColor" class="text-white dark:text-[#10251b]" stroke="currentColor" stroke-width="2" />
                                <path d="M217 204a10 10 0 1 1 20 0v4h-20v-4Z" fill="currentColor" class="text-emerald-100 dark:text-emerald-900/70" stroke="currentColor" stroke-width="2" />
                                <rect x="213" y="206" width="28" height="17" rx="5" fill="currentColor" class="text-emerald-600 dark:text-emerald-400" />
                                <path d="m219 214 4 4 9-9" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="text-white dark:text-[#062014]" />
                                <circle cx="75" cy="95" r="7" fill="currentColor" class="text-emerald-500" />
                                <circle cx="251" cy="89" r="5" fill="currentColor" class="text-emerald-700/50 dark:text-emerald-200/50" />
                                <path d="m68 205 7-7 7 7-7 7-7-7Z" fill="currentColor" class="text-emerald-500/70" />
                            </svg>
                        </div>

                        <div class="relative z-10 hidden border-t border-emerald-900/10 pt-4 text-xs leading-5 text-emerald-950/65 sm:block dark:border-emerald-100/10 dark:text-emerald-50/65">
                            <p class="font-semibold text-emerald-950 dark:text-emerald-100">{{ __('Votre biométrie reste sur votre appareil.') }}</p>
                            <p class="mt-1">{{ __('GauDev reçoit uniquement une preuve cryptographique, jamais votre empreinte ni votre visage.') }}</p>
                        </div>
                    </aside>

                    <div class="flex min-w-0 flex-col justify-center p-5 sm:p-8 lg:p-10">
                        @if ($stage === 'done')
                            <span class="mb-5 grid size-12 place-items-center rounded-xl bg-emerald-50 text-emerald-700 dark:bg-emerald-400/10 dark:text-emerald-300">
                                <x-lucide-circle-check class="size-6" aria-hidden="true" />
                            </span>
                            <p class="mb-2 text-xs font-semibold uppercase tracking-[0.15em] text-emerald-700 dark:text-emerald-300">{{ __('Passkey créée') }}</p>
                            <h2 id="passkey-dialog-title" class="font-heading text-2xl font-semibold leading-tight tracking-tight text-[#14231c] dark:text-white sm:text-[1.75rem]">
                                {{ __('Tout est prêt') }}
                            </h2>
                            <p class="mt-3 max-w-lg text-sm leading-6 text-[#5c7067] dark:text-zinc-300">
                                {{ __('À votre prochaine connexion, choisissez « Se connecter avec une passkey ». Vous pourrez gérer vos clés dans Paramètres, puis Sécurité.') }}
                            </p>
                            <button type="button" wire:click="dismiss" class="mt-7 inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-emerald-700 px-5 text-sm font-semibold text-white transition hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:bg-emerald-400 dark:text-[#062014] dark:hover:bg-emerald-300 dark:focus-visible:ring-offset-[#0b1914] sm:w-fit">
                                {{ __('Continuer vers mon espace') }}
                                <x-lucide-arrow-right class="size-4" aria-hidden="true" />
                            </button>
                        @elseif ($stage === 'later')
                            <span class="mb-5 grid size-12 place-items-center rounded-xl bg-emerald-50 text-emerald-700 dark:bg-emerald-400/10 dark:text-emerald-300">
                                <x-lucide-clock-3 class="size-6" aria-hidden="true" />
                            </span>
                            <p class="mb-2 text-xs font-semibold uppercase tracking-[0.15em] text-emerald-700 dark:text-emerald-300">{{ __('Configuration reportée') }}</p>
                            <h2 id="passkey-dialog-title" class="font-heading text-2xl font-semibold leading-tight tracking-tight text-[#14231c] dark:text-white sm:text-[1.75rem]">
                                {{ __('Pas de souci') }}
                            </h2>
                            <p class="mt-3 max-w-lg text-sm leading-6 text-[#5c7067] dark:text-zinc-300">
                                {{ __('Vous pourrez ajouter une passkey à tout moment dans Paramètres, puis Sécurité. Votre compte reste accessible avec votre mode de connexion actuel.') }}
                            </p>
                            <button type="button" wire:click="dismiss" class="mt-7 inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-emerald-700 px-5 text-sm font-semibold text-white transition hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:bg-emerald-400 dark:text-[#062014] dark:hover:bg-emerald-300 dark:focus-visible:ring-offset-[#0b1914] sm:w-fit">
                                {{ __('Accéder à mon espace') }}
                                <x-lucide-arrow-right class="size-4" aria-hidden="true" />
                            </button>
                        @elseif ($stage === 'error')
                            <span class="mb-5 grid size-12 place-items-center rounded-xl bg-amber-50 text-amber-700 dark:bg-amber-400/10 dark:text-amber-300">
                                <x-lucide-circle-alert class="size-6" aria-hidden="true" />
                            </span>
                            <p class="mb-2 text-xs font-semibold uppercase tracking-[0.15em] text-amber-700 dark:text-amber-300">{{ __('Aucune passkey enregistrée') }}</p>
                            <h2 id="passkey-dialog-title" class="font-heading text-2xl font-semibold leading-tight tracking-tight text-[#14231c] dark:text-white sm:text-[1.75rem]">
                                {{ __('La création a été interrompue') }}
                            </h2>
                            <p class="mt-3 max-w-lg text-sm leading-6 text-[#5c7067] dark:text-zinc-300">
                                {{ __('La fenêtre de sécurité a été annulée ou n’a pas abouti. Votre compte reste accessible comme avant.') }}
                            </p>
                            <div class="mt-7 flex flex-col gap-2 sm:flex-row">
                                <button type="button" wire:click="beginEnrollment" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-emerald-700 px-5 text-sm font-semibold text-white transition hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:bg-emerald-400 dark:text-[#062014] dark:hover:bg-emerald-300 dark:focus-visible:ring-offset-[#0b1914]">
                                    <x-lucide-rotate-ccw class="size-4" aria-hidden="true" />
                                    {{ __('Réessayer') }}
                                </button>
                                <button type="button" wire:click="continueWithoutPasskey" class="inline-flex min-h-12 items-center justify-center rounded-xl border border-emerald-900/10 px-5 text-sm font-semibold text-[#52675d] transition hover:bg-emerald-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:border-white/10 dark:text-zinc-300 dark:hover:bg-white/[0.05]">
                                    {{ __('Plus tard') }}
                                </button>
                            </div>
                        @elseif ($showEnrollmentForm)
                            <span class="mb-5 grid size-12 place-items-center rounded-xl bg-emerald-50 text-emerald-700 dark:bg-emerald-400/10 dark:text-emerald-300">
                                <x-lucide-key-round class="size-6" aria-hidden="true" />
                            </span>
                            <p class="mb-2 text-xs font-semibold uppercase tracking-[0.15em] text-emerald-700 dark:text-emerald-300">{{ __('Étape 2 sur 3') }}</p>
                            <h2 id="passkey-dialog-title" class="font-heading text-2xl font-semibold leading-tight tracking-tight text-[#14231c] dark:text-white sm:text-[1.75rem]">
                                {{ __('Donnez un nom à votre passkey') }}
                            </h2>
                            <p class="mt-3 text-sm leading-6 text-[#5c7067] dark:text-zinc-300">
                                {{ __('Choisissez un nom simple pour reconnaître l’appareil dans vos paramètres. Votre navigateur ouvrira ensuite sa fenêtre de sécurité.') }}
                            </p>
                            <div class="mt-6">
                                <x-passkey-registration :expanded="true" :onboarding="true" />
                            </div>
                            <button type="button" wire:click="continueWithoutPasskey" class="mt-3 inline-flex min-h-10 items-center justify-center rounded-xl px-3 text-sm font-medium text-[#60736a] transition hover:bg-emerald-50 hover:text-[#14231c] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:text-zinc-300 dark:hover:bg-white/[0.06] dark:hover:text-white">
                                {{ __('Plus tard') }}
                            </button>
                        @else
                            <span class="mb-5 grid size-12 place-items-center rounded-xl bg-emerald-50 text-emerald-700 dark:bg-emerald-400/10 dark:text-emerald-300">
                                <x-lucide-fingerprint class="size-6" aria-hidden="true" />
                            </span>
                            <p class="mb-2 text-xs font-semibold uppercase tracking-[0.15em] text-emerald-700 dark:text-emerald-300">{{ __('Sécurité du compte') }}</p>
                            <h2 id="passkey-dialog-title" class="font-heading text-2xl font-semibold leading-tight tracking-tight text-[#14231c] dark:text-white sm:text-[1.75rem]">
                                {{ __('Connectez-vous sans mot de passe') }}
                            </h2>
                            <p class="mt-3 max-w-lg text-sm leading-6 text-[#5c7067] dark:text-zinc-300">
                                {{ __('Créez une passkey pour vos prochaines connexions. Utilisez l’empreinte, le visage ou le verrouillage de votre appareil.') }}
                            </p>

                            <ul class="mt-6 divide-y divide-emerald-900/10 border-y border-emerald-900/10 dark:divide-white/[0.08] dark:border-white/[0.08]">
                                <li class="flex gap-3 py-3.5">
                                    <x-lucide-shield-check class="mt-0.5 size-5 shrink-0 text-emerald-700 dark:text-emerald-300" aria-hidden="true" />
                                    <span class="text-sm leading-5"><strong class="block font-semibold text-[#14231c] dark:text-white">{{ __('Résiste au hameçonnage') }}</strong><span class="text-[#60736a] dark:text-zinc-400">{{ __('La passkey ne fonctionne que sur le site GauDev.') }}</span></span>
                                </li>
                                <li class="flex gap-3 py-3.5">
                                    <x-lucide-fingerprint class="mt-0.5 size-5 shrink-0 text-emerald-700 dark:text-emerald-300" aria-hidden="true" />
                                    <span class="text-sm leading-5"><strong class="block font-semibold text-[#14231c] dark:text-white">{{ __('Biométrie privée') }}</strong><span class="text-[#60736a] dark:text-zinc-400">{{ __('Votre empreinte et votre visage ne sont jamais transmis à GauDev.') }}</span></span>
                                </li>
                            </ul>

                            <div class="mt-6 flex flex-col gap-2 sm:flex-row">
                                <button type="button" wire:click="beginEnrollment" class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-emerald-700 px-5 text-sm font-semibold text-white transition hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:bg-emerald-400 dark:text-[#062014] dark:hover:bg-emerald-300 dark:focus-visible:ring-offset-[#0b1914] sm:w-auto">
                                    <x-lucide-key-round class="size-4" aria-hidden="true" />
                                    {{ __('Créer ma passkey') }}
                                </button>
                                <button type="button" wire:click="continueWithoutPasskey" class="inline-flex min-h-12 w-full items-center justify-center rounded-xl border border-emerald-900/10 px-5 text-sm font-semibold text-[#52675d] transition hover:bg-emerald-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:border-white/10 dark:text-zinc-300 dark:hover:bg-white/[0.05] sm:w-auto">
                                    {{ __('Plus tard') }}
                                </button>
                            </div>
                            <p class="mt-4 text-xs leading-5 text-[#718178] dark:text-zinc-400">
                                {{ __('Facultatif · vous pourrez aussi configurer une clé d’accès plus tard dans Paramètres, puis Sécurité.') }}
                            </p>
                        @endif
                    </div>
                </div>
            </section>
        </div>
    @endif
</div>
