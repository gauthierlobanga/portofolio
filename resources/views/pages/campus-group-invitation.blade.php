<x-layouts::app.header :title="__('Invitation au groupe :name', ['name' => $group->name])">
    <flux:main class="min-h-dvh bg-[#f4faf8] px-4 py-10 text-[#10231c] dark:bg-[#050d0b] dark:text-[#e8f2ef] sm:px-6">
        <section
            class="mx-auto w-full max-w-2xl overflow-hidden rounded-3xl border border-[#d7e4dd] bg-white dark:border-white/10 dark:bg-[#0c1815]">
            @if ($group->coverUrl())
                <img src="{{ $group->coverUrl() }}" alt="{{ __('Couverture du groupe :name', ['name' => $group->name]) }}"
                    class="aspect-[12/5] w-full bg-white object-cover {{ $group->coverPositionClass() }} dark:bg-[#0c1815]" />
            @else
                <div aria-hidden="true" class="aspect-[12/5] bg-linear-to-br from-emerald-700 via-teal-600 to-cyan-700"></div>
            @endif

            <div class="p-5 sm:p-8">
                <div class="flex items-center gap-4">
                    @if ($group->avatarUrl())
                        <img src="{{ $group->avatarUrl() }}"
                            alt="{{ __('Avatar du groupe :name', ['name' => $group->name]) }}"
                            class="size-16 shrink-0 rounded-2xl border-2 border-white bg-white object-contain dark:border-[#0c1815] dark:bg-[#0c1815]" />
                    @else
                        <span
                            class="grid size-16 shrink-0 place-items-center rounded-2xl border-2 border-white bg-emerald-100 text-2xl font-bold text-emerald-800 dark:border-[#0c1815] dark:bg-emerald-950 dark:text-emerald-200">{{ mb_strtoupper(mb_substr($group->name, 0, 1)) }}</span>
                    @endif
                    <div class="min-w-0">
                        <flux:badge color="emerald" icon="user-group">{{ __('Invitation à rejoindre') }}</flux:badge>
                        <h1 class="mt-2 wrap-break-word text-2xl font-bold sm:text-3xl">{{ $group->name }}</h1>
                    </div>
                </div>

                <p class="mt-5 whitespace-pre-line text-sm leading-6 text-[#566b62] dark:text-[#a4b9b1]">
                    {{ $group->description ?: __('Un espace pour apprendre, échanger et avancer ensemble.') }}</p>

                <div class="mt-6 grid gap-3 sm:grid-cols-2">
                    <div class="border border-[#d7e4dd] bg-[#f8fbf9] p-4 dark:border-white/10 dark:bg-[#08120f]">
                        <p class="text-xs text-[#64776f] dark:text-[#91a89f]">{{ __('Membres actifs') }}</p>
                        <p class="mt-1 text-lg font-semibold">{{ number_format($group->activeMembers()->count()) }}</p>
                    </div>
                    <div class="border border-[#d7e4dd] bg-[#f8fbf9] p-4 dark:border-white/10 dark:bg-[#08120f]">
                        <p class="text-xs text-[#64776f] dark:text-[#91a89f]">{{ __('Lien valable jusqu’au') }}</p>
                        <p class="mt-1 text-lg font-semibold">
                            {{ $invitation->expires_at->translatedFormat('d M Y · H:i') }}</p>
                    </div>
                </div>

                <div class="mt-7">
                    @auth
                        @if (auth()->user()->hasVerifiedEmail() && $group->hasActiveMember(auth()->user()))
                            <flux:callout variant="success" icon="check-circle"
                                :heading="__('Vous êtes déjà membre de ce groupe.')">
                                <flux:callout.text>{{ __('Vous pouvez ouvrir son fil, ses annonces et ses événements.') }}
                                </flux:callout.text>
                            </flux:callout>
                            <flux:button :href="route('dashboard.community.groups.show', ['group' => $group->id])"
                                variant="primary" icon="arrow-right" class="mt-4 w-full">{{ __('Ouvrir le groupe') }}
                            </flux:button>
                        @elseif (!auth()->user()->hasVerifiedEmail())
                            <flux:callout variant="warning" icon="envelope"
                                :heading="__('Vérifiez votre adresse e-mail pour continuer.')">
                                <flux:callout.text>
                                    {{ __('Après la vérification, rouvrez ce lien d’invitation pour rejoindre le groupe.') }}
                                </flux:callout.text>
                            </flux:callout>
                            <flux:button :href="route('verification.notice')" variant="primary" class="mt-4 w-full">
                                {{ __('Vérifier mon adresse') }}</flux:button>
                        @elseif (!auth()->user()->isCampusVerified())
                            <flux:callout variant="warning" icon="building-library"
                                :heading="__('Vérifiez votre profil Campus pour rejoindre ce groupe.')">
                                <flux:callout.text>
                                    {{ __('Après validation du profil Campus, rouvrez ce lien pour finaliser votre adhésion.') }}
                                </flux:callout.text>
                            </flux:callout>
                            <flux:button :href="route('dashboard.campus')" variant="primary" class="mt-4 w-full">
                                {{ __('Vérifier mon profil Campus') }}</flux:button>
                        @else
                            <form method="POST" action="{{ $acceptUrl }}">
                                @csrf
                                <flux:button type="submit" variant="primary" icon="user-plus" class="w-full">
                                    {{ __('Rejoindre le groupe') }}</flux:button>
                            </form>
                        @endif
                    @else
                        <flux:callout variant="secondary" icon="lock-closed"
                            :heading="__('Connectez-vous ou créez un compte pour rejoindre ce groupe.')">
                            <flux:callout.text>
                                {{ __('Le lien d’invitation reste valide jusqu’à son expiration. Votre compte devra confirmer son adresse e-mail avant l’adhésion.') }}
                            </flux:callout.text>
                        </flux:callout>
                        <div class="mt-4 grid gap-3 sm:grid-cols-2">
                            <flux:button :href="route('login')" variant="primary">{{ __('Se connecter') }}</flux:button>
                            <flux:button :href="route('register')" variant="outline">{{ __('Créer un compte') }}
                            </flux:button>
                        </div>
                    @endauth
                </div>
            </div>
        </section>
    </flux:main>
</x-layouts::app.header>
