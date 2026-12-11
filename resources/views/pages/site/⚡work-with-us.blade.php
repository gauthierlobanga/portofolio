<?php

use App\Actions\Analytics\TrackPortfolioEvent;
use App\Models\Contact;
use App\Models\User;
use App\Notifications\ContactReceived;
use App\Services\PhoneInputService;
use App\Services\ProjectEstimatorService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Propaganistas\LaravelPhone\Rules\Phone;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

new #[Layout('layouts::main')] class extends Component {
    public string $projectType = 'web_saas';

    public string $timeline = 'standard';

    /** @var array<int, string> */
    public array $selectedOptions = ['filament_admin'];

    public string $fullName = '';

    public string $email = '';

    public string $telephone = '';

    public string $telephoneCountry = 'CD';

    public string $company = '';

    public string $appointmentDate = '';

    public string $appointmentSlot = '14:00 - 16:00';

    public string $appointmentChannel = 'visio_meet';

    public string $description = '';

    public bool $submitted = false;

    #[Locked]
    public string $submittedReference = '';

    public function mount(): void
    {
        $this->appointmentDate = now()->addDays(2)->toDateString();
        $this->telephoneCountry = app(PhoneInputService::class)->defaultCountry(session('country'));
        $user = Auth::user();

        if ($user instanceof User) {
            $this->fullName = $user->name;
            $this->email = $user->email;
            $phoneParts = app(PhoneInputService::class)->split($user->telephone, $this->telephoneCountry);
            $this->telephone = $phoneParts['number'];
            $this->telephoneCountry = $phoneParts['country'];
        }
    }

    public function rendering(View $view): void
    {
        $view->title(__('Travaillons ensemble'));
        $view->layoutData([
            'seoDescription' => __('Configurez votre projet web ou IA, obtenez une estimation indicative et réservez un créneau de cadrage avec GauDev.'),
        ]);
    }

    /**
     * @return array<string, array{label: string, description: string, base_min: int, base_max: int, weeks: int}>
     */
    #[Computed]
    public function projectTypes(): array
    {
        return app(ProjectEstimatorService::class)->projectTypes();
    }

    /**
     * @return array<string, array{label: string, multiplier: float}>
     */
    #[Computed]
    public function timelines(): array
    {
        return app(ProjectEstimatorService::class)->timelines();
    }

    /**
     * @return array<string, array{label: string, cost: int, weeks: int}>
     */
    #[Computed]
    public function addOnOptions(): array
    {
        return app(ProjectEstimatorService::class)->addOnOptions();
    }

    /**
     * @return array{min_usd: int, max_usd: int, estimated_weeks: int}
     */
    #[Computed]
    public function estimate(): array
    {
        return app(ProjectEstimatorService::class)->estimate($this->projectType, $this->timeline, $this->selectedOptions);
    }

    public function submitInquiry(ProjectEstimatorService $estimator, TrackPortfolioEvent $track): void
    {
        $rateKey = 'work-with-us:' . hash('sha256', (string) request()->ip() . '|' . session()->getId());

        if (RateLimiter::tooManyAttempts($rateKey, 3)) {
            $this->addError('description', __('Vous avez atteint la limite de demandes. Réessayez dans quelques minutes.'));

            return;
        }

        $typeKeys = implode(',', array_keys($estimator->projectTypes()));
        $timelineKeys = implode(',', array_keys($estimator->timelines()));
        $optionKeys = implode(',', array_keys($estimator->addOnOptions()));

        $validated = $this->validate([
            'projectType' => ['required', 'string', 'in:' . $typeKeys],
            'timeline' => ['required', 'string', 'in:' . $timelineKeys],
            'selectedOptions' => ['array'],
            'selectedOptions.*' => ['string', 'in:' . $optionKeys],
            'fullName' => ['required', 'string', 'min:2', 'max:150'],
            'email' => ['required', 'email', 'max:180'],
            'telephone' => ['nullable', 'string', 'max:40', new Phone()->countryField('telephoneCountry')],
            'telephoneCountry' => app(PhoneInputService::class)->countryRules('telephone'),
            'company' => ['nullable', 'string', 'max:120'],
            'appointmentDate' => ['required', 'date', 'after_or_equal:today'],
            'appointmentSlot' => ['required', 'string', 'in:09:00 - 11:30,14:00 - 16:00,17:30 - 19:30'],
            'appointmentChannel' => ['required', 'string', 'in:visio_meet,zoom,whatsapp,phone'],
            'description' => ['required', 'string', 'min:15', 'max:4000'],
        ]);

        $validated['telephone'] = app(PhoneInputService::class)->normalize($validated['telephone'] ?? null, $validated['telephoneCountry'] ?? null);

        RateLimiter::hit($rateKey, 900);

        $estimate = $estimator->estimate($validated['projectType'], $validated['timeline'], $validated['selectedOptions']);

        $nameParts = preg_split('/\s+/', trim($validated['fullName']), 2) ?: [];
        $prenom = $nameParts[0] ?? $validated['fullName'];
        $nom = $nameParts[1] ?? $validated['fullName'];
        $typeLabel = $estimator->projectTypes()[$validated['projectType']]['label'];
        $reference = 'PRJ-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5));

        $summaryMessage = implode("\n", [
            __('Demande structurée « Travaillons ensemble » (:ref)', ['ref' => $reference]),
            __('Type :type · Cadence :timeline', ['type' => $typeLabel, 'timeline' => $estimator->timelines()[$validated['timeline']]['label']]),
            __('Estimation indicative : :min - :max USD (~:weeks sem.)', [
                'min' => number_format($estimate['min_usd'], 0, ',', ' '),
                'max' => number_format($estimate['max_usd'], 0, ',', ' '),
                'weeks' => $estimate['estimated_weeks'],
            ]),
            __('Rendez-vous souhaité : :date (:slot via :channel)', [
                'date' => $validated['appointmentDate'],
                'slot' => $validated['appointmentSlot'],
                'channel' => $validated['appointmentChannel'],
            ]),
            '',
            trim($validated['description']),
        ]);

        $contact = Contact::query()->create([
            'prenom' => $prenom,
            'nom' => $nom,
            'email' => strtolower(trim($validated['email'])),
            'telephone' => trim((string) ($validated['telephone'] ?? '')) ?: null,
            'sujet' => 'Projet — ' . $typeLabel,
            'message' => $summaryMessage,
            'categorie' => Contact::CATEGORIE_COMMERCIAL,
            'priorite' => $validated['timeline'] === 'accelerated' ? Contact::PRIORITE_HAUTE : Contact::PRIORITE_MOYENNE,
            'status' => Contact::STATUS_EN_ATTENTE,
            'ip_address' => request()->ip(),
            'user_agent' => Str::limit((string) request()->userAgent(), 255),
            'metadata' => [
                'reference' => $reference,
                'source' => 'work_with_us',
                'company' => trim((string) ($validated['company'] ?? '')) ?: null,
                'project_type' => $validated['projectType'],
                'timeline' => $validated['timeline'],
                'options' => $validated['selectedOptions'],
                'estimate_min_usd' => $estimate['min_usd'],
                'estimate_max_usd' => $estimate['max_usd'],
                'estimated_weeks' => $estimate['estimated_weeks'],
                'appointment_date' => $validated['appointmentDate'],
                'appointment_slot' => $validated['appointmentSlot'],
                'appointment_channel' => $validated['appointmentChannel'],
            ],
        ]);

        $admins = User::query()->whereHas('roles', fn(Builder $query): Builder => $query->whereIn('name', ['super_admin', 'admin', 'Manager']))->get();

        if ($admins->isNotEmpty()) {
            Notification::send($admins, new ContactReceived($contact, true));
        }

        $track('project_inquiry_submitted', $contact, [
            'project_type' => $validated['projectType'],
            'estimated_weeks' => $estimate['estimated_weeks'],
        ]);

        $this->submittedReference = $reference;
        $this->submitted = true;
    }
}; ?>

<section
    class="relative isolate min-h-screen overflow-x-clip bg-[#f4faf8] pb-16 pt-8 dark:bg-[#050d0b] sm:pb-24 sm:pt-12"
    data-no-global-animations>

    <div class="mx-auto max-w-7xl space-y-8 px-4 sm:px-6 lg:px-8">
        {{-- Hero Innovant --}}
        <header
            class="relative overflow-hidden rounded-sm border border-emerald-950/[0.08] bg-white p-6 dark:border-white/[0.08] dark:bg-[#0b1713] sm:p-10">
            <div class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_22.5rem] lg:items-center">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span
                            class="inline-flex items-center gap-2 rounded-xs border border-emerald-600/20 bg-emerald-500/[0.07] px-3 py-1 text-xs font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-300">
                            <flux:icon.briefcase class="size-3.5 shrink-0" aria-hidden="true" />
                            {{ __('Studio & Ingénierie · Disponible') }}
                        </span>
                        <span
                            class="rounded-xs border border-emerald-950/[0.07] bg-[#f7fbf9] px-2.5 py-1 text-xs font-medium text-zinc-600 dark:border-white/[0.08] dark:bg-white/[0.04] dark:text-zinc-300">
                            {{ __('Réponse sous 24h ouvrées') }}
                        </span>
                    </div>

                    <h1
                        class="mt-5 text-balance text-3xl font-bold tracking-tight text-zinc-950 dark:text-white sm:text-4xl lg:text-5xl">
                        {{ __('Travaillons ensemble') }}
                        <span
                            class="block bg-gradient-to-r from-emerald-700 via-teal-600 to-cyan-600 bg-clip-text text-transparent dark:from-emerald-400 dark:via-teal-300 dark:to-cyan-300">
                            {{ __('et bâtissons votre solution sur-mesure.') }}
                        </span>
                    </h1>

                    <p class="mt-4 max-w-2xl text-base leading-7 text-zinc-600 dark:text-zinc-300">
                        {{ __('Configurez l’architecture de votre projet web, SaaS, e-learning ou IA, visualisez une fourchette budgétaire transparente en temps réel et bloquez votre appel de cadrage avec Gauthier Lobanga.') }}
                    </p>

                    <div class="mt-6 flex flex-wrap gap-2 text-xs font-medium text-zinc-700 dark:text-zinc-300">
                        <span
                            class="inline-flex items-center gap-1.5 rounded-xs border border-emerald-950/[0.07] bg-[#f7fbf9] px-3 py-1.5 dark:border-white/[0.08] dark:bg-[#08120e]">
                            <flux:icon.cpu-chip class="size-3.5 text-emerald-600 dark:text-emerald-400" />
                            {{ __('Laravel 13 · Livewire 4 · Filament 5') }}
                        </span>
                        <span
                            class="inline-flex items-center gap-1.5 rounded-xs border border-emerald-950/[0.07] bg-[#f7fbf9] px-3 py-1.5 dark:border-white/[0.08] dark:bg-[#08120e]">
                            <flux:icon.shield-check class="size-3.5 text-emerald-600 dark:text-emerald-400" />
                            {{ __('Tests automatisés & sécurité OWASP') }}
                        </span>
                        <span
                            class="inline-flex items-center gap-1.5 rounded-xs border border-emerald-950/[0.07] bg-[#f7fbf9] px-3 py-1.5 dark:border-white/[0.08] dark:bg-[#08120e]">
                            <flux:icon.globe-alt class="size-3.5 text-emerald-600 dark:text-emerald-400" />
                            {{ __('RDC & Collaboration internationale') }}
                        </span>
                    </div>
                </div>

                {{-- Mini Blueprint Metrics Preview Card (Google-soft adaptive light/dark) --}}
                <div
                    class="rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-5 dark:border-white/[0.08] dark:bg-[#08120e]">
                    <div
                        class="flex items-center justify-between border-b border-emerald-950/[0.07] pb-3 dark:border-white/[0.08]">
                        <span
                            class="font-mono text-[11px] font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">{{ __('Méthode en 4 temps') }}</span>
                        <flux:icon.sparkles class="size-4 text-emerald-600 dark:text-emerald-400" />
                    </div>
                    <ol class="mt-4 divide-y divide-emerald-950/[0.06] text-xs dark:divide-white/[0.06]">
                        @foreach ([['step' => '01', 'title' => __('Configuration interactive'), 'sub' => __('Scope, options & estimation immédiate')], ['step' => '02', 'title' => __('Appel de cadrage (30 min)'), 'sub' => __('Validation technique & planning')], ['step' => '03', 'title' => __('Sprints hebdomadaires'), 'sub' => __('Démos continues & accès staging')], ['step' => '04', 'title' => __('Mise en production & support'), 'sub' => __('Code propriétaire & passation équipe')]] as $item)
                            <li class="flex items-start gap-3 py-2.5 first:pt-0 last:pb-0">
                                <span
                                    class="grid size-6 shrink-0 place-items-center rounded-xs border border-emerald-600/20 bg-emerald-500/[0.08] font-mono text-[11px] font-semibold text-emerald-800 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-300">
                                    {{ $item['step'] }}
                                </span>
                                <div class="min-w-0">
                                    <p class="font-semibold text-zinc-950 dark:text-white">{{ $item['title'] }}</p>
                                    <p class="mt-0.5 text-[11px] text-zinc-500 dark:text-[#91a89f]">{{ $item['sub'] }}
                                    </p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </div>
        </header>

        @if ($submitted)
            <div
                class="overflow-hidden rounded-sm border border-emerald-600/25 bg-white p-6 dark:border-emerald-400/20 dark:bg-[#0c1815] sm:p-10">
                <div class="flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
                    <div class="space-y-3">
                        <span
                            class="inline-flex items-center gap-2 rounded-xs border border-emerald-600/20 bg-emerald-50 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-emerald-900 dark:border-emerald-400/20 dark:bg-emerald-950 dark:text-emerald-300">
                            <flux:icon.check-badge class="size-4" /> {{ __('Dossier confirmé') }}
                        </span>
                        <h2 class="text-2xl font-bold text-zinc-950 dark:text-white sm:text-3xl">
                            {{ __('Votre demande et votre créneau sont enregistrés !') }}
                        </h2>
                        <p class="max-w-2xl text-sm leading-6 text-zinc-600 dark:text-zinc-300">
                            {{ __('Notre équipe a reçu votre estimation détaillée et prépare l’échange pour le créneau choisi. Conservez votre référence de dossier ci-dessous.') }}
                        </p>
                    </div>
                    <div
                        class="shrink-0 rounded-sm border border-emerald-600/20 bg-emerald-50/70 px-5 py-4 text-center dark:border-emerald-400/20 dark:bg-emerald-950/35">
                        <p
                            class="text-[11px] font-semibold uppercase tracking-wider text-emerald-800 dark:text-emerald-300">
                            {{ __('Référence de suivi') }}</p>
                        <p class="mt-1 font-mono text-xl font-bold text-zinc-950 dark:text-white">
                            {{ $submittedReference }}</p>
                    </div>
                </div>

                <dl
                    class="mt-8 grid gap-4 rounded-sm border border-emerald-950/[0.08] bg-[#f7fbf9] p-5 dark:border-white/[0.08] dark:bg-[#08120e] sm:grid-cols-3">
                    <div>
                        <dt class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Solution configurée') }}</dt>
                        <dd class="mt-1 font-semibold text-zinc-950 dark:text-white">
                            {{ $this->projectTypes[$projectType]['label'] ?? $projectType }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Estimation indicative') }}</dt>
                        <dd class="mt-1 font-semibold tabular-nums text-emerald-700 dark:text-emerald-300">
                            {{ number_format($this->estimate['min_usd'], 0, ',', ' ') }} –
                            {{ number_format($this->estimate['max_usd'], 0, ',', ' ') }} USD
                            (~{{ $this->estimate['estimated_weeks'] }} sem.)
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Rendez-vous souhaité') }}</dt>
                        <dd class="mt-1 font-semibold text-zinc-950 dark:text-white">{{ $appointmentDate }} ·
                            {{ $appointmentSlot }}</dd>
                    </div>
                </dl>

                <div class="mt-7 flex flex-wrap gap-3">
                    <flux:button :href="route('support')" wire:navigate variant="primary" icon="lifebuoy">
                        {{ __('Suivre ma demande') }}</flux:button>
                    <flux:button wire:click="$set('submitted', false)" variant="outline" icon="arrow-path">
                        {{ __('Configurer un autre projet') }}</flux:button>
                </div>
            </div>
        @else
            <form wire:submit="submitInquiry" novalidate
                class="grid items-start gap-8 lg:grid-cols-[minmax(0,1fr)_24rem]">
                <div class="min-w-0 space-y-6">
                    @if ($errors->any())
                        <flux:callout variant="danger" icon="exclamation-triangle"
                            :heading="__('Vérifiez les champs du formulaire')">
                            <flux:callout.text>{{ $errors->first() }}</flux:callout.text>
                        </flux:callout>
                    @endif
                    {{-- Étape 1 : Type de projet --}}
                    <section
                        class="rounded-sm border border-emerald-950/[0.08] bg-white p-6 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-8"
                        aria-labelledby="step-project-type">
                        @php
                            $typeIcons = [
                                'web_saas' => 'squares-2x2',
                                'elearning_platform' => 'academic-cap',
                                'ai_automation' => 'sparkles',
                                'audit_rescue' => 'wrench-screwdriver',
                                'tech_recruitment' => 'user-group',
                            ];
                        @endphp
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <span
                                    class="font-mono text-[11px] font-semibold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-400">{{ __('Étape 01') }}</span>
                                <h2 id="step-project-type"
                                    class="mt-1 text-xl font-semibold text-zinc-950 dark:text-white">
                                    {{ __('Nature du projet ou de la mission') }}</h2>
                            </div>
                            <span
                                class="rounded-xs border border-emerald-600/20 bg-emerald-500/[0.07] px-2.5 py-1 text-xs font-semibold text-emerald-800 dark:border-emerald-400/20 dark:bg-emerald-950/60 dark:text-emerald-300">
                                {{ count($this->projectTypes) }} {{ __('formats disponibles') }}
                            </span>
                        </div>

                        <div class="mt-5">
                            <flux:radio.group wire:model.live="projectType"
                                :label="__('Sélectionnez le format de votre mission')" variant="cards"
                                class="grid grid-cols-1 sm:grid-cols-2">
                                @foreach ($this->projectTypes as $key => $type)
                                    <flux:radio wire:key="ptype-{{ $key }}" value="{{ $key }}"
                                        :icon="$typeIcons[$key] ?? 'briefcase'"
                                        :label="$type['label'].
                                        ' · '.__('dès $:min', ['min' => number_format($type['base_min'], 0, ',', ' ')])"
                                        :description="$type['description']" />
                                @endforeach
                            </flux:radio.group>
                        </div>
                    </section>

                    {{-- Étape 2 : Cadence & Modules complémentaires --}}
                    <section
                        class="rounded-sm border border-emerald-950/[0.08] bg-white p-6 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-8"
                        aria-labelledby="step-options">
                        <span
                            class="font-mono text-[11px] font-semibold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-400">{{ __('Étape 02') }}</span>
                        <h2 id="step-options" class="mt-1 text-xl font-semibold text-zinc-950 dark:text-white">
                            {{ __('Cadence de livraison & modules clés') }}</h2>

                        <div class="mt-5 space-y-6">
                            <flux:radio.group wire:model.live="timeline" :label="__('Rythme souhaité')" variant="cards"
                                class="grid grid-cols-1 sm:grid-cols-3">
                                @foreach ($this->timelines as $key => $item)
                                    <flux:radio wire:key="timeline-{{ $key }}" value="{{ $key }}"
                                        :label="$item['label']"
                                        :description="__('Coefficient ×:coef', ['coef' => $item['multiplier']])" />
                                @endforeach
                            </flux:radio.group>

                            <flux:checkbox.group wire:model.live="selectedOptions"
                                :label="__('Briques & options complémentaires')" variant="cards"
                                class="grid grid-cols-1 sm:grid-cols-2">
                                @foreach ($this->addOnOptions as $key => $option)
                                    <flux:checkbox wire:key="addon-{{ $key }}" value="{{ $key }}"
                                        :label="$option['label']"
                                        :description="'+ '.number_format($option['cost'], 0, ',', ' ').
                                        ' USD · +'.$option['weeks'].
                                        ' sem.'" />
                                @endforeach
                            </flux:checkbox.group>
                        </div>
                    </section>

                    {{-- Étape 3 : Créneau & Coordonnées --}}
                    <section
                        class="rounded-sm border border-emerald-950/[0.08] bg-white p-6 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-8"
                        aria-labelledby="step-booking">
                        <span
                            class="font-mono text-[11px] font-semibold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-400">{{ __('Étape 03') }}</span>
                        <h2 id="step-booking" class="mt-1 text-xl font-semibold text-zinc-950 dark:text-white">
                            {{ __('Planifier votre appel de cadrage & brief') }}</h2>

                        <div class="mt-5 space-y-5">
                            <div class="grid min-w-0 gap-4 sm:grid-cols-3">
                                <x-date-picker wire:model="appointmentDate" mode="date" :min="now()->toDateString()"
                                    :label="__('Date souhaitée')" required />

                                <div class="min-w-0 sm:col-span-2">
                                    <flux:radio.group wire:model="appointmentSlot" :label="__('Créneau horaire')"
                                        variant="cards" class="grid grid-cols-1 sm:grid-cols-3">
                                        @foreach (['09:00 - 11:30', '14:00 - 16:00', '17:30 - 19:30'] as $slotOption)
                                            <flux:radio value="{{ $slotOption }}" :label="$slotOption" />
                                        @endforeach
                                    </flux:radio.group>
                                </div>
                            </div>

                            <flux:radio.group wire:model="appointmentChannel" :label="__('Canal d’échange préféré')"
                                variant="cards" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4">
                                <flux:radio value="visio_meet" icon="video-camera" label="Google Meet" />
                                <flux:radio value="zoom" icon="computer-desktop" label="Zoom" />
                                <flux:radio value="whatsapp" icon="chat-bubble-left-right" label="WhatsApp" />
                                <flux:radio value="phone" icon="phone" :label="__('Téléphone')" />
                            </flux:radio.group>

                            <div class="grid gap-4 border-t border-zinc-100 pt-5 dark:border-zinc-800 sm:grid-cols-2">
                                <flux:field>
                                    <flux:label>{{ __('Nom complet') }}</flux:label>
                                    <flux:input wire:model="fullName" required :placeholder="__('Ex : Jean Mbuyi')" />
                                    <flux:error name="fullName" />
                                </flux:field>

                                <flux:field>
                                    <flux:label>{{ __('Email professionnel') }}</flux:label>
                                    <flux:input type="email" wire:model="email" required
                                        :placeholder="__('vous@entreprise.com')" />
                                    <flux:error name="email" />
                                </flux:field>

                                <flux:field>
                                    <flux:label for="work-with-us-telephone">{{ __('Téléphone / WhatsApp') }}
                                    </flux:label>
                                    <x-phone-input number-model="telephone" country-model="telephoneCountry"
                                        :number="$telephone" :country="$telephoneCountry" id="work-with-us-telephone"
                                        :placeholder="__('Saisir un numéro')" />
                                    <flux:error name="telephone" />
                                </flux:field>

                                <flux:field>
                                    <flux:label>{{ __('Organisation / Entreprise') }}</flux:label>
                                    <flux:input wire:model="company" :placeholder="__('Facultatif')" />
                                </flux:field>
                            </div>

                            <flux:field>
                                <flux:label>{{ __('Objectifs, contexte et contraintes techniques') }}</flux:label>
                                <flux:textarea wire:model="description" rows="4" required
                                    placeholder="{{ __('Décrivez vos utilisateurs cibles, fonctionnalités prioritaires, budget cible ou poste à pourvoir...') }}" />
                                <flux:error name="description" />
                            </flux:field>
                        </div>
                    </section>
                </div>

                {{-- Panneau récapitulatif Blueprint Live Sticky --}}
                <aside
                    class="h-fit space-y-5 rounded-sm border border-emerald-950/[0.08] bg-white p-6 dark:border-white/[0.08] dark:bg-[#0c1815] lg:sticky lg:top-24">
                    <div class="flex items-center justify-between gap-2">
                        <p
                            class="font-mono text-xs font-semibold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-300">
                            {{ __('Blueprint Estimation') }}
                        </p>
                        <flux:badge size="sm" color="emerald" class="!rounded-xs">{{ __('Temps réel') }}
                        </flux:badge>
                    </div>

                    <div
                        class="rounded-xs border border-emerald-600/20 bg-emerald-500/[0.05] p-4 dark:border-emerald-400/20 dark:bg-emerald-400/[0.06]">
                        <p class="text-xs font-medium text-emerald-900/75 dark:text-emerald-200/80">
                            {{ __('Fourchette budgétaire indicative') }}</p>
                        <p class="mt-1 text-2xl font-bold tabular-nums tracking-tight text-zinc-950 dark:text-white">
                            {{ number_format($this->estimate['min_usd'], 0, ',', ' ') }} –
                            {{ number_format($this->estimate['max_usd'], 0, ',', ' ') }} USD
                        </p>
                        <div
                            class="mt-2.5 flex items-center gap-1.5 text-xs font-medium text-emerald-700 dark:text-emerald-300">
                            <flux:icon.clock class="size-3.5 shrink-0" />
                            <span>{{ __('Délai estimé : ~:weeks semaine(s)', ['weeks' => $this->estimate['estimated_weeks']]) }}</span>
                        </div>
                    </div>

                    <div class="space-y-2.5 border-b border-emerald-950/[0.07] pb-4 text-xs dark:border-white/[0.07]">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-zinc-500 dark:text-zinc-400">{{ __('Architecture') }}</span>
                            <span
                                class="truncate font-semibold text-zinc-900 dark:text-white">{{ $this->projectTypes[$projectType]['label'] ?? '' }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-zinc-500 dark:text-zinc-400">{{ __('Cadence') }}</span>
                            <span
                                class="font-semibold text-zinc-900 dark:text-white">{{ $this->timelines[$timeline]['label'] ?? '' }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-zinc-500 dark:text-zinc-400">{{ __('Modules actifs') }}</span>
                            <span
                                class="font-semibold text-zinc-900 dark:text-white">{{ count($selectedOptions) }}</span>
                        </div>
                    </div>

                    <ul class="space-y-2 text-xs text-zinc-600 dark:text-zinc-300">
                        <li class="flex items-center gap-2">
                            <flux:icon.check-circle class="size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                            <span>{{ __('100 % propriété du code source & dépôt Git') }}</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <flux:icon.check-circle class="size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                            <span>{{ __('Devis ferme remis après l’appel de cadrage') }}</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <flux:icon.check-circle class="size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                            <span>{{ __('Aucun engagement financier à l’envoi') }}</span>
                        </li>
                    </ul>

                    <flux:button type="submit" variant="primary" icon="calendar-days" wire:loading.attr="disabled"
                        wire:target="submitInquiry" class="w-full">
                        {{ __('Réserver mon créneau & envoyer') }}
                    </flux:button>
                </aside>
            </form>
        @endif

        {{-- Bandeau garanties pro --}}
        <section class="grid gap-4 sm:grid-cols-3" aria-label="{{ __('Engagements GauDev Studio') }}">
            @foreach ([['icon' => 'code-bracket-square', 'title' => __('Qualité industrielle'), 'desc' => __('Architecture modulaire, typage strict PHP 8.4, tests automatisés Pest et zéro dette technique cachée.')], ['icon' => 'banknotes', 'title' => __('Jalons transparents'), 'desc' => __('Découpage clair par livrables avec validation visuelle à chaque étape avant déploiement.')], ['icon' => 'rocket-launch', 'title' => __('Accompagnement durable'), 'desc' => __('Documentation complète, formation de vos équipes et maintenance évolutive sur mesure.')]] as $guarantee)
                <article
                    class="rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815]">
                    <span
                        class="inline-flex size-9 items-center justify-center rounded-xs border border-emerald-600/15 bg-emerald-500/[0.07] text-emerald-700 dark:border-emerald-400/20 dark:bg-emerald-950/60 dark:text-emerald-300">
                        <flux:icon :name="$guarantee['icon']" class="size-4" />
                    </span>
                    <h3 class="mt-3 text-base font-semibold text-zinc-950 dark:text-white">{{ $guarantee['title'] }}
                    </h3>
                    <p class="mt-1 text-xs leading-5 text-zinc-600 dark:text-zinc-400">{{ $guarantee['desc'] }}</p>
                </article>
            @endforeach
        </section>
    </div>
</section>
