<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Reçu de paiement') }} {{ $invoiceNumber }} — {{ config('app.name') }}</title>
    @vite(['resources/css/app.css'])
</head>
@php
    $normalizedStatus = mb_strtolower((string) $statusLabel);
    $paidState = $isPaid ?? (str_contains($normalizedStatus, 'pay') || str_contains($normalizedStatus, 'act'));
@endphp
<body class="min-h-screen bg-zinc-100 p-4 text-zinc-900 antialiased sm:p-10 print:bg-white print:p-0">
    <div class="mx-auto mb-4 flex max-w-3xl items-center justify-between gap-3 print:hidden">
        <a href="{{ route('dashboard.billing') }}" class="inline-flex items-center gap-2 rounded-lg border border-zinc-300 bg-white px-3.5 py-2 text-xs font-semibold text-zinc-700 shadow-xs transition hover:bg-zinc-50">
            ← {{ __('Retour aux paiements') }}
        </a>
        <button type="button" onclick="window.print()" class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-4 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-emerald-500">
            {{ __('Imprimer / Enregistrer en PDF') }}
        </button>
    </div>

    <main class="mx-auto max-w-3xl overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-sm print:max-w-none print:rounded-none print:border-0 print:shadow-none">
        <div class="h-1.5 w-full bg-emerald-500"></div>

        <div class="p-6 sm:p-10">
            {{-- En-tête document --}}
            <header class="flex flex-wrap items-start justify-between gap-6 border-b border-zinc-100 pb-8">
                <div class="flex items-start gap-3.5">
                    <div class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-[#07110d] text-white shadow-xs">
                        <span class="text-xl font-bold tracking-tight">G<span class="text-emerald-400">.</span></span>
                    </div>
                    <div>
                        <p class="text-lg font-bold tracking-tight text-zinc-950">{{ config('app.name') }}</p>
                        <p class="text-xs text-zinc-500">{{ __('GauDev Academy · Formation professionnelle & mentorat') }}</p>
                        <p class="text-xs text-zinc-400">{{ __('Plateforme e-learning · Kinshasa & en ligne') }}</p>
                    </div>
                </div>

                <div class="text-left sm:text-right">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-zinc-400">{{ __('Reçu de paiement') }}</p>
                    <h1 class="mt-1 text-2xl font-bold tracking-tight text-zinc-950">N° {{ $invoiceNumber }}</h1>
                    <p class="mt-1 text-xs text-zinc-500">
                        {{ __('Émis le :date', ['date' => $issuedAt?->translatedFormat('d/m/Y') ?? now()->translatedFormat('d/m/Y')]) }}
                    </p>
                </div>
            </header>

            {{-- Facturé à & Cachet statut --}}
            <section class="mt-8 flex flex-wrap items-start justify-between gap-6">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-zinc-400">{{ __('Facturé à') }}</p>
                    <p class="mt-1.5 text-base font-bold text-zinc-950">{{ $owner?->name ?? '—' }}</p>
                    @if ($owner?->email)
                        <p class="mt-0.5 text-sm text-zinc-600">{{ $owner->email }}</p>
                    @endif
                </div>

                <div class="shrink-0 pt-1">
                    @if ($paidState)
                        <span class="inline-block -rotate-6 rounded-lg border-2 border-emerald-500 px-4 py-1 text-sm font-extrabold uppercase tracking-[0.2em] text-emerald-600">
                            {{ __('PAYÉ') }}
                        </span>
                    @else
                        <span class="inline-block -rotate-3 rounded-lg border-2 border-amber-500 px-4 py-1 text-xs font-extrabold uppercase tracking-[0.16em] text-amber-600">
                            {{ mb_strtoupper((string) $statusLabel) }}
                        </span>
                    @endif
                </div>
            </section>

            {{-- Tableau des lignes --}}
            <section class="mt-8 overflow-hidden rounded-xl border border-zinc-200">
                <table class="w-full border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-zinc-200 bg-emerald-50/70 text-[11px] font-semibold uppercase tracking-[0.12em] text-zinc-500">
                            <th class="px-5 py-3">{{ __('Désignation') }}</th>
                            <th class="px-4 py-3 text-center">{{ __('Qté') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('Prix') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        <tr>
                            <td class="px-5 py-4">
                                <p class="font-semibold text-zinc-950">{{ $itemTitle }}</p>
                                <p class="mt-0.5 text-xs text-zinc-500">{{ $itemSubtitle ?? __('Accès formation & ressources numériques') }}</p>
                            </td>
                            <td class="px-4 py-4 text-center tabular-nums text-zinc-700">1</td>
                            <td class="px-5 py-4 text-right font-medium tabular-nums text-zinc-900">
                                {{ \Illuminate\Support\Number::currency((float) ($amount + $discount), $currency) }}
                            </td>
                        </tr>
                        @if ($discount > 0)
                            <tr class="text-emerald-700">
                                <td colspan="2" class="px-5 py-3 text-xs font-medium">
                                    {{ __('Remise') }}@if (! empty($couponCode)) · {{ __('code :code', ['code' => $couponCode]) }}@endif
                                </td>
                                <td class="px-5 py-3 text-right text-xs font-semibold tabular-nums">
                                    -{{ \Illuminate\Support\Number::currency((float) $discount, $currency) }}
                                </td>
                            </tr>
                        @endif
                    </tbody>
                    <tfoot>
                        <tr class="border-t border-zinc-200 bg-emerald-50/40">
                            <td colspan="2" class="px-5 py-4 text-sm font-bold text-zinc-950">{{ __('Total payé') }}</td>
                            <td class="px-5 py-4 text-right text-xl font-bold tabular-nums text-zinc-950">
                                {{ \Illuminate\Support\Number::currency((float) $amount, $currency) }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </section>

            {{-- Métadonnées de transaction --}}
            <section class="mt-8 grid gap-6 border-b border-zinc-100 pb-8 sm:grid-cols-3">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-zinc-400">{{ __('Mode de paiement') }}</p>
                    <p class="mt-1.5 text-sm font-semibold text-zinc-900">{{ $methodLabel }}</p>
                </div>
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-zinc-400">{{ __('Référence de transaction') }}</p>
                    <p class="mt-1.5 font-mono text-sm font-semibold text-zinc-900">{{ $reference }}</p>
                </div>
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-zinc-400">{{ __('Date du paiement') }}</p>
                    <p class="mt-1.5 text-sm font-semibold text-zinc-900">
                        {{ $issuedAt?->translatedFormat('d/m/Y à H:i') ?? now()->translatedFormat('d/m/Y à H:i') }}
                    </p>
                </div>
            </section>

            {{-- Pied de page légal --}}
            <footer class="mt-6 flex flex-wrap items-end justify-between gap-4 text-xs text-zinc-500">
                <div class="max-w-md space-y-1">
                    <p>{{ __('Ce reçu est généré automatiquement et fait foi sans signature. Conservez-le comme justificatif de paiement.') }}</p>
                    <p class="text-zinc-400">{{ __('Statut du dossier : :status', ['status' => $statusLabel]) }}</p>
                </div>
                <div class="text-left sm:text-right">
                    <p class="text-zinc-400">{{ __('Besoin d’aide ?') }}</p>
                    <a href="{{ route('support') }}" class="font-semibold text-emerald-700 hover:underline">
                        {{ config('mail.from.address', 'support@gaudev.com') }}
                    </a>
                </div>
            </footer>
        </div>
    </main>
</body>
</html>
