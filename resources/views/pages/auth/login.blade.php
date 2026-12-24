<x-layouts::auth :title="__('Se connecter')">
    <x-slot:heroHeadline>{{ __('Retrouvez votre espace d’apprentissage.') }}</x-slot:heroHeadline>
    <x-slot:heroDescription>{{ __('Reprenez vos modules exactement là où vous vous êtes arrêté, consultez vos évaluations et suivez vos certificats.') }}</x-slot:heroDescription>
    <x-slot:heroPoints>
        <li class="flex items-center gap-3"><flux:icon.check class="size-4 shrink-0 text-emerald-400" /><span>{{ __('Reprise directe sur votre dernier module en cours') }}</span></li>
        <li class="flex items-center gap-3"><flux:icon.check class="size-4 shrink-0 text-emerald-400" /><span>{{ __('Assistant GauDev intelligent inclus en temps réel') }}</span></li>
        <li class="flex items-center gap-3"><flux:icon.check class="size-4 shrink-0 text-emerald-400" /><span>{{ __('Notifications, récompenses et certificats vérifiés') }}</span></li>
    </x-slot:heroPoints>

    <div class="flex flex-col gap-6">
        <div class="space-y-2">
            <span class="inline-flex size-11 items-center justify-center rounded-sm border border-emerald-700/15 bg-emerald-50 text-emerald-800 dark:border-emerald-300/15 dark:bg-emerald-400/10 dark:text-emerald-300">
                <flux:icon.arrow-right-end-on-rectangle class="size-5" />
            </span>
            <h1 class="font-heading text-2xl font-semibold tracking-tight text-[#14231c] dark:text-white sm:text-3xl">
                {{ __('Heureux de vous revoir') }}
            </h1>
            <p class="text-sm leading-6 text-zinc-500 dark:text-zinc-400">
                {{ __('Connectez-vous avec votre compte pour accéder à votre tableau de bord.') }}
            </p>
        </div>

        <x-auth-session-status :status="session('status')" />

        <x-passkey-verify :autofill="true" />

        @php($socialProviders = app(\App\Services\SocialiteService::class)->getEnabledProviders())
        @if ($socialProviders !== [])
            <div class="space-y-3">
                @foreach ($socialProviders as $provider => $configuration)
                    <x-social-provider-button :provider="$provider" />
                @endforeach
                <div class="relative flex items-center py-1">
                    <div class="flex-grow border-t border-zinc-200 dark:border-zinc-800"></div>
                    <span class="mx-3 shrink-0 text-xs text-zinc-400">{{ __('ou par e-mail') }}</span>
                    <div class="flex-grow border-t border-zinc-200 dark:border-zinc-800"></div>
                </div>
            </div>
        @endif

        @error('social')
            <flux:callout variant="danger" icon="x-circle" :heading="$message" role="alert" />
        @enderror

        <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-4">
            @csrf

            <flux:input
                name="email"
                :label="__('Adresse e-mail')"
                :value="old('email')"
                type="email"
                required
                autofocus
                autocomplete="email webauthn"
                placeholder="vous@exemple.com"
            />

            <div class="relative">
                <flux:input
                    name="password"
                    :label="__('Mot de passe')"
                    type="password"
                    required
                    autocomplete="current-password"
                    :placeholder="__('Votre mot de passe')"
                    viewable
                />

                @if (Route::has('password.request'))
                    <flux:link class="absolute right-0 top-0 text-xs font-semibold text-emerald-700 hover:text-emerald-600 dark:text-emerald-400 dark:hover:text-emerald-300" :href="route('password.request')" wire:navigate>
                        {{ __('Mot de passe oublié ?') }}
                    </flux:link>
                @endif
            </div>

            <flux:checkbox name="remember" :label="__('Rester connecté sur cet appareil')" :checked="old('remember')" />

            <button type="submit" class="mt-1 inline-flex min-h-11 w-full items-center justify-center rounded-sm bg-emerald-700 px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-800 dark:bg-emerald-500 dark:text-[#062014] dark:hover:bg-emerald-400">
                {{ __('Se connecter') }}
            </button>
        </form>

        <p class="text-center text-sm text-zinc-500 dark:text-zinc-400">
            {{ __('Pas encore de compte ?') }}
            <flux:link :href="route('register')" wire:navigate class="ml-1 font-semibold text-emerald-700 hover:text-emerald-600 dark:text-emerald-400">
                {{ __('Créer mon compte') }}
            </flux:link>
        </p>
    </div>
</x-layouts::auth>
