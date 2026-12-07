<x-layouts::app :title="__('Suivi de mes formations')">
    @php
        $activeRegistrations = $registrations->filter(
            fn ($registration) => $registration->status === \App\Models\FormationRegistration::STATUS_APPROVED
                && in_array($registration->payment_status, [
                    \App\Models\FormationRegistration::PAYMENT_FREE,
                    \App\Models\FormationRegistration::PAYMENT_PAID,
                ], true),
        );
    @endphp

    <main class="mx-auto w-full max-w-7xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
        <header class="relative isolate overflow-hidden rounded-[2rem] border border-zinc-200 bg-white px-6 py-8 shadow-sm dark:border-zinc-800 dark:bg-zinc-900 sm:px-10 sm:py-10">
            <div class="pointer-events-none absolute -right-20 -top-28 -z-10 size-80 rounded-full bg-emerald-400/10 blur-3xl dark:bg-emerald-400/10"></div>
            <div class="flex flex-col gap-7 sm:flex-row sm:items-end sm:justify-between">
                <div class="max-w-2xl">
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-emerald-700 dark:text-emerald-400">{{ __('Espace apprenant') }}</p>
                    <h1 class="mt-3 text-3xl font-semibold tracking-tight text-zinc-950 dark:text-white sm:text-4xl">{{ __('Mes formations') }}</h1>
                    <p class="mt-3 max-w-xl text-base leading-7 text-zinc-600 dark:text-zinc-400">
                        {{ __('Retrouvez vos inscriptions, votre accès aux cours et votre avancement dans un seul espace.') }}
                    </p>
                </div>

                <a href="{{ route('formations.index') }}" wire:navigate
                    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-emerald-700 px-5 py-3 text-sm font-semibold text-white transition hover:bg-emerald-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 dark:bg-emerald-500 dark:text-zinc-950 dark:hover:bg-emerald-400">
                    {{ __('Découvrir les formations') }}
                    <flux:icon.arrow-up-right class="size-4" />
                </a>
            </div>

            <div class="mt-8 grid gap-3 sm:grid-cols-2">
                <div class="rounded-2xl border border-zinc-200/80 bg-zinc-50/80 p-4 dark:border-zinc-800 dark:bg-zinc-950/60">
                    <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Inscriptions') }}</p>
                    <p class="mt-1 text-2xl font-semibold tabular-nums text-zinc-950 dark:text-white">{{ $registrations->count() }}</p>
                </div>
                <div class="rounded-2xl border border-emerald-200/80 bg-emerald-50/70 p-4 dark:border-emerald-900/70 dark:bg-emerald-950/30">
                    <p class="text-sm text-emerald-800 dark:text-emerald-300">{{ __('Accès aux cours actif') }}</p>
                    <p class="mt-1 text-2xl font-semibold tabular-nums text-emerald-950 dark:text-emerald-100">{{ $activeRegistrations->count() }}</p>
                </div>
            </div>
        </header>

        @if ($registrations->isEmpty())
            <section class="mt-8 rounded-[2rem] border border-dashed border-zinc-300 bg-zinc-50/70 px-6 py-16 text-center dark:border-zinc-700 dark:bg-zinc-900/60">
                <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300" aria-hidden="true">
                    <flux:icon.academic-cap class="size-7" />
                </span>
                <h2 class="mt-5 text-xl font-semibold text-zinc-950 dark:text-white">{{ __('Votre parcours commence ici') }}</h2>
                <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-zinc-600 dark:text-zinc-400">
                    {{ __('Vous n’avez pas encore d’inscription. Parcourez le catalogue pour trouver la formation qui vous convient.') }}
                </p>
                <a href="{{ route('formations.index') }}" wire:navigate
                    class="mt-6 inline-flex min-h-11 items-center justify-center rounded-xl bg-emerald-700 px-5 py-3 text-sm font-semibold text-white transition hover:bg-emerald-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 dark:bg-emerald-500 dark:text-zinc-950 dark:hover:bg-emerald-400">
                    {{ __('Parcourir le catalogue') }}
                </a>
            </section>
        @else
            <section class="mt-8" aria-labelledby="registrations-heading">
                <div class="mb-5 flex items-end justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-zinc-500 dark:text-zinc-400">{{ __('Votre parcours') }}</p>
                        <h2 id="registrations-heading" class="mt-2 text-xl font-semibold text-zinc-950 dark:text-white">{{ __('Vos inscriptions') }}</h2>
                    </div>
                    <span class="rounded-full border border-zinc-200 bg-white px-3 py-1.5 text-xs font-medium text-zinc-600 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-300">
                        {{ $registrations->count() }} {{ $registrations->count() > 1 ? 'formations' : 'formation' }}
                    </span>
                </div>

                <div class="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($registrations as $registration)
                        @php
                            $formation = $registration->formation;
                            $statusConfig = match ($registration->status) {
                                'approved' => ['label' => 'Approuvée', 'classes' => 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-300'],
                                'pending' => ['label' => 'En attente', 'classes' => 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-900 dark:bg-amber-950/50 dark:text-amber-300'],
                                'waitlisted' => ['label' => 'Liste d’attente', 'classes' => 'border-sky-200 bg-sky-50 text-sky-800 dark:border-sky-900 dark:bg-sky-950/50 dark:text-sky-300'],
                                'rejected' => ['label' => 'Refusée', 'classes' => 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-900 dark:bg-rose-950/50 dark:text-rose-300'],
                                'cancelled' => ['label' => 'Annulée', 'classes' => 'border-zinc-200 bg-zinc-100 text-zinc-700 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-300'],
                                default => ['label' => ucfirst($registration->status), 'classes' => 'border-zinc-200 bg-zinc-100 text-zinc-700 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-300'],
                            };
                            $paymentConfig = match ($registration->payment_status) {
                                'paid' => ['label' => 'Payée', 'classes' => 'text-emerald-800 dark:text-emerald-300'],
                                'free' => ['label' => 'Gratuite', 'classes' => 'text-zinc-600 dark:text-zinc-300'],
                                'pending' => ['label' => 'Paiement en attente', 'classes' => 'text-amber-800 dark:text-amber-300'],
                                'failed' => ['label' => 'Paiement échoué', 'classes' => 'text-rose-800 dark:text-rose-300'],
                                'refunded' => ['label' => 'Remboursée', 'classes' => 'text-zinc-600 dark:text-zinc-300'],
                                default => ['label' => ucfirst($registration->payment_status), 'classes' => 'text-zinc-600 dark:text-zinc-300'],
                            };
                            $canAccess = $registration->status === 'approved'
                                && in_array($registration->payment_status, ['free', 'paid'], true);
                            $moduleCount = (int) ($formation?->active_modules_count ?? 0);
                            $completedModuleCount = (int) ($formation?->completed_modules_count ?? 0);
                            $progress = $moduleCount > 0
                                ? min(100, (int) round(($completedModuleCount / $moduleCount) * 100))
                                : 0;
                        @endphp

                        <article class="group flex min-w-0 flex-col overflow-hidden rounded-3xl border border-zinc-200 bg-white shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-emerald-300 hover:shadow-lg hover:shadow-emerald-950/5 dark:border-zinc-800 dark:bg-zinc-900 dark:hover:border-emerald-900">
                            <div class="relative aspect-[16/8] overflow-hidden bg-zinc-100 dark:bg-zinc-800">
                                @if ($formation?->thumb_url)
                                    <img src="{{ $formation->thumb_url }}" alt="{{ $formation->localized('title') }}" loading="lazy" decoding="async"
                                        class="size-full object-cover transition duration-500 group-hover:scale-[1.03]">
                                @else
                                    <div class="flex size-full items-center justify-center bg-[radial-gradient(ellipse_at_top_right,_rgba(16,185,129,0.18),_transparent_60%)] text-emerald-700 dark:text-emerald-300">
                                        <flux:icon.academic-cap class="size-10" />
                                    </div>
                                @endif
                                <div class="absolute inset-x-0 bottom-0 h-20 bg-gradient-to-t from-zinc-950/45 to-transparent" aria-hidden="true"></div>
                                <span class="absolute bottom-3 left-4 text-xs font-medium text-white">
                                    Inscrit·e le {{ $registration->created_at?->translatedFormat('j F Y') }}
                                </span>
                            </div>

                            <div class="flex flex-1 flex-col p-5 sm:p-6">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-semibold {{ $statusConfig['classes'] }}">{{ $statusConfig['label'] }}</span>
                                    <span class="text-xs font-medium {{ $paymentConfig['classes'] }}">{{ $paymentConfig['label'] }}</span>
                                </div>

                                @if ($formation)
                                    <h3 class="mt-4 line-clamp-2 text-lg font-semibold leading-6 text-zinc-950 dark:text-white">{{ $formation->localized('title') }}</h3>
                                    <p class="mt-2 line-clamp-2 min-h-10 text-sm leading-5 text-zinc-600 dark:text-zinc-400">
                                        {{ $formation->localizedPlainText('excerpt', 110) ?: $formation->localizedPlainText('content', 110) ?: __('Retrouvez les ressources et les étapes de cette formation.') }}
                                    </p>
                                @else
                                    <h3 class="mt-4 text-lg font-semibold text-zinc-950 dark:text-white">{{ __('Formation indisponible') }}</h3>
                                    <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Cette formation n’est plus proposée dans le catalogue.') }}</p>
                                @endif

                                @if ($canAccess && $moduleCount > 0)
                                    <div class="mt-5 rounded-2xl bg-zinc-50 p-4 dark:bg-zinc-950/70">
                                        <div class="flex items-center justify-between gap-3 text-sm">
                                            <span class="font-medium text-zinc-700 dark:text-zinc-300">{{ __('Progression du cours') }}</span>
                                            <span class="font-semibold tabular-nums text-zinc-950 dark:text-white">{{ $progress }}%</span>
                                        </div>
                                        <div class="mt-3 h-2 overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-800" role="progressbar" aria-label="Progression de {{ $formation->localized('title') }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $progress }}">
                                            <div class="h-full rounded-full bg-gradient-to-r from-emerald-600 to-teal-400 transition-[width] duration-500" style="width: {{ $progress }}%"></div>
                                        </div>
                                        <p class="mt-2 text-xs text-zinc-500 dark:text-zinc-400">{{ $completedModuleCount }} sur {{ $moduleCount }} modules terminés</p>
                                        @if ($registration->certificate)
                                            <a href="{{ route('formations.certificates.show', $registration->certificate->certificate_number) }}" wire:navigate
                                                class="mt-3 inline-flex items-center gap-2 text-sm font-semibold text-emerald-800 underline decoration-emerald-400 underline-offset-4 hover:text-emerald-600 dark:text-emerald-300 dark:hover:text-emerald-200">
                                                {{ __('Consulter mon certificat') }}
                                                <flux:icon.arrow-up-right class="size-4" />
                                            </a>
                                        @endif
                                    </div>
                                @elseif ($canAccess)
                                    <p class="mt-5 rounded-2xl bg-emerald-50 px-4 py-3 text-sm text-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200">{{ __('Votre accès est actif. Les ressources du cours sont disponibles.') }}</p>
                                @else
                                    <p class="mt-5 rounded-2xl bg-amber-50 px-4 py-3 text-sm leading-5 text-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                                        {{ $registration->status === 'approved' ? 'Votre accès sera activé dès confirmation du paiement.' : 'Votre inscription doit être approuvée avant l’accès au cours.' }}
                                    </p>
                                @endif

                                <div class="mt-auto pt-5">
                                    @if ($canAccess && $formation)
                                        <a href="{{ route('formations.show', $formation) }}" wire:navigate
                                            class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-zinc-950 px-4 py-3 text-sm font-semibold text-white transition hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 dark:bg-white dark:text-zinc-950 dark:hover:bg-emerald-300">
                                            {{ __('Continuer la formation') }}
                                            <flux:icon.arrow-right class="size-4" />
                                        </a>
                                    @else
                                        <span class="inline-flex min-h-11 w-full items-center justify-center rounded-xl border border-zinc-200 px-4 py-3 text-sm font-medium text-zinc-500 dark:border-zinc-800 dark:text-zinc-400" aria-disabled="true">
                                            {{ __('Accès en attente') }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    </main>
</x-layouts::app>
