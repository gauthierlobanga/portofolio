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
        $downloadLightUrl = route('formations.certificates.download', ['certificate' => $certificate->certificate_number]);
        $downloadDarkUrl = route('formations.certificates.download', [
            'certificate' => $certificate->certificate_number,
            'theme' => 'dark',
        ]);
        $applicationHost = parse_url(config('app.url'), PHP_URL_HOST) ?: config('app.name', 'Gaudev');
    @endphp

    <main class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:px-8 print:max-w-none print:px-0 print:py-0">
        <section class="certificate-toolbar mb-5 flex flex-col gap-4 rounded-2xl border border-[#dce9e4] bg-white p-4 shadow-sm dark:border-[#1a332c] dark:bg-[#0c1815] sm:flex-row sm:items-center sm:justify-between sm:p-5">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-emerald-800 dark:text-emerald-300">{{ __('Vérification publique') }}</p>
                <h1 class="mt-1 text-lg font-semibold text-[#0b1a16] dark:text-[#e8f2ef]">{{ __('Certificat de formation') }}</h1>
                <p class="mt-1 text-sm text-[#587068] dark:text-[#a6b9b1]">{{ __('Téléchargez la version qui vous convient ou imprimez le certificat.') }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ $downloadLightUrl }}" download
                    class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xl bg-emerald-800 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2 dark:bg-emerald-500 dark:text-[#050d0b] dark:hover:bg-emerald-400">
                    <flux:icon.arrow-down-tray class="size-4" /> {{ __('PDF clair') }}
                </a>
                <a href="{{ $downloadDarkUrl }}" download
                    class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xl border border-[#b7d1c7] px-4 py-2 text-sm font-semibold text-[#24483b] transition hover:border-emerald-700 hover:bg-emerald-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2 dark:border-[#315447] dark:text-[#c8ded5] dark:hover:border-emerald-400 dark:hover:bg-[#10231c]">
                    <flux:icon.moon class="size-4" /> {{ __('PDF sombre') }}
                </a>
                <button type="button" x-on:click="window.print()"
                    class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xl border border-[#dce9e4] px-4 py-2 text-sm font-semibold text-[#405e54] transition hover:bg-[#f4faf8] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 dark:border-[#203a32] dark:text-[#b8c9c2] dark:hover:bg-[#12201b]">
                    <flux:icon.printer class="size-4" /> {{ __('Imprimer') }}
                </button>
            </div>
        </section>

        @if (! $isValid)
            <div class="mb-4 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm font-medium text-rose-900 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-200 print:hidden">
                @if ($certificate->revoked_at)
                    Ce certificat a été révoqué le {{ $certificate->revoked_at?->locale('fr')->translatedFormat('j F Y') }}.
                @else
                    Ce certificat n’est plus valide car l’inscription associée n’est plus active ou son paiement n’est plus confirmé.
                @endif
            </div>
        @endif

        <article class="mx-auto grid min-h-[680px] w-full overflow-hidden border border-[#cfe0d9] bg-white text-[#0b1a16] shadow-xl shadow-emerald-950/5 dark:border-[#1a332c] dark:bg-[#050b08] dark:text-[#e8f2ef] sm:min-h-[760px] lg:grid-cols-[31%_minmax(0,1fr)] print:min-h-[210mm] print:w-[297mm] print:grid-cols-[31%_minmax(0,1fr)] print:border-[#cfe0d9] print:shadow-none">
            <aside class="relative flex flex-col border-b border-[#cfe0d9] bg-[#f0f6f3] p-5 dark:border-[#1a332c] dark:bg-[#0a1510] sm:p-7 lg:border-b-0 lg:border-r print:border-b-0 print:border-r print:bg-[#f0f6f3]">
                <div class="mx-auto w-36 shrink-0">
                    <svg viewBox="0 0 200 200" class="block h-auto w-full" role="img" aria-labelledby="certificate-seal-title">
                        <title id="certificate-seal-title">{{ __('Cachet Gaudev, Professional Certificate, Gaudev Certified') }}</title>
                        <defs>
                            <path id="certificate-seal-top" d="M 25 100 A 75 75 0 0 1 175 100" />
                            <path id="certificate-seal-bottom" d="M 175 100 A 75 75 0 0 1 25 100" />
                        </defs>
                        <circle cx="100" cy="100" r="95" fill="none" stroke="#0b1a16" stroke-width="2.5" stroke-dasharray="3 3" />
                        <circle cx="100" cy="100" r="88" fill="#07130f" stroke="#0b1a16" stroke-width="2.5" />
                        <circle cx="100" cy="100" r="81" fill="none" stroke="#10b981" stroke-width="2.5" />
                        <circle cx="100" cy="100" r="60" fill="#07130f" stroke="#24483b" stroke-width="1.5" />
                        <text fill="#f1f7f4" font-family="Arial, sans-serif" font-size="9.5" font-weight="700" letter-spacing="2.1">
                            <textPath href="#certificate-seal-top" startOffset="50%" text-anchor="middle">{{ __('PROFESSIONAL CERTIFICATE') }}</textPath>
                        </text>
                        <text fill="#10b981" font-family="Arial, sans-serif" font-size="9.5" font-weight="700" letter-spacing="2.1">
                            <textPath href="#certificate-seal-bottom" startOffset="50%" text-anchor="middle">{{ __('GAUDEV CERTIFIED') }}</textPath>
                        </text>
                        <text x="100" y="122" fill="#f7fbf9" font-family="Arial, sans-serif" font-size="59" font-weight="800" text-anchor="middle">{{ __('G') }}</text>
                        <rect x="100" y="88" width="29" height="7" fill="#10b981" />
                    </svg>
                </div>

                <span class="mx-auto mt-5 inline-flex rounded-full border border-emerald-300 bg-emerald-100/70 px-3 py-1 text-[10px] font-bold uppercase tracking-[0.12em] text-emerald-900 dark:border-emerald-900 dark:bg-emerald-950/50 dark:text-emerald-300 print:border-emerald-300 print:bg-emerald-100/70 print:text-emerald-900">
                    {{ $certificateModules->count() }} modules validés
                </span>

                <div class="mt-8 sm:mt-10">
                    <h2 class="border-b border-[#cfe0d9] pb-2 text-[10px] font-bold uppercase tracking-[0.14em] text-[#71877f] dark:border-[#24483b] dark:text-[#8aa39c] print:border-[#cfe0d9] print:text-[#71877f]">{{ __('Programme & modules validés') }}</h2>
                    <ol class="mt-3 space-y-2">
                        @foreach ($certificateModules->take(12) as $moduleIndex => $module)
                            <li class="flex min-w-0 items-start gap-2 text-[10px] leading-4 text-[#405e54] dark:text-[#c0d0c9] print:text-[#405e54]">
                                <span class="mt-0.5 grid size-4 shrink-0 place-items-center rounded-full bg-[#d6eee4] text-[8px] font-bold text-emerald-900 dark:bg-[#12392b] dark:text-emerald-300 print:bg-[#d6eee4] print:text-emerald-900">{{ $moduleIndex + 1 }}</span>
                                <span class="min-w-0 break-words">{{ $module->title }}</span>
                            </li>
                        @endforeach
                    </ol>
                    @if ($certificateModules->count() > 12)
                        <p class="mt-2 pl-6 text-[9px] font-semibold text-emerald-800 dark:text-emerald-300 print:text-emerald-800">+ {{ $certificateModules->count() - 12 }} autres modules validés</p>
                    @endif
                </div>

                <div class="mt-auto hidden pt-8 lg:block print:block">
                    <div class="border-t border-[#cfe0d9] pt-3 dark:border-[#24483b] print:border-[#cfe0d9]">
                        <div class="flex items-center justify-between gap-2 text-[9px] text-[#8aa39c]">
                            <span class="break-all">{{ $applicationHost }}</span>
                            <span class="font-bold {{ $isValid ? 'text-emerald-600 dark:text-emerald-400 print:text-emerald-600' : 'text-rose-700 dark:text-rose-400 print:text-rose-700' }}">{{ $isValid ? 'CERTIFIÉ' : 'NON VALIDE' }}</span>
                        </div>
                    </div>
                </div>
            </aside>

            <section class="relative isolate flex min-w-0 flex-col overflow-hidden px-6 py-6 sm:px-9 sm:py-8 lg:px-10 print:px-10 print:py-8">
                <span aria-hidden="true" class="pointer-events-none absolute -right-8 top-28 select-none text-[23rem] font-black leading-none text-emerald-50 dark:text-[#0b1e15] print:text-emerald-50">{{ __('G') }}</span>
                <div aria-hidden="true" class="pointer-events-none absolute right-0 top-[46%] h-14 w-28 bg-emerald-50 dark:bg-emerald-950/50 print:bg-emerald-50"></div>

                <header class="certificate-header relative z-10 flex flex-wrap items-center justify-between gap-4 border-b border-[#eef3f0] pb-4 dark:border-[#12251d] print:border-[#eef3f0]">
                    <div class="flex min-w-0 items-center gap-3">
                        <x-brand.animated-logo variant="navbar" label="{{ __('Gaudev') }}" intro="none" class="h-8 w-auto" />
                        <span class="hidden h-8 w-px bg-[#dce9e4] sm:block dark:bg-[#203a32] print:block print:bg-[#dce9e4]"></span>
                        <p class="hidden max-w-52 text-[9px] leading-4 text-[#71877f] sm:block dark:text-[#8aa39c] print:block print:text-[#71877f]">{{ __('Applications web, logiciels métier et ERP sur mesure.') }}</p>
                    </div>
                    <span class="rounded-md border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-[9px] font-bold uppercase tracking-[0.13em] text-emerald-900 dark:border-emerald-900 dark:bg-emerald-950/50 dark:text-emerald-300 print:border-emerald-200 print:bg-emerald-50 print:text-emerald-900">{{ __('Certificat de formation professionnelle') }}</span>
                </header>

                <div class="relative z-10 my-auto py-12 lg:py-16 print:py-10">
                    <p class="text-xs font-medium text-[#71819a] dark:text-[#99a8b8] print:text-[#71819a]">{{ $certificate->issued_at?->locale('fr')->translatedFormat('d F Y') }}</p>
                    <h2 class="mt-3 max-w-2xl break-words text-3xl font-bold tracking-tight text-[#0b1a16] dark:text-white sm:text-4xl print:text-4xl">{{ $certificate->user->name }}</h2>
                    <p class="mt-2 max-w-2xl text-sm leading-6 text-[#586c83] dark:text-[#9aa9b8] print:text-[#586c83]">{{ __('a complété avec succès le programme de spécialisation professionnelle') }}</p>
                    <h3 class="mt-3 max-w-2xl break-words text-xl font-bold leading-tight text-[#101a17] dark:text-[#e8f2ef] sm:text-2xl print:text-2xl print:text-[#101a17]">{{ $certificate->formation->title }}</h3>
                    <div class="mt-4 h-1 w-16 rounded-full bg-emerald-500"></div>
                    <p class="mt-4 max-w-2xl text-xs leading-5 text-[#586c83] dark:text-[#a6b5c3] print:text-[#586c83]">
                        {{ __('Ce certificat atteste que le titulaire a validé avec succès l’ensemble des modules théoriques et pratiques dispensés par Gaudev, démontrant une maîtrise opérationnelle des compétences abordées.') }}
                    </p>
                    @if (! $isValid)
                        <p class="mt-4 inline-flex rounded-full border border-rose-300 bg-rose-50 px-3 py-1 text-[10px] font-bold uppercase tracking-wide text-rose-800 dark:border-rose-900 dark:bg-rose-950/50 dark:text-rose-300 print:border-rose-300 print:bg-white print:text-rose-800">{{ __('Certificat non valide') }}</p>
                    @endif
                </div>

                <footer class="certificate-footer relative z-10 flex flex-col gap-5 border-t border-[#e5ece8] pt-4 dark:border-[#183126] sm:flex-row sm:items-end sm:justify-between print:flex-row print:items-end print:border-[#e5ece8]">
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-[#0b1a16] dark:text-[#e8f2ef] print:text-[#0b1a16]">{{ __('Direction Pédagogique') }}</p>
                        <p class="mt-1 text-[10px] text-[#71819a] dark:text-[#99a8b8] print:text-[#71819a]">{{ __('Gaudev — Cadersa ASBL') }}</p>
                    </div>
                    <div class="flex min-w-0 items-end gap-3">
                        <div class="min-w-0 text-right">
                            <p class="text-[8px] font-bold uppercase tracking-[0.12em] text-[#71819a] dark:text-[#99a8b8] print:text-[#71819a]">{{ __('Vérifier l’authenticité sur') }}</p>
                            <a href="{{ $verificationUrl }}" class="mt-1 block max-w-72 break-all font-mono text-[8px] font-semibold text-emerald-700 dark:text-emerald-400 print:text-emerald-700">{{ $verificationUrl }}</a>
                            <p class="mt-1 break-all font-mono text-[8px] text-[#71819a] dark:text-[#99a8b8] print:text-[#71819a]">ID : {{ $certificate->certificate_number }}</p>
                        </div>
                            <div class="shrink-0 text-center">
                                <img src="{{ $downloadQrCode }}" alt="{{ __('Scanner pour télécharger le PDF du certificat') }}" width="64" height="64" class="size-16 rounded-md border border-[#dce9e4] bg-white p-1 dark:border-[#203a32] print:border-[#dce9e4]">
                                <span class="mt-1 block text-[7px] font-semibold uppercase tracking-wide text-emerald-700 dark:text-emerald-400 print:text-emerald-700">{{ __('Télécharger') }}</span>
                            </div>
                    </div>
                </footer>
            </section>
        </article>

        <p class="certificate-note mt-4 text-center text-xs leading-5 text-[#71877f] dark:text-[#8aa39c] print:hidden">
            {{ __('Toute personne disposant du QR code peut vérifier l’authenticité et le statut de ce certificat.') }}
        </p>
    </main>
</x-layouts::main>
