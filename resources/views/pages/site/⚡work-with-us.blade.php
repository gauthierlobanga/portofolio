<?php

use App\Actions\Analytics\TrackPortfolioEvent;
use App\Models\Contact;
use App\Models\User;
use App\Notifications\ContactReceived;
use App\Services\ProjectEstimatorService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

new #[Layout('layouts::main')] class extends Component
{
    public string $projectType = 'web_saas';

    public string $timeline = 'standard';

    /** @var array<int, string> */
    public array $selectedOptions = ['filament_admin'];

    public string $fullName = '';

    public string $email = '';

    public string $telephone = '';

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
        $user = Auth::user();

        if ($user instanceof User) {
            $this->fullName = $user->name;
            $this->email = $user->email;
            $this->telephone = (string) ($user->telephone ?? '');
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
        return app(ProjectEstimatorService::class)->estimate(
            $this->projectType,
            $this->timeline,
            $this->selectedOptions,
        );
    }

    public function submitInquiry(ProjectEstimatorService $estimator, TrackPortfolioEvent $track): void
    {
        $rateKey = 'work-with-us:'.hash('sha256', (string) request()->ip().'|'.session()->getId());

        if (RateLimiter::tooManyAttempts($rateKey, 3)) {
            $this->addError('description', __('Vous avez atteint la limite de demandes. Réessayez dans quelques minutes.'));

            return;
        }

        $typeKeys = implode(',', array_keys($estimator->projectTypes()));
        $timelineKeys = implode(',', array_keys($estimator->timelines()));
        $optionKeys = implode(',', array_keys($estimator->addOnOptions()));

        $validated = $this->validate([
            'projectType' => ['required', 'string', 'in:'.$typeKeys],
            'timeline' => ['required', 'string', 'in:'.$timelineKeys],
            'selectedOptions' => ['array'],
            'selectedOptions.*' => ['string', 'in:'.$optionKeys],
            'fullName' => ['required', 'string', 'min:2', 'max:150'],
            'email' => ['required', 'email', 'max:180'],
            'telephone' => ['nullable', 'string', 'max:40'],
            'company' => ['nullable', 'string', 'max:120'],
            'appointmentDate' => ['required', 'date', 'after_or_equal:today'],
            'appointmentSlot' => ['required', 'string', 'in:09:00 - 11:30,14:00 - 16:00,17:30 - 19:30'],
            'appointmentChannel' => ['required', 'string', 'in:visio_meet,zoom,whatsapp,phone'],
            'description' => ['required', 'string', 'min:15', 'max:4000'],
        ]);

        RateLimiter::hit($rateKey, 900);

        $estimate = $estimator->estimate(
            $validated['projectType'],
            $validated['timeline'],
            $validated['selectedOptions'],
        );

        $nameParts = preg_split('/\s+/', trim($validated['fullName']), 2) ?: [];
        $prenom = $nameParts[0] ?? $validated['fullName'];
        $nom = $nameParts[1] ?? $validated['fullName'];
        $typeLabel = $estimator->projectTypes()[$validated['projectType']]['label'];
        $reference = 'PRJ-'.now()->format('Ymd').'-'.strtoupper(Str::random(5));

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
            'sujet' => 'Projet — '.$typeLabel,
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

        $admins = User::query()
            ->whereHas('roles', fn (Builder $query): Builder => $query->whereIn('name', ['super_admin', 'admin', 'Manager']))
            ->get();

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

<section class="min-h-screen overflow-x-clip bg-[#f4faf8] py-10 dark:bg-[#050d0b] sm:py-14">
    <div class="mx-auto max-w-6xl space-y-8 px-4 sm:px-6 lg:px-8">
        <header class="rounded-3xl border border-[#cfe3dc] bg-white p-6 dark:border-[#1a332c] dark:bg-[#0c1815] sm:p-10">
            <span class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">
                <flux:icon.briefcase class="size-4" /> {{ __('Parcours client & recrutement') }}
            </span>
            <h1 class="mt-4 text-3xl font-semibold tracking-tight text-zinc-950 dark:text-white sm:text-4xl">
                {{ __('Travaillons ensemble') }}
            </h1>
            <p class="mt-3 max-w-2xl text-base leading-7 text-zinc-600 dark:text-zinc-400">
                {{ __('Configurez votre besoin, obtenez une estimation indicative instantanée et réservez un rendez-vous de cadrage directement avec Gauthier Lobanga.') }}
            </p>
        </header>

        @if ($submitted)
            <div class="rounded-3xl border border-emerald-500/30 bg-white p-8 dark:bg-[#0c1815]">
                <flux:callout variant="success" icon="check-badge" heading="{{ __('Demande enregistrée avec succès') }}">
                    <flux:callout.text>
                        {{ __('Référence de suivi :ref — Votre créneau de rendez-vous et votre estimation ont bien été transmis. Vous pouvez suivre cette demande dans l’espace support ou recevoir notre réponse par email.', ['ref' => $submittedReference]) }}
                    </flux:callout.text>
                </flux:callout>
                <div class="mt-6 flex flex-wrap gap-3">
                    <flux:button :href="route('support')" wire:navigate variant="primary">{{ __('Suivre ma demande') }}</flux:button>
                    <flux:button wire:click="$set('submitted', false)" variant="outline">{{ __('Configurer un autre projet') }}</flux:button>
                </div>
            </div>
        @else
            <form wire:submit="submitInquiry" class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_22rem]">
                <div class="min-w-0 space-y-6 rounded-3xl border border-[#cfe3dc] bg-white p-6 dark:border-[#1a332c] dark:bg-[#0c1815] sm:p-8">
                    <div>
                        <h2 class="text-lg font-semibold text-zinc-950 dark:text-white">{{ __('1. Nature du projet ou de la mission') }}</h2>
                        <div class="mt-3 grid gap-3 sm:grid-cols-2">
                            @foreach ($this->projectTypes as $key => $type)
                                <label wire:key="ptype-{{ $key }}" class="cursor-pointer rounded-2xl border p-4 transition {{ $projectType === $key ? 'border-emerald-600 bg-emerald-50/70 dark:border-emerald-500 dark:bg-emerald-950/30' : 'border-zinc-200 hover:border-emerald-400 dark:border-zinc-800' }}">
                                    <input type="radio" wire:model.live="projectType" value="{{ $key }}" class="sr-only" />
                                    <p class="font-semibold text-zinc-950 dark:text-white">{{ $type['label'] }}</p>
                                    <p class="mt-1 text-xs leading-5 text-zinc-600 dark:text-zinc-400">{{ $type['description'] }}</p>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:field>
                            <flux:label>{{ __('2. Cadence souhaitée') }}</flux:label>
                            <flux:select wire:model.live="timeline">
                                @foreach ($this->timelines as $key => $item)
                                    <option value="{{ $key }}">{{ $item['label'] }}</option>
                                @endforeach
                            </flux:select>
                        </flux:field>

                        <div>
                            <p class="mb-2 text-sm font-medium text-zinc-800 dark:text-zinc-200">{{ __('Modules complémentaires') }}</p>
                            <div class="space-y-2">
                                @foreach ($this->addOnOptions as $key => $option)
                                    <label wire:key="addon-{{ $key }}" class="flex items-center gap-2 text-sm text-zinc-700 dark:text-zinc-300">
                                        <input type="checkbox" wire:model.live="selectedOptions" value="{{ $key }}" class="rounded border-zinc-300 text-emerald-600 focus:ring-emerald-500">
                                        <span>{{ $option['label'] }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="border-t border-zinc-100 pt-6 dark:border-zinc-800">
                        <h2 class="text-lg font-semibold text-zinc-950 dark:text-white">{{ __('3. Créneau de rendez-vous & Coordonnées') }}</h2>
                        <div class="mt-4 grid gap-4 sm:grid-cols-3">
                            <flux:field>
                                <flux:label>{{ __('Date souhaitée') }}</flux:label>
                                <flux:input type="date" wire:model="appointmentDate" />
                                <flux:error name="appointmentDate" />
                            </flux:field>

                            <flux:field>
                                <flux:label>{{ __('Créneau') }}</flux:label>
                                <flux:select wire:model="appointmentSlot">
                                    <option value="09:00 - 11:30">09:00 - 11:30</option>
                                    <option value="14:00 - 16:00">14:00 - 16:00</option>
                                    <option value="17:30 - 19:30">17:30 - 19:30</option>
                                </flux:select>
                            </flux:field>

                            <flux:field>
                                <flux:label>{{ __('Canal') }}</flux:label>
                                <flux:select wire:model="appointmentChannel">
                                    <option value="visio_meet">Google Meet</option>
                                    <option value="zoom">Zoom</option>
                                    <option value="whatsapp">WhatsApp Audio / Vidéo</option>
                                    <option value="phone">{{ __('Téléphone') }}</option>
                                </flux:select>
                            </flux:field>
                        </div>

                        <div class="mt-4 grid gap-4 sm:grid-cols-2">
                            <flux:field>
                                <flux:label>{{ __('Nom complet') }}</flux:label>
                                <flux:input wire:model="fullName" required />
                                <flux:error name="fullName" />
                            </flux:field>

                            <flux:field>
                                <flux:label>{{ __('Email professionnel') }}</flux:label>
                                <flux:input type="email" wire:model="email" required />
                                <flux:error name="email" />
                            </flux:field>

                            <flux:field>
                                <flux:label>{{ __('Téléphone / WhatsApp') }}</flux:label>
                                <flux:input wire:model="telephone" placeholder="+243 ..." />
                                <flux:error name="telephone" />
                            </flux:field>

                            <flux:field>
                                <flux:label>{{ __('Organisation / Entreprise') }}</flux:label>
                                <flux:input wire:model="company" />
                            </flux:field>
                        </div>

                        <div class="mt-4">
                            <flux:field>
                                <flux:label>{{ __('Objectifs, contexte et contraintes techniques') }}</flux:label>
                                <flux:textarea wire:model="description" rows="4" required placeholder="{{ __('Décrivez vos utilisateurs cibles, fonctionnalités prioritaires ou poste à pourvoir...') }}" />
                                <flux:error name="description" />
                            </flux:field>
                        </div>
                    </div>
                </div>

                <aside class="h-fit space-y-5 rounded-3xl border border-[#cfe3dc] bg-white p-6 dark:border-[#1a332c] dark:bg-[#0c1815] lg:sticky lg:top-24">
                    <p class="text-xs font-semibold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-300">{{ __('Estimation indicative') }}</p>
                    <div class="rounded-2xl bg-emerald-50/70 p-4 dark:bg-emerald-950/30">
                        <p class="text-xs text-zinc-600 dark:text-zinc-400">{{ __('Budget estimé') }}</p>
                        <p class="mt-1 text-2xl font-bold tabular-nums text-zinc-950 dark:text-white">
                            {{ number_format($this->estimate['min_usd'], 0, ',', ' ') }} – {{ number_format($this->estimate['max_usd'], 0, ',', ' ') }} USD
                        </p>
                        <p class="mt-2 text-xs font-medium text-emerald-800 dark:text-emerald-300">
                            {{ __('Délai indicatif : ~:weeks semaine(s)', ['weeks' => $this->estimate['estimated_weeks']]) }}
                        </p>
                    </div>

                    <p class="text-xs leading-5 text-zinc-500 dark:text-zinc-400">
                        {{ __('Cette fourchette sert de base transparente pour préparer votre appel de cadrage. Un chiffrage ferme vous est remis après l’entretien.') }}
                    </p>

                    <flux:button type="submit" variant="primary" class="w-full">
                        {{ __('Réserver mon créneau & envoyer') }}
                    </flux:button>
                </aside>
            </form>
        @endif
    </div>
</section>
