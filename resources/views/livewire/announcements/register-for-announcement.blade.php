@php
    $announcement = $this->announcement();
    $eventLabel = \App\Models\Announcement::eventTypes()[$announcement->event_type] ?? 'Événement spécial';
    $eventFormat = \App\Models\Announcement::eventFormats()[$announcement->event_format] ?? 'À préciser';
    $eventStartsAt = $announcement->event_starts_at?->timezone('Africa/Kinshasa');
    $eventEndsAt = $announcement->event_ends_at?->timezone('Africa/Kinshasa');
    $requiresPayment = (float) $announcement->price > 0;
    $participantLabels = \App\Models\AnnouncementRegistration::participantTypes();
@endphp

<main class="relative isolate min-h-screen overflow-hidden bg-[#f4faf8] text-[#10251d] dark:bg-[#050d0b] dark:text-zinc-100" data-no-global-animations>
    {{-- Ambient Futuristic Stage Backdrop --}}
    <div aria-hidden="true" class="pointer-events-none fixed inset-0 -z-10 overflow-hidden">
        <div class="absolute -top-40 left-1/3 h-[38rem] w-[54rem] -translate-x-1/2 rounded-full bg-gradient-to-br from-emerald-400/20 via-teal-300/10 to-transparent blur-3xl dark:from-emerald-500/15 dark:via-teal-500/5"></div>
        <div class="absolute -bottom-32 right-0 h-[30rem] w-[42rem] rounded-full bg-gradient-to-tl from-cyan-400/15 via-emerald-300/10 to-transparent blur-3xl dark:from-cyan-500/10"></div>
        <div class="absolute inset-0 bg-[radial-gradient(#0f766e14_1px,transparent_1px)] [background-size:24px_24px] [mask-image:radial-gradient(ellipse_80%_55%_at_50%_0%,#000_60%,transparent_100%)] dark:bg-[radial-gradient(#34d39914_1px,transparent_1px)]"></div>
    </div>

    <div class="mx-auto w-full max-w-[90rem] px-4 pb-20 pt-8 sm:px-6 sm:pt-10 lg:px-10 lg:pt-12">
        <div class="grid min-w-0 items-start gap-8 lg:grid-cols-[minmax(0,1.12fr)_minmax(23rem,0.82fr)] lg:gap-10 xl:gap-14">
            {{-- Left Column : Event Story, Interactive VIP Pass & Countdown --}}
            <div class="min-w-0 space-y-7">
                <div class="space-y-5">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span class="inline-flex max-w-full items-center gap-2 rounded-full border border-emerald-500/30 bg-emerald-50 px-3.5 py-1.5 text-xs font-bold uppercase tracking-[0.12em] text-emerald-800 dark:border-emerald-400/25 dark:bg-emerald-950/60 dark:text-emerald-300">
                            <flux:icon.megaphone class="size-4 shrink-0" aria-hidden="true" />
                            {{ $eventLabel }}
                        </span>
                        @if ($announcement->event_format)
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-[#dce8e2] bg-white px-3.5 py-1.5 text-xs font-semibold text-[#314a3f] dark:border-white/10 dark:bg-[#0c1815] dark:text-zinc-300">
                                <flux:icon.globe-alt class="size-3.5 text-emerald-600 dark:text-emerald-400" />
                                {{ $eventFormat }}
                            </span>
                        @endif
                    </div>

                    <h1 class="max-w-4xl text-balance text-4xl font-bold leading-[1.08] tracking-tight text-[#0d2219] dark:text-white sm:text-5xl xl:text-6xl">
                        {{ $announcement->localized('title') }}
                    </h1>

                    <p class="max-w-2xl whitespace-pre-line text-base leading-7 text-[#40594d] dark:text-zinc-300 sm:text-lg">
                        {{ $announcement->localized('message') }}
                    </p>
                </div>

                {{-- Innovative Digital Event Pass Card (reacts live to form input!) --}}
                <div class="relative overflow-hidden rounded-[2rem] border border-emerald-400/25 bg-gradient-to-br from-[#081711] via-[#0e2a20] to-[#07120e] p-6 text-white shadow-[0_30px_80px_-40px_rgba(5,46,22,0.75)] ring-1 ring-black/5 sm:p-8">
                    <div aria-hidden="true" class="pointer-events-none absolute -right-12 -top-12 size-48 rounded-full bg-emerald-400/15 blur-2xl"></div>
                    <div class="relative flex flex-wrap items-start justify-between gap-4 border-b border-white/10 pb-5">
                        <div>
                            <p class="font-mono text-[11px] font-semibold uppercase tracking-[0.18em] text-emerald-300">
                                {{ __('GauDev Pass · Aperçu billet nominatif') }}
                            </p>
                            <p class="mt-1.5 text-xl font-bold tracking-tight text-white">
                                {{ filled($fullName) ? $fullName : __('Votre nom apparaîtra ici') }}
                            </p>
                            <p class="mt-0.5 text-xs text-emerald-100/75">
                                {{ $participantLabels[$participantType] ?? __('Participant') }}
                                @if (filled($announcement->localized('event_location')))
                                    · {{ $announcement->localized('event_location') }}
                                @endif
                            </p>
                        </div>

                        <span class="rounded-2xl border border-emerald-400/30 bg-emerald-400/15 px-3.5 py-2 text-right font-mono text-xs font-bold text-emerald-200">
                            @if ($requiresPayment)
                                {{ \Illuminate\Support\Number::currency((float) $announcement->price, $announcement->currency ?: 'USD') }}
                            @else
                                {{ __('ACCÈS GRATUIT') }}
                            @endif
                        </span>
                    </div>

                    <dl class="relative mt-5 grid gap-4 text-xs sm:grid-cols-3">
                        <div>
                            <dt class="text-emerald-200/70">{{ __('Date') }}</dt>
                            <dd class="mt-1 font-semibold text-white">
                                {{ $eventStartsAt?->translatedFormat('d F Y') ?? __('À confirmer') }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-emerald-200/70">{{ __('Horaire (Kinshasa)') }}</dt>
                            <dd class="mt-1 font-semibold tabular-nums text-white">
                                @if ($eventStartsAt)
                                    {{ $eventStartsAt->format('H:i') }}@if ($eventEndsAt) – {{ $eventEndsAt->format('H:i') }}@endif
                                @else
                                    {{ __('À confirmer') }}
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt class="text-emerald-200/70">{{ __('Statut d’accès') }}</dt>
                            <dd class="mt-1 font-semibold text-emerald-300">
                                {{ $requiresPayment ? __('Vérification du règlement') : __('Confirmation instantanée') }}
                            </dd>
                        </div>
                    </dl>
                </div>

                {{-- Bento Live Countdown --}}
                @if ($eventStartsAt)
                    <section
                        class="rounded-3xl border border-[#cfe3dc] bg-white/90 p-5 shadow-xs backdrop-blur dark:border-[#1a332c] dark:bg-[#0c1815]/90 sm:p-6"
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
                            <h2 id="announcement-countdown-heading" class="font-mono text-xs font-bold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">
                                {{ __('Décompte avant ouverture') }}
                            </h2>
                            <flux:icon.clock class="size-4 text-emerald-600 dark:text-emerald-400" />
                        </div>
                        <p x-show="started" class="mt-3 text-base font-semibold text-emerald-800 dark:text-emerald-300">
                            {{ __('L’événement a commencé.') }}
                        </p>
                        <div x-show="!started" role="timer" aria-labelledby="announcement-countdown-heading" class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                            @foreach ([['days', __('Jours')], ['hours', __('Heures')], ['minutes', __('Minutes')], ['seconds', __('Secondes')]] as [$var, $unit])
                                <div class="rounded-2xl border border-[#dce8e2] bg-[#f7fbf9] p-3.5 text-center dark:border-white/[0.08] dark:bg-[#08120e]">
                                    <span x-text="{{ $var }}" class="block font-mono text-3xl font-bold tabular-nums text-[#10251d] dark:text-white">00</span>
                                    <span class="mt-1 block text-xs font-medium text-[#61746a] dark:text-zinc-400">{{ $unit }}</span>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif

                {{-- Parcours en 3 étapes --}}
                <section id="programme" class="scroll-mt-8 rounded-[2rem] border border-[#cfe3dc] bg-white/90 p-6 shadow-sm dark:border-[#1a332c] dark:bg-[#0c1815]/90 sm:p-7">
                    <p class="font-mono text-xs font-bold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">{{ __('Votre parcours') }}</p>
                    <h2 class="mt-2 text-xl font-bold tracking-tight text-[#10251d] dark:text-white sm:text-2xl">{{ __('Une place, un accès vérifié.') }}</h2>
                    <div class="mt-5 grid gap-4 sm:grid-cols-3">
                        @foreach ($requiresPayment ? [['01', 'Réglez', 'Suivez les consignes ci-contre.'], ['02', 'Inscrivez-vous', 'Transmettez votre référence.'], ['03', 'Accédez', 'Recevez le lien privé vérifié.']] : [['01', 'Inscrivez-vous', 'Renseignez vos coordonnées.'], ['02', 'Confirmez', 'Recevez votre billet par e-mail.'], ['03', 'Participez', 'Rejoignez la session en direct.']] as [$step, $title, $copy])
                            <div wire:key="registration-step-{{ $step }}" class="rounded-2xl border border-[#dce8e2] bg-[#f7fbf9] p-4 dark:border-[#1f3b32] dark:bg-[#08120e]">
                                <span class="inline-flex size-7 items-center justify-center rounded-lg bg-emerald-600/10 font-mono text-xs font-bold text-emerald-800 dark:bg-emerald-400/15 dark:text-emerald-300">{{ $step }}</span>
                                <h3 class="mt-3 text-sm font-semibold text-[#14251d] dark:text-white">{{ $title }}</h3>
                                <p class="mt-1 text-xs leading-5 text-[#61746a] dark:text-zinc-400">{{ $copy }}</p>
                            </div>
                        @endforeach
                    </div>
                </section>
            </div>

            {{-- Right Column : Sticky VIP Reservation Desk --}}
            <aside id="reservation" class="min-w-0 scroll-mt-6 lg:sticky lg:top-8">
                <div class="relative overflow-hidden rounded-[2rem] border border-[#cfe3dc] bg-white/95 p-6 shadow-[0_28px_80px_-42px_rgba(5,46,22,0.28)] backdrop-blur-xl dark:border-emerald-400/20 dark:bg-[#0b1712]/95 sm:p-8">
                    <div aria-hidden="true" class="absolute inset-x-8 top-0 h-px bg-gradient-to-r from-transparent via-emerald-500/70 to-transparent"></div>

                    <div class="flex items-start gap-3.5 border-b border-[#dce8e2] pb-5 dark:border-white/10">
                        <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-emerald-50 text-emerald-800 dark:bg-emerald-400/15 dark:text-emerald-200">
                            <flux:icon.ticket class="size-5" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                <p class="font-mono text-[11px] font-bold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">
                                    {{ $requiresPayment ? __('Inscription avec paiement') : __('Inscription gratuite') }}
                                </p>
                                <span class="inline-flex items-center gap-1 text-[11px] font-medium text-[#61746a] dark:text-zinc-400">
                                    <flux:icon.lock-closed class="size-3.5" />
                                    {{ __('Lien privé · 20 min') }}
                                </span>
                            </div>
                            <h2 class="mt-1.5 text-2xl font-bold tracking-tight text-[#10251d] dark:text-white">
                                {{ __('Réserver une place') }}
                            </h2>
                        </div>
                    </div>

                    <p class="mt-5 text-sm leading-6 text-[#50655b] dark:text-zinc-400">
                        {{ __('Inscription sécurisée. Votre confirmation détaillée vous sera transmise par e-mail.') }}
                    </p>

                    <dl class="mt-5 grid grid-cols-2 gap-3">
                        <div class="min-w-0 rounded-2xl border border-[#dce8e2] bg-[#f7fbf9] px-3.5 py-3 dark:border-white/10 dark:bg-[#08120e]">
                            <dt class="text-[11px] font-medium uppercase tracking-wide text-[#61746a] dark:text-zinc-400">{{ __('Date') }}</dt>
                            <dd class="mt-1 truncate text-sm font-semibold text-[#14251d] dark:text-white">{{ $eventStartsAt?->translatedFormat('d F Y') ?? __('À confirmer') }}</dd>
                        </div>
                        <div class="min-w-0 rounded-2xl border border-[#dce8e2] bg-[#f7fbf9] px-3.5 py-3 dark:border-white/10 dark:bg-[#08120e]">
                            <dt class="text-[11px] font-medium uppercase tracking-wide text-[#61746a] dark:text-zinc-400">{{ __('Tarif') }}</dt>
                            <dd class="mt-1 break-words text-sm font-semibold text-[#14251d] dark:text-white">
                                {{ $requiresPayment ? \Illuminate\Support\Number::currency((float) $announcement->price, $announcement->currency ?: 'USD') : __('Gratuit') }}
                            </dd>
                        </div>
                    </dl>

                    @if ($requiresPayment)
                        <div class="mt-5 rounded-2xl border border-amber-500/30 bg-amber-50/70 p-4 dark:border-amber-400/20 dark:bg-amber-950/25">
                            <p class="text-xs font-bold uppercase tracking-wider text-amber-900 dark:text-amber-300">{{ __('Consignes de règlement') }}</p>
                            <p class="mt-1.5 whitespace-pre-line text-sm leading-6 text-[#3f3112] dark:text-amber-100/90">{{ $announcement->localized('payment_instructions') }}</p>
                        </div>
                    @endif

                    <form wire:submit="submit" class="mt-6 space-y-4">
                        <div class="border-b border-[#dce8e2] pb-3 dark:border-white/10">
                            <p class="text-sm font-semibold text-[#14251d] dark:text-white">{{ __('Vos coordonnées') }}</p>
                            <p class="mt-1 text-xs leading-5 text-[#61746a] dark:text-zinc-400">{{ __('Utilisées pour votre confirmation et les informations de l’événement.') }}</p>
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

                        <div>
                            <label for="registration-profile" class="mb-2 block text-sm font-semibold text-[#263d32] dark:text-zinc-200">{{ __('Votre profil') }}</label>
                            <select id="registration-profile" wire:model.live="participantType"
                                class="min-h-11 w-full rounded-xl border border-[#cbd9d1] bg-white px-3.5 text-sm font-medium text-[#14251d] outline-none focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15 dark:border-white/15 dark:bg-[#07100c] dark:text-zinc-100">
                                @foreach ($participantLabels as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            <flux:error name="participantType" />
                        </div>

                        @if ($requiresPayment)
                            <flux:field>
                                <flux:label for="registration-payment-reference">{{ __('Référence de paiement') }}</flux:label>
                                <flux:input id="registration-payment-reference" type="text" wire:model="paymentReference" autocomplete="off" maxlength="255" placeholder="{{ __('Référence de transaction ou reçu') }}" />
                                <flux:error name="paymentReference" />
                            </flux:field>
                        @endif

                        <div class="space-y-3 rounded-2xl border border-[#dce8e2] bg-[#f7fbf9] p-4 dark:border-[#1f3b32] dark:bg-[#08120e]">
                            <label class="flex items-start gap-3 text-xs leading-5 text-[#40594d] dark:text-zinc-300">
                                <input type="checkbox" wire:model="termsAccepted" class="mt-0.5 size-4 shrink-0 rounded border-[#9fb5a8] text-emerald-700 focus:ring-emerald-600 dark:border-white/20 dark:bg-[#07100c]">
                                <span>{{ __('J’accepte de recevoir par e-mail le lien de la session et les informations relatives à mon inscription.') }}</span>
                            </label>
                            @error('termsAccepted') <p class="pl-7 text-xs font-medium text-rose-700 dark:text-rose-300">{{ $message }}</p> @enderror

                            <label class="flex items-start gap-3 text-xs leading-5 text-[#50655b] dark:text-zinc-400">
                                <input type="checkbox" wire:model.live="remindersOptIn" class="mt-0.5 size-4 shrink-0 rounded border-[#9fb5a8] text-emerald-700 focus:ring-emerald-600 dark:border-white/20 dark:bg-[#07100c]">
                                <span>{{ __('Je souhaite recevoir un rappel automatique avant l’événement.') }}</span>
                            </label>

                            @if ($remindersOptIn && count($availableReminderChannels) > 1)
                                <div class="pl-7 pt-1">
                                    <label for="registration-reminder-channel" class="mb-1.5 block text-xs font-semibold text-[#263d32] dark:text-zinc-200">{{ __('Canal du rappel') }}</label>
                                    <select id="registration-reminder-channel" wire:model.live="reminderChannel" class="min-h-10 w-full rounded-xl border border-[#cbd9d1] bg-white px-3 text-xs font-medium text-[#14251d] outline-none focus:border-emerald-700 dark:border-white/15 dark:bg-[#07100c] dark:text-zinc-100">
                                        @foreach ($availableReminderChannels as $value => $label)
                                            <option value="{{ $value }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <flux:error name="reminderChannel" />
                                </div>
                            @endif
                        </div>

                        @error('registration')
                            <p class="rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs font-medium text-rose-800 dark:border-rose-400/20 dark:bg-rose-400/10 dark:text-rose-200">{{ $message }}</p>
                        @enderror

                        <flux:button type="submit" variant="primary" icon="ticket" wire:loading.attr="disabled" wire:target="submit" class="w-full">
                            {{ $requiresPayment ? __('Confirmer mon inscription') : __('Réserver ma place') }}
                        </flux:button>

                        <p class="text-center text-xs leading-5 text-[#61746a] dark:text-zinc-400">
                            {{ $requiresPayment
                                ? __('Le paiement est vérifié avant l’envoi du lien d’accès définitif.')
                                : __('Confirmation et billet transmis immédiatement à votre adresse e-mail.') }}
                        </p>
                    </form>
                </div>
            </aside>
        </div>
    </div>
</main>
