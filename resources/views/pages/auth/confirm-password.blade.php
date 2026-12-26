<x-layouts::auth :title="__('Confirmer le mot de passe')">
    @php
        $linkedSocialProviders = auth()->user()
            ->socialAccounts()
        ->whereIn('provider', ['google', 'github', 'facebook'])
            ->pluck('provider')
            ->all();
        $hasLinkedSocialAccount = $linkedSocialProviders !== [];
    @endphp

    <div class="flex flex-col gap-6">
        {{-- En‑tête --}}
        <div class="text-center">
            <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-sm border border-emerald-700/15 bg-emerald-50 text-emerald-800 dark:border-emerald-300/15 dark:bg-emerald-400/10 dark:text-emerald-300">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                </svg>
            </div>
            <h1 class="font-heading text-2xl font-semibold tracking-tight text-[#14231c] dark:text-white">
                {{ __('Confirmez votre mot de passe') }}
            </h1>
            <p class="mt-2 text-sm text-zinc-500 dark:text-zinc-400">
                {{ __('Zone sécurisée. Veuillez confirmer votre mot de passe avant de continuer.') }}
            </p>
        </div>

        <!-- Session Status -->
        <x-auth-session-status class="text-center" :status="session('status')" />

        {{-- Passkey --}}
        <x-passkey-verify
            options-route="passkey.confirm-options"
            submit-route="passkey.confirm"
            :label="__('Confirmer avec une clé d’accès')"
            :loading-label="__('Confirmation en cours...')"
            :separator="__('Ou confirmer avec votre mot de passe')"
        />

        @if ($hasLinkedSocialAccount)
            <section class="border border-emerald-900/10 bg-emerald-50/70 p-4 dark:border-emerald-300/10 dark:bg-emerald-400/[0.06] sm:p-5" aria-labelledby="social-reauth-title">
                <div class="flex items-start gap-3">
                    <span class="mt-0.5 inline-flex size-9 shrink-0 items-center justify-center border border-emerald-700/10 bg-white/80 text-emerald-800 dark:border-emerald-300/10 dark:bg-[#0b1711] dark:text-emerald-300" aria-hidden="true">
                        <flux:icon.shield-check class="size-4" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <h2 id="social-reauth-title" class="text-sm font-semibold text-[#14231c] dark:text-white">
                            {{ __('Confirmer avec un compte déjà lié') }}
                        </h2>
                        <p class="mt-1 text-sm leading-6 text-zinc-600 dark:text-zinc-300">
                            {{ __('Si votre compte GauDev n’a pas de mot de passe, confirmez votre identité auprès du fournisseur déjà associé. Aucun nouveau compte ne sera lié pendant cette étape.') }}
                        </p>

                        @error('social_reauthentication')
                            <p class="mt-3 text-sm font-medium text-rose-700 dark:text-rose-300" role="alert">{{ $message }}</p>
                        @enderror

                        <div class="mt-4 flex flex-col gap-2 sm:flex-row">
                            @foreach (['google' => 'Google', 'github' => 'GitHub', 'facebook' => 'Facebook'] as $provider => $label)
                                @if (in_array($provider, $linkedSocialProviders, true))
                                    <a href="{{ route('socialite.reauth.redirect', ['provider' => $provider]) }}"
                                        class="inline-flex min-h-11 items-center justify-center gap-2 border border-emerald-700/15 bg-white px-4 py-2.5 text-sm font-semibold text-[#14231c] transition hover:bg-emerald-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 dark:border-white/10 dark:bg-[#0b1711] dark:text-white dark:hover:bg-white/[0.06]">
                                        @if ($provider === 'facebook')
                                            <x-si-facebook class="size-4 text-[#0866ff]" aria-hidden="true" />
                                        @else
                                            <flux:icon name="{{ $provider === 'google' ? 'globe-alt' : 'code-bracket' }}" class="size-4 text-emerald-700 dark:text-emerald-300" aria-hidden="true" />
                                        @endif
                                        {{ __('Continuer avec :provider', ['provider' => $label]) }}
                                    </a>
                                @endif
                            @endforeach
                        </div>
                    </div>
                </div>
            </section>
        @endif

        {{-- Formulaire de confirmation par mot de passe --}}
        <form method="POST" action="{{ route('password.confirm.store') }}" class="flex flex-col gap-5">
            @csrf

            <div>
                <label class="mb-1.5 block text-sm font-medium text-zinc-700 dark:text-zinc-300" for="confirm-password">
                    {{ __('Mot de passe') }}
                </label>
                <input
                    id="confirm-password"
                    name="password"
                    type="password"
                    required
                    autocomplete="current-password"
                    placeholder="••••••••"
                    class="w-full rounded-sm border border-[#d7e5dc] bg-white px-4 py-2.5 text-sm text-[#14231c] placeholder:text-zinc-400 transition focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/20 dark:border-white/10 dark:bg-[#091410] dark:text-white dark:placeholder:text-zinc-500 dark:focus:border-emerald-400 dark:focus:ring-emerald-400/20"
                >
            </div>

            <button
                type="submit"
                class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-sm bg-emerald-700 px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-800 dark:bg-emerald-500 dark:text-[#062014] dark:hover:bg-emerald-400"
            >
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                </svg>
                {{ __('Confirmer') }}
            </button>
        </form>

        @if ($hasLinkedSocialAccount)
            <section class="border border-emerald-900/10 bg-emerald-50/70 p-4 dark:border-emerald-300/10 dark:bg-emerald-400/[0.06] sm:p-5" aria-labelledby="social-password-setup-title">
                <div class="flex items-start gap-3">
                    <span class="mt-0.5 inline-flex size-9 shrink-0 items-center justify-center border border-emerald-700/10 bg-white/80 text-emerald-800 dark:border-emerald-300/10 dark:bg-[#0b1711] dark:text-emerald-300" aria-hidden="true">
                        <flux:icon.shield-check class="size-4" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <h2 id="social-password-setup-title" class="text-sm font-semibold text-[#14231c] dark:text-white">
                            {{ __('Sécurisez votre compte GauDev') }}
                        </h2>
                        <p class="mt-1 text-sm leading-6 text-zinc-600 dark:text-zinc-300">
                            {{ __('Si vous vous connectez avec Google ou GitHub sans avoir défini de mot de passe GauDev, demandez un lien à usage unique à l’adresse vérifiée de votre compte. Définissez votre mot de passe, reconnectez-vous, puis confirmez-le ici avant d’activer l’authentification à deux facteurs ou une clé d’accès.') }}
                        </p>

                        <div class="mt-4 border-t border-emerald-900/10 pt-4 dark:border-emerald-300/10">
                            <h3 class="text-sm font-semibold text-[#14231c] dark:text-white">
                                {{ __('Définir un mot de passe GauDev') }}
                            </h3>
                            <p class="mt-1 text-sm leading-6 text-zinc-600 dark:text-zinc-300">
                                    {{ __('Un lien sécurisé sera envoyé à l’adresse vérifiée de votre compte. Vous serez déconnecté uniquement après l’envoi réussi.') }}
                            </p>

                            @error('password_setup')
                                <div class="mt-3" role="alert">
                                    <flux:callout variant="danger" icon="x-circle" :heading="$message" />
                                </div>
                            @enderror

                            <form method="POST" action="{{ route('socialite.password-setup') }}" class="mt-4">
                                @csrf
                                <button
                                    type="submit"
                                    class="inline-flex min-h-10 w-full items-center justify-center gap-2 border border-emerald-700/15 bg-emerald-700 px-3.5 py-2 text-sm font-semibold text-white transition hover:bg-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 dark:border-emerald-300/15 dark:bg-emerald-500 dark:text-[#062014] dark:hover:bg-emerald-400 dark:focus-visible:outline-emerald-300 sm:w-auto"
                                >
                                    <flux:icon.paper-airplane class="size-4" />
                                    {{ __('Recevoir le lien sécurisé et me déconnecter') }}
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </section>
        @endif
    </div>
</x-layouts::auth>
