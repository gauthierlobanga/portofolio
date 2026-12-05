<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Facture') }} {{ $invoiceNumber }} — {{ config('app.name') }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-zinc-50 p-6 text-zinc-900 sm:p-10">
    <main class="mx-auto max-w-2xl rounded-2xl border border-zinc-200 bg-white p-8 shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-4 border-b border-zinc-200 pb-6">
            <div>
                <p class="text-xs font-semibold uppercase tracking-widest text-emerald-700">{{ config('app.name') }}</p>
                <h1 class="mt-1 text-2xl font-bold text-zinc-950">{{ __('Facture') }} {{ $invoiceNumber }}</h1>
                <p class="mt-1 text-sm text-zinc-500">
                    {{ __('Émise le :date', ['date' => $issuedAt?->translatedFormat('d F Y à H:i') ?? now()->translatedFormat('d F Y')]) }}
                </p>
            </div>
            <button type="button" onclick="window.print()" class="rounded-lg border border-zinc-300 px-3 py-1.5 text-xs font-semibold text-zinc-700 hover:bg-zinc-50 print:hidden">
                {{ __('Imprimer / PDF') }}
            </button>
        </div>

        <div class="mt-6 grid gap-4 sm:grid-cols-2">
            <div>
                <p class="text-xs font-semibold uppercase text-zinc-400">{{ __('Client / Apprenant') }}</p>
                <p class="mt-1 font-medium text-zinc-900">{{ $owner?->name ?? '—' }}</p>
                <p class="text-sm text-zinc-500">{{ $owner?->email ?? '' }}</p>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase text-zinc-400">{{ __('Règlement') }}</p>
                <p class="mt-1 text-sm text-zinc-700">{{ __('Canal :method', ['method' => $methodLabel]) }}</p>
                <p class="text-sm text-zinc-700">{{ __('Référence :ref', ['ref' => $reference]) }}</p>
                <p class="text-sm font-semibold text-emerald-700">{{ __('Statut :status', ['status' => $statusLabel]) }}</p>
            </div>
        </div>

        <table class="mt-8 w-full border-collapse text-left text-sm">
            <thead>
                <tr class="border-b border-zinc-200 text-xs uppercase text-zinc-500">
                    <th class="py-2">{{ __('Description') }}</th>
                    <th class="py-2 text-right">{{ __('Montant') }}</th>
                </tr>
            </thead>
            <tbody>
                <tr class="border-b border-zinc-100">
                    <td class="py-3 font-medium text-zinc-900">{{ $itemTitle }}</td>
                    <td class="py-3 text-right tabular-nums">{{ number_format((float) ($amount + $discount), 2, ',', ' ') }} {{ $currency }}</td>
                </tr>
                @if ($discount > 0)
                    <tr class="border-b border-zinc-100 text-emerald-700">
                        <td class="py-2">{{ __('Remise coupon') }}</td>
                        <td class="py-2 text-right tabular-nums">-{{ number_format((float) $discount, 2, ',', ' ') }} {{ $currency }}</td>
                    </tr>
                @endif
            </tbody>
            <tfoot>
                <tr>
                    <td class="pt-4 text-base font-bold text-zinc-950">{{ __('Total') }}</td>
                    <td class="pt-4 text-right text-base font-bold tabular-nums text-zinc-950">{{ number_format((float) $amount, 2, ',', ' ') }} {{ $currency }}</td>
                </tr>
            </tfoot>
        </table>
    </main>
</body>
</html>
