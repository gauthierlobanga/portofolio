<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Mode hors ligne') }} — {{ config('app.name') }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-dvh items-center justify-center bg-[#f1f7f4] px-4 py-8 text-[#10251d] dark:bg-[#050d0b] dark:text-zinc-100 sm:px-6">
    <main class="w-full max-w-lg border border-[#cfe3dc] bg-white p-5 shadow-[0_18px_50px_-32px_rgba(3,34,24,0.3)] dark:border-[#1a332c] dark:bg-[#0c1815] sm:p-8">
        <div class="flex items-start gap-4">
            <span class="grid size-11 shrink-0 place-items-center border border-emerald-700/15 bg-emerald-600/[0.07] text-emerald-800 dark:border-emerald-300/15 dark:bg-emerald-400/[0.08] dark:text-emerald-300" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" class="size-5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M2.5 8.8a14 14 0 0 1 19 0M5.8 12.2a9 9 0 0 1 12.4 0M9.1 15.6a4.2 4.2 0 0 1 5.8 0M12 19h.01" />
                </svg>
            </span>
            <div class="min-w-0">
                <p class="text-[0.65rem] font-semibold uppercase tracking-[0.16em] text-emerald-800 dark:text-emerald-300">{{ __('GauDev · Connexion') }}</p>
                <h1 class="mt-2 text-xl font-semibold tracking-tight sm:text-2xl">{{ __('Vous êtes hors connexion') }}</h1>
            </div>
        </div>

        <p class="mt-5 text-sm leading-6 text-[#526b60] dark:text-zinc-300 sm:text-base">
            {{ __('La connexion Internet est momentanément indisponible. Les contenus déjà enregistrés sur cet appareil restent accessibles. Vos messages en attente seront transmis dès que vous serez de nouveau en ligne.') }}
        </p>

        <p id="offline-queue-status" role="status" aria-live="polite" class="mt-4 hidden border border-emerald-600/15 bg-emerald-500/[0.06] px-3 py-2.5 text-sm font-medium text-emerald-900 dark:border-emerald-400/15 dark:text-emerald-200"></p>

        <div class="mt-6 flex flex-col-reverse gap-3 border-t border-[#dce9e3] pt-5 dark:border-white/[0.08] sm:flex-row sm:items-center sm:justify-between">
            <p class="text-xs leading-5 text-[#6b8076] dark:text-zinc-400">{{ __('Votre espace se rétablira automatiquement au retour du réseau.') }}</p>
            <button type="button" onclick="window.location.reload()" class="inline-flex min-h-11 w-full items-center justify-center gap-2 border border-emerald-700/15 bg-emerald-700 px-4 text-sm font-semibold text-white transition-colors hover:bg-emerald-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 motion-reduce:transition-none sm:w-auto">
                <svg viewBox="0 0 24 24" fill="none" class="size-4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M20 7v5h-5M4 17v-5h5" /><path d="M5.6 9a7 7 0 0 1 11.8-2L20 12M4 12l2.6 5a7 7 0 0 0 11.8-2" />
                </svg>
                {{ __('Vérifier la connexion') }}
            </button>
        </div>
    </main>
    <script>
        window.addEventListener("load", () => {
            const queue = JSON.parse(window.localStorage.getItem("gaudev-campus-offline-message-queue") || "[]");
            const status = document.getElementById("offline-queue-status");
            if (queue.length && status) {
                status.textContent = "{{ __(':count message(s) en attente de synchronisation', ['count' => ':count']) }}".replace(":count", String(queue.length));
                status.classList.remove("hidden");
            }
        });
    </script>
</body>
</html>
