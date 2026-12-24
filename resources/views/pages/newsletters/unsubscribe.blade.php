<x-layouts::main title="{{ __('Gérer mon inscription à la newsletter') }}">
    <section class="relative isolate overflow-hidden bg-zinc-950 px-4 py-20 text-white sm:py-28">
        <div class="pointer-events-none absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_top,_rgba(16,185,129,0.18),_transparent_55%)]"></div>
        <div class="mx-auto max-w-xl rounded-3xl border border-white/10 bg-white/[0.04] p-8 shadow-2xl shadow-black/30 sm:p-10">
            <span class="inline-flex size-12 items-center justify-center rounded-2xl bg-emerald-400/10 text-emerald-300" aria-hidden="true">
                <svg class="size-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                </svg>
            </span>
            <p class="mt-7 text-sm font-semibold uppercase tracking-[0.2em] text-emerald-300">{{ __('Préférences e-mail') }}</p>
            <h1 class="mt-3 text-3xl font-semibold tracking-tight sm:text-4xl">{{ __('Gérer votre inscription') }}</h1>
            <p class="mt-4 leading-7 text-zinc-300">
                {{ __('Confirmez ci-dessous si vous souhaitez annuler cette demande ou vous désabonner de la newsletter GauDev.') }}
            </p>

            <form method="POST" action="{{ route('newsletter.unsubscribe.confirm', $token) }}" class="mt-8">
                @csrf
                <button type="submit" class="inline-flex min-h-12 w-full items-center justify-center rounded-xl bg-emerald-400 px-5 py-3 font-semibold text-zinc-950 transition hover:bg-emerald-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-300 focus-visible:ring-offset-2 focus-visible:ring-offset-zinc-950">
                    {{ __('Confirmer le désabonnement') }}
                </button>
            </form>

            <div class="mt-5 flex flex-wrap items-center justify-between gap-4 text-sm">
                <a href="{{ route('newsletter.preferences', $token) }}" class="inline-flex font-medium text-emerald-300 underline decoration-emerald-400/50 underline-offset-4 transition hover:text-emerald-200">
                    {{ __('Ajuster mes préférences plutôt que me désabonner') }}
                </a>
                <a href="{{ route('home') }}" class="inline-flex font-medium text-zinc-400 underline decoration-zinc-600 underline-offset-4 transition hover:text-white">
                    {{ __('Retour à l’accueil') }}
                </a>
            </div>
        </div>
    </section>
</x-layouts::main>
