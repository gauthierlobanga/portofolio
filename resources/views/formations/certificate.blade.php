<x-layouts::main title="{{ __('Certificat de formation') }}">
    <style>
        @page {
            size: A4 landscape;
            margin: 0;
        }

        @media print {

            html,
            body {
                background: #fff !important;
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }

            header:not(.certificate-header),
            nav,
            .site-footer,
            .certificate-toolbar,
            .certificate-note {
                display: none !important;
            }
        }
    </style>

    @php
        $certificateModules = $certificate->formation?->modules ?? collect();
        $downloadLightUrl = route('formations.certificates.download', [
            'certificate' => $certificate->certificate_number,
        ]);
        $downloadDarkUrl = route('formations.certificates.download', [
            'certificate' => $certificate->certificate_number,
            'theme' => 'dark',
        ]);
        $applicationHost = parse_url(config('app.url'), PHP_URL_HOST) ?: config('app.name', 'Gaudev');
        $trainerName = $certificate->formation?->user?->name ?: __('Direction GauDev');
        $issuedFormatted = $certificate->issued_at?->translatedFormat('d/m/Y') ?: now()->translatedFormat('d/m/Y');
        $startedFormatted = $certificate->registration?->created_at?->format('d/m/Y') ?: $issuedFormatted;
        $deliveryLabel = $certificate->formation?->delivery_mode_label ?: __('En ligne');
        $durationLabel = $certificate->formation?->duration ?: __('Parcours complet');
        $formationLevel = $certificate->formation?->niveau ? __($certificate->formation->niveau) : __('Professionnel');
        $shortCode = strtoupper(substr($certificate->certificate_number, 0, 12));
    @endphp

    <main class="mx-auto w-full min-w-0 max-w-7xl overflow-x-clip px-3 py-6 sm:px-6 sm:py-8 lg:px-8 print:max-w-none print:px-0 print:py-0"
        x-data="{ activeSheet: @js(in_array(request('sheet'), ['classic', 'emerald', 'dark', 'transcript'], true) ? request('sheet') : 'classic') }">

        {{-- Toolbar & Sélecteur de suite certificat --}}
        <section
            class="certificate-toolbar mb-6 space-y-4 rounded-2xl border border-[#dce9e4] bg-white p-4 shadow-sm dark:border-[#1a332c] dark:bg-[#0c1815] sm:p-5">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-emerald-800 dark:text-emerald-300">
                        {{ __('Suite Officielle & Vérification') }}</p>
                    <h1 class="mt-1 text-lg font-semibold text-[#0b1a16] dark:text-[#e8f2ef]">
                        {{ __('Certificat de formation') }} · <span
                            class="font-mono text-sm text-emerald-700 dark:text-emerald-400">{{ $certificate->certificate_number }}</span>
                    </h1>
                    <p class="mt-1 text-sm text-[#587068] dark:text-[#a6b9b1]">
                        {{ __('Choisissez le modèle visuel ou consultez le relevé détaillé des résultats et compétences.') }}
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ $verificationUrl }}" wire:navigate
                        class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xl border border-emerald-500/30 bg-emerald-50 px-3.5 py-2 text-xs font-semibold text-emerald-800 transition hover:bg-emerald-100 dark:border-emerald-500/30 dark:bg-emerald-950/50 dark:text-emerald-300">
                        <flux:icon.shield-check class="size-4" /> {{ __('Page de vérification') }}
                    </a>
                    <a href="{{ $downloadLightUrl }}" download
                        class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xl bg-emerald-800 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-700 dark:bg-emerald-500 dark:text-[#050d0b] dark:hover:bg-emerald-400">
                        <flux:icon.arrow-down-tray class="size-4" /> {{ __('PDF clair') }}
                    </a>
                    <a href="{{ $downloadDarkUrl }}" download
                        class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xl border border-[#b7d1c7] px-4 py-2 text-sm font-semibold text-[#24483b] transition hover:border-emerald-700 hover:bg-emerald-50 dark:border-[#315447] dark:text-[#c8ded5] dark:hover:border-emerald-400 dark:hover:bg-[#10231c]">
                        <flux:icon.moon class="size-4" /> {{ __('PDF sombre') }}
                    </a>
                    <button type="button" x-on:click="window.print()"
                        class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xl border border-[#dce9e4] px-4 py-2 text-sm font-semibold text-[#405e54] transition hover:bg-[#f4faf8] dark:border-[#203a32] dark:text-[#b8c9c2] dark:hover:bg-[#12201b]">
                        <flux:icon.printer class="size-4" /> {{ __('Imprimer') }}
                    </button>
                </div>
            </div>

            {{-- Onglets des 4 documents de la suite --}}
            <div class="flex flex-nowrap gap-2 overflow-x-auto border-t border-[#e5eee9] pt-4 pb-1 sm:flex-wrap sm:overflow-visible sm:pb-0 dark:border-[#1a332c]" role="tablist"
                aria-label="{{ __('Modèles de certificat et annexe') }}">
                @foreach ([['id' => 'classic', 'label' => __('Classique officiel'), 'icon' => 'document-check'], ['id' => 'emerald', 'label' => __('Moderne émeraude'), 'icon' => 'sparkles'], ['id' => 'dark', 'label' => __('Édition sombre'), 'icon' => 'moon'], ['id' => 'transcript', 'label' => __('Relevé de résultats & compétences'), 'icon' => 'table-cells']] as $tab)
                    <button type="button" role="tab" x-on:click="activeSheet = '{{ $tab['id'] }}'"
                        x-bind:aria-selected="(activeSheet === '{{ $tab['id'] }}').toString()"
                        x-bind:class="activeSheet === '{{ $tab['id'] }}'
                            ?
                            'border-emerald-600 bg-emerald-600 text-white shadow-xs dark:border-emerald-400 dark:bg-emerald-400 dark:text-zinc-950' :
                            'border-[#dce9e4] bg-[#f7fbf9] text-[#405e54] hover:border-emerald-400 dark:border-[#1a332c] dark:bg-[#08120e] dark:text-[#a6b9b1]'"
                        class="inline-flex min-h-9 shrink-0 items-center gap-2 whitespace-nowrap rounded-xl border px-3.5 py-1.5 text-xs font-semibold transition">
                        <flux:icon :name="$tab['icon']" class="size-3.5" />
                        <span>{{ $tab['label'] }}</span>
                    </button>
                @endforeach
            </div>
        </section>

        @if (!$isValid)
            <flux:callout variant="danger" icon="x-circle" class="mb-4 print:hidden" :heading="__('Certificat non valide')">
                <flux:callout.text>
                    @if ($certificate->revoked_at)
                        {{ __('Ce certificat a été révoqué le :date.', ['date' => $certificate->revoked_at?->translatedFormat('j F Y')]) }}
                    @else
                        {{ __('Ce certificat n’est plus valide car l’inscription associée n’est plus active ou son paiement n’est plus confirmé.') }}
                    @endif
                </flux:callout.text>
            </flux:callout>
        @endif

        {{-- 1. CLASSIQUE OFFICIEL (Maquette 384d4a3e) --}}
        <article x-show="activeSheet === 'classic'" x-cloak
            class="relative mx-auto flex w-full flex-col justify-between overflow-hidden rounded-2xl border border-[#cfe0d9] bg-white p-5 text-[#0b1a16] shadow-xl shadow-emerald-950/5 sm:p-10 lg:min-h-[680px] lg:p-12 print:min-h-[210mm] print:w-[297mm] print:rounded-none print:shadow-none">
            <div aria-hidden="true"
                class="pointer-events-none absolute inset-x-0 top-0 h-1.5 bg-gradient-to-r from-emerald-500 via-teal-400 to-emerald-600">
            </div>

            {{-- En-tête officiel --}}
            <header class="certificate-header flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <span
                        class="grid size-11 place-items-center rounded-xl bg-zinc-950 text-lg font-black text-white">G</span>
                    <div>
                        <p class="text-base font-bold text-zinc-950">{{ config('app.name', 'GauDev') }}</p>
                        <p class="text-xs text-zinc-500">{{ __('Organisme de formation en informatique') }}</p>
                    </div>
                </div>
                <span
                    class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3.5 py-1.5 text-xs font-semibold text-emerald-800">
                    <flux:icon.check-circle class="size-4" />
                    {{ $isValid ? __('Certificat vérifiable en ligne') : __('Statut suspendu') }}
                </span>
            </header>

            {{-- Corps principal + Sceau & QR colonne droite --}}
            <div class="my-auto grid items-center gap-8 py-8 lg:grid-cols-[minmax(0,1fr)_15rem]">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.2em] text-emerald-700">
                        {{ __('Certificat de formation professionnelle') }}</p>
                    <p class="mt-4 text-sm text-zinc-600">
                        {{ __(':app certifie que', ['app' => config('app.name', 'GauDev')]) }}</p>
                    <h2 class="mt-1 break-words text-3xl font-extrabold tracking-tight text-zinc-950 sm:text-5xl">
                        {{ $certificate->user->name }}</h2>
                    <p class="mt-4 text-sm text-zinc-600">{{ __('a suivi et validé avec succès la formation') }}</p>
                    <h3 class="mt-1 break-words text-2xl font-bold text-emerald-700 sm:text-3xl">
                        {{ $certificate->formation->title }}</h3>
                    <p class="mt-2 text-xs text-zinc-500">
                        {{ __('Formation professionnelle (:mode) · du :start au :end', ['mode' => $deliveryLabel, 'start' => $startedFormatted, 'end' => $issuedFormatted]) }}
                    </p>

                    <div class="mt-8 grid grid-cols-1 gap-4 border-t border-zinc-200 pt-5 sm:flex sm:flex-wrap sm:gap-8">
                        <div>
                            <p class="text-[11px] font-medium text-zinc-500">{{ __('Durée') }}</p>
                            <p class="mt-0.5 text-base font-bold text-zinc-950">{{ $durationLabel }}</p>
                        </div>
                        <div class="sm:border-l sm:border-zinc-200 sm:pl-8">
                            <p class="text-[11px] font-medium text-zinc-500">{{ __('Résultat final') }}</p>
                            <p class="mt-0.5 text-base font-bold tabular-nums text-zinc-950">
                                {{ number_format($finalScore, 0) }} %</p>
                        </div>
                        <div class="sm:border-l sm:border-zinc-200 sm:pl-8">
                            <p class="text-[11px] font-medium text-zinc-500">{{ __('Mention') }}</p>
                            <p class="mt-0.5 text-base font-bold text-emerald-700">{{ $mention }}</p>
                        </div>
                    </div>
                </div>

                {{-- Cachet VALIDÉ + QR Code --}}
                <div class="flex flex-col items-center border-zinc-200 text-center lg:border-l lg:pl-8">
                    <svg viewBox="0 0 120 120" class="size-28" role="img" aria-label="{{ __('Cachet Validé') }}">
                        <circle cx="60" cy="60" r="54" fill="#ecfdf5" stroke="#10b981" stroke-width="2" />
                        <circle cx="60" cy="60" r="46" fill="none" stroke="#10b981" stroke-width="2"
                            stroke-dasharray="3 4" />
                        <path d="M44 58 L54 68 L76 46" fill="none" stroke="#059669" stroke-width="5"
                            stroke-linecap="round" stroke-linejoin="round" />
                        <text x="60" y="90" text-anchor="middle" fill="#065f46" font-size="10" font-weight="800"
                            letter-spacing="1.8">{{ $isValid ? 'VALIDÉ' : 'SUSPENDU' }}</text>
                    </svg>
                    <img src="{{ $downloadQrCode }}" alt="{{ __('QR code de téléchargement') }}"
                        class="mt-5 size-24 rounded-xl border border-zinc-200 bg-white p-1.5 shadow-xs">
                    <p class="mt-2 text-[11px] text-zinc-500">{{ __('Scannez pour vérifier') }}</p>
                    <p class="mt-1 font-mono text-[10px] font-semibold text-zinc-700">N° {{ $shortCode }}</p>
                </div>
            </div>

            {{-- Signatures & Pied légal --}}
            <footer
                class="certificate-footer flex flex-col justify-between gap-6 border-t border-zinc-200 pt-5 sm:flex-row sm:items-end">
                <div class="flex flex-wrap gap-10">
                    <div>
                        <p class="font-serif text-lg italic text-zinc-800">{{ $trainerName }}</p>
                        <div class="mt-1 w-40 border-t border-zinc-300 pt-1">
                            <p class="text-xs font-bold text-zinc-950">{{ $trainerName }}</p>
                            <p class="text-[11px] text-zinc-500">{{ __('Formateur') }}</p>
                        </div>
                    </div>
                    <div>
                        <p class="font-serif text-lg italic text-zinc-800">Gauthier Lobanga</p>
                        <div class="mt-1 w-40 border-t border-zinc-300 pt-1">
                            <p class="text-xs font-bold text-zinc-950">{{ __('Direction GauDev') }}</p>
                            <p class="text-[11px] text-zinc-500">{{ __('N-xotech') }}</p>
                        </div>
                    </div>
                </div>
                <div class="max-w-xs text-left text-[10px] leading-4 text-zinc-500 sm:text-right">
                    <p>{{ __('Délivré le :date · Authentification sur :host/verification', ['date' => $issuedFormatted, 'host' => $applicationHost]) }}
                    </p>
                    <p class="mt-1">
                        {{ __('Attestation de réussite professionnelle — ID :id', ['id' => $certificate->certificate_number]) }}
                    </p>
                </div>
            </footer>
        </article>

        {{-- 2. MODERNE ÉMERAUDE (Maquette 27c00f8f) --}}
        <article x-show="activeSheet === 'emerald'" x-cloak
            class="relative mx-auto grid w-full overflow-hidden rounded-2xl border border-[#cfe0d9] bg-white text-[#0b1a16] shadow-xl lg:min-h-[680px] lg:grid-cols-[31%_minmax(0,1fr)] print:min-h-[210mm] print:w-[297mm] print:grid-cols-[31%_minmax(0,1fr)] print:rounded-none print:shadow-none">
            <aside class="relative flex flex-col justify-between overflow-hidden bg-[#064e3b] p-7 text-white sm:p-9">
                <div aria-hidden="true"
                    class="pointer-events-none absolute -right-12 -top-12 size-44 rounded-full border-[20px] border-emerald-400/20">
                </div>
                <div aria-hidden="true"
                    class="pointer-events-none absolute -bottom-16 -left-10 size-52 rounded-full bg-emerald-400/20">
                </div>

                <div class="relative flex items-center gap-3">
                    <span
                        class="grid size-9 place-items-center rounded-xl bg-emerald-500 font-black text-white">G</span>
                    <span class="text-lg font-bold tracking-tight">{{ config('app.name', 'GauDev') }}</span>
                </div>

                <div class="relative my-10 flex items-center gap-4">
                    <div class="size-16 rotate-6 rounded-2xl bg-lime-300 shadow-lg"></div>
                    <div class="size-16 rounded-full border-[7px] border-emerald-200/80"></div>
                </div>

                <div class="relative space-y-2">
                    <p class="font-mono text-[10px] font-bold uppercase tracking-[0.2em] text-emerald-200">
                        {{ __('Formation professionnelle') }}</p>
                    <p class="text-base font-bold leading-6 text-white">
                        {{ __('Des compétences concrètes, validées par l’évaluation.') }}
                    </p>
                </div>
            </aside>

            <section class="relative flex flex-col justify-between p-7 sm:p-11">
                <div
                    class="hidden size-20 place-items-center rounded-full border-2 border-emerald-500 bg-white shadow-lg lg:grid lg:absolute lg:-left-10 lg:top-1/2 lg:-translate-y-1/2">
                    <div
                        class="grid size-16 place-items-center rounded-full border border-dashed border-emerald-500 text-center">
                        <flux:icon.check class="size-6 text-emerald-600" />
                        <span
                            class="text-[8px] font-extrabold uppercase tracking-wider text-emerald-700">{{ __('VALIDÉ') }}</span>
                    </div>
                </div>

                <div class="lg:pl-6">
                    <p class="font-mono text-xs font-bold uppercase tracking-[0.18em] text-emerald-700">
                        {{ __('Certificat professionnel') }}</p>
                    <h2 class="mt-2 break-words text-3xl font-extrabold tracking-tight text-zinc-950 sm:text-4xl">
                        {{ $certificate->formation->title }}</h2>
                    <p class="mt-1.5 text-sm text-zinc-500">
                        {{ __('Formation professionnelle (:mode) · :duration', ['mode' => $deliveryLabel, 'duration' => $durationLabel]) }}
                    </p>

                    <p class="mt-7 text-xs font-medium text-zinc-500">{{ __('Décerné à') }}</p>
                    <h3 class="mt-1 break-words text-3xl font-bold text-zinc-950">{{ $certificate->user->name }}</h3>
                    <p class="mt-3 max-w-xl text-sm leading-6 text-zinc-600">
                        {{ __('a validé l’ensemble des modules, des évaluations pratiques et l’examen final de cette formation dispensée par :app, avec un résultat de :score %.', ['app' => config('app.name', 'GauDev'), 'score' => number_format($finalScore, 0)]) }}
                    </p>

                    @if ($validatedSkills->isNotEmpty() || $certificateModules->isNotEmpty())
                        <div class="mt-7">
                            <p class="font-mono text-[10px] font-bold uppercase tracking-[0.16em] text-zinc-500">
                                {{ __('Compétences validées') }}</p>
                            <div class="mt-2.5 flex flex-wrap gap-2">
                                @foreach ($validatedSkills->isNotEmpty() ? $validatedSkills->pluck('title') : $certificateModules->take(6)->pluck('title') as $tag)
                                    <span
                                        class="rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-900">{{ $tag }}</span>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                <footer
                    class="mt-10 flex flex-wrap items-end justify-between gap-6 border-t border-zinc-200 pt-5 lg:pl-6">
                    <div>
                        <p class="font-serif text-lg italic text-zinc-800">{{ $trainerName }}</p>
                        <div class="mt-1 w-44 border-t border-zinc-300 pt-1">
                            <p class="text-xs font-bold text-zinc-950">{{ $trainerName }}</p>
                            <p class="text-[11px] text-zinc-500">{{ __('Formateur') }} ·
                                {{ config('app.name', 'GauDev') }}</p>
                        </div>
                    </div>
                    <div class="flex items-end gap-4">
                        <div class="text-right font-mono text-[10px] leading-5 text-zinc-500">
                            <p>N° {{ $shortCode }}</p>
                            <p>{{ __('Délivré le :date', ['date' => $issuedFormatted]) }}</p>
                            <a href="{{ $verificationUrl }}"
                                class="font-semibold text-emerald-700 hover:underline">{{ $applicationHost }}/verification</a>
                        </div>
                        <img src="{{ $downloadQrCode }}" alt="{{ __('QR code certificat') }}"
                            class="size-16 rounded-lg border border-zinc-200 p-1">
                    </div>
                </footer>
            </section>
        </article>

        {{-- 3. ÉDITION SOMBRE NUMÉRIQUE (Maquette 59170d54) --}}
        <article x-show="activeSheet === 'dark'" x-cloak
            class="relative mx-auto grid min-h-[680px] w-full overflow-hidden rounded-2xl border border-emerald-500/25 bg-[#06110d] text-white shadow-2xl lg:grid-cols-[29%_minmax(0,1fr)] print:min-h-[210mm] print:w-[297mm] print:grid-cols-[29%_minmax(0,1fr)] print:rounded-none">
            <div aria-hidden="true"
                class="pointer-events-none absolute -right-24 -top-24 size-96 rounded-full bg-emerald-500/15 blur-3xl">
            </div>

            <aside
                class="flex flex-col items-center justify-center border-b border-white/10 p-8 text-center lg:border-b-0 lg:border-r">
                <div class="relative grid size-44 place-items-center">
                    <svg viewBox="0 0 180 180" class="size-full">
                        <polygon points="90,8 164,50 164,130 90,172 16,130 16,50" fill="#071a13" stroke="#10b981"
                            stroke-width="2" />
                        <polygon points="90,22 152,58 152,122 90,158 28,122 28,58" fill="none" stroke="#10b981"
                            stroke-opacity="0.35" stroke-dasharray="3 3" />
                    </svg>
                    <div class="absolute inset-0 flex flex-col items-center justify-center">
                        <span class="text-5xl font-black tracking-tight text-white">G<span
                                class="text-emerald-400">.</span></span>
                        <span
                            class="mt-2 font-mono text-[10px] font-bold uppercase tracking-[0.22em] text-emerald-300">{{ $isValid ? 'CERTIFIÉ' : 'INVALIDE' }}</span>
                    </div>
                </div>
                <p class="mt-5 text-[11px] text-zinc-400">{{ __('Niveau') }}</p>
                <p class="mt-0.5 text-sm font-bold text-white">{{ $formationLevel }}</p>
            </aside>

            <section class="relative flex flex-col justify-between p-7 sm:p-11">
                <header class="flex flex-wrap items-center justify-between gap-4">
                    <div class="flex items-center gap-2.5">
                        <span
                            class="grid size-8 place-items-center rounded-lg bg-emerald-500 font-black text-zinc-950">G</span>
                        <span class="text-base font-bold">{{ config('app.name', 'GauDev') }}</span>
                    </div>
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full border border-emerald-500/40 bg-emerald-500/10 px-3.5 py-1 text-xs font-semibold text-emerald-300">
                        <flux:icon.check-circle class="size-4" />
                        {{ __('Certificat numérique vérifiable') }}
                    </span>
                </header>

                <div class="my-auto py-8">
                    <p class="font-mono text-xs font-semibold uppercase tracking-[0.2em] text-emerald-400">
                        {{ __('Certificat de formation professionnelle') }}</p>
                    <p class="mt-3 text-xs text-zinc-400">
                        {{ __(':app atteste que', ['app' => config('app.name', 'GauDev')]) }}</p>
                    <h2 class="mt-1 break-words text-3xl font-extrabold tracking-tight text-white sm:text-5xl">
                        {{ $certificate->user->name }}</h2>
                    <p class="mt-3 text-sm text-zinc-300">{{ __('a validé avec succès la formation') }}</p>
                    <h3 class="mt-1 break-words text-2xl font-bold text-emerald-400">
                        {{ $certificate->formation->title }}</h3>

                    @if ($validatedSkills->isNotEmpty() || $certificateModules->isNotEmpty())
                        <div class="mt-6 flex flex-wrap gap-2">
                            @foreach ($validatedSkills->isNotEmpty() ? $validatedSkills->pluck('title') : $certificateModules->take(6)->pluck('title') as $tag)
                                <span
                                    class="rounded-full border border-white/15 bg-white/5 px-3 py-1 text-xs font-medium text-zinc-200">{{ $tag }}</span>
                            @endforeach
                        </div>
                    @endif
                </div>

                <footer class="space-y-4">
                    <div class="flex flex-wrap items-end justify-between gap-4">
                        <div class="grid flex-1 gap-3 sm:grid-cols-3">
                            <div class="rounded-xl border border-white/10 bg-white/[0.03] p-3.5">
                                <p class="text-[10px] text-zinc-400">{{ __('Délivré le') }}</p>
                                <p class="mt-1 font-mono text-sm font-bold text-white">{{ $issuedFormatted }}</p>
                            </div>
                            <div class="rounded-xl border border-white/10 bg-white/[0.03] p-3.5">
                                <p class="text-[10px] text-zinc-400">{{ __('Durée · Résultat') }}</p>
                                <p class="mt-1 font-mono text-sm font-bold text-white">{{ $durationLabel }} ·
                                    {{ number_format($finalScore, 0) }} %</p>
                            </div>
                            <div class="rounded-xl border border-white/10 bg-white/[0.03] p-3.5">
                                <p class="text-[10px] text-zinc-400">{{ __('Validité') }}</p>
                                <p class="mt-1 font-mono text-sm font-bold text-emerald-300">
                                    {{ $isValid ? __('Illimitée · Authentique') : __('Révoqué') }}</p>
                            </div>
                        </div>
                        <img src="{{ $downloadQrCode }}" alt="{{ __('QR code de vérification') }}"
                            class="size-20 shrink-0 rounded-xl bg-white p-1.5">
                    </div>
                    <p class="font-mono text-[10px] text-zinc-400">
                        {{ __('Vérifier l’authenticité :') }} <a href="{{ $verificationUrl }}"
                            class="text-emerald-400 hover:underline">{{ $applicationHost }}/verification</a> · N°
                        {{ $certificate->certificate_number }}
                    </p>
                </footer>
            </section>
        </article>

        {{-- 4. RELEVÉ DE RÉSULTATS ET DE COMPÉTENCES — ANNEXE (Maquette 82654e1a) --}}
        <article x-show="activeSheet === 'transcript'" x-cloak
            class="relative mx-auto w-full max-w-4xl overflow-hidden rounded-2xl border border-[#cfe0d9] bg-white p-6 text-[#0b1a16] shadow-xl sm:p-10 print:max-w-none print:rounded-none print:shadow-none">
            <div aria-hidden="true"
                class="pointer-events-none absolute inset-x-0 top-0 h-1.5 bg-gradient-to-r from-emerald-600 via-teal-400 to-emerald-500">
            </div>

            <header class="flex flex-wrap items-start justify-between gap-4">
                <div class="flex items-center gap-3">
                    <span class="grid size-10 place-items-center rounded-xl bg-zinc-950 font-black text-white">G</span>
                    <div>
                        <p class="text-sm font-bold text-zinc-950">{{ config('app.name', 'GauDev') }}</p>
                        <p class="text-xs text-zinc-500">{{ __('Organisme de formation en informatique') }}</p>
                    </div>
                </div>
                <div class="text-right">
                    <p class="font-mono text-[10px] uppercase tracking-[0.16em] text-zinc-500">
                        {{ __('Annexe au certificat') }}</p>
                    <p class="mt-0.5 font-mono text-sm font-bold text-zinc-950">N° {{ $shortCode }}</p>
                </div>
            </header>

            <div class="mt-7">
                <h2 class="text-2xl font-extrabold tracking-tight text-zinc-950 sm:text-3xl">
                    {{ __('Relevé de résultats et de compétences') }}</h2>
                <p class="mt-1 text-sm text-zinc-500">
                    {{ __('Détail du parcours suivi à :app.', ['app' => config('app.name', 'GauDev')]) }}</p>
            </div>

            <dl class="mt-6 grid gap-4 rounded-2xl border border-zinc-200 p-4 text-xs sm:grid-cols-4">
                <div>
                    <dt class="text-zinc-500">{{ __('Titulaire') }}</dt>
                    <dd class="mt-1 font-bold text-zinc-950">{{ $certificate->user->name }}</dd>
                </div>
                <div>
                    <dt class="text-zinc-500">{{ __('Formation') }}</dt>
                    <dd class="mt-1 font-bold text-zinc-950">{{ $certificate->formation->title }}</dd>
                </div>
                <div>
                    <dt class="text-zinc-500">{{ __('Période') }}</dt>
                    <dd class="mt-1 font-bold tabular-nums text-zinc-950">{{ $startedFormatted }} –
                        {{ $issuedFormatted }}</dd>
                </div>
                <div>
                    <dt class="text-zinc-500">{{ __('Mode') }}</dt>
                    <dd class="mt-1 font-bold text-zinc-950">{{ $deliveryLabel }}</dd>
                </div>
            </dl>

            {{-- Tableau détaillé des modules --}}
            <div class="mt-6 overflow-x-auto rounded-2xl border border-zinc-200">
                <table class="w-full border-collapse text-left text-xs sm:text-sm">
                    <thead class="bg-[#f4f8f6] font-mono text-[10px] uppercase tracking-wider text-zinc-600">
                        <tr>
                            <th class="px-4 py-3">{{ __('N°') }}</th>
                            <th class="px-4 py-3">{{ __('Module') }}</th>
                            <th class="px-4 py-3">{{ __('Évaluation') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Résultat') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200">
                        @forelse ($transcriptRows as $row)
                            <tr>
                                <td class="px-4 py-3 font-mono text-zinc-500">{{ $row['number'] }}</td>
                                <td class="px-4 py-3 font-medium text-zinc-950">{{ $row['title'] }}</td>
                                <td class="px-4 py-3 text-zinc-600">{{ $row['evaluation'] }}</td>
                                <td class="px-4 py-3 text-right font-mono font-semibold tabular-nums text-zinc-950">
                                    {{ $row['score'] !== null ? number_format($row['score'], 0) . ' %' : __('Validé') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-4 text-center text-zinc-500">
                                    {{ __('Modules validés selon le référentiel de la formation.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="border-t-2 border-zinc-200 bg-[#f7fbf9] font-bold">
                        <tr>
                            <td class="px-4 py-3"></td>
                            <td class="px-4 py-3 text-zinc-950">{{ __('Total & synthèse globale') }}</td>
                            <td class="px-4 py-3 text-xs font-medium text-zinc-500">{{ $durationLabel }}</td>
                            <td class="px-4 py-3 text-right font-mono text-emerald-700">
                                {{ number_format($finalScore, 0) }} %</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="mt-6 grid gap-3 sm:grid-cols-3">
                <div class="rounded-2xl border border-zinc-200 bg-[#f7fbf9] p-4">
                    <p class="text-xs text-zinc-500">{{ __('Résultat final') }}</p>
                    <p class="mt-1 text-xl font-extrabold tabular-nums text-emerald-700">
                        {{ number_format($finalScore, 0) }} %</p>
                </div>
                <div class="rounded-2xl border border-zinc-200 bg-[#f7fbf9] p-4">
                    <p class="text-xs text-zinc-500">{{ __('Mention') }}</p>
                    <p class="mt-1 text-xl font-extrabold text-emerald-700">{{ $mention }}</p>
                </div>
                <div class="rounded-2xl border border-zinc-200 bg-[#f7fbf9] p-4">
                    <p class="text-xs text-zinc-500">{{ __('Seuil de réussite') }}</p>
                    <p class="mt-1 text-xl font-extrabold tabular-nums text-emerald-700">{{ $passingThreshold }} %
                    </p>
                </div>
            </div>

            @if ($validatedSkills->isNotEmpty() || $certificateModules->isNotEmpty())
                <div class="mt-7">
                    <p class="font-mono text-[10px] font-bold uppercase tracking-[0.16em] text-zinc-600">
                        {{ __('Compétences validées') }}</p>
                    <div class="mt-2.5 flex flex-wrap gap-2">
                        @foreach ($validatedSkills->isNotEmpty() ? $validatedSkills->pluck('title') : $certificateModules->take(8)->pluck('title') as $skillTag)
                            <span
                                class="rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-900">{{ $skillTag }}</span>
                        @endforeach
                    </div>
                </div>
            @endif

            <footer class="mt-8 flex flex-wrap items-end justify-between gap-6 border-t border-zinc-200 pt-5">
                <div class="flex items-center gap-3">
                    <img src="{{ $downloadQrCode }}" alt="{{ __('QR vérification') }}"
                        class="size-16 rounded-lg border border-zinc-200 p-1">
                    <div class="text-xs leading-5 text-zinc-500">
                        <p>{{ __('Vérifier l’authenticité :') }}</p>
                        <a href="{{ $verificationUrl }}"
                            class="font-mono font-semibold text-emerald-700 hover:underline">{{ $applicationHost }}/verification</a>
                        <p>{{ __('Délivré le :date', ['date' => $issuedFormatted]) }}</p>
                    </div>
                </div>
                <div class="text-right">
                    <p class="font-serif text-lg italic text-zinc-800">Gauthier Lobanga</p>
                    <div class="mt-1 w-44 border-t border-zinc-300 pt-1">
                        <p class="text-xs font-bold text-zinc-950">{{ __('Direction GauDev') }}</p>
                        <p class="text-[11px] text-zinc-500">{{ __('N-xotech') }}</p>
                    </div>
                </div>
            </footer>
        </article>

        <p class="certificate-note mt-5 text-center text-xs leading-5 text-[#71877f] dark:text-[#8aa39c] print:hidden">
            {{ __('Toute personne disposant du QR code ou du numéro peut vérifier l’authenticité et le relevé de cette attestation.') }}
        </p>
    </main>
</x-layouts::main>
