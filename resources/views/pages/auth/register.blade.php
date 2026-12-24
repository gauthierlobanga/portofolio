<x-layouts::auth :title="__('Créer un compte')">
    <x-slot:heroHeadline>{{ __('Commencez à apprendre aujourd’hui.') }}</x-slot:heroHeadline>
    <x-slot:heroDescription>{{ __('Créez votre compte gratuit pour suivre des formations en ligne, réserver une session en présentiel et valider vos compétences.') }}</x-slot:heroDescription>
    <x-slot:heroPoints>
        <li class="flex items-center gap-3"><flux:icon.check class="size-4 shrink-0 text-emerald-400" /><span>{{ __('Votre progression enregistrée automatiquement') }}</span></li>
        <li class="flex items-center gap-3"><flux:icon.check class="size-4 shrink-0 text-emerald-400" /><span>{{ __('Un espace de questions-réponses avec les formateurs') }}</span></li>
        <li class="flex items-center gap-3"><flux:icon.check class="size-4 shrink-0 text-emerald-400" /><span>{{ __('Des attestations téléchargeables et vérifiables') }}</span></li>
    </x-slot:heroPoints>

    <div class="flex flex-col gap-5">
        <div class="space-y-1.5">
            <h1 class="font-heading text-2xl font-semibold tracking-tight text-[#14231c] dark:text-white sm:text-3xl">
                {{ __('Créer mon compte') }}
            </h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">
                {{ __('Gratuit, en moins de deux minutes.') }}
            </p>
        </div>

        <x-auth-session-status :status="session('status')" />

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

        <form method="POST" action="{{ route('register.store') }}" class="flex flex-col gap-4">
            @csrf

            <flux:input
                name="name"
                :label="__('Nom complet')"
                :value="old('name')"
                type="text"
                required
                autofocus
                autocomplete="name"
                placeholder="{{ __('Votre nom') }}"
            />

            <flux:input
                name="email"
                :label="__('Adresse e-mail')"
                :value="old('email')"
                type="email"
                required
                autocomplete="email"
                placeholder="vous@exemple.com"
            />

            {{-- Mot de passe + jauge de force + checklist conforme à la maquette 00b34fd4 --}}
            <div x-data="{
                password: '',
                get hasLength() { return this.password.length >= 8; },
                get hasCases() { return /[A-Z]/.test(this.password) && /[a-z]/.test(this.password); },
                get hasNumber() { return /[0-9]/.test(this.password); },
                get hasSymbol() { return /[^A-Za-z0-9]/.test(this.password); },
                get strengthCount() {
                    return (this.hasLength ? 1 : 0) + (this.hasCases ? 1 : 0) + (this.hasNumber ? 1 : 0) + (this.hasSymbol ? 1 : 0);
                },
                get strengthLabel() {
                    if (this.password.length === 0) return '{{ __('Saisissez un mot de passe') }}';
                    if (this.strengthCount <= 1) return '{{ __('Faible') }}';
                    if (this.strengthCount === 2) return '{{ __('Moyen') }}';
                    if (this.strengthCount === 3) return '{{ __('Solide') }}';
                    return '{{ __('Excellent') }}';
                }
            }" class="space-y-3">
                <flux:input
                    name="password"
                    x-model="password"
                    :label="__('Mot de passe')"
                    type="password"
                    required
                    autocomplete="new-password"
                    placeholder="••••••••"
                    viewable
                />

                <div class="grid grid-cols-4 gap-1.5" aria-hidden="true">
                    <span class="h-1 rounded-full transition-colors" :class="strengthCount >= 1 ? 'bg-emerald-500' : 'bg-zinc-200 dark:bg-zinc-800'"></span>
                    <span class="h-1 rounded-full transition-colors" :class="strengthCount >= 2 ? 'bg-emerald-500' : 'bg-zinc-200 dark:bg-zinc-800'"></span>
                    <span class="h-1 rounded-full transition-colors" :class="strengthCount >= 3 ? 'bg-emerald-500' : 'bg-zinc-200 dark:bg-zinc-800'"></span>
                    <span class="h-1 rounded-full transition-colors" :class="strengthCount >= 4 ? 'bg-emerald-500' : 'bg-zinc-200 dark:bg-zinc-800'"></span>
                </div>

                <p class="text-xs text-zinc-500 dark:text-zinc-400">
                    {{ __('Force :') }} <strong class="font-semibold text-zinc-900 dark:text-white" x-text="strengthLabel"></strong>
                </p>

                <ul class="space-y-1.5 text-xs">
                    <li class="flex items-center gap-2" :class="hasLength ? 'font-medium text-emerald-600 dark:text-emerald-400' : 'text-zinc-500 dark:text-zinc-400'">
                        <flux:icon.check x-show="hasLength" class="size-4 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
                        <flux:icon.minus x-show="!hasLength" class="size-4 text-zinc-400 dark:text-zinc-500" aria-hidden="true" />
                        <span>{{ __('Au moins 8 caractères') }}</span>
                    </li>
                    <li class="flex items-center gap-2" :class="hasCases ? 'font-medium text-emerald-600 dark:text-emerald-400' : 'text-zinc-500 dark:text-zinc-400'">
                        <flux:icon.check x-show="hasCases" class="size-4 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
                        <flux:icon.minus x-show="!hasCases" class="size-4 text-zinc-400 dark:text-zinc-500" aria-hidden="true" />
                        <span>{{ __('Une majuscule et une minuscule') }}</span>
                    </li>
                    <li class="flex items-center gap-2" :class="hasNumber ? 'font-medium text-emerald-600 dark:text-emerald-400' : 'text-zinc-500 dark:text-zinc-400'">
                        <flux:icon.check x-show="hasNumber" class="size-4 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
                        <flux:icon.minus x-show="!hasNumber" class="size-4 text-zinc-400 dark:text-zinc-500" aria-hidden="true" />
                        <span>{{ __('Un chiffre') }}</span>
                    </li>
                    <li class="flex items-center gap-2" :class="hasSymbol ? 'font-medium text-emerald-600 dark:text-emerald-400' : 'text-zinc-500 dark:text-zinc-400'">
                        <flux:icon.check x-show="hasSymbol" class="size-4 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
                        <flux:icon.minus x-show="!hasSymbol" class="size-4 text-zinc-400 dark:text-zinc-500" aria-hidden="true" />
                        <span>{{ __('Un symbole (! ? @ #...)') }}</span>
                    </li>
                </ul>
            </div>

            <flux:input
                name="password_confirmation"
                :label="__('Confirmer le mot de passe')"
                type="password"
                required
                autocomplete="new-password"
                placeholder="••••••••"
                viewable
            />

            <p class="text-xs leading-5 text-zinc-500 dark:text-zinc-400">
                {{ __('En créant un compte, vous acceptez nos') }}
                <a href="{{ route('terms') }}" class="font-medium text-emerald-700 hover:underline dark:text-emerald-400">{{ __('conditions d’utilisation') }}</a>
                {{ __('et la') }}
                <a href="{{ route('privacy') }}" class="font-medium text-emerald-700 hover:underline dark:text-emerald-400">{{ __('politique de confidentialité') }}</a>.
            </p>

            <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center rounded-sm bg-emerald-700 px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-800 dark:bg-emerald-500 dark:text-[#062014] dark:hover:bg-emerald-400">
                {{ __('Créer mon compte') }}
            </button>
        </form>

        <p class="text-center text-sm text-zinc-500 dark:text-zinc-400">
            {{ __('Déjà inscrit ?') }}
            <flux:link :href="route('login')" wire:navigate class="ml-1 font-semibold text-emerald-700 hover:text-emerald-600 dark:text-emerald-400">
                {{ __('Se connecter') }}
            </flux:link>
        </p>
    </div>
</x-layouts::auth>
