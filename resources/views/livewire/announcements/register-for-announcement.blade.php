@php
    $announcement = $this->announcement();
    $eventLabel = \App\Models\Announcement::eventTypes()[$announcement->event_type] ?? 'Événement spécial';
    $eventFormat = \App\Models\Announcement::eventFormats()[$announcement->event_format] ?? 'À préciser';
    $eventStartsAt = $announcement->event_starts_at?->timezone('Africa/Kinshasa');
    $eventEndsAt = $announcement->event_ends_at?->timezone('Africa/Kinshasa');
    $requiresPayment = (float) $announcement->price > 0;
    $participantLabels = \App\Models\AnnouncementRegistration::participantTypes();
    $eventIcon = match ($announcement->event_type) {
        'mentorat' => 'academic-cap',
        'atelier' => 'wrench-screwdriver',
        'visioconference' => 'video-camera',
        'presentation' => 'presentation-chart-line',
        'formation_speciale' => 'book-open',
        'competition' => 'trophy',
        default => 'megaphone',
    };
@endphp

<main class="relative isolate min-h-screen overflow-x-clip bg-[#f7faf9] text-[#10251d] dark:bg-[#050c09] dark:text-zinc-100" data-no-global-animations>
    {{-- Trame architecturale discrète façon Google Soft --}}
    <div aria-hidden="true" class="pointer-events-none fixed inset-0 -z-10">
        <div class="absolute inset-x-0 top-0 h-[34rem] bg-[radial-gradient(ellipse_75%_55%_at_25%_0%,rgba(16,185,129,0.08),transparent_70%)] dark:bg-[radial-gradient(ellipse_75%_55%_at_25%_0%,rgba(16,185,129,0.10),transparent_70%)]"></div>
        <div class="absolute inset-0 bg-[linear-gradient(to_right,rgba(15,118,110,0.035)_1px,transparent_1px),linear-gradient(to_bottom,rgba(15,118,110,0.035)_1px,transparent_1px)] bg-[size:48px_48px] [mask-image:linear-gradient(to_bottom,#000_0%,transparent_75%)] dark:bg-[linear-gradient(to_right,rgba(52,211,153,0.03)_1px,transparent_1px),linear-gradient(to_bottom,rgba(52,211,153,0.03)_1px,transparent_75%)]"></div>
    </div>

    <div
        class="mx-auto w-full max-w-[90rem] px-4 pb-20 pt-8 sm:px-6 sm:pt-10 lg:px-10 lg:pt-12"
        x-data="{
            fullName: $wire.entangle('fullName'),
            email: $wire.entangle('email'),
            paymentReference: $wire.entangle('paymentReference'),
            termsAccepted: $wire.entangle('termsAccepted'),
            requiresPayment: @js($requiresPayment),
            get readySteps() {
                let done = 0;
                if (String(this.fullName || '').trim().length >= 2 && String(this.email || '').includes('@')) done++;
                if (!this.requiresPayment || String(this.paymentReference || '').trim().length >= 2) done++;
                if (Boolean(this.termsAccepted)) done++;
                return done;
            },
            get readinessPercent() {
                return Math.round((this.readySteps / 3) * 100);
            }
        }"
    >
        <div class="grid min-w-0 items-start gap-8 lg:grid-cols-[minmax(0,1.12fr)_minmax(24rem,0.85fr)] lg:gap-10 xl:gap-14">
            {{-- Colonne gauche : présentation éditoriale, Pass interactif & décompte --}}
            <div class="min-w-0 space-y-6">
                <section class="rounded-sm border border-emerald-950/[0.06] bg-white/90 p-6 dark:border-white/[0.06] dark:bg-[#091410]/90 sm:p-8">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex max-w-full items-center gap-2 rounded-sm border border-emerald-700/15 bg-emerald-50/70 px-3 py-1 font-mono text-[11px] font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:border-emerald-400/15 dark:bg-emerald-950/40 dark:text-emerald-300">
                            <flux:icon :name="$eventIcon" class="size-3.5 shrink-0" aria-hidden="true" />
                            <span>{{ $eventLabel }}</span>
                        </span>
                        @if ($announcement->event_format)
                            <span class="inline-flex items-center gap-1.5 rounded-sm border border-emerald-950/[0.06] bg-[#f7faf9] px-3 py-1 text-xs font-medium text-[#3b5248] dark:border-white/[0.06] dark:bg-[#0d1c17] dark:text-zinc-300">
                                <flux:icon.globe-alt class="size-3.5 text-emerald-600 dark:text-emerald-400" />
                                {{ $eventFormat }}
                            </span>
                        @endif
                        <span class="inline-flex items-center gap-1.5 rounded-sm border border-emerald-950/[0.06] bg-[#f7faf9] px-3 py-1 font-mono text-[11px] font-medium text-[#4f665c] dark:border-white/[0.06] dark:bg-[#0d1c17] dark:text-zinc-400">
                            <flux:icon.shield-check class="size-3.5 text-emerald-600 dark:text-emerald-400" />
                            {{ $requiresPayment ? \Illuminate\Support\Number::currency((float) $announcement->price, $announcement->currency ?: 'USD') : __('Gratuit') }}
                        </span>
                    </div>

                    <h1 class="mt-5 max-w-4xl text-balance text-3xl font-bold leading-[1.1] tracking-[-0.025em] text-[#0c2018] dark:text-white sm:text-4xl xl:text-5xl">
                        {{ $announcement->localized('title') }}
                    </h1>

                    <p class="mt-4 max-w-2xl whitespace-pre-line text-sm leading-7 text-[#486155] dark:text-zinc-300 sm:text-base">
                        {{ $announcement->localized('message') }}
                    </p>

                    <dl class="mt-6 grid rounded-sm border border-emerald-950/[0.06] bg-[#f8fbfa] divide-y divide-emerald-950/[0.05] dark:border-white/[0.06] dark:bg-[#07110d] dark:divide-white/[0.05] sm:grid-cols-3 sm:divide-x sm:divide-y-0">
                        <div class="p-4">
                            <dt class="flex items-center gap-1.5 font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-[#61776d] dark:text-zinc-400">
                                <flux:icon.calendar-days class="size-3.5 text-emerald-700 dark:text-emerald-400" />
                                {{ __('Date') }}
                            </dt>
                            <dd class="mt-1.5 text-sm font-semibold text-[#10251d] dark:text-white">
                                {{ $eventStartsAt?->translatedFormat('d F Y') ?? __('À confirmer') }}
                            </dd>
                        </div>
                        <div class="p-4">
                            <dt class="flex items-center gap-1.5 font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-[#61776d] dark:text-zinc-400">
                                <flux:icon.clock class="size-3.5 text-emerald-700 dark:text-emerald-400" />
                                {{ __('Horaire (Kinshasa)') }}
                            </dt>
                            <dd class="mt-1.5 text-sm font-semibold tabular-nums text-[#10251d] dark:text-white">
                                @if ($eventStartsAt)
                                    {{ $eventStartsAt->format('H:i') }}@if ($eventEndsAt) – {{ $eventEndsAt->format('H:i') }}@endif
                                @else
                                    {{ __('À confirmer') }}
                                @endif
                            </dd>
                        </div>
                        <div class="p-4">
                            <dt class="flex items-center gap-1.5 font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-[#61776d] dark:text-zinc-400">
                                <flux:icon.map-pin class="size-3.5 text-emerald-700 dark:text-emerald-400" />
                                {{ __('Format / Lieu') }}
                            </dt>
                            <dd class="mt-1.5 truncate text-sm font-semibold text-[#10251d] dark:text-white">
                                {{ filled($announcement->localized('event_location')) ? $announcement->localized('event_location') : $eventFormat }}
                            </dd>
                        </div>
                    </dl>
                </section>

                {{-- Pass nominatif interactif en temps réel --}}
                <section class="relative overflow-hidden rounded-sm border border-emerald-950/[0.06] bg-white dark:border-white/[0.06] dark:bg-[#091511]" aria-label="{{ __('Aperçu du billet nominatif') }}">
                    <div class="p-6 sm:p-7">
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div class="min-w-0">
                                <p class="font-mono text-[11px] font-semibold uppercase tracking-[0.16em] text-emerald-700 dark:text-emerald-300">
                                    {{ __('GauDev Pass · Aperçu billet nominatif') }}
                                </p>
                                <p class="mt-2 truncate text-xl font-bold tracking-tight text-[#0d2219] dark:text-white sm:text-2xl">
                                    {{ filled($fullName) ? $fullName : __('Votre nom apparaîtra ici') }}
                                </p>
                                <p class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-[#556c61] dark:text-zinc-400">
                                    <span class="font-medium text-[#1b3a2d] dark:text-emerald-200">{{ $participantLabels[$participantType] ?? __('Participant') }}</span>
                                    @if (filled($email))
                                        <span>·</span>
                                        <span class="truncate">{{ $email }}</span>
                                    @endif
                                </p>
                            </div>

                            <div class="flex shrink-0 flex-col items-end gap-1.5">
                                <span class="rounded-sm border border-emerald-700/15 bg-emerald-50/70 px-3 py-1.5 font-mono text-xs font-bold text-emerald-800 dark:border-emerald-400/15 dark:bg-emerald-950/50 dark:text-emerald-200">
                                    @if ($requiresPayment)
                                        {{ \Illuminate\Support\Number::currency((float) $announcement->price, $announcement->currency ?: 'USD') }}
                                    @else
                                        {{ __('ACCÈS GRATUIT') }}
                                    @endif
                                </span>
                                <span class="font-mono text-[10px] uppercase tracking-[0.14em] text-[#6d8278] dark:text-zinc-500">
                                    {{ $requiresPayment ? __('Vérification du règlement') : __('Confirmation instantanée') }}
                                </span>
                            </div>
                        </div>

                        <div class="mt-5 border-t border-emerald-950/[0.06] pt-4 dark:border-white/[0.06]">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-mono uppercase tracking-[0.12em] text-[#5c7268] dark:text-zinc-400">
                                    {{ __('Préparation du dossier') }}
                                </span>
                                <span class="font-mono font-semibold tabular-nums text-emerald-700 dark:text-emerald-300" x-text="readinessPercent + '%'">0%</span>
                            </div>
                            <div class="mt-2 h-1 w-full rounded-sm bg-emerald-950/[0.06] dark:bg-white/[0.07]">
                                <div class="h-full rounded-sm bg-emerald-600 transition-all duration-300 dark:bg-emerald-400" :style="'width: ' + readinessPercent + '%'"></div>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- Décompte fin en grille segmentée --}}
                @if ($eventStartsAt)
                    <section
                        class="rounded-sm border border-emerald-950/[0.06] bg-white/90 p-5 dark:border-white/[0.06] dark:bg-[#091410]/90 sm:p-6"
                        aria-labelledby="announcement-countdown-heading"
                        x-cloak
                        x-data="{
                            target: {{ $eventStartsAt->timestamp * 1000 }},
                            days: '00',
                            hours: '00',
                            minutes: '00',
                            seconds: '00',
                            started: false,
                            timer: null,
                            update() {
                                const remaining = Math.max(0, Math.floor((this.target - Date.now()) / 1000));
                                this.days = String(Math.floor(remaining / 86400)).padStart(2, '0');
                                this.hours = String(Math.floor((remaining % 86400) / 3600)).padStart(2, '0');
                                this.minutes = String(Math.floor((remaining % 3600) / 60)).padStart(2, '0');
                                this.seconds = String(remaining % 60).padStart(2, '0');
                                this.started = remaining === 0;

                                if (this.started && this.timer) {
                                    window.clearInterval(this.timer);
                                    this.timer = null;
                                }
                            },
                            init() {
                                this.update();
                                if (!this.started) {
                                    this.timer = window.setInterval(() => this.update(), 1000);
                                }
                            },
                            destroy() {
                                if (this.timer) window.clearInterval(this.timer);
                            }
                        }"
                        wire:ignore
                    >
                        <div class="flex items-center justify-between gap-2">
                            <h2 id="announcement-countdown-heading" class="flex items-center gap-2 font-mono text-[11px] font-semibold uppercase tracking-[0.16em] text-[#4c6459] dark:text-zinc-400">
                                <span class="size-1.5 rounded-full bg-emerald-500"></span>
                                {{ __('Décompte avant ouverture') }}
                            </h2>
                            <flux:icon.clock class="size-4 text-emerald-700 dark:text-emerald-400" />
                        </div>
                        <p x-show="started" class="mt-3 text-sm font-semibold text-emerald-800 dark:text-emerald-300">
                            {{ __('L’événement a commencé.') }}
                        </p>
                        <div x-show="!started" role="timer" aria-labelledby="announcement-countdown-heading" class="mt-4 grid grid-cols-2 rounded-sm border border-emerald-950/[0.06] bg-[#f8fbfa] divide-x divide-y divide-emerald-950/[0.05] dark:border-white/[0.06] dark:bg-[#07110d] dark:divide-white/[0.05] sm:grid-cols-4 sm:divide-y-0">
                            @foreach ([['days', __('Jours')], ['hours', __('Heures')], ['minutes', __('Minutes')], ['seconds', __('Secondes')]] as [$var, $unit])
                                <div class="px-3 py-3.5 text-center">
                                    <span x-text="{{ $var }}" class="block font-mono text-2xl font-bold tabular-nums text-[#0d2219] dark:text-white sm:text-3xl">00</span>
                                    <span class="mt-1 block font-mono text-[10px] uppercase tracking-[0.14em] text-[#61746a] dark:text-zinc-400">{{ $unit }}</span>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif

                {{-- Parcours en 3 étapes --}}
                <section id="programme" class="scroll-mt-20 rounded-sm border border-emerald-950/[0.06] bg-white/90 p-6 dark:border-white/[0.06] dark:bg-[#091410]/90 sm:p-7">
                    <div class="flex flex-wrap items-baseline justify-between gap-2 border-b border-emerald-950/[0.06] pb-4 dark:border-white/[0.06]">
                        <div>
                            <p class="font-mono text-[11px] font-semibold uppercase tracking-[0.16em] text-emerald-700 dark:text-emerald-300">{{ __('Votre parcours') }}</p>
                            <h2 class="mt-1 text-lg font-bold tracking-tight text-[#10251d] dark:text-white sm:text-xl">{{ __('Une place, un accès vérifié.') }}</h2>
                        </div>
                        <span class="font-mono text-[11px] text-[#61746a] dark:text-zinc-400">{{ __('3 étapes simples') }}</span>
                    </div>
                    <div class="mt-5 grid rounded-sm border border-emerald-950/[0.06] bg-[#f8fbfa] divide-y divide-emerald-950/[0.05] dark:border-white/[0.06] dark:bg-[#07110d] dark:divide-white/[0.05] sm:grid-cols-3 sm:divide-x sm:divide-y-0">
                        @foreach ($requiresPayment ? [['01', 'credit-card', 'Réglez', 'Suivez les consignes ci-contre.'], ['02', 'identification', 'Inscrivez-vous', 'Transmettez votre référence.'], ['03', 'key', 'Accédez', 'Recevez le lien privé vérifié.']] : [['01', 'identification', 'Inscrivez-vous', 'Renseignez vos coordonnées.'], ['02', 'envelope-open', 'Confirmez', 'Recevez votre billet par e-mail.'], ['03', 'sparkles', 'Participez', 'Rejoignez la session en direct.']] as [$step, $stepIcon, $title, $copy])
                            <div wire:key="registration-step-{{ $step }}" class="p-4 transition hover:bg-white dark:hover:bg-[#0b1914]">
                                <div class="flex items-center justify-between">
                                    <span class="font-mono text-xs font-bold text-emerald-700 dark:text-emerald-300">{{ $step }}</span>
                                    <flux:icon :name="$stepIcon" class="size-4 text-[#5f766b] dark:text-zinc-400" aria-hidden="true" />
                                </div>
                                <h3 class="mt-3 text-sm font-semibold text-[#14251d] dark:text-white">{{ $title }}</h3>
                                <p class="mt-1 text-xs leading-5 text-[#61746a] dark:text-zinc-400">{{ $copy }}</p>
                            </div>
                        @endforeach
                    </div>
                </section>
            </div>

            {{-- Colonne droite : Guichet d'inscription fin et discret --}}
            <aside id="reservation" class="min-w-0 scroll-mt-20 lg:sticky lg:top-20">
                <div class="relative overflow-visible rounded-sm border border-emerald-950/[0.06] bg-white dark:border-white/[0.06] dark:bg-[#0a1511] [&_[data-flux-callout]]:!rounded-sm [&_[data-flux-control]]:!rounded-sm [&_[data-flux-control]]:!border-emerald-950/[0.08] dark:[&_[data-flux-control]]:!border-white/[0.08] [&_[data-flux-group-target]]:!rounded-sm [&_[data-flux-group-target]]:!border-emerald-950/[0.08] dark:[&_[data-flux-group-target]]:!border-white/[0.08] [&_[data-phone-shell]]:!rounded-sm [&_[data-phone-dropdown]]:!rounded-sm [&_[data-phone-dropdown]_button]:!rounded-sm [&_[data-phone-dropdown]_input]:!rounded-sm [&_[role=listbox]]:!rounded-sm [&_button]:!rounded-sm [&_input]:!rounded-sm [&_*]:!shadow-none">
                    <div class="p-6 sm:p-8">
                        <div class="flex items-start gap-3.5 border-b border-emerald-950/[0.06] pb-5 dark:border-white/[0.06]">
                            <span class="grid size-10 shrink-0 place-items-center rounded-sm border border-emerald-700/15 bg-emerald-50/70 text-emerald-800 dark:border-emerald-400/15 dark:bg-emerald-950/50 dark:text-emerald-200">
                                <flux:icon.ticket class="size-5" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <p class="font-mono text-[11px] font-semibold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-300">
                                        {{ $requiresPayment ? __('Inscription avec paiement') : __('Inscription gratuite') }}
                                    </p>
                                    <span class="inline-flex items-center gap-1 font-mono text-[11px] text-[#61746a] dark:text-zinc-400">
                                        <flux:icon.lock-closed class="size-3" />
                                        {{ __('Lien privé · 20 min') }}
                                    </span>
                                </div>
                                <h2 class="mt-1 text-xl font-bold tracking-tight text-[#10251d] dark:text-white sm:text-2xl">
                                    {{ __('Réserver une place') }}
                                </h2>
                            </div>
                        </div>

                        <p class="mt-4 text-xs leading-5 text-[#546b60] dark:text-zinc-400">
                            {{ __('Inscription sécurisée. Votre confirmation détaillée vous sera transmise par e-mail.') }}
                        </p>

                        <dl class="mt-4 grid grid-cols-2 rounded-sm border border-emerald-950/[0.06] bg-[#f8fbfa] divide-x divide-emerald-950/[0.05] dark:border-white/[0.06] dark:bg-[#07110d] dark:divide-white/[0.05]">
                            <div class="min-w-0 px-3.5 py-2.5">
                                <dt class="font-mono text-[10px] font-medium uppercase tracking-[0.14em] text-[#61746a] dark:text-zinc-400">{{ __('Date') }}</dt>
                                <dd class="mt-0.5 truncate text-xs font-semibold text-[#14251d] dark:text-white sm:text-sm">{{ $eventStartsAt?->translatedFormat('d F Y') ?? __('À confirmer') }}</dd>
                            </div>
                            <div class="min-w-0 px-3.5 py-2.5">
                                <dt class="font-mono text-[10px] font-medium uppercase tracking-[0.14em] text-[#61746a] dark:text-zinc-400">{{ __('Tarif') }}</dt>
                                <dd class="mt-0.5 break-words text-xs font-semibold text-[#14251d] dark:text-white sm:text-sm">
                                    {{ $requiresPayment ? \Illuminate\Support\Number::currency((float) $announcement->price, $announcement->currency ?: 'USD') : __('Gratuit') }}
                                </dd>
                            </div>
                        </dl>

                        @if ($announcement->acceptsRegistrations())
                            @if ($requiresPayment)
                            <flux:callout class="mt-4" variant="warning" icon="banknotes" :heading="__('Consignes de règlement')">
                                <flux:callout.text class="whitespace-pre-line">{{ $announcement->localized('payment_instructions') }}</flux:callout.text>
                            </flux:callout>
                            @endif

                            <form wire:submit="submit" novalidate class="mt-6 space-y-4">
                            @if ($errors->any())
                                <flux:callout variant="danger" icon="exclamation-triangle" :heading="__('Vérifiez les champs signalés')">
                                    <flux:callout.text>{{ $errors->first() }}</flux:callout.text>
                                </flux:callout>
                            @endif

                            <div class="border-b border-emerald-950/[0.06] pb-2.5 dark:border-white/[0.06]">
                                <p class="font-mono text-[11px] font-semibold uppercase tracking-[0.14em] text-[#324a3f] dark:text-zinc-200">{{ __('Vos coordonnées') }}</p>
                                <p class="mt-0.5 text-xs text-[#61746a] dark:text-zinc-400">{{ __('Utilisées pour votre confirmation et les informations de l’événement.') }}</p>
                            </div>

                            <flux:field>
                                <flux:label for="registration-full-name">{{ __('Nom complet') }}</flux:label>
                                <flux:input id="registration-full-name" type="text" wire:model.live.debounce.250ms="fullName" autocomplete="name" maxlength="255" placeholder="{{ __('Votre prénom et nom') }}" />
                                <flux:error name="fullName" />
                            </flux:field>

                            <flux:field>
                                <flux:label for="registration-email">{{ __('Adresse e-mail') }}</flux:label>
                                <flux:input id="registration-email" type="email" wire:model="email" autocomplete="email" maxlength="255" placeholder="vous@exemple.com" />
                                <flux:error name="email" />
                            </flux:field>

                            <flux:field>
                                <flux:label for="registration-phone">
                                    {{ __('Téléphone ou WhatsApp') }}
                                    <span class="font-normal text-zinc-500">· {{ $remindersOptIn && $reminderChannel !== 'email' ? __('requis pour ce canal') : __('facultatif') }}</span>
                                </flux:label>
                                <x-phone-input
                                    number-model="phone"
                                    country-model="phoneCountry"
                                    :number="$phone"
                                    :country="$phoneCountry"
                                    id="registration-phone"
                                    :placeholder="__('Saisir un numéro')"
                                />
                                <flux:error name="phone" />
                                @if ($remindersOptIn && $reminderChannel !== 'email')
                                    <p class="mt-1 text-xs text-[#61746a] dark:text-zinc-400">{{ __('Format international requis, par exemple +243903150020.') }}</p>
                                @endif
                            </flux:field>

                            <x-listbox-select
                                wire:model.live="participantType"
                                id="registration-profile"
                                :label="__('Votre profil')"
                                :options="$participantLabels"
                            />

                            @if ($requiresPayment)
                                <flux:field>
                                    <flux:label for="registration-payment-reference">{{ __('Référence de paiement') }}</flux:label>
                                    <flux:input id="registration-payment-reference" type="text" wire:model="paymentReference" autocomplete="off" maxlength="255" placeholder="{{ __('Référence de transaction ou reçu') }}" />
                                    <flux:error name="paymentReference" />
                                </flux:field>
                            @endif

                            <div class="space-y-4 pt-1">
                                <flux:checkbox.group :label="__('Préférences de suivi')" variant="cards" class="flex-col">
                                    <flux:checkbox
                                        wire:model="termsAccepted"
                                        :label="__('Recevoir l’accès et la confirmation')"
                                        :description="__('J’accepte de recevoir par e-mail le lien de la session et les informations relatives à mon inscription.')"
                                    />
                                    <flux:checkbox
                                        wire:model.live="remindersOptIn"
                                        :label="__('Rappel automatique avant la session')"
                                        :description="__('Je souhaite recevoir un rappel automatique avant l’événement.')"
                                    />
                                </flux:checkbox.group>
                                <flux:error name="termsAccepted" />

                                @if ($remindersOptIn && count($availableReminderChannels) > 1)
                                    <flux:radio.group wire:model.live="reminderChannel" :label="__('Canal du rappel')" variant="cards" class="grid grid-cols-1 sm:grid-cols-2">
                                        @foreach ($availableReminderChannels as $value => $label)
                                            <flux:radio value="{{ $value }}" :label="$label" />
                                        @endforeach
                                    </flux:radio.group>
                                    <flux:error name="reminderChannel" />
                                @endif
                            </div>

                            @error('registration')
                                <flux:callout variant="danger" icon="x-circle" :heading="$message" />
                            @enderror

                            <flux:button type="submit" variant="primary" icon="ticket" wire:loading.attr="disabled" wire:target="submit" class="min-h-12 w-full justify-center">
                                <span wire:loading.remove wire:target="submit">{{ $requiresPayment ? __('Confirmer mon inscription') : __('Réserver ma place') }}</span>
                                <span wire:loading wire:target="submit">{{ __('Validation en cours…') }}</span>
                            </flux:button>

                            <p class="text-center text-xs leading-5 text-[#61746a] dark:text-zinc-400">
                                {{ $requiresPayment
                                    ? __('Le paiement est vérifié avant l’envoi du lien d’accès définitif.')
                                    : __('Confirmation et billet transmis immédiatement à votre adresse e-mail.') }}
                            </p>
                            </form>
                        @else
                            <flux:callout class="mt-5 w-full" variant="warning" icon="clock" :heading="__('Inscriptions clôturées')">
                                <flux:callout.text>
                                    {{ $announcement->eventAccessIsExpired()
                                        ? __('La période ou l’échéance est passée. Les liens de session et les accès participants ont expiré.')
                                        : __('La session a commencé et les inscriptions ne sont plus ouvertes. Les informations d’accès restent réservées aux participants déjà confirmés.') }}
                                </flux:callout.text>
                            </flux:callout>
                        @endif
                    </div>
                </div>
            </aside>
        </div>
    </div>
</main>
