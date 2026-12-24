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

<main class="relative isolate min-h-screen overflow-x-clip bg-[#f5f8f6] text-[#14231c] dark:bg-[#07100c] dark:text-zinc-100" data-no-global-animations>
    <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 top-0 -z-10 h-[32rem] bg-[radial-gradient(ellipse_65%_75%_at_10%_0%,rgba(16,185,129,0.11),transparent_72%)] dark:bg-[radial-gradient(ellipse_65%_75%_at_10%_0%,rgba(16,185,129,0.12),transparent_72%)]"></div>

    <div
        class="mx-auto w-full max-w-7xl px-4 pb-14 pt-8 sm:px-6 sm:pt-10 lg:px-8 lg:pb-20"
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
            get readinessPercent() { return Math.round((this.readySteps / 3) * 100); }
        }"
    >
        <div class="mb-7 flex flex-wrap items-center gap-2 text-sm text-[#607268] dark:text-zinc-400">
            <a href="{{ route('home') }}" class="transition hover:text-emerald-700 dark:hover:text-emerald-300">{{ __('Événements') }}</a>
            <flux:icon.chevron-right class="size-3.5" aria-hidden="true" />
            <span class="font-medium text-[#263c31] dark:text-zinc-200">{{ __('Inscription sécurisée') }}</span>
        </div>

        <div class="grid min-w-0 items-start gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(21rem,0.72fr)] lg:gap-8 xl:gap-10">
            <div class="min-w-0 space-y-6">
                <header id="programme" class="relative overflow-hidden rounded-sm border border-emerald-950/[0.07] bg-white p-6 shadow-sm shadow-emerald-950/[0.03] dark:border-white/[0.08] dark:bg-[#0c1913] sm:p-8 lg:p-10">
                    <div aria-hidden="true" class="pointer-events-none absolute -right-12 -top-20 size-64 rounded-full border border-emerald-600/[0.08] dark:border-emerald-300/[0.08]"></div>
                    <div aria-hidden="true" class="pointer-events-none absolute -right-2 -top-10 size-44 rounded-full border border-emerald-600/[0.08] dark:border-emerald-300/[0.08]"></div>
                    <div class="relative">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-800 dark:bg-emerald-400/10 dark:text-emerald-200">
                                <flux:icon :name="$eventIcon" class="size-4" aria-hidden="true" />
                                {{ $eventLabel }}
                            </span>
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-[#e3ebe6] px-3 py-1.5 text-xs font-medium text-[#50655a] dark:border-white/10 dark:text-zinc-300">
                                <flux:icon.globe-alt class="size-3.5 text-emerald-700 dark:text-emerald-300" aria-hidden="true" />
                                {{ $eventFormat }}
                            </span>
                        </div>

                        <h1 class="mt-5 max-w-4xl text-balance text-3xl font-bold leading-tight tracking-[-0.035em] text-[#12231a] dark:text-white sm:text-4xl lg:text-[2.75rem]">
                            {{ $announcement->localized('title') }}
                        </h1>
                        @if (filled($announcement->localized('message')))
                            <p class="mt-4 max-w-3xl whitespace-pre-line text-base leading-7 text-[#53685d] dark:text-zinc-300 sm:text-lg sm:leading-8">
                                {{ $announcement->localized('message') }}
                            </p>
                        @endif

                        <div class="mt-7 flex flex-wrap items-center gap-x-5 gap-y-3 border-t border-[#e7eee9] pt-5 text-sm dark:border-white/[0.08]">
                            <span class="inline-flex items-center gap-2 text-[#40564b] dark:text-zinc-300">
                                <flux:icon.calendar-days class="size-4 text-emerald-700 dark:text-emerald-300" aria-hidden="true" />
                                {{ $eventStartsAt?->translatedFormat('d F Y') ?? __('Date à confirmer') }}
                            </span>
                            <span class="inline-flex items-center gap-2 text-[#40564b] dark:text-zinc-300">
                                <flux:icon.clock class="size-4 text-emerald-700 dark:text-emerald-300" aria-hidden="true" />
                                @if ($eventStartsAt)
                                    {{ $eventStartsAt->format('H:i') }}@if ($eventEndsAt) – {{ $eventEndsAt->format('H:i') }}@endif <span class="text-[#728379] dark:text-zinc-500">· Kinshasa</span>
                                @else
                                    {{ __('Horaire à confirmer') }}
                                @endif
                            </span>
                            @if (filled($announcement->localized('event_location')))
                                <span class="inline-flex min-w-0 items-center gap-2 text-[#40564b] dark:text-zinc-300">
                                    <flux:icon.map-pin class="size-4 shrink-0 text-emerald-700 dark:text-emerald-300" aria-hidden="true" />
                                    <span class="truncate">{{ $announcement->localized('event_location') }}</span>
                                </span>
                            @endif
                        </div>
                    </div>
                </header>

                <section id="reservation" class="scroll-mt-24 overflow-hidden rounded-sm border border-[#dce7e0] bg-white shadow-sm shadow-emerald-950/[0.03] dark:border-white/[0.08] dark:bg-[#0c1913] [&_[data-flux-callout]]:!rounded-xs [&_[data-flux-control]]:!rounded-xs [&_[data-flux-group-target]]:!rounded-xs [&_[data-phone-shell]]:!rounded-xs [&_[data-phone-dropdown]]:!rounded-xs [&_[role=listbox]]:!rounded-xs [&_*]:!shadow-none">
                    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-[#e7eee9] px-5 py-5 dark:border-white/[0.08] sm:px-7">
                        <div class="flex items-center gap-3">
                            <span class="grid size-11 shrink-0 place-items-center rounded-xs bg-emerald-50 text-emerald-800 dark:bg-emerald-400/10 dark:text-emerald-200">
                                <flux:icon.ticket class="size-5" aria-hidden="true" />
                            </span>
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-[0.12em] text-emerald-800 dark:text-emerald-300">
                                    {{ $requiresPayment ? __('Inscription avec paiement') : __('Inscription gratuite') }}
                                </p>
                                <h2 class="mt-0.5 text-xl font-bold tracking-tight text-[#14231c] dark:text-white sm:text-2xl">{{ __('Réservez votre place') }}</h2>
                            </div>
                        </div>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-[#f2f6f3] px-3 py-1.5 text-xs font-medium text-[#566a5f] dark:bg-white/[0.06] dark:text-zinc-300">
                            <flux:icon.lock-closed class="size-3.5" aria-hidden="true" />
                            {{ __('Lien privé · 20 min') }}
                        </span>
                    </div>

                    <div class="p-5 sm:p-7">
                        <p class="max-w-2xl text-sm leading-6 text-[#5b7065] dark:text-zinc-400">
                            {{ __('Complétez vos coordonnées. Votre confirmation et les informations pratiques seront envoyées à votre adresse e-mail.') }}
                        </p>

                        @if ($announcement->acceptsRegistrations())
                            @if ($requiresPayment)
                                <flux:callout class="mt-5" variant="warning" icon="banknotes" :heading="__('Consignes de règlement')">
                                    <flux:callout.text class="whitespace-pre-line">{{ $announcement->localized('payment_instructions') }}</flux:callout.text>
                                </flux:callout>
                            @endif

                            <form wire:submit="submit" novalidate class="mt-6 space-y-5">
                                @if ($errors->any())
                                    <flux:callout variant="danger" icon="exclamation-triangle" :heading="__('Vérifiez les champs signalés')">
                                        <flux:callout.text>{{ $errors->first() }}</flux:callout.text>
                                    </flux:callout>
                                @endif

                                <div class="grid gap-x-5 gap-y-4 sm:grid-cols-2">
                                    <flux:field class="sm:col-span-1">
                                        <flux:label for="registration-full-name">{{ __('Nom complet') }}</flux:label>
                                        <flux:input id="registration-full-name" type="text" wire:model="fullName" autocomplete="name" maxlength="255" readonly placeholder="{{ __('Votre prénom et nom') }}" />
                                        <flux:error name="fullName" />
                                    </flux:field>

                                    <flux:field>
                                        <flux:label for="registration-email">{{ __('Adresse e-mail') }}</flux:label>
                                        <flux:input id="registration-email" type="email" wire:model="email" autocomplete="email" maxlength="255" readonly placeholder="vous@exemple.com" />
                                        <flux:error name="email" />
                                    </flux:field>

                                    <flux:field>
                                        <flux:label for="registration-phone">
                                            {{ __('Téléphone ou WhatsApp') }}
                                            <span class="font-normal text-[#78877f] dark:text-zinc-500">· {{ $remindersOptIn && $reminderChannel !== 'email' ? __('requis pour ce canal') : __('facultatif') }}</span>
                                        </flux:label>
                                        <x-phone-input number-model="phone" country-model="phoneCountry" :number="$phone" :country="$phoneCountry" id="registration-phone" :placeholder="__('Saisir un numéro')" />
                                        <flux:error name="phone" />
                                        @if ($remindersOptIn && $reminderChannel !== 'email')
                                            <p class="mt-1 text-xs text-[#61746a] dark:text-zinc-400">{{ __('Format international requis, par exemple +243903150020.') }}</p>
                                        @endif
                                    </flux:field>

                                    <div class="min-w-0">
                                        <x-listbox-select wire:model.live="participantType" id="registration-profile" :label="__('Votre profil')" :options="$participantLabels" />
                                    </div>

                                    @if ($requiresPayment)
                                        <flux:field class="sm:col-span-2">
                                            <flux:label for="registration-payment-reference">{{ __('Référence de paiement') }}</flux:label>
                                            <flux:input id="registration-payment-reference" type="text" wire:model="paymentReference" autocomplete="off" maxlength="255" placeholder="{{ __('Référence de transaction ou reçu') }}" />
                                            <flux:error name="paymentReference" />
                                        </flux:field>
                                    @endif
                                </div>

                                <div class="rounded-xs border border-[#e5ece7] bg-[#f8faf8] p-4 dark:border-white/[0.08] dark:bg-white/[0.025] sm:p-5">
                                    <flux:checkbox.group :label="__('Préférences de suivi')" variant="cards" class="flex-col">
                                        <flux:checkbox wire:model="termsAccepted" :label="__('Recevoir l’accès et la confirmation')" :description="__('J’accepte de recevoir par e-mail le lien de la session et les informations relatives à mon inscription.')" />
                                        <flux:checkbox wire:model.live="remindersOptIn" :label="__('Rappel automatique avant la session')" :description="__('Je souhaite recevoir un rappel automatique avant l’événement.')" />
                                    </flux:checkbox.group>
                                    <flux:error name="termsAccepted" />

                                    @if ($remindersOptIn && count($availableReminderChannels) > 1)
                                        <flux:radio.group wire:model.live="reminderChannel" :label="__('Canal du rappel')" variant="cards" class="mt-4 grid grid-cols-1 sm:grid-cols-2">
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

                                <div class="space-y-3 pt-1">
                                    <flux:button type="submit" variant="primary" icon="ticket" wire:loading.attr="disabled" wire:target="submit" class="min-h-12 w-full justify-center">
                                        <span wire:loading.remove wire:target="submit">{{ $requiresPayment ? __('Confirmer mon inscription') : __('Réserver ma place') }}</span>
                                        <span wire:loading wire:target="submit">{{ __('Validation en cours…') }}</span>
                                    </flux:button>
                                    <p class="flex items-start justify-center gap-2 text-center text-xs leading-5 text-[#64776d] dark:text-zinc-400">
                                        <flux:icon.shield-check class="mt-0.5 size-4 shrink-0 text-emerald-700 dark:text-emerald-300" aria-hidden="true" />
                                        {{ $requiresPayment ? __('Le paiement est vérifié avant l’envoi du lien d’accès définitif.') : __('Votre billet est confirmé immédiatement et transmis par e-mail.') }}
                                    </p>
                                </div>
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
                </section>
            </div>

            <aside class="min-w-0 space-y-5 lg:sticky lg:top-24">
                <section class="overflow-hidden rounded-sm border border-[#dce7e0] bg-white shadow-sm shadow-emerald-950/[0.03] dark:border-white/[0.08] dark:bg-[#0c1913]" aria-labelledby="event-summary-heading">
                    <div class="border-b border-[#e7eee9] px-5 py-4 dark:border-white/[0.08] sm:px-6">
                        <p class="text-xs font-semibold uppercase tracking-[0.12em] text-[#6b7e74] dark:text-zinc-400">{{ __('Votre événement') }}</p>
                        <h2 id="event-summary-heading" class="mt-1 text-lg font-bold leading-snug text-[#14231c] dark:text-white">{{ $announcement->localized('title') }}</h2>
                    </div>
                    <dl class="divide-y divide-[#e7eee9] dark:divide-white/[0.07]">
                        <div class="flex items-start gap-3 px-5 py-4 sm:px-6">
                            <span class="grid size-9 shrink-0 place-items-center rounded-xs bg-emerald-50 text-emerald-800 dark:bg-emerald-400/10 dark:text-emerald-200"><flux:icon.calendar-days class="size-4.5" aria-hidden="true" /></span>
                            <div class="min-w-0">
                                <dt class="text-xs text-[#718178] dark:text-zinc-500">{{ __('Date et heure') }}</dt>
                                <dd class="mt-1 text-sm font-semibold text-[#263b30] dark:text-zinc-200">
                                    {{ $eventStartsAt?->translatedFormat('l d F Y') ?? __('À confirmer') }}
                                    @if ($eventStartsAt)<span class="block font-medium text-[#61746a] dark:text-zinc-400">{{ $eventStartsAt->format('H:i') }}@if ($eventEndsAt) – {{ $eventEndsAt->format('H:i') }}@endif · {{ __('Kinshasa') }}</span>@endif
                                </dd>
                            </div>
                        </div>
                        <div class="flex items-start gap-3 px-5 py-4 sm:px-6">
                            <span class="grid size-9 shrink-0 place-items-center rounded-xs bg-emerald-50 text-emerald-800 dark:bg-emerald-400/10 dark:text-emerald-200"><flux:icon.banknotes class="size-4.5" aria-hidden="true" /></span>
                            <div class="min-w-0">
                                <dt class="text-xs text-[#718178] dark:text-zinc-500">{{ __('Participation') }}</dt>
                                <dd class="mt-1 text-sm font-semibold text-[#263b30] dark:text-zinc-200">{{ $requiresPayment ? \Illuminate\Support\Number::currency((float) $announcement->price, $announcement->currency ?: 'USD') : __('Gratuite') }}</dd>
                            </div>
                        </div>
                        @if (filled($announcement->localized('event_location')))
                            <div class="flex items-start gap-3 px-5 py-4 sm:px-6">
                                <span class="grid size-9 shrink-0 place-items-center rounded-xs bg-emerald-50 text-emerald-800 dark:bg-emerald-400/10 dark:text-emerald-200"><flux:icon.map-pin class="size-4.5" aria-hidden="true" /></span>
                                <div class="min-w-0">
                                    <dt class="text-xs text-[#718178] dark:text-zinc-500">{{ __('Lieu / accès') }}</dt>
                                    <dd class="mt-1 break-words text-sm font-semibold text-[#263b30] dark:text-zinc-200">{{ $announcement->localized('event_location') }}</dd>
                                </div>
                            </div>
                        @endif
                    </dl>
                </section>

                @if ($eventStartsAt)
                    <section
                        class="rounded-sm border border-[#dce7e0] bg-white p-5 shadow-sm shadow-emerald-950/[0.03] dark:border-white/[0.08] dark:bg-[#0c1913] sm:p-6"
                        aria-labelledby="announcement-countdown-heading"
                        x-cloak
                        x-data="{
                            target: {{ $eventStartsAt->timestamp * 1000 }}, days: '00', hours: '00', minutes: '00', seconds: '00', started: false, timer: null,
                            update() {
                                const remaining = Math.max(0, Math.floor((this.target - Date.now()) / 1000));
                                this.days = String(Math.floor(remaining / 86400)).padStart(2, '0');
                                this.hours = String(Math.floor((remaining % 86400) / 3600)).padStart(2, '0');
                                this.minutes = String(Math.floor((remaining % 3600) / 60)).padStart(2, '0');
                                this.seconds = String(remaining % 60).padStart(2, '0');
                                this.started = remaining === 0;
                                if (this.started && this.timer) { window.clearInterval(this.timer); this.timer = null; }
                            },
                            init() { this.update(); if (!this.started) this.timer = window.setInterval(() => this.update(), 1000); },
                            destroy() { if (this.timer) window.clearInterval(this.timer); }
                        }"
                        wire:ignore
                    >
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-[0.12em] text-[#6b7e74] dark:text-zinc-400">{{ __('Compte à rebours') }}</p>
                                <h2 id="announcement-countdown-heading" class="mt-1 text-base font-bold text-[#182b21] dark:text-white">{{ __('Début de la session') }}</h2>
                            </div>
                            <span class="grid size-10 place-items-center rounded-xs bg-emerald-50 text-emerald-800 dark:bg-emerald-400/10 dark:text-emerald-200"><flux:icon.clock class="size-5" aria-hidden="true" /></span>
                        </div>
                        <p x-show="started" class="mt-4 text-sm font-semibold text-emerald-800 dark:text-emerald-300">{{ __('L’événement a commencé.') }}</p>
                        <div x-show="!started" role="timer" aria-labelledby="announcement-countdown-heading" class="mt-4 grid grid-cols-4 gap-2">
                            @foreach ([['days', __('Jours')], ['hours', __('Heures')], ['minutes', __('Min.')], ['seconds', __('Sec.')]] as [$var, $unit])
                                <div class="rounded-xs bg-[#f3f7f4] px-2 py-3 text-center dark:bg-white/[0.045]">
                                    <span x-text="{{ $var }}" class="block font-mono text-xl font-bold tabular-nums text-[#172b20] dark:text-white sm:text-2xl">00</span>
                                    <span class="mt-1 block text-[10px] font-medium uppercase tracking-wide text-[#718178] dark:text-zinc-500">{{ $unit }}</span>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif

                <section class="rounded-sm border border-[#dce7e0] bg-white p-5 shadow-sm shadow-emerald-950/[0.03] dark:border-white/[0.08] dark:bg-[#0c1913] sm:p-6" aria-label="{{ __('Aperçu du billet nominatif') }}">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold uppercase tracking-[0.12em] text-[#6b7e74] dark:text-zinc-400">{{ __('Aperçu du billet') }}</p>
                            <p class="mt-2 truncate text-lg font-bold text-[#172b20] dark:text-white">{{ filled($fullName) ? $fullName : __('Votre nom apparaîtra ici') }}</p>
                            <p class="mt-1 truncate text-sm text-[#64776d] dark:text-zinc-400">{{ filled($email) ? $email : __('Votre adresse e-mail') }}</p>
                        </div>
                        <span class="shrink-0 rounded-xs bg-emerald-50 px-2.5 py-1.5 text-xs font-bold text-emerald-800 dark:bg-emerald-400/10 dark:text-emerald-200">
                            {{ $requiresPayment ? \Illuminate\Support\Number::currency((float) $announcement->price, $announcement->currency ?: 'USD') : __('Gratuit') }}
                        </span>
                    </div>
                    <div class="mt-4 border-t border-[#e7eee9] pt-4 dark:border-white/[0.08]">
                        <div class="flex items-center justify-between gap-3 text-xs">
                            <span class="text-[#687c71] dark:text-zinc-400">{{ __('Dossier complété') }}</span>
                            <span class="font-semibold tabular-nums text-emerald-800 dark:text-emerald-300" x-text="readinessPercent + '%'">0%</span>
                        </div>
                        <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-[#e8efea] dark:bg-white/[0.08]">
                            <div class="h-full rounded-full bg-emerald-600 dark:bg-emerald-400" :style="'width: ' + readinessPercent + '%'" role="progressbar" aria-label="{{ __('Progression du dossier') }}" aria-valuemin="0" aria-valuemax="100" :aria-valuenow="readinessPercent"></div>
                        </div>
                    </div>
                    <p class="mt-3 flex items-start gap-2 text-xs leading-5 text-[#687c71] dark:text-zinc-400">
                        <flux:icon.shield-check class="mt-0.5 size-4 shrink-0 text-emerald-700 dark:text-emerald-300" aria-hidden="true" />
                        {{ __('Vos données servent uniquement à gérer cette inscription et vous transmettre les informations de l’événement.') }}
                    </p>
                </section>
            </aside>
        </div>
    </div>
</main>
