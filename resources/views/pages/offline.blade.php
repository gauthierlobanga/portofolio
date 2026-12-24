<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#087e5b">
    <title>{{ __('Mode hors ligne') }} — GauDev</title>
    @vite(['resources/css/app.css'])
    <style>
        @keyframes offline-orbit {
            0%, 100% { transform: translateY(0) rotate(-5deg); }
            50% { transform: translateY(-5px) rotate(5deg); }
        }
        @keyframes offline-pulse {
            0%, 100% { opacity: .35; transform: scale(.92); }
            50% { opacity: .8; transform: scale(1.08); }
        }
        .offline-orbit { animation: offline-orbit 5s ease-in-out infinite; transform-origin: center; }
        .offline-pulse { animation: offline-pulse 2.4s ease-in-out infinite; transform-origin: center; }
        @media (prefers-reduced-motion: reduce) {
            .offline-orbit, .offline-pulse { animation: none !important; }
        }
    </style>
</head>
<body class="flex min-h-dvh items-center justify-center bg-[#f1f7f4] px-4 py-8 text-[#10251d] dark:bg-[#050d0b] dark:text-zinc-100 sm:px-6">
    <main class="grid w-full max-w-3xl overflow-hidden border border-[#cfe3dc] bg-white shadow-[0_22px_64px_-40px_rgba(3,34,24,0.34)] dark:border-[#1a332c] dark:bg-[#0c1815] lg:grid-cols-[minmax(0,1fr)_15rem]">
        <section class="min-w-0 p-5 sm:p-8 lg:p-10">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5" aria-label="GauDev">
                <img src="{{ asset('pwa-192.png') }}" alt="" class="size-9 border border-emerald-700/10 object-cover dark:border-white/10">
                <span class="text-lg font-semibold tracking-tight">Gau<span class="text-emerald-700 dark:text-emerald-400">Dev</span></span>
            </a>

            <p class="mt-8 text-[0.68rem] font-semibold uppercase tracking-[0.18em] text-emerald-800 dark:text-emerald-300">{{ __('Connexion interrompue') }}</p>
            <h1 class="mt-2 text-2xl font-semibold tracking-tight sm:text-3xl">{{ __('Vous êtes hors ligne pour le moment.') }}</h1>
            <p class="mt-4 max-w-xl text-sm leading-6 text-[#526b60] dark:text-zinc-300 sm:text-base">
                {{ __('Votre connexion Internet semble indisponible. Vous pouvez retrouver les contenus déjà chargés sur cet appareil. Les messages en attente seront envoyés dès que le réseau sera rétabli.') }}
            </p>

            <p id="offline-queue-status" role="status" aria-live="polite" class="mt-5 hidden border border-emerald-600/15 bg-emerald-500/[0.06] px-3 py-2.5 text-sm font-medium text-emerald-900 dark:border-emerald-400/15 dark:text-emerald-200"></p>

            <div class="mt-7 flex flex-col-reverse gap-3 border-t border-[#dce9e3] pt-5 dark:border-white/[0.08] sm:flex-row sm:items-center sm:justify-between">
                <p class="text-xs leading-5 text-[#6b8076] dark:text-zinc-400">{{ __('La page se rétablira lorsque la connexion reviendra.') }}</p>
                <button type="button" onclick="window.location.reload()" class="inline-flex min-h-10 w-full items-center justify-center gap-2 border border-emerald-700/15 bg-emerald-700 px-4 text-sm font-semibold text-white transition-colors hover:bg-emerald-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 motion-reduce:transition-none sm:w-auto">
                    <svg viewBox="0 0 24 24" fill="none" class="size-4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M20 7v5h-5M4 17v-5h5" /><path d="M5.6 9a7 7 0 0 1 11.8-2L20 12M4 12l2.6 5a7 7 0 0 0 11.8-2" />
                    </svg>
                    {{ __('Réessayer') }}
                </button>
            </div>
        </section>

        <aside class="relative hidden min-h-64 overflow-hidden border-s border-emerald-950/[0.06] bg-[#edf7f2] dark:border-white/[0.06] dark:bg-[#09130f] lg:grid lg:place-items-center" aria-hidden="true">
            <div class="absolute inset-0 opacity-60" style="background-image: radial-gradient(#0b8f67 0.8px, transparent 0.8px); background-size: 18px 18px;"></div>
            <svg viewBox="0 0 240 210" fill="none" class="relative z-10 w-52 max-w-[82%] offline-orbit">
                <circle cx="120" cy="105" r="78" stroke="#78b9a0" stroke-opacity=".38" stroke-width="1.5" stroke-dasharray="4 7" />
                <circle class="offline-pulse" cx="120" cy="105" r="55" fill="#d5eee3" fill-opacity=".72" stroke="#0b8f67" stroke-opacity=".22" />
                <path d="M72 111a52 52 0 0 1 96 0" stroke="#087e5b" stroke-width="5" stroke-linecap="round" />
                <path d="M85 125a38 38 0 0 1 70 0" stroke="#087e5b" stroke-opacity=".72" stroke-width="5" stroke-linecap="round" />
                <path d="M101 139a21 21 0 0 1 38 0" stroke="#087e5b" stroke-opacity=".42" stroke-width="5" stroke-linecap="round" />
                <path d="m113 91 31 31m0-31-31 31" stroke="#b14f52" stroke-width="5" stroke-linecap="round" />
                <rect x="91" y="157" width="58" height="25" fill="#fff" stroke="#cfe3dc" />
                <circle cx="102" cy="169.5" r="2.5" fill="#b14f52" />
                <circle cx="112" cy="169.5" r="2.5" fill="#0b8f67" />
                <path d="M121 169.5h18" stroke="#8aa69a" stroke-width="2" stroke-linecap="round" />
                <circle cx="184" cy="56" r="5" fill="#0b8f67" fill-opacity=".45" />
                <circle cx="57" cy="153" r="4" fill="#0b8f67" fill-opacity=".3" />
            </svg>
            <span class="absolute bottom-6 text-xs font-medium tracking-wide text-[#58796b] dark:text-[#8ea99e]">{{ __('La connexion reviendra bientôt') }}</span>
        </aside>
    </main>

    <script>
        window.addEventListener("load", () => {
            let queue = [];
            try {
                queue = JSON.parse(window.localStorage.getItem("gaudev-campus-offline-message-queue") || "[]");
            } catch (_) {
                queue = [];
            }
            const status = document.getElementById("offline-queue-status");
            if (Array.isArray(queue) && queue.length && status) {
                status.textContent = "{{ __(':count message(s) en attente de synchronisation', ['count' => ':count']) }}".replace(":count", String(queue.length));
                status.classList.remove("hidden");
            }
        });
    </script>
</body>
</html>
