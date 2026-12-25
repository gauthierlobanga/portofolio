<x-layouts::main
    title="{{ __('Suppression du compte et des données') }}"
    seoDescription="{{ __('Découvrez comment demander la suppression de votre compte GauDev et des données personnelles associées.') }}"
>
    <section class="legal-document-hero relative flex min-h-[15rem] flex-col items-center justify-center overflow-hidden bg-white px-4 py-10 dark:bg-zinc-950 sm:py-12">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 flex justify-center">
            <div class="absolute top-[-20%] left-1/2 aspect-square w-[38rem] max-w-[90vw] -translate-x-1/2 rounded-full bg-linear-to-br from-emerald-100/50 via-transparent to-transparent blur-[72px] dark:from-emerald-900/20 dark:to-transparent"></div>
            <div class="absolute inset-0 bg-[linear-gradient(to_right,#8080800a_1px,transparent_1px),linear-gradient(to_bottom,#8080800a_1px,transparent_1px)] bg-[size:24px_24px] [mask-image:radial-gradient(ellipse_60%_50%_at_50%_0%,#000_70%,transparent_100%)]"></div>
        </div>

        <div class="relative z-10 mx-auto w-full max-w-4xl">
            <div class="flex flex-col items-center text-center">
                <span class="mb-5 grid size-14 place-items-center rounded-md bg-emerald-50 text-emerald-700 ring-1 ring-emerald-900/10 dark:bg-emerald-950/40 dark:text-emerald-300 dark:ring-emerald-400/15">
                    <flux:icon.trash class="size-7" aria-hidden="true" />
                </span>

                <flux:badge color="emerald" class="mb-4 rounded-sm px-3 py-1 text-xs">{{ __('Données personnelles') }}</flux:badge>

                <h1 class="site-public-hero-title text-balance font-semibold tracking-tight text-zinc-950 dark:text-white">
                    {{ __('Suppression du compte et des données') }}
                </h1>

                <p class="site-public-hero-subtitle mt-4 max-w-2xl text-zinc-600 dark:text-zinc-400">
                    {{ __('Vous pouvez demander la suppression de votre compte GauDev et des données personnelles qui y sont associées.') }}
                </p>
            </div>
        </div>
    </section>

    <div class="mx-auto w-full max-w-5xl px-4 pb-14 pt-6 sm:px-6 sm:pb-20 sm:pt-8 lg:px-8">
        <div class="mx-auto grid max-w-4xl gap-4 sm:gap-5">
            <section class="border border-zinc-200/80 bg-white/85 p-5 shadow-sm sm:p-7 dark:border-white/[0.08] dark:bg-zinc-900/35" aria-labelledby="delete-from-account-heading">
                <div class="flex items-start gap-3 sm:gap-4">
                    <span class="mt-0.5 grid size-10 shrink-0 place-items-center rounded-md bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300">
                        <flux:icon.user-circle class="size-5" aria-hidden="true" />
                    </span>
                    <div class="min-w-0">
                        <h2 id="delete-from-account-heading" class="text-lg font-semibold tracking-tight text-zinc-950 dark:text-white">
                            {{ __('Depuis votre compte GauDev') }}
                        </h2>
                        <ol class="mt-3 list-decimal space-y-2 pl-5 text-sm leading-6 text-zinc-600 dark:text-zinc-300">
                            <li>{{ __('Connectez-vous, puis ouvrez Mon profil dans les paramètres de votre compte.') }}</li>
                            <li>{{ __('En bas de la page, choisissez Supprimer mon compte et confirmez votre demande.') }}</li>
                        </ol>
                        <p class="mt-3 text-sm leading-6 text-zinc-600 dark:text-zinc-400">
                            {{ __('Une confirmation du mot de passe est demandée avant la suppression.') }}
                        </p>
                        <a href="{{ route('profile.edit') }}" wire:navigate class="mt-5 inline-flex min-h-11 items-center justify-center gap-2 rounded-md bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700 dark:bg-emerald-500 dark:text-zinc-950 dark:hover:bg-emerald-400">
                            {{ __('Ouvrir Mon profil') }}
                            <flux:icon.arrow-up-right class="size-4" aria-hidden="true" />
                        </a>
                    </div>
                </div>
            </section>

            <section class="border border-zinc-200/80 bg-white/85 p-5 shadow-sm sm:p-7 dark:border-white/[0.08] dark:bg-zinc-900/35" aria-labelledby="delete-by-email-heading">
                <div class="flex items-start gap-3 sm:gap-4">
                    <span class="mt-0.5 grid size-10 shrink-0 place-items-center rounded-md bg-zinc-100 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">
                        <flux:icon.envelope class="size-5" aria-hidden="true" />
                    </span>
                    <div class="min-w-0">
                        <h2 id="delete-by-email-heading" class="text-lg font-semibold tracking-tight text-zinc-950 dark:text-white">
                            {{ __('Si vous ne pouvez pas accéder à votre compte') }}
                        </h2>
                        <p class="mt-2 text-sm leading-6 text-zinc-600 dark:text-zinc-300">
                            {{ __('Écrivez-nous depuis l’adresse e-mail associée à votre compte, en indiquant que vous demandez la suppression de votre compte et de vos données GauDev. Cela convient aussi si vous vous connectez avec Google ou GitHub et ne disposez pas d’un mot de passe GauDev.') }}
                        </p>
                        <a href="mailto:gauthierlobanga914@gmail.com?subject=Demande%20de%20suppression%20des%20donn%C3%A9es%20GauDev" class="mt-4 inline-flex min-h-11 max-w-full items-center gap-2 break-all text-sm font-semibold text-emerald-800 underline decoration-emerald-700/40 underline-offset-4 hover:text-emerald-600 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-emerald-700 dark:text-emerald-300 dark:hover:text-emerald-200">
                            <flux:icon.envelope class="size-4 shrink-0" aria-hidden="true" />
                            gauthierlobanga914@gmail.com
                        </a>
                        <p class="mt-3 text-xs leading-5 text-zinc-500 dark:text-zinc-400">
                            {{ __('Ne transmettez jamais votre mot de passe ni un code de connexion par e-mail. Nous pouvons vous demander des éléments limités pour vérifier que la demande vient du titulaire du compte.') }}
                        </p>
                    </div>
                </div>
            </section>

            <p class="px-1 text-sm leading-6 text-zinc-600 dark:text-zinc-400">
                {{ __('Les demandes sont examinées conformément à notre') }}
                <a href="{{ route('privacy') }}" class="font-medium text-emerald-800 underline decoration-emerald-700/40 underline-offset-4 hover:text-emerald-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700 dark:text-emerald-300 dark:hover:text-emerald-200">
                    {{ __('politique de confidentialité') }}
                </a>.
            </p>
        </div>
    </div>
</x-layouts::main>
