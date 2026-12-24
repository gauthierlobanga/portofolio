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

            header:not(.certificate-document-header),
            nav,
            .site-footer,
            .certificate-toolbar {
                display: none !important;
            }
        }
    </style>

    @php
        $certificateModules = $certificate->formation?->modules ?? collect();
        $downloadCertificateUrl = route('formations.certificates.download', [
            'certificate' => $certificate->certificate_number,
        ]);
        $applicationHost = parse_url(config('app.url'), PHP_URL_HOST) ?: config('app.name', 'GauDev');
        $issuedFormatted = $certificate->issued_at?->translatedFormat('d/m/Y') ?: now()->translatedFormat('d/m/Y');
        $certificateDateFormatted = $certificate->issued_at?->translatedFormat('d F Y') ?: now()->translatedFormat('d F Y');
        $startedFormatted = $certificate->registration?->created_at?->format('d/m/Y') ?: $issuedFormatted;
        $deliveryLabel = $certificate->formation?->delivery_mode_label ?: __('En ligne');
        $shortCode = strtoupper(substr($certificate->certificate_number, 0, 12));
    @endphp

    <main class="mx-auto w-full min-w-0 max-w-7xl overflow-x-clip px-3 py-6 sm:px-6 sm:py-8 lg:px-8 print:max-w-none print:px-0 print:py-0"
        x-data="{ activeSheet: @js(in_array(request('sheet'), ['certificate', 'transcript'], true) ? request('sheet') : 'certificate') }">
        <section class="certificate-toolbar mb-5 border border-emerald-950/[0.08] bg-white p-4 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-5">
            <div class="flex flex-col gap-4 xl:flex-row xl:items-center xl:justify-between">
                <div class="min-w-0">
                    <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.18em] text-emerald-700 dark:text-emerald-400">
                        {{ __('Documents de certification') }}
                    </p>
                    <h1 class="mt-1 text-xl font-bold tracking-tight text-[#0b1f1a] dark:text-white sm:text-2xl">
                        {{ __('Certification GauDev') }}
                    </h1>
                    <p class="mt-1 max-w-2xl text-sm leading-6 text-[#5c7d71] dark:text-[#9bb2a8]">
                        {{ __('Consultez le certificat officiel conforme au PDF et le relevé des résultats de vos évaluations.') }}
                    </p>
                </div>

                <div class="flex flex-wrap gap-2">
                    <a href="{{ $verificationUrl }}" wire:navigate
                        class="inline-flex min-h-10 items-center justify-center gap-2 border border-emerald-950/[0.1] bg-[#f8fbf9] px-3.5 text-xs font-semibold text-[#345448] transition-colors hover:border-emerald-600/35 hover:text-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:border-white/[0.1] dark:bg-[#08120e] dark:text-[#b8cdc4] dark:hover:text-emerald-300">
                        <flux:icon.shield-check class="size-4" />
                        {{ __('Vérifier le certificat') }}
                    </a>
                    <a href="{{ $downloadCertificateUrl }}" download
                        class="inline-flex min-h-10 items-center justify-center gap-2 bg-emerald-600 px-4 text-xs font-semibold text-[#04140d] transition-colors hover:bg-emerald-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:bg-emerald-500 dark:hover:bg-emerald-400">
                        <flux:icon.arrow-down-tray class="size-4" />
                        {{ __('Télécharger le PDF officiel') }}
                    </a>
                    <button type="button" x-on:click="window.print()"
                        class="inline-flex min-h-10 items-center justify-center gap-2 border border-emerald-950/[0.1] bg-white px-3.5 text-xs font-semibold text-[#345448] transition-colors hover:border-emerald-600/35 hover:text-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:border-white/[0.1] dark:bg-[#0c1815] dark:text-[#b8cdc4] dark:hover:text-emerald-300">
                        <flux:icon.printer class="size-4" />
                        {{ __('Imprimer le document') }}
                    </button>
                </div>
            </div>

            <div class="mt-4 flex flex-wrap gap-2 border-t border-emerald-950/[0.07] pt-4 dark:border-white/[0.07]" role="tablist"
                aria-label="{{ __('Documents de certification') }}">
                <button type="button" role="tab" id="certificate-tab" aria-controls="certificate-panel" x-ref="certificateTab"
                    x-on:click="activeSheet = 'certificate'"
                    x-on:keydown.right.prevent="activeSheet = 'transcript'; $refs.transcriptTab.focus()"
                    x-bind:aria-selected="(activeSheet === 'certificate').toString()"
                    x-bind:tabindex="activeSheet === 'certificate' ? 0 : -1"
                    x-bind:class="activeSheet === 'certificate' ? 'border-emerald-600 bg-emerald-600 text-[#04140d] dark:border-emerald-400 dark:bg-emerald-400' : 'border-emerald-950/[0.1] bg-[#f8fbf9] text-[#587068] hover:border-emerald-600/35 dark:border-white/[0.1] dark:bg-[#08120e] dark:text-[#a6b9b1]'"
                    class="inline-flex min-h-10 items-center gap-2 border px-3.5 text-xs font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600">
                    <flux:icon.document-check class="size-4" />
                    {{ __('Certificat officiel') }}
                </button>
                <button type="button" role="tab" id="transcript-tab" aria-controls="transcript-panel" x-ref="transcriptTab"
                    x-on:click="activeSheet = 'transcript'"
                    x-on:keydown.left.prevent="activeSheet = 'certificate'; $refs.certificateTab.focus()"
                    x-bind:aria-selected="(activeSheet === 'transcript').toString()"
                    x-bind:tabindex="activeSheet === 'transcript' ? 0 : -1"
                    x-bind:class="activeSheet === 'transcript' ? 'border-emerald-600 bg-emerald-600 text-[#04140d] dark:border-emerald-400 dark:bg-emerald-400' : 'border-emerald-950/[0.1] bg-[#f8fbf9] text-[#587068] hover:border-emerald-600/35 dark:border-white/[0.1] dark:bg-[#08120e] dark:text-[#a6b9b1]'"
                    class="inline-flex min-h-10 items-center gap-2 border px-3.5 text-xs font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600">
                    <flux:icon.chart-bar class="size-4" />
                    {{ __('Relevé des évaluations') }}
                </button>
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

        <article x-show="activeSheet === 'certificate'" x-cloak id="certificate-panel" role="tabpanel" aria-labelledby="certificate-tab"
            class="certificate-document relative mx-auto w-full max-w-6xl overflow-hidden border border-[#c9ded4] bg-[#fdfefc] text-[#0a1a14] print:min-h-[210mm] print:w-[297mm] print:max-w-none print:border-0">
            <div class="grid min-h-[56rem] md:min-h-0 md:aspect-[842/595] md:grid-cols-[minmax(255px,28.5%)_minmax(0,1fr)] print:min-h-[210mm] print:aspect-auto print:grid-cols-[28.5%_minmax(0,1fr)]">
                <aside class="flex min-w-0 flex-col border-b border-[#c9ded4] bg-[#eff6f1] px-5 py-6 sm:px-7 md:border-b-0 md:border-r md:px-6 md:py-7 print:border-b-0 print:border-r print:px-5 print:py-5">
                    <header class="certificate-document-header flex items-center gap-3">
                        <span class="grid size-10 shrink-0 place-items-center border border-emerald-950/10 bg-[#07110d] text-lg font-black text-white">
                            G<span class="text-emerald-400">.</span>
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-bold tracking-tight text-[#10231c]">{{ config('app.name', 'GauDev') }}</p>
                            <p class="text-[10px] leading-4 text-[#60766b]">{{ __('Formation professionnelle') }}</p>
                        </div>
                    </header>

                    <div class="mt-6 flex flex-col items-center border-b border-[#c9ded4] pb-5 text-center md:mt-5 print:mt-4">
                        <svg viewBox="0 0 120 120" class="size-24" role="img" aria-label="{{ $isValid ? __('Certificat validé') : __('Certificat non valide') }}">
                            <defs>
                                <path id="certificate-seal-top" d="M 18,60 A 42,42 0 0,1 102,60" />
                                <path id="certificate-seal-bottom" d="M 102,60 A 42,42 0 0,1 18,60" />
                            </defs>
                            <circle cx="60" cy="60" r="54" fill="#f7fcf8" stroke="#a8c9b8" stroke-width="1.5" />
                            <circle cx="60" cy="60" r="47" fill="none" stroke="#059669" stroke-width="1.5" />
                            <circle cx="60" cy="60" r="34" fill="#07110d" stroke="#c9ded4" stroke-width="1" />
                            <text fill="#345448" font-size="6.2" font-weight="700" letter-spacing="1.1">
                                <textPath href="#certificate-seal-top" startOffset="50%" text-anchor="middle">PROFESSIONAL CERTIFICATE</textPath>
                            </text>
                            <text fill="#047857" font-size="6.2" font-weight="700" letter-spacing="1.2">
                                <textPath href="#certificate-seal-bottom" startOffset="50%" text-anchor="middle">GAUDEV CERTIFIED</textPath>
                            </text>
                            <text x="60" y="70" text-anchor="middle" fill="#f5faf7" font-size="32" font-weight="800">G</text>
                            <rect x="65" y="42" width="12" height="4" fill="#059669" />
                        </svg>
                        <p class="mt-2 font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-emerald-800">
                            {{ $certificateModules->count() }} {{ __('MODULES VALIDÉS') }}
                        </p>
                    </div>

                    <div class="mt-5 min-w-0 flex-1">
                        <p class="font-mono text-[9px] font-semibold uppercase tracking-[0.12em] text-[#60766b]">
                            {{ __('Programme et modules validés') }}
                        </p>
                        <ol class="mt-3 space-y-2">
                            @forelse ($certificateModules->take(12) as $index => $module)
                                <li class="flex min-w-0 items-start gap-2.5 text-[10px] leading-4 text-[#203a2e]">
                                    <span class="grid size-4 shrink-0 place-items-center bg-emerald-700 font-mono text-[8px] font-bold text-white">{{ $index + 1 }}</span>
                                    <span class="line-clamp-2 min-w-0">{{ $module->localized('title') }}</span>
                                </li>
                            @empty
                                <li class="text-xs text-[#60766b]">{{ __('Parcours complet validé') }}</li>
                            @endforelse
                        </ol>
                        @if ($certificateModules->count() > 12)
                            <p class="mt-2 pl-6 font-mono text-[9px] font-semibold text-emerald-800">
                                + {{ $certificateModules->count() - 12 }} {{ __('autres modules validés') }}
                            </p>
                        @endif
                    </div>

                    <footer class="mt-5 flex items-center justify-between gap-3 border-t border-[#c9ded4] pt-3 font-mono text-[9px] text-[#60766b]">
                        <span class="truncate">{{ $applicationHost }}</span>
                        <span class="shrink-0 font-semibold {{ $isValid ? 'text-emerald-800' : 'text-rose-700' }}">
                            {{ $isValid ? __('CERTIFIÉ') : __('NON VALIDE') }}
                        </span>
                    </footer>
                </aside>

                <section class="relative flex min-w-0 flex-col justify-between overflow-hidden px-5 py-6 sm:px-7 md:px-8 md:py-7 lg:px-10 print:px-8 print:py-7">
                    <div aria-hidden="true" class="pointer-events-none absolute right-3 top-6 hidden select-none font-black leading-none text-[#f2f7f3] md:block md:text-[15rem] print:right-0 print:top-0 print:block print:text-[14rem]">G</div>
                    <header class="certificate-document-header relative z-10 flex flex-wrap items-start justify-between gap-3 border-b border-[#dce8e0] pb-4">
                        <div class="flex min-w-0 items-center gap-2.5">
                            <span class="grid size-8 shrink-0 place-items-center bg-[#07110d] text-sm font-black text-white">G<span class="text-emerald-400">.</span></span>
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-[#10231c]">{{ config('app.name', 'GauDev') }}</p>
                                <p class="text-[9px] text-[#60766b]">{{ __('Applications web, logiciels métier et ERP sur mesure.') }}</p>
                            </div>
                        </div>
                        <div class="text-left sm:text-right">
                            <p class="font-mono text-[9px] font-semibold uppercase tracking-[0.12em] text-emerald-800">
                                {{ __('Certificat de formation professionnelle') }}
                            </p>
                            <p class="mt-1 font-mono text-[10px] text-[#60766b]">{{ $certificateDateFormatted }}</p>
                        </div>
                    </header>

                    <div class="relative z-10 my-8 min-w-0 flex-1 py-1 md:my-5 print:my-5">
                        <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-[#60766b]">
                            {{ __('Certificat de formation professionnelle') }}
                        </p>
                        <h2 class="mt-3 break-words text-3xl font-bold leading-tight tracking-tight text-[#10231c] sm:text-4xl lg:text-5xl print:text-4xl">
                            {{ $certificate->user->name }}
                        </h2>
                        <p class="mt-4 max-w-2xl text-xs leading-5 text-[#60766b] sm:text-sm">
                            {{ __('a complété avec succès le programme de spécialisation professionnelle') }}
                        </p>
                        <h3 class="mt-2 break-words text-xl font-bold leading-snug text-emerald-800 sm:text-2xl print:text-xl">
                            {{ $certificate->formation->title }}
                        </h3>
                        <div class="mt-4 h-0.5 w-12 bg-emerald-600"></div>
                        <p class="mt-4 max-w-2xl text-xs leading-5 text-[#60766b] sm:text-sm">
                            {{ __('Ce certificat atteste que le titulaire a validé avec succès l’ensemble des modules théoriques et pratiques dispensés par :app.', ['app' => config('app.name', 'GauDev')]) }}
                        </p>
                    </div>

                    <footer class="certificate-document-header relative z-10 flex flex-col gap-4 border-t border-[#dce8e0] pt-4 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <p class="text-xs font-semibold text-[#10231c]">{{ __('Direction pédagogique') }}</p>
                            <p class="mt-1 text-[10px] text-[#60766b]">{{ config('app.name', 'GauDev') }} · {{ __('Émetteur du certificat') }}</p>
                        </div>
                        <div class="flex min-w-0 items-end gap-3">
                            <div class="min-w-0 text-left sm:text-right">
                                <p class="font-mono text-[9px] font-semibold uppercase tracking-[0.08em] text-[#60766b]">
                                    {{ __('Scanner pour télécharger le PDF') }}
                                </p>
                                <a href="{{ $downloadCertificateUrl }}" class="mt-1 block truncate font-mono text-[9px] font-semibold text-emerald-800 underline-offset-2 hover:underline">
                                    {{ $downloadCertificateUrl }}
                                </a>
                                <p class="mt-1 truncate font-mono text-[8px] text-[#60766b]">
                                    {{ __('Vérification') }} · {{ $verificationUrl }}
                                </p>
                                <p class="mt-1 truncate font-mono text-[8px] text-[#60766b]">ID · {{ $certificate->certificate_number }}</p>
                            </div>
                            <img src="{{ $downloadQrCode }}" alt="{{ __('QR code de téléchargement du certificat') }}"
                                class="size-16 shrink-0 border border-[#c9ded4] bg-white p-1">
                        </div>
                    </footer>
                </section>
            </div>
        </article>

        <article x-show="activeSheet === 'transcript'" x-cloak id="transcript-panel" role="tabpanel" aria-labelledby="transcript-tab"
            class="certificate-document relative mx-auto mt-5 w-full max-w-6xl overflow-hidden border border-emerald-950/[0.08] bg-white p-4 text-[#0b1f1a] dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-[#e8f2ef] sm:p-6 lg:p-8 print:mt-0 print:max-w-none print:border-0 print:bg-white print:p-8 print:text-zinc-950">
            <div class="flex flex-wrap items-start justify-between gap-4 border-b border-emerald-950/[0.08] pb-5 dark:border-white/[0.08] print:border-zinc-200">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="grid size-10 shrink-0 place-items-center bg-[#07110d] text-lg font-black text-white">G<span class="text-emerald-400">.</span></span>
                    <div class="min-w-0">
                        <p class="text-sm font-bold text-[#10231c] dark:text-white print:text-zinc-950">{{ config('app.name', 'GauDev') }}</p>
                        <p class="text-[10px] text-[#60766b] dark:text-[#91a89f] print:text-zinc-500">{{ __('Relevé des évaluations') }}</p>
                    </div>
                </div>
                <div class="text-left sm:text-right">
                    <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300 print:text-emerald-800">
                        {{ __('Annexe au certificat') }}
                    </p>
                    <p class="mt-1 font-mono text-xs font-semibold text-[#60766b] dark:text-[#91a89f] print:text-zinc-600">N° {{ $shortCode }}</p>
                </div>
            </div>

            <div class="mt-5">
                <h2 class="text-xl font-bold tracking-tight text-[#10231c] dark:text-white sm:text-2xl print:text-zinc-950">
                    {{ __('Relevé de résultats des évaluations') }}
                </h2>
                <p class="mt-1 text-sm text-[#60766b] dark:text-[#a6b9b1] print:text-zinc-600">
                    {{ __('Résultats obtenus par :name dans la formation :formation.', ['name' => $certificate->user->name, 'formation' => $certificate->formation->title]) }}
                </p>
            </div>

            <dl class="mt-5 grid gap-3 border border-emerald-950/[0.08] bg-[#f8fbf9] p-4 text-xs dark:border-white/[0.08] dark:bg-[#08120e] sm:grid-cols-2 lg:grid-cols-4 print:border-zinc-200 print:bg-zinc-50">
                <div class="min-w-0">
                    <dt class="text-[#60766b] dark:text-[#91a89f] print:text-zinc-500">{{ __('Titulaire') }}</dt>
                    <dd class="mt-1 break-words font-semibold text-[#10231c] dark:text-white print:text-zinc-950">{{ $certificate->user->name }}</dd>
                </div>
                <div class="min-w-0">
                    <dt class="text-[#60766b] dark:text-[#91a89f] print:text-zinc-500">{{ __('Formation') }}</dt>
                    <dd class="mt-1 break-words font-semibold text-[#10231c] dark:text-white print:text-zinc-950">{{ $certificate->formation->title }}</dd>
                </div>
                <div>
                    <dt class="text-[#60766b] dark:text-[#91a89f] print:text-zinc-500">{{ __('Période') }}</dt>
                    <dd class="mt-1 font-semibold tabular-nums text-[#10231c] dark:text-white print:text-zinc-950">{{ $startedFormatted }} – {{ $issuedFormatted }}</dd>
                </div>
                <div>
                    <dt class="text-[#60766b] dark:text-[#91a89f] print:text-zinc-500">{{ __('Mode') }}</dt>
                    <dd class="mt-1 font-semibold text-[#10231c] dark:text-white print:text-zinc-950">{{ $deliveryLabel }}</dd>
                </div>
            </dl>

            <div class="mt-5 overflow-x-auto border border-emerald-950/[0.08] dark:border-white/[0.08] print:overflow-visible print:border-zinc-200">
                <table class="w-full min-w-[38rem] border-collapse text-left text-xs sm:text-sm">
                    <thead class="bg-[#f0f6f2] font-mono text-[9px] uppercase tracking-[0.1em] text-[#536b5f] dark:bg-[#08120e] dark:text-[#a6b9b1] print:bg-zinc-100 print:text-zinc-600">
                        <tr>
                            <th scope="col" class="px-3 py-3 sm:px-4">{{ __('N°') }}</th>
                            <th scope="col" class="px-3 py-3 sm:px-4">{{ __('Module ou examen') }}</th>
                            <th scope="col" class="px-3 py-3 sm:px-4">{{ __('Évaluation') }}</th>
                            <th scope="col" class="px-3 py-3 text-right sm:px-4">{{ __('Résultat') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-emerald-950/[0.08] dark:divide-white/[0.08] print:divide-zinc-200">
                        @forelse ($transcriptRows as $row)
                            <tr>
                                <td class="px-3 py-3 font-mono text-[#60766b] dark:text-[#91a89f] sm:px-4 print:text-zinc-500">{{ $row['number'] }}</td>
                                <td class="px-3 py-3 font-semibold text-[#10231c] dark:text-white sm:px-4 print:text-zinc-950">{{ $row['title'] }}</td>
                                <td class="px-3 py-3 text-[#536b5f] dark:text-[#b8cdc4] sm:px-4 print:text-zinc-600">{{ $row['evaluation'] }}</td>
                                <td class="px-3 py-3 text-right font-mono font-semibold tabular-nums text-[#10231c] dark:text-white sm:px-4 print:text-zinc-950">
                                    {{ $row['score'] !== null ? number_format((float) $row['score'], 0) . ' %' : __('Validé') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-5 text-center text-sm text-[#60766b] dark:text-[#91a89f] print:text-zinc-500">
                                    {{ __('Aucun résultat d’évaluation n’est encore disponible.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="border-t border-emerald-950/[0.1] bg-[#f8fbf9] font-semibold dark:border-white/[0.1] dark:bg-[#08120e] print:border-zinc-300 print:bg-zinc-50">
                        <tr>
                            <td class="px-3 py-3 sm:px-4"></td>
                            <td class="px-3 py-3 text-[#10231c] dark:text-white sm:px-4 print:text-zinc-950">{{ __('Résultat global') }}</td>
                            <td class="px-3 py-3 text-xs text-[#60766b] dark:text-[#91a89f] sm:px-4 print:text-zinc-500">{{ $mention }}</td>
                            <td class="px-3 py-3 text-right font-mono text-emerald-800 dark:text-emerald-300 sm:px-4 print:text-emerald-800">{{ number_format($finalScore, 0) }} %</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="mt-4 grid gap-px border border-emerald-950/[0.08] bg-emerald-950/[0.08] dark:border-white/[0.08] dark:bg-white/[0.08] sm:grid-cols-3 print:border-zinc-200 print:bg-zinc-200">
                <div class="bg-white p-4 dark:bg-[#0c1815] print:bg-white">
                    <p class="text-[10px] text-[#60766b] dark:text-[#91a89f] print:text-zinc-500">{{ __('Résultat final') }}</p>
                    <p class="mt-1 text-lg font-bold tabular-nums text-emerald-800 dark:text-emerald-300 print:text-emerald-800">{{ number_format($finalScore, 0) }} %</p>
                </div>
                <div class="bg-white p-4 dark:bg-[#0c1815] print:bg-white">
                    <p class="text-[10px] text-[#60766b] dark:text-[#91a89f] print:text-zinc-500">{{ __('Mention') }}</p>
                    <p class="mt-1 text-lg font-bold text-[#10231c] dark:text-white print:text-zinc-950">{{ $mention }}</p>
                </div>
                <div class="bg-white p-4 dark:bg-[#0c1815] print:bg-white">
                    <p class="text-[10px] text-[#60766b] dark:text-[#91a89f] print:text-zinc-500">{{ __('Seuil de réussite') }}</p>
                    <p class="mt-1 text-lg font-bold tabular-nums text-[#10231c] dark:text-white print:text-zinc-950">{{ $passingThreshold }} %</p>
                </div>
            </div>

            <footer class="mt-5 flex flex-col gap-4 border-t border-emerald-950/[0.08] pt-4 dark:border-white/[0.08] sm:flex-row sm:items-end sm:justify-between print:border-zinc-200">
                <div class="min-w-0 text-xs leading-5 text-[#60766b] dark:text-[#91a89f] print:text-zinc-600">
                    <p>{{ __('Document lié au certificat :number.', ['number' => $certificate->certificate_number]) }}</p>
                    <a href="{{ $verificationUrl }}" class="font-mono font-semibold text-emerald-800 underline-offset-2 hover:underline dark:text-emerald-300 print:text-emerald-800">
                        {{ $applicationHost }}/verification
                    </a>
                </div>
                <p class="shrink-0 font-mono text-[10px] text-[#60766b] dark:text-[#91a89f] print:text-zinc-500">
                    {{ __('Émis le :date', ['date' => $issuedFormatted]) }}
                </p>
            </footer>
        </article>
    </main>
</x-layouts::main>
