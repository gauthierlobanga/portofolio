<div>
@if ($visible)
    <aside
        role="region"
        aria-label="{{ __('Suggestion de sécurité') }}"
        class="fixed inset-x-4 bottom-4 z-[120] mx-auto max-w-2xl"
        wire:key="passkey-enrollment-prompt"
    >
        <section class="relative overflow-hidden rounded-2xl border border-emerald-900/10 bg-white shadow-[0_20px_70px_-24px_rgba(8,40,27,0.38)] dark:border-emerald-100/10 dark:bg-[#0d1a15]">
            <div aria-hidden="true" class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_88%_10%,rgba(16,185,129,0.11),transparent_42%)]"></div>
            <div class="relative grid gap-5 p-5 sm:grid-cols-[minmax(0,1fr)_10rem] sm:items-center sm:p-6">
                <div class="min-w-0">
                    <div class="mb-3 inline-flex items-center gap-2 text-[11px] font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">
                        <span class="grid size-7 place-items-center rounded-lg bg-emerald-50 dark:bg-emerald-400/10">
                            <x-lucide-shield-check class="size-4" aria-hidden="true" />
                        </span>
                        {{ __('Un accès plus simple et sûr') }}
                    </div>
                    <h2 class="font-heading text-lg font-semibold tracking-tight text-[#14231c] dark:text-white sm:text-xl">
                        {{ __('Ajoutez une clé d’accès à votre compte') }}
                    </h2>
                    <p class="mt-2 max-w-xl text-sm leading-6 text-[#5c7067] dark:text-zinc-300">
                        {{ __('Connectez-vous avec votre empreinte, votre visage ou le verrouillage de votre appareil. Votre clé reste protégée sur votre appareil.') }}
                    </p>
                    <p class="mt-2 text-xs leading-5 text-[#718178] dark:text-zinc-400">
                        {{ __('Facultatif · votre clé sera proposée lors de vos prochaines connexions.') }}
                    </p>

                    @if ($showEnrollmentForm)
                        <div class="mt-4 space-y-2.5">
                            <x-passkey-registration :expanded="true" />
                            <button
                                type="button"
                                wire:click="dismiss"
                                class="inline-flex min-h-10 items-center justify-center rounded-xl px-3 py-2 text-sm font-medium text-[#60736a] transition hover:bg-emerald-50 hover:text-[#14231c] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:text-zinc-300 dark:hover:bg-white/[0.06] dark:hover:text-white"
                            >
                                {{ __('Plus tard') }}
                            </button>
                        </div>
                    @else
                        <div class="mt-4 flex flex-wrap items-center gap-2.5">
                            <button
                                type="button"
                                wire:click="beginEnrollment"
                                class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:bg-emerald-400 dark:text-[#062014] dark:hover:bg-emerald-300 dark:focus-visible:ring-offset-[#0d1a15]"
                            >
                                {{ __('Créer ma clé d’accès') }}
                                <x-lucide-arrow-right class="size-4" aria-hidden="true" />
                            </button>
                            <button
                                type="button"
                                wire:click="dismiss"
                                class="inline-flex min-h-10 items-center justify-center rounded-xl px-3 py-2 text-sm font-medium text-[#60736a] transition hover:bg-emerald-50 hover:text-[#14231c] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:text-zinc-300 dark:hover:bg-white/[0.06] dark:hover:text-white"
                            >
                                {{ __('Plus tard') }}
                            </button>
                        </div>
                    @endif
                </div>

                <div class="hidden justify-self-center sm:block">
                    <svg viewBox="0 0 180 150" class="h-auto w-36" fill="none" role="img" aria-labelledby="passkey-prompt-illustration-title">
                        <title id="passkey-prompt-illustration-title">{{ __('Illustration d’une clé d’accès protégée') }}</title>
                        <circle cx="90" cy="75" r="65" fill="currentColor" class="text-emerald-50 dark:text-emerald-400/[0.07]" />
                        <rect x="47" y="28" width="84" height="96" rx="13" fill="currentColor" class="text-white dark:text-[#14251e]" stroke="#a7f3d0" stroke-width="1.5" />
                        <rect x="56" y="39" width="66" height="7" rx="3.5" fill="currentColor" class="text-emerald-100 dark:text-emerald-900/70" />
                        <path d="M73 77a17 17 0 1 1 34 0v8H73v-8Z" fill="currentColor" class="text-emerald-100 dark:text-emerald-900/70" stroke="#059669" stroke-width="2" />
                        <rect x="68" y="82" width="44" height="31" rx="8" fill="currentColor" class="text-emerald-600 dark:text-emerald-400" />
                        <circle cx="90" cy="96" r="4" fill="currentColor" class="text-white dark:text-[#052116]" />
                        <path d="M90 99v6" stroke="currentColor" class="text-white dark:text-[#052116]" stroke-width="2.5" stroke-linecap="round" />
                        <circle cx="137" cy="39" r="12" fill="currentColor" class="text-white dark:text-[#14251e]" stroke="#34d399" stroke-width="1.5" />
                        <path d="m132 39 3.5 3.5L142 36" stroke="#059669" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                        <circle cx="39" cy="104" r="4" fill="#10b981" />
                        <circle cx="144" cy="112" r="3" fill="#a7f3d0" />
                    </svg>
                </div>
            </div>
        </section>
    </aside>
@endif
</div>
