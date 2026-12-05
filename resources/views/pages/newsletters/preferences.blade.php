<x-layouts::main title="{{ __('Préférences de newsletter') }}">
    <section class="relative isolate overflow-hidden bg-zinc-950 px-4 py-20 text-white sm:py-28">
        <div class="pointer-events-none absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_top,_rgba(16,185,129,0.18),_transparent_55%)]"></div>
        <div class="mx-auto max-w-xl rounded-3xl border border-white/10 bg-white/[0.04] p-8 shadow-2xl shadow-black/30 sm:p-10">
            <span class="inline-flex size-12 items-center justify-center rounded-2xl bg-emerald-400/10 text-emerald-300" aria-hidden="true">
                <flux:icon.adjustments-horizontal class="size-6" />
            </span>
            <p class="mt-7 text-sm font-semibold uppercase tracking-[0.2em] text-emerald-300">{{ __('Centre de préférences') }}</p>
            <h1 class="mt-3 text-3xl font-semibold tracking-tight sm:text-4xl">{{ __('Personnalisez vos envois') }}</h1>
            <p class="mt-4 leading-7 text-zinc-300">
                {{ __('Choisissez les thématiques et la fréquence qui vous conviennent pour l’adresse :email.', ['email' => $subscriber->email]) }}
            </p>

            @if (session('flash'))
                <div class="mt-6 rounded-xl border border-emerald-400/30 bg-emerald-500/15 px-4 py-3 text-sm font-medium text-emerald-200">
                    {{ session('flash') }}
                </div>
            @endif

            @php
                $selectedCategories = $subscriber->preferences_categories;
                $selectedFrequency = $subscriber->preferences_frequence;
            @endphp

            <form method="POST" action="{{ route('newsletter.preferences.update', $token) }}" class="mt-8 space-y-6">
                @csrf

                <fieldset class="space-y-3">
                    <legend class="text-sm font-semibold text-zinc-200">{{ __('Thématiques suivies') }}</legend>
                    <div class="grid gap-2.5 sm:grid-cols-2">
                        @foreach ([
                            'formations' => __('Nouvelles formations'),
                            'projets' => __('Études de cas & projets'),
                            'articles' => __('Articles techniques'),
                            'evenements' => __('Webinaires & ateliers'),
                        ] as $key => $label)
                            <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-white/10 bg-white/[0.03] px-3.5 py-3 text-sm text-zinc-200 hover:border-emerald-400/50">
                                <input type="checkbox" name="categories[]" value="{{ $key }}" @checked(in_array($key, $selectedCategories, true)) class="size-4 rounded border-zinc-600 bg-zinc-900 text-emerald-500 focus:ring-emerald-400">
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <div>
                    <label for="frequence" class="block text-sm font-semibold text-zinc-200">{{ __('Fréquence d’envoi') }}</label>
                    <select id="frequence" name="frequence" class="mt-2 min-h-11 w-full rounded-xl border border-white/15 bg-zinc-900 px-3.5 text-sm text-white focus:border-emerald-400 focus:outline-none">
                        <option value="toutes" @selected($selectedFrequency === 'toutes')>{{ __('Dès qu’une nouveauté est publiée') }}</option>
                        <option value="hebdomadaire" @selected($selectedFrequency === 'hebdomadaire')>{{ __('Résumé hebdomadaire') }}</option>
                        <option value="mensuel" @selected($selectedFrequency === 'mensuel')>{{ __('Condensé mensuel') }}</option>
                    </select>
                </div>

                <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-white/10 bg-white/[0.03] px-4 py-3 text-sm text-zinc-200">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" @checked($subscriber->is_active) class="size-4 rounded border-zinc-600 bg-zinc-900 text-emerald-500 focus:ring-emerald-400">
                    <span>{{ __('Maintenir mon abonnement actif') }}</span>
                </label>

                <button type="submit" class="inline-flex min-h-12 w-full items-center justify-center rounded-xl bg-emerald-400 px-5 py-3 font-semibold text-zinc-950 transition hover:bg-emerald-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-300">
                    {{ __('Enregistrer mes préférences') }}
                </button>
            </form>

            <div class="mt-6 flex flex-wrap items-center justify-between gap-4 text-sm">
                <a href="{{ route('home') }}" class="font-medium text-zinc-400 underline decoration-zinc-600 underline-offset-4 hover:text-white">{{ __('Retour à l’accueil') }}</a>
                <a href="{{ route('newsletter.unsubscribe', $token) }}" class="font-medium text-rose-300 underline decoration-rose-400/40 underline-offset-4 hover:text-rose-200">{{ __('Me désabonner complètement') }}</a>
            </div>
        </div>
    </section>
</x-layouts::main>
