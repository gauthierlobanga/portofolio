<x-layouts::auth :title="__('Réinitialiser le mot de passe')">
    <x-slot:heroHeadline>{{ __('Choisissez un nouveau mot de passe sécurisé.') }}</x-slot:heroHeadline>
    <x-slot:heroDescription>{{ __('Finalisez la récupération de votre accès en définissant un secret unique et robuste pour protéger votre parcours.') }}</x-slot:heroDescription>

    <div class="flex flex-col gap-6">
        <div class="space-y-3">
            <span class="inline-flex size-11 items-center justify-center rounded-sm border border-emerald-700/15 bg-emerald-50 text-emerald-800 dark:border-emerald-300/15 dark:bg-emerald-400/10 dark:text-emerald-300">
                <flux:icon.key class="size-5" />
            </span>
            <h1 class="font-heading text-2xl font-semibold tracking-tight text-[#14231c] dark:text-white sm:text-3xl">
                {{ __('Nouveau mot de passe') }}
            </h1>
            <p class="text-sm leading-6 text-zinc-500 dark:text-zinc-400">
                {{ __('Choisissez un mot de passe sécurisé pour votre compte.') }}
            </p>
        </div>

        <x-auth-session-status :status="session('status')" />

        <form method="POST" action="{{ route('password.update') }}" class="flex flex-col gap-4">
            @csrf
            <input type="hidden" name="token" value="{{ request()->route('token') }}">

            <flux:input
                name="email"
                type="email"
                :label="__('Adresse e-mail')"
                :value="request('email')"
                readonly
            />

            <flux:input
                id="new-password"
                name="password"
                type="password"
                :label="__('Nouveau mot de passe')"
                required
                autocomplete="new-password"
                placeholder="••••••••"
                viewable
            />

            <flux:input
                id="password-confirm"
                name="password_confirmation"
                type="password"
                :label="__('Confirmer le mot de passe')"
                required
                autocomplete="new-password"
                placeholder="••••••••"
                viewable
            />

            <button type="submit"
                class="inline-flex min-h-11 w-full items-center justify-center rounded-sm bg-emerald-700 px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-800 dark:bg-emerald-500 dark:text-[#062014] dark:hover:bg-emerald-400">
                {{ __('Réinitialiser le mot de passe') }}
            </button>
        </form>
    </div>
</x-layouts::auth>
