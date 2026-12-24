<x-layouts::announcement-registration :title="__('Accès à l’événement indisponible')">
    <main class="grid min-h-[70vh] place-items-center bg-[#f4faf8] px-4 py-12 text-[#10251d] dark:bg-[#050c09] dark:text-zinc-100 sm:px-6">
        <section class="w-full max-w-2xl space-y-5">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-emerald-800 hover:text-emerald-950 dark:text-emerald-300 dark:hover:text-emerald-200">
                <flux:icon.arrow-left class="size-4" aria-hidden="true" />
                {{ __('Retour à GauDev') }}
            </a>

            <div class="rounded-sm border border-emerald-950/[0.08] bg-white p-5 shadow-sm dark:border-white/[0.08] dark:bg-[#091511] sm:p-7">
                <span class="mb-4 grid size-11 place-items-center rounded-sm bg-amber-100 text-amber-800 dark:bg-amber-950/50 dark:text-amber-300">
                    <flux:icon.clock class="size-5" aria-hidden="true" />
                </span>
                <h1 class="text-2xl font-semibold tracking-tight sm:text-3xl">{{ __('Accès à l’événement indisponible') }}</h1>
                <flux:callout class="mt-5 w-full" variant="warning" icon="clock" :heading="__('Événement clôturé ou lien expiré')">
                    <flux:callout.text>{{ $message }}</flux:callout.text>
                </flux:callout>
                <p class="mt-4 text-sm leading-6 text-[#587068] dark:text-[#a6b9b1]">
                    {{ __('Les inscriptions et liens de session ne restent actifs que pendant la période prévue. Contactez l’équipe GauDev si vous pensez qu’il s’agit d’une erreur.') }}
                </p>
                <a href="{{ route('contact') }}" class="mt-5 inline-flex min-h-10 items-center justify-center gap-2 rounded-xs bg-emerald-700 px-4 text-sm font-semibold text-white hover:bg-emerald-800 dark:bg-emerald-500 dark:text-[#05110c] dark:hover:bg-emerald-400">
                    {{ __('Contacter GauDev') }}
                    <flux:icon.arrow-up-right class="size-4" aria-hidden="true" />
                </a>
            </div>
        </section>
    </main>
</x-layouts::announcement-registration>
