@php
    $announcement = $this->announcement();
    $eventLabel = \App\Models\Announcement::eventTypes()[$announcement->event_type] ?? 'Événement spécial';
    $eventFormat = \App\Models\Announcement::eventFormats()[$announcement->event_format] ?? 'À préciser';
    $eventStartsAt = $announcement->event_starts_at?->timezone('Africa/Kinshasa');
    $eventEndsAt = $announcement->event_ends_at?->timezone('Africa/Kinshasa');
    $requiresPayment = (float) $announcement->price > 0;
@endphp

<main class="relative isolate overflow-hidden">
    <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10">
        <div class="absolute -right-48 -top-40 size-[34rem] rounded-full border border-emerald-800/10 dark:border-emerald-400/10"></div>
        <div class="absolute -right-20 -top-12 size-[22rem] rounded-full border border-emerald-800/10 dark:border-emerald-400/10"></div>
        <div class="absolute inset-x-0 top-0 h-[48rem] bg-[radial-gradient(ellipse_at_20%_8%,rgba(16,185,129,0.08),transparent_48%)] dark:bg-[radial-gradient(ellipse_at_20%_8%,rgba(16,185,129,0.12),transparent_48%)]"></div>
    </div>

    <div class="mx-auto w-full max-w-[90rem] px-4 pb-20 pt-8 sm:px-6 sm:pt-12 lg:px-10 lg:pt-16">
        <section class="grid min-w-0 items-start gap-10 lg:grid-cols-[minmax(0,1.1fr)_minmax(22rem,0.72fr)] lg:gap-14 xl:gap-20">
            <div class="min-w-0 lg:pt-10">
                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="inline-flex max-w-full items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-3.5 py-2 text-xs font-bold uppercase tracking-[0.1em] text-emerald-800 sm:text-sm dark:border-emerald-400/25 dark:bg-emerald-400/10 dark:text-emerald-300">
                        <span class="size-2 rounded-full bg-emerald-600 dark:bg-emerald-400"></span>
                        {{ $eventLabel }}
                    </span>
                    @if ($announcement->event_format)
                        <span class="inline-flex items-center rounded-full border border-[#dce8e2] bg-white px-3.5 py-2 text-xs font-semibold text-[#40594d] sm:text-sm dark:border-white/10 dark:bg-white/[0.03] dark:text-zinc-300">
                            {{ $eventFormat }}
                        </span>
                    @endif
                </div>

                <h1 class="mt-7 max-w-4xl break-words text-4xl font-bold leading-[1.08] tracking-[-0.025em] text-[#10251d] sm:text-5xl lg:text-6xl dark:text-zinc-50">
                    {{ $announcement->title }}
                </h1>
                <p class="mt-6 max-w-3xl whitespace-pre-line text-base leading-7 text-[#40594d] sm:text-lg sm:leading-8 dark:text-zinc-300">
                    {{ $announcement->message }}
                </p>

                <div class="mt-8 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    <div class="rounded-2xl border border-[#dce8e2] bg-white p-4 sm:p-5 dark:border-white/[0.08] dark:bg-white/[0.035]">
                        <p class="text-sm font-semibold text-[#61746a] dark:text-zinc-400">{{ __('Date') }}</p>
                        <p class="mt-2 text-base font-semibold leading-6 text-[#14251d] dark:text-zinc-100">
                            {{ $eventStartsAt?->translatedFormat('l j F Y') ?? 'Date communiquée prochainement' }}
                        </p>
                    </div>
                    <div class="rounded-2xl border border-[#dce8e2] bg-white p-4 sm:p-5 dark:border-white/[0.08] dark:bg-white/[0.035]">
                        <p class="text-sm font-semibold text-[#61746a] dark:text-zinc-400">{{ __('Horaire') }}</p>
                        <p class="mt-2 text-base font-semibold leading-6 text-[#14251d] dark:text-zinc-100">
                            @if ($eventStartsAt)
                                {{ $eventStartsAt->format('H:i') }}
                                @if ($eventEndsAt)
                                    – {{ $eventEndsAt->format('H:i') }}
                                @endif
                                <span class="mt-1 block text-sm font-medium text-[#61746a] dark:text-zinc-400">{{ __('Heure de Kinshasa') }}</span>
                            @else
                                À confirmer
                            @endif
                        </p>
                    </div>
                    <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 sm:col-span-2 sm:p-5 xl:col-span-1 dark:border-emerald-400/20 dark:bg-emerald-400/[0.07]">
                        <p class="text-sm font-semibold text-emerald-800 dark:text-emerald-200/75">{{ __('Participation') }}</p>
                        <p class="mt-2 text-xl font-bold leading-6 text-emerald-800 dark:text-emerald-200">
                            @if ($requiresPayment)
                                {{ number_format((float) $announcement->price, 2, ',', ' ') }} {{ $announcement->currency }}
                            @else
                                Gratuit
                            @endif
                        </p>
                        <p class="mt-1 text-sm leading-6 text-emerald-800 dark:text-emerald-100/70">{{ $requiresPayment ? 'Place confirmée après vérification' : 'Confirmation immédiate par e-mail' }}</p>
                    </div>
                </div>

                @if ($eventStartsAt)
                    <section
                        class="mt-8"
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
                        <h2 id="announcement-countdown-heading" class="text-sm font-bold uppercase tracking-[0.14em] text-[#50655b] dark:text-zinc-400">
                            {{ __('L’événement commence dans') }}
                        </h2>
                        <p x-show="started" class="mt-3 text-base font-semibold text-emerald-800 dark:text-emerald-300">
                            {{ __('L’événement a commencé.') }}
                        </p>
                        <div x-show="!started" role="timer" aria-labelledby="announcement-countdown-heading" class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-4">
                            <div class="rounded-xl border border-[#dce8e2] bg-white p-4 text-center dark:border-white/[0.08] dark:bg-white/[0.035]">
                                <span x-text="days" class="block font-mono text-3xl font-bold tabular-nums text-[#14251d] dark:text-zinc-100">00</span>
                                <span class="mt-1 block text-sm font-medium text-[#61746a] dark:text-zinc-400">{{ __('jours') }}</span>
                            </div>
                            <div class="rounded-xl border border-[#dce8e2] bg-white p-4 text-center dark:border-white/[0.08] dark:bg-white/[0.035]">
                                <span x-text="hours" class="block font-mono text-3xl font-bold tabular-nums text-[#14251d] dark:text-zinc-100">00</span>
                                <span class="mt-1 block text-sm font-medium text-[#61746a] dark:text-zinc-400">{{ __('heures') }}</span>
                            </div>
                            <div class="rounded-xl border border-[#dce8e2] bg-white p-4 text-center dark:border-white/[0.08] dark:bg-white/[0.035]">
                                <span x-text="minutes" class="block font-mono text-3xl font-bold tabular-nums text-[#14251d] dark:text-zinc-100">00</span>
                                <span class="mt-1 block text-sm font-medium text-[#61746a] dark:text-zinc-400">{{ __('minutes') }}</span>
                            </div>
                            <div class="rounded-xl border border-[#dce8e2] bg-white p-4 text-center dark:border-white/[0.08] dark:bg-white/[0.035]">
                                <span x-text="seconds" class="block font-mono text-3xl font-bold tabular-nums text-[#14251d] dark:text-zinc-100">00</span>
                                <span class="mt-1 block text-sm font-medium text-[#61746a] dark:text-zinc-400">{{ __('secondes') }}</span>
                            </div>
                        </div>
                    </section>
                @endif

                <div id="programme" class="mt-10 scroll-mt-8 border-t border-[#dce8e2] pt-7 dark:border-white/10">
                    <p class="text-sm font-bold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">{{ __('Votre réservation') }}</p>
                    <h2 class="mt-3 text-2xl font-bold tracking-tight text-[#10251d] sm:text-3xl dark:text-white">{{ __('Une place, un accès vérifié.') }}</h2>
                    <p class="mt-3 max-w-2xl text-base leading-7 text-[#50655b] sm:text-lg sm:leading-8 dark:text-zinc-400">
                        @if ($requiresPayment)
                            Réglez le montant indiqué avec les consignes ci-contre, puis transmettez votre référence. L’équipe vérifie chaque paiement avant d’envoyer les informations d’accès à l’adresse e-mail fournie.
                        @else
                            Réservez votre place gratuitement. Votre confirmation et les informations utiles vous seront envoyées par e-mail dès votre inscription.
                        @endif
                    </p>
                </div>

                <div class="mt-7 grid gap-3 sm:grid-cols-3">
                    @foreach ($requiresPayment ? [['01', 'Réglez', 'Suivez les instructions de paiement.'], ['02', 'Inscrivez-vous', 'Envoyez vos coordonnées et la référence.'], ['03', 'Accédez', 'Recevez le lien après confirmation.']] : [['01', 'Inscrivez-vous', 'Renseignez vos coordonnées.'], ['02', 'Confirmez', 'Recevez un e-mail de confirmation.'], ['03', 'Participez', 'Retrouvez les informations de l’événement.']] as [$step, $title, $copy])
                        <div wire:key="registration-step-{{ $step }}" class="border-t border-emerald-700/20 pt-3 dark:border-emerald-400/25">
                            <p class="font-mono text-sm font-bold tracking-[0.12em] text-emerald-800 dark:text-emerald-300">{{ $step }}</p>
                            <h3 class="mt-2 text-base font-semibold text-[#14251d] dark:text-zinc-100">{{ $title }}</h3>
                            <p class="mt-1 text-sm leading-6 text-[#61746a] dark:text-zinc-400">{{ $copy }}</p>
                        </div>
                    @endforeach
                </div>
            </div>

            <aside id="reservation" class="min-w-0 scroll-mt-6 lg:sticky lg:top-6">
                <div class="relative overflow-hidden rounded-[1.5rem] border border-emerald-200 bg-white p-5 sm:p-7 lg:p-8 dark:border-emerald-400/25 dark:bg-[#0b1712]">
                    <div aria-hidden="true" class="pointer-events-none absolute -right-16 -top-20 size-56 rotate-12 border border-emerald-700/10 [clip-path:polygon(30%_0,100%_0,100%_100%,0_70%)] dark:border-emerald-400/10"></div>
                    <div class="relative">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <p class="text-sm font-bold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">{{ $requiresPayment ? 'Inscription avec paiement' : 'Inscription gratuite' }}</p>
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1.5 text-xs font-semibold text-emerald-800 dark:bg-emerald-400/10 dark:text-emerald-200">
                                <svg aria-hidden="true" class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M7 10V7a5 5 0 0 1 10 0v3m-12 0h14v11H5V10Z" /></svg>
                                {{ __('Lien privé · 20 min') }}
                            </span>
                        </div>
                        <h2 class="mt-5 text-2xl font-bold tracking-tight text-[#10251d] sm:text-3xl dark:text-white">{{ __('Réservez votre place') }}</h2>
                        <p class="mt-2 text-base leading-7 text-[#50655b] dark:text-zinc-400">
                            {{ __('Inscription sécurisée. Un e-mail vous confirmera la réception de votre demande.') }}
                        </p>

                        @if ($requiresPayment)
                            <div class="mt-6 rounded-xl border border-[#dce8e2] bg-[#f6faf8] p-4 dark:border-white/10 dark:bg-black/15">
                                <p class="text-base font-semibold text-[#14251d] dark:text-zinc-100">{{ __('Consignes de règlement') }}</p>
                                <p class="mt-2 whitespace-pre-line text-base leading-7 text-[#40594d] dark:text-zinc-300">{{ $announcement->payment_instructions }}</p>
                            </div>
                        @endif

                        <form wire:submit="submit" class="mt-6 space-y-4">
                            <div>
                                <label for="registration-full-name" class="mb-1.5 block text-sm font-semibold text-[#263d32] dark:text-zinc-200">{{ __('Nom complet') }}</label>
                                <input id="registration-full-name" type="text" wire:model="fullName" autocomplete="name" maxlength="255" placeholder="{{ __('Votre prénom et nom') }}"
                                    class="min-h-12 w-full rounded-xl border border-[#cbd9d1] bg-white px-4 py-3 text-base font-medium text-[#14251d] outline-none placeholder:text-[#71877b] focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15 dark:border-white/10 dark:bg-[#07100c] dark:text-zinc-100 dark:placeholder:text-zinc-500 dark:focus:border-emerald-400 dark:focus:ring-emerald-400/15">
                                @error('fullName') <p class="mt-1.5 text-sm font-medium text-rose-700 dark:text-rose-300">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="registration-email" class="mb-1.5 block text-sm font-semibold text-[#263d32] dark:text-zinc-200">{{ __('Adresse e-mail') }}</label>
                                <input id="registration-email" type="email" wire:model="email" autocomplete="email" maxlength="255" placeholder="vous@exemple.com"
                                    class="min-h-12 w-full rounded-xl border border-[#cbd9d1] bg-white px-4 py-3 text-base font-medium text-[#14251d] outline-none placeholder:text-[#71877b] focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15 dark:border-white/10 dark:bg-[#07100c] dark:text-zinc-100 dark:placeholder:text-zinc-500 dark:focus:border-emerald-400 dark:focus:ring-emerald-400/15">
                                @error('email') <p class="mt-1.5 text-sm font-medium text-rose-700 dark:text-rose-300">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="registration-phone" class="mb-1.5 block text-sm font-semibold text-[#263d32] dark:text-zinc-200">{{ __('Téléphone ou WhatsApp') }} <span class="font-normal text-[#61746a] dark:text-zinc-500">· {{ $remindersOptIn && $reminderChannel !== 'email' ? 'requis pour ce canal' : 'facultatif' }}</span></label>
                                <input id="registration-phone" type="tel" wire:model="phone" autocomplete="tel" maxlength="40" placeholder="+243 903 150 020" @if ($remindersOptIn && $reminderChannel !== 'email') required aria-required="true" @endif
                                    class="min-h-12 w-full rounded-xl border border-[#cbd9d1] bg-white px-4 py-3 text-base font-medium text-[#14251d] outline-none placeholder:text-[#71877b] focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15 dark:border-white/10 dark:bg-[#07100c] dark:text-zinc-100 dark:placeholder:text-zinc-500 dark:focus:border-emerald-400 dark:focus:ring-emerald-400/15">
                                @error('phone') <p class="mt-1.5 text-sm font-medium text-rose-700 dark:text-rose-300">{{ $message }}</p> @enderror
                                @if ($remindersOptIn && $reminderChannel !== 'email')
                                    <p class="mt-1.5 text-xs text-[#61746a] dark:text-zinc-500">{{ __('Format international requis, par exemple +243903150020.') }}</p>
                                @endif
                            </div>

                            <div>
                                <label for="registration-profile" class="mb-1.5 block text-sm font-semibold text-[#263d32] dark:text-zinc-200">{{ __('Votre profil') }}</label>
                                <select id="registration-profile" wire:model="participantType"
                                    class="min-h-12 w-full rounded-xl border border-[#cbd9d1] bg-white px-4 py-3 text-base font-medium text-[#14251d] outline-none focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15 dark:border-white/10 dark:bg-[#07100c] dark:text-zinc-100 dark:focus:border-emerald-400 dark:focus:ring-emerald-400/15">
                                    @foreach (\App\Models\AnnouncementRegistration::participantTypes() as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('participantType') <p class="mt-1.5 text-sm font-medium text-rose-700 dark:text-rose-300">{{ $message }}</p> @enderror
                            </div>

                            @if ($requiresPayment)
                                <div>
                                    <label for="registration-payment-reference" class="mb-1.5 block text-sm font-semibold text-[#263d32] dark:text-zinc-200">{{ __('Référence de paiement') }}</label>
                                    <input id="registration-payment-reference" type="text" wire:model="paymentReference" autocomplete="off" maxlength="255" placeholder="{{ __('Référence de transaction ou reçu') }}"
                                        class="min-h-12 w-full rounded-xl border border-[#cbd9d1] bg-white px-4 py-3 text-base font-medium text-[#14251d] outline-none placeholder:text-[#71877b] focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15 dark:border-white/10 dark:bg-[#07100c] dark:text-zinc-100 dark:placeholder:text-zinc-500 dark:focus:border-emerald-400 dark:focus:ring-emerald-400/15">
                                    @error('paymentReference') <p class="mt-1.5 text-sm font-medium text-rose-700 dark:text-rose-300">{{ $message }}</p> @enderror
                                </div>
                            @endif

                            <div class="space-y-3 pt-1">
                                <label class="flex items-start gap-3 text-sm leading-6 text-[#40594d] dark:text-zinc-300">
                                    <input type="checkbox" wire:model="termsAccepted" class="mt-1 size-4 shrink-0 rounded border-[#9fb5a8] bg-white text-emerald-700 focus:ring-emerald-600 dark:border-white/20 dark:bg-[#07100c] dark:text-emerald-500 dark:focus:ring-emerald-400">
                                    <span>{{ __('J’accepte de recevoir par e-mail le lien de la session et les informations relatives à mon inscription.') }}</span>
                                </label>
                                @error('termsAccepted') <p class="pl-7 text-sm font-medium text-rose-700 dark:text-rose-300">{{ $message }}</p> @enderror
                                <label class="flex items-start gap-3 text-sm leading-6 text-[#61746a] dark:text-zinc-400">
                                    <input type="checkbox" wire:model.live="remindersOptIn" class="mt-1 size-4 shrink-0 rounded border-[#9fb5a8] bg-white text-emerald-700 focus:ring-emerald-600 dark:border-white/20 dark:bg-[#07100c] dark:text-emerald-500 dark:focus:ring-emerald-400">
                                    <span>{{ __('Je souhaite recevoir un rappel avant l’événement.') }}</span>
                                </label>
                                @if ($remindersOptIn && count($availableReminderChannels) > 1)
                                    <div class="pl-7">
                                        <label for="registration-reminder-channel" class="mb-1.5 block text-sm font-semibold text-[#263d32] dark:text-zinc-200">{{ __('Canal du rappel') }}</label>
                                        <select id="registration-reminder-channel" wire:model.live="reminderChannel" class="min-h-11 w-full rounded-xl border border-[#cbd9d1] bg-white px-4 py-2.5 text-sm font-medium text-[#14251d] outline-none focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15 dark:border-white/10 dark:bg-[#07100c] dark:text-zinc-100 dark:focus:border-emerald-400 dark:focus:ring-emerald-400/15">
                                            @foreach ($availableReminderChannels as $value => $label)
                                                <option value="{{ $value }}">{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        @error('reminderChannel') <p class="mt-1.5 text-sm font-medium text-rose-700 dark:text-rose-300">{{ $message }}</p> @enderror
                                        <p class="mt-1.5 text-xs leading-5 text-[#61746a] dark:text-zinc-500">{{ __('Votre numéro sera utilisé uniquement pour ce rappel facultatif.') }}</p>
                                    </div>
                                @endif
                            </div>

                            @error('registration')
                                <p class="rounded-lg border border-rose-200 bg-rose-50 p-3 text-sm font-medium text-rose-800 dark:border-rose-400/20 dark:bg-rose-400/10 dark:text-rose-200">{{ $message }}</p>
                            @enderror

                            <button type="submit" wire:loading.attr="disabled" wire:target="submit"
                                class="inline-flex min-h-13 w-full items-center justify-center gap-2 rounded-xl bg-emerald-700 px-5 py-3 text-base font-bold text-white hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2 focus-visible:ring-offset-white disabled:cursor-wait disabled:opacity-60 dark:bg-emerald-500 dark:text-[#042016] dark:hover:bg-emerald-400 dark:focus-visible:ring-emerald-300 dark:focus-visible:ring-offset-[#0b1712]">
                                <span wire:loading.remove wire:target="submit">{{ $requiresPayment ? 'Confirmer mon inscription' : 'Réserver ma place' }}</span>
                                <span wire:loading wire:target="submit">{{ __('Envoi sécurisé…') }}</span>
                                <svg wire:loading.remove wire:target="submit" aria-hidden="true" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6" /></svg>
                            </button>
                            <p class="text-center text-sm leading-6 text-[#61746a] dark:text-zinc-500">
                                @if ($requiresPayment)
                                    Le paiement reste en attente de vérification. L’accès à l’événement n’est envoyé qu’après confirmation.
                                @else
                                    Vos informations d’accès sont envoyées après l’inscription, à l’adresse e-mail renseignée.
                                @endif
                            </p>
                        </form>
                    </div>
                </div>
            </aside>
        </section>
    </div>
</main>
