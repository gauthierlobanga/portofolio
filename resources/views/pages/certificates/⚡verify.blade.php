<?php

use App\Models\FormationCertificate;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Layout('layouts::main')] class extends Component
{
    #[Url(as: 'code')]
    public string $queryCode = '';

    public bool $hasSearched = false;

    public function mount(?string $code = null): void
    {
        $initial = trim((string) ($code ?: $this->queryCode));

        if ($initial !== '') {
            $this->queryCode = $initial;
            $this->hasSearched = true;
        }
    }

    public function rendering(View $view): void
    {
        $view->title(__('Vérification d’attestation'));
        $view->layoutData([
            'seoDescription' => __('Vérifiez instantanément l’authenticité d’un certificat ou d’une attestation délivrée par GauDev.'),
        ]);
    }

    public function verifyCode(): void
    {
        $this->queryCode = trim($this->queryCode);
        $this->hasSearched = $this->queryCode !== '';
    }

    #[Computed]
    public function foundCertificate(): ?FormationCertificate
    {
        $needle = trim($this->queryCode);

        if ($needle === '') {
            return null;
        }

        return FormationCertificate::query()
            ->with(['user', 'formation', 'registration'])
            ->whereNotNull('published_at')
            ->where('certificate_number', $needle)
            ->first();
    }
}; ?>

<main class="relative isolate min-h-screen overflow-hidden bg-[#060f0c] text-zinc-100" data-no-global-animations>
    {{-- Halo & anneaux lumineux conformes à la maquette --}}
    <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10 overflow-hidden">
        <div class="absolute right-[-12rem] top-[-10rem] size-[36rem] rounded-full border border-emerald-500/20"></div>
        <div class="absolute right-[-6rem] top-[-4rem] size-[24rem] rounded-full border border-emerald-500/15"></div>
        <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_75%_20%,rgba(16,185,129,0.16),transparent_52%)]"></div>
        <div class="absolute inset-0 bg-[linear-gradient(to_right,rgba(16,185,129,0.04)_1px,transparent_1px),linear-gradient(to_bottom,rgba(16,185,129,0.04)_1px,transparent_1px)] bg-[size:36px_36px]"></div>
    </div>

    <div class="mx-auto max-w-5xl space-y-12 px-4 py-12 sm:px-6 lg:px-8 lg:py-16">
        {{-- Fil d'Ariane + En-tête Vérification --}}
        <header class="space-y-5">
            <nav class="flex items-center gap-2 text-xs text-zinc-400" aria-label="{{ __('Fil d’Ariane') }}">
                <a href="{{ route('home') }}" wire:navigate class="hover:text-emerald-300">{{ __('Accueil') }}</a>
                <span>/</span>
                <span class="text-zinc-200">{{ __('Vérification') }}</span>
            </nav>

            <div class="space-y-3">
                <p class="inline-flex items-center gap-2 font-mono text-xs font-bold uppercase tracking-[0.2em] text-emerald-400">
                    <span class="h-px w-6 bg-emerald-400"></span>
                    {{ __('Vérification') }}
                </p>
                <h1 class="text-balance text-3xl font-extrabold tracking-tight text-white sm:text-5xl">
                    {{ __('Vérifiez l’authenticité d’une') }}
                    <span class="block text-emerald-400">{{ __('attestation.') }}</span>
                </h1>
                <p class="max-w-2xl text-sm leading-6 text-zinc-400 sm:text-base">
                    {{ __('Saisissez le numéro figurant en bas de l’attestation, ou scannez son QR code, pour confirmer qu’elle a bien été délivrée par GauDev.') }}
                </p>
            </div>

            <form wire:submit="verifyCode" class="max-w-xl space-y-2 pt-2">
                <label for="certificate-verify-input" class="block text-xs font-semibold text-zinc-300">
                    {{ __('Numéro de l’attestation') }}
                </label>
                <div class="flex flex-col gap-2.5 sm:flex-row">
                    <input id="certificate-verify-input" type="text" wire:model="queryCode"
                        placeholder="GD-2026-XXXX / UUID..."
                        class="min-h-12 flex-1 rounded-xl border border-emerald-500/25 bg-[#091612] px-4 font-mono text-sm text-white placeholder:text-zinc-500 focus:border-emerald-400 focus:outline-none focus:ring-2 focus:ring-emerald-400/20" />
                    <button type="submit"
                        class="inline-flex min-h-12 shrink-0 items-center justify-center gap-2 rounded-xl bg-emerald-500 px-6 text-sm font-bold text-zinc-950 transition hover:bg-emerald-400">
                        <flux:icon.magnifying-glass class="size-4" />
                        {{ __('Vérifier') }}
                    </button>
                </div>
            </form>
        </header>

        {{-- Panneau de résultat --}}
        @if ($hasSearched)
            @php $cert = $this->foundCertificate; @endphp
            <section class="rounded-3xl border {{ $cert && $cert->isValid() ? 'border-emerald-500/35 bg-[#091712]/90' : 'border-rose-500/35 bg-[#160b0e]/90' }} p-6 shadow-2xl sm:p-8" aria-live="polite">
                @if ($cert && $cert->isValid())
                    <div class="grid items-center gap-8 md:grid-cols-[minmax(0,1fr)_16rem]">
                        <div class="space-y-5">
                            <div class="flex items-start gap-3.5">
                                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-emerald-500/15 text-emerald-300 ring-1 ring-emerald-500/30">
                                    <flux:icon.check-badge class="size-5" />
                                </span>
                                <div>
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-500/15 px-3 py-0.5 text-[11px] font-semibold text-emerald-300">
                                        <flux:icon.check-circle class="size-3.5" aria-hidden="true" />
                                        {{ __('Attestation authentique') }}
                                    </span>
                                    <h2 class="mt-2 text-xl font-bold text-white">{{ __('Cette attestation est valide') }}</h2>
                                </div>
                            </div>

                            <dl class="space-y-3 text-sm">
                                <div>
                                    <dt class="text-xs text-zinc-400">{{ __('Titulaire') }}</dt>
                                    <dd class="font-semibold text-white">{{ $cert->user?->name }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs text-zinc-400">{{ __('Formation') }}</dt>
                                    <dd class="font-semibold text-emerald-300">{{ $cert->formation?->title }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs text-zinc-400">{{ __('Date de délivrance') }}</dt>
                                    <dd class="font-semibold text-white">{{ $cert->issued_at?->locale('fr')->translatedFormat('d F Y') }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs text-zinc-400">{{ __('Numéro') }}</dt>
                                    <dd class="font-mono text-xs font-semibold text-zinc-200">{{ $cert->certificate_number }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs text-zinc-400">{{ __('Délivrée par') }}</dt>
                                    <dd class="font-semibold text-white">{{ config('app.name', 'GauDev') }}</dd>
                                </div>
                            </dl>

                            <div class="flex flex-wrap gap-2.5 pt-2" x-data="{ copied: false }">
                                <a href="{{ route('formations.certificates.show', $cert->certificate_number) }}" wire:navigate
                                    class="inline-flex min-h-10 items-center gap-2 rounded-xl bg-emerald-500 px-4 text-xs font-bold text-zinc-950 transition hover:bg-emerald-400">
                                    <flux:icon.document-check class="size-4" /> {{ __('Ouvrir la suite certificat') }}
                                </a>
                                <button type="button"
                                    x-on:click="navigator.clipboard?.writeText('{{ route('certificates.verify', ['code' => $cert->certificate_number]) }}'); copied = true"
                                    class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-white/15 bg-white/5 px-4 text-xs font-semibold text-zinc-200 transition hover:bg-white/10">
                                    <flux:icon.link class="size-4" />
                                    <span x-text="copied ? '{{ __('Lien copié !') }}' : '{{ __('Copier le lien de vérification') }}'">{{ __('Copier le lien de vérification') }}</span>
                                </button>
                                <a href="{{ route('support') }}" wire:navigate
                                    class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-white/15 px-4 text-xs font-semibold text-zinc-300 hover:text-white">
                                    {{ __('Signaler un problème') }}
                                </a>
                            </div>
                        </div>

                        {{-- Aperçu miniature --}}
                        <div class="flex flex-col items-center text-center">
                            <div class="w-full rounded-2xl border-2 border-emerald-400/50 bg-white p-5 text-zinc-950 shadow-xl">
                                <p class="mx-auto grid size-7 place-items-center rounded-lg bg-zinc-950 text-xs font-black text-white">G</p>
                                <p class="mt-2 font-mono text-[8px] font-bold uppercase tracking-widest text-emerald-700">{{ __('Certificat officiel') }}</p>
                                <p class="mt-2 truncate text-sm font-extrabold text-zinc-950">{{ $cert->user?->name }}</p>
                                <p class="mt-0.5 truncate text-[11px] font-medium text-zinc-600">{{ $cert->formation?->title }}</p>
                                <div class="mt-4 flex items-center justify-between border-t border-zinc-200 pt-2 text-[9px] text-zinc-500">
                                    <span>{{ $cert->issued_at?->format('d/m/Y') }}</span>
                                    <span class="font-bold text-emerald-700">✓ VALIDÉ</span>
                                </div>
                            </div>
                            <span class="mt-2 text-xs text-zinc-400">{{ __('Aperçu de l’attestation') }}</span>
                        </div>
                    </div>
                @elseif ($cert)
                    <div class="space-y-3">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-500/20 px-3 py-1 text-xs font-semibold text-rose-300">
                            {{ __('Attestation révoquée ou suspendue') }}
                        </span>
                        <h2 class="text-xl font-bold text-white">{{ __('Cette attestation n’est plus active') }}</h2>
                        <p class="text-sm text-zinc-300">
                            {{ $cert->revoked_at ? __('Révoquée le :date.', ['date' => $cert->revoked_at->locale('fr')->translatedFormat('d F Y')]) : __('Le dossier associé n’est plus actif.') }}
                        </p>
                    </div>
                @else
                    <div class="space-y-3">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-500/20 px-3 py-1 text-xs font-semibold text-rose-300">
                            {{ __('Attestation introuvable') }}
                        </span>
                        <h2 class="text-xl font-bold text-white">{{ __('Aucun certificat ne correspond au numéro saisi') }}</h2>
                        <p class="text-sm text-zinc-300">
                            {{ __('Vérifiez les caractères saisis (sans espaces superflus) ou scannez directement le QR code imprimé sur l’attestation.') }}
                        </p>
                    </div>
                @endif
            </section>
        @endif

        {{-- Section 3 étapes --}}
        <section class="space-y-6 border-t border-white/10 pt-10">
            <div>
                <p class="inline-flex items-center gap-2 font-mono text-xs font-bold uppercase tracking-[0.18em] text-emerald-400">
                    <span class="h-px w-6 bg-emerald-400"></span>
                    {{ __('Comment ça marche') }}
                </p>
                <h2 class="mt-2 text-2xl font-bold text-white sm:text-3xl">{{ __('Une vérification en trois étapes') }}</h2>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                @foreach ([
                    ['num' => '1', 'title' => __('Repérez le numéro'), 'desc' => __('Il se trouve en bas à droite de l’attestation, à côté du QR code.')],
                    ['num' => '2', 'title' => __('Saisissez-le ou scannez le QR'), 'desc' => __('Le QR code ouvre directement cette page avec le numéro prérempli.')],
                    ['num' => '3', 'title' => __('Consultez le résultat'), 'desc' => __('Titulaire, formation et date : rien d’autre n’est affiché publiquement.')],
                ] as $step)
                    <article class="rounded-2xl border border-white/10 bg-[#091511] p-5">
                        <span class="grid size-8 place-items-center rounded-lg bg-emerald-500/15 font-mono text-xs font-bold text-emerald-300">{{ $step['num'] }}</span>
                        <h3 class="mt-4 font-semibold text-white">{{ $step['title'] }}</h3>
                        <p class="mt-1.5 text-xs leading-5 text-zinc-400">{{ $step['desc'] }}</p>
                    </article>
                @endforeach
            </div>

            <div class="flex items-start gap-3 rounded-2xl border border-white/10 bg-[#08130f] px-5 py-4 text-xs leading-5 text-zinc-400">
                <flux:icon.shield-check class="mt-0.5 size-4 shrink-0 text-emerald-400" />
                <p>{{ __('Pour protéger la vie privée des titulaires, cette page n’affiche que le nom, la formation et la date de délivrance. Aucune autre donnée personnelle n’est visible.') }}</p>
            </div>
        </section>
    </div>
</main>
