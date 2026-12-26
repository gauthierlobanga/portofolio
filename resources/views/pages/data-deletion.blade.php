<x-layouts::main
    title="{{ __('Suppression du compte et des données') }}"
    seoDescription="{{ __('Découvrez comment demander la suppression de votre compte GauDev et des données personnelles associées.') }}"
>
    <section class="legal-document-hero relative overflow-hidden bg-white py-10 dark:bg-zinc-950 sm:py-14">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 flex justify-center">
            <div class="absolute top-[-20%] left-1/2 aspect-square w-[38rem] max-w-[90vw] -translate-x-1/2 rounded-full bg-linear-to-br from-emerald-100/50 via-transparent to-transparent blur-[72px] dark:from-emerald-900/20 dark:to-transparent"></div>
            <div class="absolute inset-0 bg-[linear-gradient(to_right,#8080800a_1px,transparent_1px),linear-gradient(to_bottom,#8080800a_1px,transparent_1px)] bg-[size:24px_24px] [mask-image:radial-gradient(ellipse_60%_50%_at_50%_0%,#000_70%,transparent_100%)]"></div>
        </div>

        <div class="relative z-10 mx-auto w-full max-w-5xl px-4 sm:px-6 lg:px-8">
            <div class="max-w-3xl">
                <span class="inline-flex items-center gap-2 rounded-full border border-emerald-800/10 bg-emerald-50 px-3 py-1.5 text-xs font-semibold tracking-wide text-emerald-800 dark:border-emerald-300/15 dark:bg-emerald-950/50 dark:text-emerald-300">
                    <flux:icon.shield-check class="size-4" aria-hidden="true" />
                    {{ __('Vos données, votre choix') }}
                </span>

                <h1 class="site-public-hero-title mt-4 text-balance font-semibold tracking-tight text-zinc-950 dark:text-white">
                    {{ __('Suppression du compte et des données') }}
                </h1>

                <p class="site-public-hero-subtitle mt-3 max-w-2xl text-zinc-600 dark:text-zinc-400">
                    {{ __('Retrouvez les étapes pour demander la suppression de votre compte GauDev et des données personnelles qui y sont associées.') }}
                </p>
            </div>
        </div>
    </section>

    <div class="mx-auto w-full max-w-5xl px-4 pb-14 pt-5 sm:px-6 sm:pb-20 sm:pt-8 lg:px-8">
        <div class="grid items-start gap-5 lg:grid-cols-3 lg:gap-6">
            <div class="min-w-0 space-y-4 sm:space-y-5 lg:col-span-2">
                <section class="overflow-hidden rounded-xl border border-zinc-200/80 bg-white shadow-sm dark:border-white/[0.08] dark:bg-zinc-900/45" aria-labelledby="deletion-steps-heading">
                    <div class="border-b border-zinc-200/70 px-5 py-5 sm:px-7 dark:border-white/[0.07]">
                        <div class="flex items-start gap-3 sm:gap-4">
                            <span class="grid size-10 shrink-0 place-items-center rounded-lg bg-emerald-50 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300">
                                <flux:icon.user-circle class="size-5" aria-hidden="true" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-xs font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">{{ __('Depuis votre compte') }}</p>
                                <h2 id="deletion-steps-heading" class="mt-1 text-lg font-semibold tracking-tight text-zinc-950 dark:text-white sm:text-xl">
                                    {{ __('Comment demander la suppression') }}
                                </h2>
                            </div>
                        </div>
                    </div>

                    <ol class="divide-y divide-zinc-200/70 px-5 sm:px-7 dark:divide-white/[0.07]">
                        <li class="flex gap-3 py-4 sm:gap-4">
                            <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-emerald-50 text-sm font-semibold text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300">1</span>
                            <div class="min-w-0 pt-0.5">
                                <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ __('Ouvrez votre profil') }}</h3>
                                <p class="mt-1 text-sm leading-6 text-zinc-600 dark:text-zinc-400">{{ __('Connectez-vous au compte concerné, puis ouvrez Mon profil dans les paramètres.') }}</p>
                            </div>
                        </li>
                        <li class="flex gap-3 py-4 sm:gap-4">
                            <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-emerald-50 text-sm font-semibold text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300">2</span>
                            <div class="min-w-0 pt-0.5">
                                <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ __('Choisissez Supprimer mon compte') }}</h3>
                                <p class="mt-1 text-sm leading-6 text-zinc-600 dark:text-zinc-400">{{ __('Cette option se trouve en bas de la page de profil.') }}</p>
                            </div>
                        </li>
                        <li class="flex gap-3 py-4 sm:gap-4">
                            <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-emerald-50 text-sm font-semibold text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300">3</span>
                            <div class="min-w-0 pt-0.5">
                                <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ __('Confirmez votre demande') }}</h3>
                                <p class="mt-1 text-sm leading-6 text-zinc-600 dark:text-zinc-400">{{ __('Saisissez le mot de passe demandé et confirmez la suppression définitive.') }}</p>
                            </div>
                        </li>
                    </ol>

                    <div class="border-t border-zinc-200/70 bg-zinc-50/70 px-5 py-4 sm:px-7 dark:border-white/[0.07] dark:bg-white/[0.02]">
                        <p class="flex items-start gap-2 text-sm leading-6 text-zinc-600 dark:text-zinc-400">
                            <flux:icon.information-circle class="mt-0.5 size-4 shrink-0 text-emerald-700 dark:text-emerald-300" aria-hidden="true" />
                            <span>{{ __('La suppression est définitive. Vérifiez que vous êtes connecté au compte que vous souhaitez supprimer.') }}</span>
                        </p>
                    </div>
                </section>

                <section class="rounded-xl border border-zinc-200/80 bg-white p-5 shadow-sm sm:p-7 dark:border-white/[0.08] dark:bg-zinc-900/45" aria-labelledby="deletion-email-heading">
                    <div class="flex items-start gap-3 sm:gap-4">
                        <span class="grid size-10 shrink-0 place-items-center rounded-lg bg-zinc-100 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">
                            <flux:icon.envelope class="size-5" aria-hidden="true" />
                        </span>
                        <div class="min-w-0">
                            <p class="text-xs font-semibold uppercase tracking-[0.14em] text-zinc-500 dark:text-zinc-400">{{ __('Besoin d’aide') }}</p>
                            <h2 id="deletion-email-heading" class="mt-1 text-lg font-semibold tracking-tight text-zinc-950 dark:text-white">
                                {{ __('Vous ne pouvez pas confirmer depuis votre compte ?') }}
                            </h2>
                            <p class="mt-2 text-sm leading-6 text-zinc-600 dark:text-zinc-300">
                                {{ __('Écrivez-nous depuis l’adresse e-mail associée au compte et demandez la suppression de votre compte et de vos données GauDev. Utilisez cette option si vous ne pouvez pas vous connecter ou si vous vous connectez avec Google ou GitHub sans mot de passe GauDev.') }}
                            </p>
                            <a href="mailto:gauthierlobanga914@gmail.com?subject=Demande%20de%20suppression%20des%20donn%C3%A9es%20GauDev" class="mt-4 inline-flex min-h-11 max-w-full items-center gap-2 break-all text-sm font-semibold text-emerald-800 underline decoration-emerald-700/40 underline-offset-4 hover:text-emerald-600 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-emerald-700 dark:text-emerald-300 dark:hover:text-emerald-200">
                                <flux:icon.envelope class="size-4 shrink-0" aria-hidden="true" />
                                gauthierlobanga914@gmail.com
                            </a>
                            <p class="mt-3 text-xs leading-5 text-zinc-500 dark:text-zinc-400">
                                {{ __('Ne transmettez jamais votre mot de passe ni un code de connexion par e-mail. Des éléments limités peuvent être demandés pour vérifier que la demande vient du titulaire du compte.') }}
                            </p>
                        </div>
                    </div>
                </section>

                <section class="rounded-xl border border-zinc-200/80 bg-white p-5 shadow-sm sm:p-7 dark:border-white/[0.08] dark:bg-zinc-900/45" aria-labelledby="deletion-data-heading">
                    <div class="flex items-start gap-3 sm:gap-4">
                        <span class="grid size-10 shrink-0 place-items-center rounded-lg bg-zinc-100 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">
                            <flux:icon.document-text class="size-5" aria-hidden="true" />
                        </span>
                        <div class="min-w-0">
                            <p class="text-xs font-semibold uppercase tracking-[0.14em] text-zinc-500 dark:text-zinc-400">{{ __('Traitement') }}</p>
                            <h2 id="deletion-data-heading" class="mt-1 text-lg font-semibold tracking-tight text-zinc-950 dark:text-white">
                                {{ __('Données concernées') }}
                            </h2>
                            <p class="mt-2 text-sm leading-6 text-zinc-600 dark:text-zinc-300">
                                {{ __('La demande porte sur votre compte et les données personnelles qui y sont associées. Certaines informations peuvent être conservées lorsqu’une obligation légale l’exige. Consultez la politique de confidentialité pour en savoir plus.') }}
                            </p>
                            <a href="{{ route('privacy') }}" class="mt-3 inline-flex min-h-10 items-center gap-1.5 text-sm font-semibold text-emerald-800 underline decoration-emerald-700/40 underline-offset-4 hover:text-emerald-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700 dark:text-emerald-300 dark:hover:text-emerald-200">
                                {{ __('Lire la politique de confidentialité') }}
                                <flux:icon.arrow-up-right class="size-4" aria-hidden="true" />
                            </a>
                        </div>
                    </div>
                </section>
            </div>

            <aside class="min-w-0 lg:sticky lg:top-6" aria-labelledby="deletion-action-heading">
                <section class="overflow-hidden rounded-xl border border-emerald-900/10 bg-white shadow-sm dark:border-emerald-300/10 dark:bg-zinc-900/70">
                    <div class="border-b border-emerald-900/[0.07] bg-emerald-50/70 px-5 py-5 dark:border-emerald-300/[0.08] dark:bg-emerald-950/30 sm:px-6">
                        <span class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">
                            <span class="size-2 rounded-full bg-emerald-600 dark:bg-emerald-400" aria-hidden="true"></span>
                            {{ __('Action sécurisée') }}
                        </span>
                        <h2 id="deletion-action-heading" class="mt-2 text-xl font-semibold tracking-tight text-zinc-950 dark:text-white">
                            {{ __('Commencer la demande') }}
                        </h2>
                        <p class="mt-2 text-sm leading-6 text-zinc-600 dark:text-zinc-300">
                            {{ __('Ouvrez les paramètres de votre compte pour accéder à la suppression.') }}
                        </p>
                    </div>

                    <div class="space-y-4 p-5 sm:p-6">
                        <a href="{{ route('profile.edit') }}" wire:navigate class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700 dark:bg-emerald-500 dark:text-zinc-950 dark:hover:bg-emerald-400">
                            {{ __('Accéder à Mon profil') }}
                            <flux:icon.arrow-right class="size-4" aria-hidden="true" />
                        </a>

                        <a href="mailto:gauthierlobanga914@gmail.com?subject=Demande%20de%20suppression%20des%20donn%C3%A9es%20GauDev" class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg border border-zinc-200 bg-white px-4 py-2.5 text-sm font-semibold text-zinc-800 transition-colors hover:border-emerald-700/40 hover:bg-emerald-50/50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700 dark:border-white/10 dark:bg-zinc-900 dark:text-zinc-100 dark:hover:border-emerald-300/30 dark:hover:bg-emerald-950/30">
                            <flux:icon.envelope class="size-4" aria-hidden="true" />
                            {{ __('Contacter le support') }}
                        </a>

                        <div class="flex items-start gap-2.5 rounded-lg border border-amber-700/15 bg-amber-50/70 p-3.5 text-xs leading-5 text-amber-950 dark:border-amber-300/15 dark:bg-amber-950/25 dark:text-amber-100">
                            <flux:icon.lock-closed class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                            <p>{{ __('Ne communiquez jamais votre mot de passe ou vos codes de sécurité au support.') }}</p>
                        </div>
                    </div>
                </section>
            </aside>
        </div>
    </div>
</x-layouts::main>
