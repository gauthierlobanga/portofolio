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

    public bool $confirmingInquiry = false;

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

    public function requestInquiryConfirmation(ProjectEstimatorService $estimator): void
    {
        $this->validate($this->inquiryValidationRules($estimator));

        $this->confirmingInquiry = true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function inquiryValidationRules(ProjectEstimatorService $estimator): array
    {
        $typeKeys = implode(',', array_keys($estimator->projectTypes()));
        $timelineKeys = implode(',', array_keys($estimator->timelines()));
        $optionKeys = implode(',', array_keys($estimator->addOnOptions()));

        return [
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
        ];
    }

    public function submitInquiry(ProjectEstimatorService $estimator, TrackPortfolioEvent $track): void
    {
        $rateKey = 'work-with-us:' . hash('sha256', (string) request()->ip() . '|' . session()->getId());

        if (RateLimiter::tooManyAttempts($rateKey, 3)) {
            $this->addError('description', __('Vous avez atteint la limite de demandes. Réessayez dans quelques minutes.'));
            $this->confirmingInquiry = false;

            return;
        }

        $validated = $this->validate($this->inquiryValidationRules($estimator));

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
        $this->confirmingInquiry = false;
        $this->submitted = true;
    }
}; ?>

<section class="gd-work-with-us relative isolate overflow-x-clip pb-20 pt-10 sm:pb-24 sm:pt-16"
    data-no-global-animations data-work-with-us-page>
    <div class="gd-work-with-us__background" aria-hidden="true">
        <span class="gd-work-with-us__halo gd-work-with-us__halo--start"></span>
        <span class="gd-work-with-us__halo gd-work-with-us__halo--end"></span>
    </div>

    <div class="gd-work-with-us__container mx-auto max-w-[1400px] px-4 sm:px-6 lg:px-8">
        <header class="gd-work-with-us__hero">
            <div class="gd-work-with-us__hero-copy">
                <span class="gd-work-with-us__availability">
                    <span aria-hidden="true"></span>
                    {{ __('Studio disponible · réponse sous 24 h ouvrées') }}
                </span>

                <h1 class="gd-work-with-us__title mt-6 text-balance font-bold tracking-tight">
                    {{ __('Travaillons ensemble') }}
                    <span class="gd-work-with-us__title-accent">{{ __('sur votre solution') }}<br>{{ __('sur mesure.') }}</span>
                </h1>

                <p class="gd-work-with-us__lead mt-5">
                    {{ __('Composez votre projet web, SaaS, e-learning ou IA, obtenez une fourchette budgétaire immédiate et réservez votre appel de cadrage avec Gauthier Lobanga.') }}
                </p>

                <div class="gd-work-with-us__actions">
                    <a class="gd-work-with-us__button gd-work-with-us__button--primary" href="#work-step-project">
                        {{ __('Estimer mon projet') }}
                        <flux:icon.arrow-right class="size-4" aria-hidden="true" />
                    </a>
                    <a class="gd-work-with-us__button" href="#work-step-booking">
                        <flux:icon.calendar-days class="size-4" aria-hidden="true" />
                        {{ __('Réserver un appel de 30 min') }}
                    </a>
                </div>

                <div class="gd-work-with-us__facts">
                    <span><flux:icon.cpu-chip class="size-4" aria-hidden="true" />{{ __('Laravel 13 · Livewire 4 · Filament 5') }}</span>
                    <span><flux:icon.shield-check class="size-4" aria-hidden="true" />{{ __('Tests & sécurité OWASP') }}</span>
                    <span><flux:icon.globe-alt class="size-4" aria-hidden="true" />{{ __('RDC & international') }}</span>
                </div>
            </div>

            <ol class="gd-work-with-us__flow" aria-label="{{ __('Déroulement d’un projet') }}">
                @foreach ([['icon' => 'adjustments-horizontal', 'title' => __('Configuration interactive'), 'sub' => __('Périmètre, options et estimation immédiate')], ['icon' => 'phone', 'title' => __('Appel de cadrage (30 min)'), 'sub' => __('Validation technique et planning')], ['icon' => 'arrow-path', 'title' => __('Sprints hebdomadaires'), 'sub' => __('Démos continues et accès staging')], ['icon' => 'rocket-launch', 'title' => __('Mise en production & support'), 'sub' => __('Code propriétaire et passation à l’équipe')]] as $item)
                    <li class="gd-work-with-us__flow-item">
                        <span class="gd-work-with-us__flow-icon"><flux:icon :name="$item['icon']" class="size-4" aria-hidden="true" /></span>
                        <span class="gd-work-with-us__flow-copy">
                            <strong>{{ $item['title'] }}</strong>
                            <small>{{ $item['sub'] }}</small>
                        </span>
                    </li>
                @endforeach
            </ol>
        </header>

        <nav class="gd-work-with-us__step-nav mt-14 sm:mt-16" aria-label="{{ __('Étapes de votre demande') }}">
            <a href="#work-step-project" data-work-step-link="project" aria-current="step">
                <span class="gd-work-with-us__step-check"><flux:icon.check class="size-3.5" aria-hidden="true" /></span>
                <span class="gd-work-with-us__step-copy"><strong>{{ __('Projet') }}</strong><small>{{ $this->projectTypes[$projectType]['label'] ?? __('Choisir une mission') }}</small></span>
            </a>
            <a href="#work-step-options" data-work-step-link="options">
                <span class="gd-work-with-us__step-check"><flux:icon.check class="size-3.5" aria-hidden="true" /></span>
                <span class="gd-work-with-us__step-copy"><strong>{{ __('Cadence & modules') }}</strong><small>{{ Str::before($this->timelines[$timeline]['label'] ?? '', ' (') }} · {{ count($selectedOptions) }} {{ __('modules') }}</small></span>
            </a>
            <a href="#work-step-booking" data-work-step-link="booking">
                <span class="gd-work-with-us__step-check"><flux:icon.check class="size-3.5" aria-hidden="true" /></span>
                <span class="gd-work-with-us__step-copy"><strong>{{ __('Appel & brief') }}</strong><small>{{ \Illuminate\Support\Carbon::parse($appointmentDate)->locale(app()->getLocale())->translatedFormat('d M') }} · {{ Str::before($appointmentSlot, ' - ') }}</small></span>
            </a>
        </nav>

        <form id="work-with-us-form" wire:submit="requestInquiryConfirmation" novalidate class="gd-work-with-us__form mt-4">
            <div class="gd-work-with-us__sections">
                @if ($errors->any())
                    <flux:callout class="gd-work-with-us__errors" variant="danger" icon="exclamation-triangle"
                        :heading="__('Vérifiez les champs du formulaire')">
                        <flux:callout.text>{{ $errors->first() }}</flux:callout.text>
                    </flux:callout>
                @endif

                <section id="work-step-project" class="gd-work-with-us__step" data-work-step-section="project"
                    aria-labelledby="step-project-type">
                    <span class="gd-work-with-us__eyebrow">01</span>
                    <h2 id="step-project-type" class="gd-work-with-us__step-title">{{ __('Quel type de mission ?') }}</h2>
                    <p class="gd-work-with-us__step-description">{{ __('Choisissez un format. Vous pourrez l’ajuster pendant l’appel.') }}</p>

                    @php
                        $typeIcons = [
                            'web_saas' => 'squares-2x2',
                            'elearning_platform' => 'academic-cap',
                            'ai_automation' => 'sparkles',
                            'audit_rescue' => 'wrench-screwdriver',
                            'tech_recruitment' => 'user-group',
                        ];
                    @endphp

                    <fieldset class="gd-work-with-us__mission-list mt-5">
                        <legend class="sr-only">{{ __('Choisissez une mission') }}</legend>
                        @foreach ($this->projectTypes as $key => $type)
                            <label wire:key="ptype-{{ $key }}" class="gd-work-with-us__mission-option">
                                <input type="radio" name="projectType" wire:model.live="projectType" value="{{ $key }}">
                                <span class="gd-work-with-us__mission-icon"><flux:icon :name="$typeIcons[$key] ?? 'briefcase'" class="size-4" aria-hidden="true" /></span>
                                <span class="gd-work-with-us__mission-copy">
                                    <strong>{{ $type['label'] }}</strong>
                                    <small>{{ $type['description'] }}</small>
                                </span>
                                <span class="gd-work-with-us__mission-price">{{ __('Dès :amount USD', ['amount' => number_format($type['base_min'], 0, ',', ' ')]) }}</span>
                                <span class="gd-work-with-us__mission-selected"><flux:icon.check-circle class="size-4" aria-hidden="true" /></span>
                            </label>
                        @endforeach
                    </fieldset>
                </section>

                <section id="work-step-options" class="gd-work-with-us__step" data-work-step-section="options"
                    aria-labelledby="step-options">
                    <span class="gd-work-with-us__eyebrow">02</span>
                    <h2 id="step-options" class="gd-work-with-us__step-title">{{ __('Cadence & modules') }}</h2>
                    <p class="gd-work-with-us__step-description">{{ __('Ajustez le périmètre : l’estimation se met à jour à chaque choix.') }}</p>

                    <div class="mt-6 space-y-7">
                        <flux:radio.group wire:model.live="timeline" :label="__('Cadence de livraison')" variant="cards"
                            class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                            @foreach ($this->timelines as $key => $item)
                                <flux:radio wire:key="timeline-{{ $key }}" value="{{ $key }}"
                                    :label="$item['label']"
                                    :description="__('Coefficient ×:coef', ['coef' => $item['multiplier']])" />
                            @endforeach
                        </flux:radio.group>

                        <flux:checkbox.group wire:model.live="selectedOptions" :label="__('Options complémentaires')"
                            variant="cards" class="gd-work-with-us__addons grid grid-cols-1 gap-3 sm:grid-cols-2">
                            @foreach ($this->addOnOptions as $key => $option)
                                <flux:checkbox wire:key="addon-{{ $key }}" value="{{ $key }}"
                                    :label="$option['label']"
                                    :description="'+ '.number_format($option['cost'], 0, ',', ' ').' USD · +'.$option['weeks'].' sem.'" />
                            @endforeach
                        </flux:checkbox.group>
                    </div>
                </section>

                <section id="work-step-booking" class="gd-work-with-us__step" data-work-step-section="booking"
                    aria-labelledby="step-booking">
                    <span class="gd-work-with-us__eyebrow">03</span>
                    <h2 id="step-booking" class="gd-work-with-us__step-title">{{ __('Votre appel de cadrage') }}</h2>
                    <p class="gd-work-with-us__step-description">{{ __('30 minutes, sans engagement.') }}</p>

                    <div class="mt-6 space-y-6">
                        <fieldset class="gd-work-with-us__date-fieldset">
                            <legend>{{ __('Date souhaitée') }}</legend>
                            <div class="gd-work-with-us__date-grid">
                                @foreach (range(0, 4) as $dateOffset)
                                    @php
                                        $dateOption = now()->startOfDay()->addDays($dateOffset);
                                    @endphp
                                    <label wire:key="appointment-date-{{ $dateOption->toDateString() }}" class="gd-work-with-us__date-option">
                                        <input type="radio" name="appointmentDate" wire:model.live="appointmentDate" value="{{ $dateOption->toDateString() }}"
                                            aria-label="{{ __('Choisir le :date', ['date' => $dateOption->locale(app()->getLocale())->translatedFormat('l j F')]) }}">
                                        <span>{{ $dateOption->locale(app()->getLocale())->translatedFormat('D') }}</span>
                                        <strong>{{ $dateOption->format('d') }}</strong>
                                        <span>{{ $dateOption->locale(app()->getLocale())->translatedFormat('M') }}</span>
                                    </label>
                                @endforeach
                            </div>
                            <details class="gd-work-with-us__other-date">
                                <summary>{{ __('Choisir une autre date') }}</summary>
                                <x-date-picker wire:model="appointmentDate" mode="date" :min="now()->toDateString()"
                                    :label="__('Autre date')" required />
                            </details>
                        </fieldset>

                        <flux:radio.group wire:model.live="appointmentSlot" :label="__('Créneau (heure de Kinshasa)')"
                            variant="cards" class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                            @foreach (['09:00 - 11:30', '14:00 - 16:00', '17:30 - 19:30'] as $slotOption)
                                <flux:radio wire:key="appointment-slot-{{ $loop->index }}" value="{{ $slotOption }}" :label="$slotOption" />
                            @endforeach
                        </flux:radio.group>

                        <p class="gd-work-with-us__local-time">{{ __('Horaires affichés en heure de Kinshasa (UTC+2).') }}</p>

                        <flux:radio.group wire:model.live="appointmentChannel" :label="__('Canal d’échange')"
                            variant="cards" class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                            <flux:radio value="visio_meet" icon="video-camera" label="Google Meet" />
                            <flux:radio value="zoom" icon="computer-desktop" label="Zoom" />
                            <flux:radio value="whatsapp" icon="chat-bubble-left-right" label="WhatsApp" />
                            <flux:radio value="phone" icon="phone" :label="__('Téléphone')" />
                        </flux:radio.group>

                        <div class="gd-work-with-us__contact-grid">
                            <flux:field>
                                <flux:label>{{ __('Nom complet') }}</flux:label>
                                <flux:input wire:model="fullName" required :placeholder="__('Votre nom')" />
                                <flux:error name="fullName" />
                            </flux:field>
                            <flux:field>
                                <flux:label>{{ __('E-mail professionnel') }}</flux:label>
                                <flux:input type="email" wire:model="email" required :placeholder="__('vous@entreprise.com')" />
                                <flux:error name="email" />
                            </flux:field>
                            <flux:field>
                                <flux:label for="work-with-us-telephone">{{ __('Téléphone / WhatsApp') }}</flux:label>
                                <x-phone-input number-model="telephone" country-model="telephoneCountry"
                                    :number="$telephone" :country="$telephoneCountry" id="work-with-us-telephone"
                                    :placeholder="__('+243 …')" />
                                <flux:error name="telephone" />
                            </flux:field>
                            <flux:field>
                                <flux:label>{{ __('Organisation') }}</flux:label>
                                <flux:input wire:model="company" :placeholder="__('Facultatif')" />
                                <flux:error name="company" />
                            </flux:field>
                        </div>

                        <flux:field>
                            <flux:label>{{ __('Objectifs, contexte et contraintes') }}</flux:label>
                            <div class="gd-work-with-us__prompt-list" aria-label="{{ __('Ajouter un repère au brief') }}">
                                @foreach ([__('Utilisateurs cibles :'), __('Fonctionnalités clés :'), __('Échéance :'), __('Budget :')] as $prompt)
                                    <button type="button" data-description-prompt="{{ $prompt }}"
                                        x-data x-on:click="$wire.description = ($wire.description ? $wire.description + '\n' : '') + $el.dataset.descriptionPrompt + '\n'">
                                        <span aria-hidden="true">+</span>{{ Str::before($prompt, ':') }}
                                    </button>
                                @endforeach
                            </div>
                            <flux:textarea wire:model.live.debounce.400ms="description" rows="5" required maxlength="4000"
                                :placeholder="__('Décrivez les utilisateurs, les fonctionnalités prioritaires, le budget ou les contraintes…')" />
                            <div class="gd-work-with-us__description-meta">
                                <flux:error name="description" />
                                <span>{{ __('Votre brouillon reste sur cet appareil jusqu’à l’envoi.') }}</span>
                                <span>{{ mb_strlen($description) }} / 4000</span>
                            </div>
                        </flux:field>
                    </div>
                </section>
            </div>

            <aside class="gd-work-with-us__estimate h-fit lg:sticky lg:top-24" aria-labelledby="work-estimate-heading">
                <div class="gd-work-with-us__estimate-header">
                    <h2 id="work-estimate-heading">{{ __('Votre estimation') }}</h2>
                    <span><i aria-hidden="true"></i>{{ __('En direct') }}</span>
                </div>

                <p class="gd-work-with-us__price">
                    {{ number_format($this->estimate['min_usd'], 0, ',', ' ') }} –
                    {{ number_format($this->estimate['max_usd'], 0, ',', ' ') }} USD
                </p>
                <p class="gd-work-with-us__price-note">{{ __('Fourchette indicative · ~:weeks semaines', ['weeks' => $this->estimate['estimated_weeks']]) }}</p>
                <div class="gd-work-with-us__range" role="img" aria-label="{{ __('Estimation entre :min et :max dollars sur une échelle de 0 à 15 000 dollars', ['min' => $this->estimate['min_usd'], 'max' => $this->estimate['max_usd']]) }}">
                    <span style="width: {{ min(100, max(0, ($this->estimate['min_usd'] / 15000) * 100)) }}%"></span>
                </div>
                <div class="gd-work-with-us__range-labels"><span>0 USD</span><span>15 000 USD</span></div>

                <dl class="gd-work-with-us__breakdown">
                    <div><dt>{{ $this->projectTypes[$projectType]['label'] ?? __('Mission') }}</dt><dd>{{ __('dès :amount', ['amount' => number_format($this->projectTypes[$projectType]['base_min'] ?? 0, 0, ',', ' ')]) }}</dd></div>
                    @foreach ($this->addOnOptions as $key => $option)
                        @if (in_array($key, $selectedOptions, true))
                            <div wire:key="estimate-addon-{{ $key }}"><dt>{{ $option['label'] }}</dt><dd>+ {{ number_format($option['cost'], 0, ',', ' ') }}</dd></div>
                        @endif
                    @endforeach
                    <div><dt>{{ __('Cadence') }}</dt><dd>{{ Str::before($this->timelines[$timeline]['label'] ?? '', ' (') }} · ×{{ $this->timelines[$timeline]['multiplier'] ?? '1' }}</dd></div>
                </dl>

                <div class="gd-work-with-us__roadmap">
                    <p>{{ __('Feuille de route prévisionnelle') }}</p>
                    <div aria-hidden="true"><span></span><span></span><span></span></div>
                    <div class="gd-work-with-us__roadmap-labels"><span>{{ __('Cadrage') }}</span><span>{{ $this->estimate['estimated_weeks'] }} {{ __('sem. de sprints') }}</span><span>{{ __('Mise en ligne') }}</span></div>
                </div>

                @php
                    $channelLabel = [
                        'visio_meet' => 'Google Meet',
                        'zoom' => 'Zoom',
                        'whatsapp' => 'WhatsApp',
                        'phone' => __('Téléphone'),
                    ][$appointmentChannel] ?? $appointmentChannel;
                    $copySummary = implode(' · ', [
                        __('Mission') . ': ' . ($this->projectTypes[$projectType]['label'] ?? $projectType),
                        __('Estimation') . ': ' . number_format($this->estimate['min_usd'], 0, ',', ' ') . ' – ' . number_format($this->estimate['max_usd'], 0, ',', ' ') . ' USD',
                        __('Appel') . ': ' . $appointmentDate . ' · ' . $appointmentSlot . ' · ' . $channelLabel,
                    ]);
                @endphp
                <p class="gd-work-with-us__appointment">
                    <flux:icon.calendar-days class="size-4 shrink-0" aria-hidden="true" />
                    <span>{{ \Illuminate\Support\Carbon::parse($appointmentDate)->locale(app()->getLocale())->translatedFormat('D j M') }} · {{ $appointmentSlot }} · {{ $channelLabel }}</span>
                </p>

                <flux:button type="submit" variant="primary" icon="paper-airplane" wire:loading.attr="disabled"
                    wire:target="requestInquiryConfirmation" class="gd-work-with-us__submit w-full">
                    <span wire:loading.remove wire:target="requestInquiryConfirmation">{{ __('Réserver mon créneau') }}</span>
                    <span wire:loading wire:target="requestInquiryConfirmation">{{ __('Vérification des informations…') }}</span>
                </flux:button>

                <button class="gd-work-with-us__copy" type="button" data-copy-summary data-summary="{{ $copySummary }}"
                    data-default-label="{{ __('Copier le récapitulatif') }}" data-copied-label="{{ __('Copié') }}"
                    data-failed-label="{{ __('Copie impossible') }}"
                    data-copied-status="{{ __('Le récapitulatif a été copié dans le presse-papiers.') }}"
                    data-failed-status="{{ __('Autorisez l’accès au presse-papiers ou sélectionnez le récapitulatif manuellement.') }}">
                    <flux:icon.square-2-stack class="size-4" aria-hidden="true" />
                    <span data-copy-label>{{ __('Copier le récapitulatif') }}</span>
                </button>
                <p class="gd-work-with-us__copy-status" data-copy-status aria-live="polite"></p>

                <ul class="gd-work-with-us__promises">
                    <li><flux:icon.check class="size-4" aria-hidden="true" />{{ __('Code source et dépôt Git à vous') }}</li>
                    <li><flux:icon.check class="size-4" aria-hidden="true" />{{ __('Devis ferme après l’appel de cadrage') }}</li>
                    <li><flux:icon.check class="size-4" aria-hidden="true" />{{ __('Aucun engagement financier à l’envoi') }}</li>
                </ul>
            </aside>
        </form>

        <section class="gd-work-with-us__guarantees mt-12 sm:mt-16" aria-label="{{ __('Engagements GauDev Studio') }}">
            @foreach ([['icon' => 'code-bracket', 'title' => __('Qualité industrielle'), 'desc' => __('Architecture modulaire, typage strict PHP 8.4, tests Pest.')], ['icon' => 'arrow-right-circle', 'title' => __('Jalons transparents'), 'desc' => __('Livrables clairs et validation visuelle avant chaque déploiement.')], ['icon' => 'lifebuoy', 'title' => __('Accompagnement durable'), 'desc' => __('Documentation, formation des équipes et maintenance évolutive.')]] as $guarantee)
                <article class="gd-work-with-us__guarantee">
                    <span><flux:icon :name="$guarantee['icon']" class="size-4" aria-hidden="true" /></span>
                    <div><h3>{{ $guarantee['title'] }}</h3><p>{{ $guarantee['desc'] }}</p></div>
                </article>
            @endforeach
        </section>
    </div>

    <a class="gd-work-with-us__mobile-estimate" href="#work-step-booking"
        aria-label="{{ __('Aller à la réservation') }}">
        <span class="gd-work-with-us__mobile-estimate-copy">
            <strong>{{ number_format($this->estimate['min_usd'], 0, ',', ' ') }} – {{ number_format($this->estimate['max_usd'], 0, ',', ' ') }} USD</strong>
            <small>~ {{ $this->estimate['estimated_weeks'] }} {{ __('semaines') }}</small>
        </span>
        <span class="gd-work-with-us__mobile-estimate-action">{{ __('Réserver') }}</span>
    </a>

    <flux:modal :closable="false" :dismissible="false" :escapable="false" wire:model.self="confirmingInquiry" class="gd-work-with-us__success-modal gd-work-with-us__confirmation-modal w-full max-w-lg">
        <div class="gd-work-with-us__success">
            <span class="gd-work-with-us__success-icon"><flux:icon.paper-airplane class="size-5" aria-hidden="true" /></span>
            <h2>{{ __('Confirmer votre demande') }}</h2>
            <p>{{ __('Vérifiez le récapitulatif. En confirmant, votre demande sera enregistrée et transmise à l’équipe GauDev.') }}</p>
            <dl>
                <div><dt>{{ __('Mission') }}</dt><dd>{{ $this->projectTypes[$projectType]['label'] ?? $projectType }}</dd></div>
                <div><dt>{{ __('Estimation') }}</dt><dd>{{ number_format($this->estimate['min_usd'], 0, ',', ' ') }} – {{ number_format($this->estimate['max_usd'], 0, ',', ' ') }} USD</dd></div>
                <div><dt>{{ __('Appel') }}</dt><dd>{{ \Illuminate\Support\Carbon::parse($appointmentDate)->locale(app()->getLocale())->translatedFormat('D j M') }} · {{ $appointmentSlot }} · {{ $channelLabel ?? '' }}</dd></div>
                <div><dt>{{ __('Contact') }}</dt><dd>{{ $fullName }} · {{ $email }}</dd></div>
            </dl>
            <div class="gd-work-with-us__confirmation-actions">
                <flux:button type="button" variant="ghost" wire:click="$set('confirmingInquiry', false)"
                    wire:loading.attr="disabled" wire:target="submitInquiry">
                    {{ __('Modifier ma demande') }}
                </flux:button>
                <flux:button type="button" variant="primary" icon="paper-airplane" wire:click="submitInquiry"
                    wire:loading.attr="disabled" wire:target="submitInquiry">
                    <span wire:loading.remove wire:target="submitInquiry">{{ __('Confirmer et envoyer') }}</span>
                    <span wire:loading wire:target="submitInquiry">{{ __('Envoi en cours…') }}</span>
                </flux:button>
            </div>
        </div>
    </flux:modal>

    <flux:modal :closable="false" wire:model.self="submitted" class="gd-work-with-us__success-modal w-full max-w-lg">
        <div class="gd-work-with-us__success">
            <span class="gd-work-with-us__success-icon"><flux:icon.check class="size-6" aria-hidden="true" /></span>
            <h2>{{ __('Demande prête') }}</h2>
            <p>{{ __('Votre demande a bien été enregistrée. Conservez cette référence pour le suivi de votre dossier.') }}</p>
            <p class="gd-work-with-us__success-reference">{{ __('Référence') }} <strong>{{ $submittedReference }}</strong></p>
            <dl>
                <div><dt>{{ __('Mission') }}</dt><dd>{{ $this->projectTypes[$projectType]['label'] ?? $projectType }}</dd></div>
                <div><dt>{{ __('Estimation') }}</dt><dd>{{ number_format($this->estimate['min_usd'], 0, ',', ' ') }} – {{ number_format($this->estimate['max_usd'], 0, ',', ' ') }} USD</dd></div>
                <div><dt>{{ __('Appel') }}</dt><dd>{{ \Illuminate\Support\Carbon::parse($appointmentDate)->locale(app()->getLocale())->translatedFormat('D j M') }} · {{ $appointmentSlot }} · {{ $channelLabel ?? '' }}</dd></div>
            </dl>
            <flux:button type="button" variant="primary" class="w-full" wire:click="$set('submitted', false)">
                {{ __('Fermer') }}
            </flux:button>
        </div>
    </flux:modal>
</section>
