<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light dark">
    <title>{{ __('Reçu de paiement') }} {{ $invoiceNumber }} — {{ config('app.name') }}</title>
    @vite(['resources/css/app.css'])
    @fluxAppearance
</head>

@php
    $normalizedStatus = mb_strtolower((string) $statusLabel);
    $paidState = $isPaid ?? (str_contains($normalizedStatus, 'pay') || str_contains($normalizedStatus, 'act'));
@endphp

<body class="min-h-dvh bg-[#f4faf8] px-3 py-5 text-[#10231c] antialiased dark:bg-[#050d0b] dark:text-[#e8f2ef] print:bg-white print:p-0 print:text-zinc-900">
    <div class="mx-auto mb-4 flex w-full max-w-5xl flex-col justify-between gap-3 sm:flex-row sm:items-center print:hidden">
        <a href="{{ route('dashboard.billing') }}" class="inline-flex min-h-11 items-center gap-2 border border-[#d7e4dd] bg-white px-4 text-sm font-semibold text-[#345448] transition hover:border-emerald-600/40 hover:text-emerald-800 dark:border-white/10 dark:bg-[#0c1815] dark:text-[#c2d3cc] dark:hover:text-emerald-300">
            <flux:icon.arrow-left class="size-4" />
            {{ __('Retour aux paiements') }}
        </a>
        <button type="button" onclick="window.print()" class="inline-flex min-h-11 items-center justify-center gap-2 bg-emerald-600 px-5 text-sm font-semibold text-white transition hover:bg-emerald-700 dark:bg-emerald-500 dark:text-[#052017] dark:hover:bg-emerald-400">
            <flux:icon.printer class="size-4" />
            {{ __('Imprimer / Enregistrer en PDF') }}
        </button>
    </div>

    <main class="mx-auto w-full max-w-5xl overflow-hidden border border-[#d7e4dd] bg-white shadow-[0_18px_55px_-32px_rgba(4,32,23,0.32)] dark:border-white/10 dark:bg-[#0c1815] print:max-w-none print:border-0 print:bg-white print:shadow-none">
        <div class="h-1 w-full bg-emerald-500 print:bg-emerald-700"></div>

        <div class="p-4 sm:p-7 lg:p-10 print:p-8">
            <header class="flex flex-col justify-between gap-6 border-b border-[#e5eee9] pb-6 dark:border-white/10 sm:flex-row sm:items-start sm:pb-8">
                <div class="flex min-w-0 items-center gap-4">
                    <span class="grid size-12 shrink-0 place-items-center border border-emerald-600/20 bg-emerald-50 text-xl font-bold tracking-tight text-[#07110d] dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-white">
                        G<span class="text-emerald-600 dark:text-emerald-400">.</span>
                    </span>
                    <div class="min-w-0">
                        <p class="text-lg font-bold tracking-tight text-[#10231c] dark:text-white print:text-zinc-950">{{ config('app.name') }}</p>
                        <p class="mt-0.5 text-sm text-[#64776f] dark:text-[#91a89f] print:text-zinc-600">{{ __('GauDev Academy · Formation professionnelle & mentorat') }}</p>
                        <p class="mt-1 text-xs text-[#82948c] dark:text-[#789087] print:text-zinc-500">{{ __('Plateforme e-learning · Kinshasa & en ligne') }}</p>
                    </div>
                </div>

                <div class="sm:text-right">
                    <p class="font-mono text-[11px] font-semibold uppercase tracking-[.16em] text-emerald-700 dark:text-emerald-300 print:text-emerald-800">{{ __('Reçu de paiement') }}</p>
                    <h1 class="mt-1 break-all text-2xl font-bold tracking-tight text-[#10231c] dark:text-white print:text-zinc-950">N° {{ $invoiceNumber }}</h1>
                    <p class="mt-1 text-sm text-[#64776f] dark:text-[#91a89f] print:text-zinc-600">
                        {{ __('Émis le :date', ['date' => $issuedAt?->translatedFormat('d/m/Y') ?? now()->translatedFormat('d/m/Y')]) }}
                    </p>
                </div>
            </header>

            <section class="grid gap-5 border-b border-[#e5eee9] py-6 dark:border-white/10 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-center sm:py-7">
                <div>
                    <p class="font-mono text-[11px] font-semibold uppercase tracking-[.14em] text-[#82948c] dark:text-[#91a89f] print:text-zinc-500">{{ __('Facturé à') }}</p>
                    <p class="mt-1.5 text-lg font-semibold text-[#10231c] dark:text-white print:text-zinc-950">{{ $owner?->name ?? '—' }}</p>
                    @if ($owner?->email)
                        <p class="mt-0.5 break-all text-sm text-[#64776f] dark:text-[#a4b9b1] print:text-zinc-600">{{ $owner->email }}</p>
                    @endif
                </div>

                @if ($paidState)
                    <span class="inline-flex w-fit items-center gap-2 border border-emerald-600/25 bg-emerald-50 px-3 py-2 text-xs font-bold uppercase tracking-[.12em] text-emerald-800 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-300 print:border-emerald-700 print:bg-white print:text-emerald-800">
                        <flux:icon.check-circle class="size-4" />
                        {{ __('Payé') }}
                    </span>
                @else
                    <span class="inline-flex w-fit items-center gap-2 border border-amber-500/30 bg-amber-50 px-3 py-2 text-xs font-bold uppercase tracking-[.1em] text-amber-800 dark:border-amber-400/20 dark:bg-amber-400/10 dark:text-amber-200 print:border-amber-700 print:bg-white print:text-amber-800">
                        <flux:icon.clock class="size-4" />
                        {{ mb_strtoupper((string) $statusLabel) }}
                    </span>
                @endif
            </section>

            <section class="mt-6 overflow-x-auto border border-[#d7e4dd] dark:border-white/10 print:overflow-visible print:border-zinc-300">
                <table class="w-full min-w-[34rem] border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-[#d7e4dd] bg-[#f4faf8] font-mono text-[11px] font-semibold uppercase tracking-[.1em] text-[#64776f] dark:border-white/10 dark:bg-[#08120f] dark:text-[#a4b9b1] print:bg-zinc-100 print:text-zinc-600">
                            <th class="px-4 py-3 sm:px-5">{{ __('Désignation') }}</th>
                            <th class="px-4 py-3 text-center">{{ __('Qté') }}</th>
                            <th class="px-4 py-3 text-right sm:px-5">{{ __('Prix') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="px-4 py-4 sm:px-5 sm:py-5">
                                <p class="font-semibold text-[#10231c] dark:text-white print:text-zinc-950">{{ $itemTitle }}</p>
                                <p class="mt-1 text-xs leading-5 text-[#64776f] dark:text-[#91a89f] print:text-zinc-600">{{ $itemSubtitle ?? __('Accès formation & ressources numériques') }}</p>
                            </td>
                            <td class="px-4 py-4 text-center tabular-nums text-[#345448] dark:text-[#c2d3cc] print:text-zinc-700">1</td>
                            <td class="px-4 py-4 text-right font-medium tabular-nums text-[#10231c] dark:text-white sm:px-5 print:text-zinc-900">
                                {{ \Illuminate\Support\Number::currency((float) ($amount + $discount), $currency) }}
                            </td>
                        </tr>
                        @if ($discount > 0)
                            <tr class="border-t border-[#e5eee9] text-emerald-800 dark:border-white/10 dark:text-emerald-300 print:border-zinc-200 print:text-emerald-800">
                                <td colspan="2" class="px-4 py-3 text-xs font-medium sm:px-5">
                                    {{ __('Remise') }}@if (! empty($couponCode)) · {{ __('code :code', ['code' => $couponCode]) }}@endif
                                </td>
                                <td class="px-4 py-3 text-right text-xs font-semibold tabular-nums sm:px-5">
                                    -{{ \Illuminate\Support\Number::currency((float) $discount, $currency) }}
                                </td>
                            </tr>
                        @endif
                    </tbody>
                    <tfoot>
                        <tr class="border-t border-[#d7e4dd] bg-emerald-50/65 dark:border-white/10 dark:bg-emerald-400/5 print:border-zinc-300 print:bg-emerald-50">
                            <td colspan="2" class="px-4 py-4 text-sm font-bold text-[#10231c] dark:text-white sm:px-5 print:text-zinc-950">{{ __('Total payé') }}</td>
                            <td class="px-4 py-4 text-right text-lg font-bold tabular-nums text-emerald-800 dark:text-emerald-300 sm:px-5 print:text-emerald-800">
                                {{ \Illuminate\Support\Number::currency((float) $amount, $currency) }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </section>

            <section class="grid gap-5 border-b border-[#e5eee9] py-6 dark:border-white/10 sm:grid-cols-2 lg:grid-cols-3 print:border-zinc-200">
                <div class="min-w-0">
                    <p class="font-mono text-[11px] font-semibold uppercase tracking-[.12em] text-[#82948c] dark:text-[#91a89f] print:text-zinc-500">{{ __('Mode de paiement') }}</p>
                    <p class="mt-1.5 text-sm font-semibold text-[#10231c] dark:text-white print:text-zinc-900">{{ $methodLabel }}</p>
                </div>
                <div class="min-w-0">
                    <p class="font-mono text-[11px] font-semibold uppercase tracking-[.12em] text-[#82948c] dark:text-[#91a89f] print:text-zinc-500">{{ __('Référence de transaction') }}</p>
                    <p class="mt-1.5 break-all font-mono text-sm font-semibold text-[#10231c] dark:text-white print:text-zinc-900">{{ $reference }}</p>
                </div>
                <div class="min-w-0">
                    <p class="font-mono text-[11px] font-semibold uppercase tracking-[.12em] text-[#82948c] dark:text-[#91a89f] print:text-zinc-500">{{ __('Date du paiement') }}</p>
                    <p class="mt-1.5 text-sm font-semibold text-[#10231c] dark:text-white print:text-zinc-900">
                        {{ $issuedAt?->translatedFormat('d/m/Y à H:i') ?? now()->translatedFormat('d/m/Y à H:i') }}
                    </p>
                </div>
            </section>

            <footer class="mt-5 flex flex-col gap-4 text-xs leading-5 text-[#64776f] dark:text-[#91a89f] sm:flex-row sm:items-end sm:justify-between print:text-zinc-600">
                <div class="max-w-xl space-y-1">
                    <p>{{ __('Ce reçu est généré automatiquement et fait foi sans signature. Conservez-le comme justificatif de paiement.') }}</p>
                    <p class="text-[#82948c] dark:text-[#789087] print:text-zinc-500">{{ __('Statut du dossier : :status', ['status' => $statusLabel]) }}</p>
                </div>
                <div class="sm:text-right">
                    <p class="text-[#82948c] dark:text-[#789087] print:text-zinc-500">{{ __('Besoin d’aide ?') }}</p>
                    <a href="{{ route('support') }}" class="font-semibold text-emerald-800 underline-offset-4 hover:underline dark:text-emerald-300 print:text-emerald-800">
                        {{ config('mail.from.address', 'support@gaudev.com') }}
                    </a>
                </div>
            </footer>
        </div>
    </main>
</body>

</html>
