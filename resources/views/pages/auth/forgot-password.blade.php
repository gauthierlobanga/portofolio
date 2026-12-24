<x-layouts::auth :title="__('Mot de passe oublié')">
    <x-slot:heroHeadline>{{ __('Reprenez l’accès à votre compte.') }}</x-slot:heroHeadline>
    <x-slot:heroDescription>{{ __('En quelques clics, définissez un nouveau mot de passe et retrouvez vos formations, vos résultats et vos attestations.') }}</x-slot:heroDescription>
    <x-slot:heroPoints>
        <li class="flex items-center gap-3"><flux:icon.check class="size-4 shrink-0 text-emerald-400" /><span>{{ __('Un lien sécurisé, à usage unique') }}</span></li>
        <li class="flex items-center gap-3"><flux:icon.check class="size-4 shrink-0 text-emerald-400" /><span>{{ __('Déconnexion automatique de vos autres appareils') }}</span></li>
        <li class="flex items-center gap-3"><flux:icon.check class="size-4 shrink-0 text-emerald-400" /><span>{{ __('Aucune perte de progression') }}</span></li>
    </x-slot:heroPoints>

    <div class="flex flex-col gap-6">
        <div class="space-y-3">
            <span class="inline-flex size-11 items-center justify-center rounded-sm border border-emerald-700/15 bg-emerald-50 text-emerald-800 dark:border-emerald-300/15 dark:bg-emerald-400/10 dark:text-emerald-300">
                <flux:icon.lock-closed class="size-5" />
            </span>
            <h1 class="font-heading text-2xl font-semibold tracking-tight text-[#14231c] dark:text-white sm:text-3xl">
                {{ __('Mot de passe oublié ?') }}
            </h1>
            <p class="text-sm leading-6 text-zinc-500 dark:text-zinc-400">
                {{ __('Saisissez l’adresse e-mail de votre compte. Nous vous enverrons un lien pour choisir un nouveau mot de passe.') }}
            </p>
        </div>

        <x-auth-session-status :status="session('status')" />

        <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-4">
            @csrf

            <flux:input
                id="reset-email"
                name="email"
                type="email"
                :label="__('Adresse e-mail')"
                :value="old('email')"
                required
                autofocus
                autocomplete="email"
                placeholder="vous@exemple.com"
            />

            <button type="submit"
                class="inline-flex min-h-11 w-full items-center justify-center rounded-sm bg-emerald-700 px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-800 dark:bg-emerald-500 dark:text-[#062014] dark:hover:bg-emerald-400">
                {{ __('Envoyer le lien') }}
            </button>
        </form>

        <div class="text-center">
            <flux:link :href="route('login')" wire:navigate class="inline-flex items-center gap-1.5 text-sm font-semibold text-emerald-700 hover:text-emerald-600 dark:text-emerald-400">
                <flux:icon.arrow-left class="size-3.5" />
                {{ __('Retour à la connexion') }}
            </flux:link>
        </div>
    </div>
</x-layouts::auth>
