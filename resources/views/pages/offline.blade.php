<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Mode hors ligne') }} — {{ config('app.name') }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen items-center justify-center bg-[#f4faf8] p-6 text-zinc-900 dark:bg-[#050d0b] dark:text-zinc-100">
    <main class="max-w-md space-y-4 rounded-3xl border border-[#cfe3dc] bg-white p-8 text-center dark:border-[#1a332c] dark:bg-[#0c1815]">
        <p class="text-xs font-semibold uppercase tracking-widest text-emerald-700 dark:text-emerald-400">GauDev PWA</p>
        <h1 class="text-2xl font-bold">{{ __('Vous êtes actuellement hors ligne') }}</h1>
        <p class="text-sm leading-6 text-zinc-600 dark:text-zinc-400">
            {{ __('Votre connexion Internet semble interrompue. Vos supports téléchargés restent accessibles localement et la synchronisation reprendra dès le retour en ligne.') }}
        </p>
        <p id="offline-queue-status" class="hidden rounded-xl border border-emerald-600/15 bg-emerald-500/[0.06] px-3 py-2 text-xs font-medium text-emerald-800 dark:border-emerald-400/15 dark:text-emerald-300"></p>
        <button type="button" onclick="window.location.reload()" class="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">
            {{ __('Réessayer') }}
        </button>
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
