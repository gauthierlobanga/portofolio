<?php

use App\Actions\Analytics\TrackPortfolioEvent;
use App\Models\Contact;
use App\Models\User;
use App\Notifications\ContactReceived;
use App\Services\PhoneInputService;
use App\Services\ProjectEstimatorService;
use App\Settings\ProjectEstimateSettings;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\ToolbarButtonGroup;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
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

new #[Layout('layouts::main')] class extends Component implements HasSchemas {
    use InteractsWithSchemas;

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

    /** @var array{content?: string | array<string, mixed>} */
    public array $briefRichData = [];

    public bool $confirmingInquiry = false;

    public bool $showSubmissionConfirmation = false;

    #[Locked]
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

        $this->briefRichData = ['content' => $this->renderBriefEditor($this->description)];
        $this->briefRichEditorForm->fill($this->briefRichData);
    }

    public function briefRichEditorForm(Schema $schema): Schema
    {
        return $schema
            ->components([
                RichEditor::make('content')
                    ->label(__('Contenu'))
                    ->placeholder(__('Décrivez votre projet avec vos propres mots…'))
                    ->maxLength(4000)
                    ->minHeight('18rem')
                    ->maxHeight('34rem')
                    ->toolbarButtons([
                        ['bold', 'italic', 'underline', 'strike', 'subscript', 'superscript', 'link'],
                        [ToolbarButtonGroup::make(__('Titres'), ['paragraph', 'h2', 'h3'])->textualButtons()],
                        [ToolbarButtonGroup::make(__('Alignement'), ['alignStart', 'alignCenter', 'alignEnd'])],
                        ['textColor', 'highlight', 'blockquote', 'codeBlock'],
                        ['bulletList', 'orderedList', 'table', 'horizontalRule'],
                        ['undo', 'redo', 'clearFormatting'],
                    ])
                    ->columnSpanFull(),
            ])
            ->statePath('briefRichData');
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
     * @return array{min_usd: int, max_usd: int, estimated_weeks: int, original_min_usd?: int, original_max_usd?: int, promotion_percent?: int}
     */
    #[Computed]
    public function estimate(): array
    {
        return app(ProjectEstimatorService::class)->estimate($this->projectType, $this->timeline, $this->selectedOptions);
    }

    public function updated(string $propertyName, mixed $value): void
    {
        if (! in_array($propertyName, ['projectType', 'timeline', 'selectedOptions'], true)
            && ! str_starts_with($propertyName, 'selectedOptions.')) {
            return;
        }

        $estimate = app(ProjectEstimatorService::class)->estimate($this->projectType, $this->timeline, $this->selectedOptions);

        $this->dispatch('work-estimate-updated',
            min: $estimate['min_usd'],
            max: $estimate['max_usd'],
        );
    }

    #[Computed]
    public function estimatePresentation(): ProjectEstimateSettings
    {
        return app(ProjectEstimateSettings::class);
    }

    public function renderBriefEditor(string $markdown): string
    {
        abort_if(mb_strlen($markdown) > 4000, 422);

        $html = Str::markdown($markdown, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 16,
        ]);

        return str($html)->sanitizeHtml()->toString();
    }

    public function requestInquiryConfirmation(ProjectEstimatorService $estimator): void
    {
        $this->normalizeBrief();
        $this->validate($this->inquiryValidationRules($estimator));

        $this->confirmingInquiry = true;
    }

    private function normalizeBrief(): void
    {
        $this->description = trim((string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $this->description));
        $this->description = (string) preg_replace('/^[\p{Z}\s]+|[\p{Z}\s]+$/u', '', $this->description);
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
            'selectedOptions' => ['array', 'max:50', 'distinct'],
            'selectedOptions.*' => ['string', 'in:' . $optionKeys],
            'fullName' => ['required', 'string', 'min:2', 'max:150'],
            'email' => ['required', 'email:rfc', 'max:180'],
            'telephone' => ['nullable', 'string', 'max:40', new Phone()->countryField('telephoneCountry')],
            'telephoneCountry' => app(PhoneInputService::class)->countryRules('telephone'),
            'company' => ['nullable', 'string', 'max:120'],
            'appointmentDate' => ['required', 'date', 'after_or_equal:today', 'before_or_equal:' . now()->addYear()->toDateString()],
            'appointmentSlot' => ['required', 'string', 'in:09:00 - 11:30,14:00 - 16:00,17:30 - 19:30'],
            'appointmentChannel' => ['required', 'string', 'in:visio_meet,zoom,whatsapp,phone'],
            'description' => ['required', 'string', 'min:15', 'max:4000'],
        ];
    }

    public function submitInquiry(ProjectEstimatorService $estimator, TrackPortfolioEvent $track): void
    {
        if ($this->submitted) {
            return;
        }

        $rateKey = 'work-with-us:' . hash('sha256', (string) request()->ip() . '|' . session()->getId());
        $ipRateKey = 'work-with-us-ip:' . hash('sha256', (string) request()->ip());

        if (RateLimiter::tooManyAttempts($rateKey, 3) || RateLimiter::tooManyAttempts($ipRateKey, 10)) {
            $this->addError('description', __('Vous avez atteint la limite de demandes. Réessayez dans quelques minutes.'));
            $this->confirmingInquiry = false;

            return;
        }

        $this->normalizeBrief();
        $validated = $this->validate($this->inquiryValidationRules($estimator));

        // Strip ASCII control characters (keeping newlines/tabs for the brief description).
        $validated['fullName'] = trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $validated['fullName']));
        $validated['company'] = trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string) ($validated['company'] ?? '')));
        $validated['description'] = trim((string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $validated['description']));
        $validated['selectedOptions'] = array_values(array_unique($validated['selectedOptions']));

        $validated['telephone'] = app(PhoneInputService::class)->normalize($validated['telephone'] ?? null, $validated['telephoneCountry'] ?? null);

        RateLimiter::hit($rateKey, 900);
        RateLimiter::hit($ipRateKey, 900);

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
        $this->description = '';
        $this->confirmingInquiry = false;
        $this->submitted = true;
        $this->showSubmissionConfirmation = true;
        $this->dispatch('work-with-us-submitted');
    }

    public function closeSubmissionConfirmation(): void
    {
        $this->showSubmissionConfirmation = false;
        $this->submitted = false;
        $this->submittedReference = '';
        $this->reset(['fullName', 'email', 'telephone', 'company', 'description']);
    }
}; ?>

<section class="gd-work-with-us relative isolate overflow-x-clip pb-20 pt-10 sm:pb-24 sm:pt-16"
    data-no-global-animations data-work-with-us-page
    x-on:work-with-us-submitted.window="clearDraft()"
    x-on:work-estimate-updated.window="animateEstimate(Number($event.detail.min), Number($event.detail.max))"
    x-data="{
        currency: 'USD',
        rates: { USD: 1, EUR: 0.92, CDF: 2850 },
        symbols: { USD: 'USD', EUR: 'EUR', CDF: 'FC' },
        estimateConfig: @js([
            'projectTypes' => $this->projectTypes,
            'timelines' => $this->timelines,
            'addOnOptions' => $this->addOnOptions,
            'promotionPercent' => $this->estimatePresentation->promotion_percent,
        ]),
        animatedEstimateMin: 0,
        animatedEstimateMax: 0,
        estimateTargetMin: 0,
        estimateTargetMax: 0,
        estimateAnimationFrame: null,
        draftRestored: false,
        draftStatus: '',
        browserTz: '',
        init() {
            const estimateValues = this.$root.querySelector('[data-estimate-values]');

            if (estimateValues) {
                const readEstimate = () => ({
                    min: Number(estimateValues.dataset.estimateMin || 0),
                    max: Number(estimateValues.dataset.estimateMax || 0),
                });
                const initialEstimate = readEstimate();

                this.animatedEstimateMin = initialEstimate.min;
                this.animatedEstimateMax = initialEstimate.max;
                this.estimateTargetMin = initialEstimate.min;
                this.estimateTargetMax = initialEstimate.max;
            }

            this.$watch('$wire.projectType', () => this.animateEstimateFromCurrentState());
            this.$watch('$wire.timeline', () => this.animateEstimateFromCurrentState());
            this.$watch('$wire.selectedOptions', () => this.animateEstimateFromCurrentState());

            try {
                this.browserTz = Intl.DateTimeFormat().resolvedOptions().timeZone || '';
            } catch {}
            try {
                const raw = localStorage.getItem('gaudev_work_with_us_draft');
                if (raw && !$wire.description && !$wire.company) {
                    const parsed = JSON.parse(raw);
                    if (!parsed || !Number.isFinite(parsed.savedAt) || Date.now() - parsed.savedAt > 86400000 || parsed.savedAt > Date.now()) {
                        localStorage.removeItem('gaudev_work_with_us_draft');
                    } else if (typeof parsed.description === 'string' && parsed.description.length <= 4000 && typeof parsed.company === 'string' && parsed.company.length <= 120 && (parsed.description.trim() || parsed.company.trim())) {
                        $wire.set('description', parsed.description, false);
                        if (parsed.company.trim() !== '') {
                            $wire.set('company', parsed.company, false);
                        }
                        this.draftRestored = true;
                    }
                }
            } catch {}
            this.$watch('$wire.description', (val) => this.saveDraft(val, $wire.company));
            this.$watch('$wire.company', (val) => this.saveDraft($wire.description, val));
            this.$watch('$wire.submitted', (val) => {
                if (val) {
                    try { localStorage.removeItem('gaudev_work_with_us_draft'); } catch {}
                    this.draftRestored = false;
                    this.draftStatus = '';
                }
            });
        },
        destroy() {
            if (this.estimateAnimationFrame) {
                cancelAnimationFrame(this.estimateAnimationFrame);
            }
        },
        animateEstimate(minUsd, maxUsd) {
            minUsd = Number(minUsd);
            maxUsd = Number(maxUsd);

            if (!Number.isFinite(minUsd) || !Number.isFinite(maxUsd)) {
                return;
            }

            minUsd = Math.max(0, Math.round(minUsd));
            maxUsd = Math.max(minUsd, Math.round(maxUsd));

            if (this.estimateTargetMin === minUsd && this.estimateTargetMax === maxUsd) {
                return;
            }

            if (this.estimateAnimationFrame) {
                cancelAnimationFrame(this.estimateAnimationFrame);
            }

            this.estimateTargetMin = minUsd;
            this.estimateTargetMax = maxUsd;
            const fromMin = this.animatedEstimateMin;
            const fromMax = this.animatedEstimateMax;
            const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            if (prefersReducedMotion) {
                this.animatedEstimateMin = minUsd;
                this.animatedEstimateMax = maxUsd;
                this.estimateAnimationFrame = null;
                return;
            }

            const startedAt = performance.now();
            const duration = 520;
            const animateFrame = (now) => {
                const progress = Math.min(1, (now - startedAt) / duration);
                const eased = 1 - Math.pow(1 - progress, 4);

                this.animatedEstimateMin = Math.round(fromMin + ((minUsd - fromMin) * eased));
                this.animatedEstimateMax = Math.round(fromMax + ((maxUsd - fromMax) * eased));

                if (progress < 1) {
                    this.estimateAnimationFrame = requestAnimationFrame(animateFrame);
                    return;
                }

                this.animatedEstimateMin = minUsd;
                this.animatedEstimateMax = maxUsd;
                this.estimateAnimationFrame = null;
            };

            this.estimateAnimationFrame = requestAnimationFrame(animateFrame);
        },
        animateEstimateFromCurrentState() {
            const type = this.estimateConfig.projectTypes[$wire.projectType];
            const timeline = this.estimateConfig.timelines[$wire.timeline];

            if (!type || !timeline) {
                return;
            }

            const addOnCost = [...new Set(Array.isArray($wire.selectedOptions) ? $wire.selectedOptions : [])]
                .reduce((total, optionKey) => total + Number(this.estimateConfig.addOnOptions[optionKey]?.cost || 0), 0);
            const multiplier = Number(timeline.multiplier || 1);
            const minimum = Math.round(((Number(type.base_min || 0) + addOnCost) * multiplier) / 50) * 50;
            const maximum = Math.max(minimum, Math.round(((Number(type.base_max || 0) + addOnCost) * multiplier) / 50) * 50);
            const promotionPercent = Math.min(100, Math.max(0, Number(this.estimateConfig.promotionPercent || 0)));

            this.animateEstimate(
                Math.round(minimum * (100 - promotionPercent) / 100),
                Math.round(maximum * (100 - promotionPercent) / 100),
            );
        },
        estimateProgress() {
            return Math.min(100, Math.max(0, (this.animatedEstimateMin / 15000) * 100));
        },
        saveDraft(description, company) {
            try {
                if ($wire.submitted) {
                    localStorage.removeItem('gaudev_work_with_us_draft');
                    return;
                }
                if (!description && !company) {
                    localStorage.removeItem('gaudev_work_with_us_draft');
                    return;
                }
                localStorage.setItem('gaudev_work_with_us_draft', JSON.stringify({
                    description: description || '',
                    company: company || '',
                    savedAt: Date.now(),
                }));
                this.draftStatus = @js(__('Brouillon enregistré sur cet appareil'));
            } catch {
                this.draftStatus = @js(__('Enregistrement local indisponible'));
            }
        },
        clearDraft() {
            $wire.set('description', '', false);
            $wire.set('company', '', false);
            this.draftRestored = false;
            this.draftStatus = '';
            try { localStorage.removeItem('gaudev_work_with_us_draft'); } catch {}
        },
        formatMoney(amountUsd) {
            const rate = this.rates[this.currency] || 1;
            const raw = amountUsd * rate;
            const rounded = this.currency === 'CDF' ? Math.round(raw / 10000) * 10000 : Math.round(raw / 50) * 50;
            return new Intl.NumberFormat('fr-FR').format(rounded) + ' ' + this.symbols[this.currency];
        },
        briefMetrics(text) {
            const t = (text || '').toLowerCase();
            const checks = [
                { key: 'goal', label: @js(__('Objectif')), ok: /(objectif|but|lancer|créer|creer|refonte|automatiser|améliorer|ameliorer|vendre|former|mvp|plateforme)/.test(t) },
                { key: 'users', label: @js(__('Utilisateurs')), ok: /(utilisateur|client|apprenant|équipe|equipe|admin|public|cible|entreprise|membre)/.test(t) },
                { key: 'features', label: @js(__('Fonctionnalités')), ok: /(fonctionnalit|paiement|m-pesa|stripe|dashboard|api|auth|certificat|chat|ia|module|formulaire)/.test(t) },
                { key: 'deadline', label: @js(__('Échéance')), ok: /(semaine|mois|date|urgent|délai|delai|échéance|echeance|202|q[1-4]|rapide|lancement)/.test(t) },
                { key: 'budget', label: @js(__('Budget')), ok: /(budget|\$|usd|eur|fc|cdf|fourchette|tarif|coût|cout|prix)/.test(t) },
            ];
            const score = Math.min(100, (checks.filter(c => c.ok).length * 18) + (t.trim().length >= 80 ? 10 : t.trim().length >= 30 ? 5 : 0));
            return { checks, score };
        },
        applyPreset(type, timeline, options) {
            $wire.set('projectType', type);
            $wire.set('timeline', timeline);
            $wire.set('selectedOptions', options);
            document.getElementById('work-step-options')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }">
    <div class="gd-work-with-us__background" aria-hidden="true">
        <span class="gd-work-with-us__halo gd-work-with-us__halo--start"></span>
        <span class="gd-work-with-us__halo gd-work-with-us__halo--end"></span>
    </div>

    <div class="gd-work-with-us__container mx-auto max-w-[1400px] px-4 sm:px-6 lg:px-8">
        <header class="gd-work-with-us__hero">
            <div class="gd-work-with-us__hero-copy">
                <span class="gd-work-with-us__availability">
                    <span aria-hidden="true"></span>
                    {{ $this->estimatePresentation->hero_badge }}
                </span>

                <h1 class="gd-work-with-us__title mt-6 text-balance font-bold tracking-tight">
                    {{ $this->estimatePresentation->hero_title }}
                    <span class="gd-work-with-us__title-accent">{{ $this->estimatePresentation->hero_accent }}</span>
                </h1>

                <p class="gd-work-with-us__lead mt-5">
                    {{ $this->estimatePresentation->hero_description }}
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

                {{-- Smart One-Click Presets --}}
                <div class="mt-6 flex flex-wrap items-center gap-2" role="group" aria-label="{{ __('Configurations rapides recommandées') }}">
                    <span class="mr-1 font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Préréglages intelligents') }}</span>
                    <button type="button" x-on:click="applyPreset('web_saas', 'accelerated', ['filament_admin'])"
                        class="inline-flex items-center gap-1.5 rounded-full border border-emerald-600/20 bg-white/85 px-3 py-1.5 text-xs font-semibold text-[#173d31] shadow-2xs transition hover:-translate-y-0.5 hover:border-emerald-600/45 hover:bg-emerald-50/80 dark:border-emerald-400/20 dark:bg-white/[0.04] dark:text-[#d5e7df] dark:hover:border-emerald-400/40 dark:hover:bg-emerald-400/10">
                        <flux:icon.bolt class="size-3.5 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
                        {{ __('MVP SaaS rapide') }}
                    </button>
                    <button type="button" x-on:click="applyPreset('elearning_platform', 'standard', ['payments_rdc_stripe', 'filament_admin', 'team_training'])"
                        class="inline-flex items-center gap-1.5 rounded-full border border-emerald-600/20 bg-white/85 px-3 py-1.5 text-xs font-semibold text-[#173d31] shadow-2xs transition hover:-translate-y-0.5 hover:border-emerald-600/45 hover:bg-emerald-50/80 dark:border-emerald-400/20 dark:bg-white/[0.04] dark:text-[#d5e7df] dark:hover:border-emerald-400/40 dark:hover:bg-emerald-400/10">
                        <flux:icon.academic-cap class="size-3.5 text-teal-600 dark:text-teal-400" aria-hidden="true" />
                        {{ __('Académie complète') }}
                    </button>
                    <button type="button" x-on:click="applyPreset('ai_automation', 'standard', ['automated_tests'])"
                        class="inline-flex items-center gap-1.5 rounded-full border border-emerald-600/20 bg-white/85 px-3 py-1.5 text-xs font-semibold text-[#173d31] shadow-2xs transition hover:-translate-y-0.5 hover:border-emerald-600/45 hover:bg-emerald-50/80 dark:border-emerald-400/20 dark:bg-white/[0.04] dark:text-[#d5e7df] dark:hover:border-emerald-400/40 dark:hover:bg-emerald-400/10">
                        <flux:icon.sparkles class="size-3.5 text-cyan-600 dark:text-cyan-400" aria-hidden="true" />
                        {{ __('Copilote IA') }}
                    </button>
                    <button type="button" x-on:click="applyPreset('audit_rescue', 'accelerated', ['automated_tests'])"
                        class="inline-flex items-center gap-1.5 rounded-full border border-emerald-600/20 bg-white/85 px-3 py-1.5 text-xs font-semibold text-[#173d31] shadow-2xs transition hover:-translate-y-0.5 hover:border-emerald-600/45 hover:bg-emerald-50/80 dark:border-emerald-400/20 dark:bg-white/[0.04] dark:text-[#d5e7df] dark:hover:border-emerald-400/40 dark:hover:bg-emerald-400/10">
                        <flux:icon.shield-check class="size-3.5 text-amber-600 dark:text-amber-400" aria-hidden="true" />
                        {{ __('Audit express') }}
                    </button>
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

                        <p class="gd-work-with-us__local-time">
                            {{ __('Horaires affichés en heure de Kinshasa (UTC+2).') }}
                            <template x-if="browserTz && browserTz !== 'Africa/Lubumbashi' && browserTz !== 'Africa/Maputo'">
                                <span class="ml-1 inline-flex items-center gap-1 rounded-full bg-emerald-500/10 px-2 py-0.5 text-[11px] font-medium text-emerald-800 dark:bg-emerald-400/10 dark:text-emerald-300" x-text="'Fuseau détecté : ' + browserTz"></span>
                            </template>
                        </p>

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
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <flux:label>{{ __('Objectifs, contexte et contraintes') }}</flux:label>
                                    <span x-show="draftRestored" x-cloak class="inline-flex items-center gap-1.5 rounded-full border border-emerald-600/20 bg-emerald-500/[0.08] px-2.5 py-0.5 text-[11px] font-medium text-emerald-800 dark:border-emerald-400/20 dark:text-emerald-300">
                                    <span>{{ __('Brouillon restauré') }}</span>
                                    <button type="button" x-on:click="clearDraft()" class="underline hover:text-rose-600 dark:hover:text-rose-300">{{ __('Effacer') }}</button>
                                </span>
                            </div>

                            {{-- Intelligent Brief Quality Analyzer --}}
                            <div x-data="{ get metrics() { return briefMetrics($wire.description); } }"
                                class="mb-2.5 rounded-2xl border border-emerald-950/[0.08] bg-[#f6faf8] p-3.5 dark:border-white/[0.08] dark:bg-white/[0.025]">
                                <div class="flex flex-wrap items-center justify-between gap-2 text-[11px]">
                                    <span class="inline-flex items-center gap-1.5 font-semibold text-[#173d31] dark:text-[#d5e7df]">
                                        <flux:icon.sparkles class="size-3.5 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
                                        {{ __('Qualité du brief') }}
                                    </span>
                                    <span class="font-mono font-bold tabular-nums"
                                        x-bind:class="metrics.score >= 80 ? 'text-emerald-700 dark:text-emerald-300' : (metrics.score >= 40 ? 'text-amber-700 dark:text-amber-300' : 'text-[#5c7d71] dark:text-[#8ea99e]')"
                                        x-text="metrics.score + '%'">0%</span>
                                </div>
                                <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-emerald-950/[0.08] dark:bg-white/[0.1]">
                                    <div class="h-full rounded-full bg-gradient-to-r from-emerald-500 via-teal-500 to-cyan-500 transition-all duration-300"
                                        x-bind:style="{ width: metrics.score + '%' }"></div>
                                </div>
                                <div class="mt-2.5 flex flex-wrap gap-1.5">
                                    <template x-for="item in metrics.checks" :key="item.key">
                                        <span x-bind:class="item.ok ? 'border-emerald-600/25 bg-emerald-500/12 text-emerald-800 dark:border-emerald-400/25 dark:text-emerald-200' : 'border-emerald-950/[0.08] bg-white text-[#5c7d71] dark:border-white/[0.08] dark:bg-white/[0.03] dark:text-[#8ea99e]'"
                                            class="inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[10.5px] font-medium transition-colors">
                                            <span x-text="item.ok ? '✓' : '○'"></span>
                                            <span x-text="item.label"></span>
                                        </span>
                                    </template>
                                </div>
                            </div>

                            <div class="gd-work-with-us__prompt-list" aria-label="{{ __('Ajouter un repère au brief') }}">
                                @foreach ([__('Utilisateurs cibles'), __('Fonctionnalités clés'), __('Échéance'), __('Budget')] as $prompt)
                                    <button type="button" x-on:click="$dispatch('brief-insert-prompt', @js($prompt))">
                                        <span aria-hidden="true">+</span>{{ $prompt }}
                                    </button>
                                @endforeach
                            </div>

                            <x-brief-editor :description="$description" />
                            <div class="gd-work-with-us__description-meta mt-2">
                                <flux:error name="description" />
                                <span id="work-brief-help">{{ __('Brouillon restaurable sur cet appareil pendant 24 h. Évitez les données sensibles.') }}</span>
                                <span id="work-brief-status">{{ __('15 caractères minimum, 4 000 maximum.') }}</span>
                                <span role="status" aria-live="polite" x-text="draftStatus"></span>
                            </div>
                        </flux:field>
                    </div>
                </section>
            </div>

            <aside class="gd-work-with-us__estimate h-fit min-w-0 max-w-full overflow-hidden lg:sticky lg:top-20" aria-labelledby="work-estimate-heading">
                <div class="gd-work-with-us__estimate-header">
                    <h2 id="work-estimate-heading">
                        <span class="gd-work-with-us__estimate-icon" aria-hidden="true"><flux:icon.sparkles class="size-4" /></span>
                        {{ __('Votre estimation') }}
                    </h2>
                    <span><i aria-hidden="true"></i>{{ __('En direct') }}</span>
                </div>

                {{-- Instant Currency Switcher --}}
                <div class="mb-3 inline-flex w-full rounded-xl border border-emerald-950/[0.08] bg-[#f4faf8] p-1 dark:border-white/[0.09] dark:bg-white/[0.04]" role="group" aria-label="{{ __('Devise d’affichage') }}">
                    @foreach (['USD', 'EUR', 'CDF'] as $curr)
                        <button type="button" x-on:click="currency = '{{ $curr }}'"
                            x-bind:aria-pressed="currency === '{{ $curr }}'"
                            x-bind:class="currency === '{{ $curr }}' ? 'bg-white text-emerald-800 shadow-2xs ring-1 ring-emerald-600/20 dark:bg-emerald-500 dark:text-[#04120c] dark:ring-transparent' : 'text-[#5c7d71] hover:text-[#0b1f1a] dark:text-[#8ea99e] dark:hover:text-white'"
                            class="flex-1 rounded-lg py-1 font-mono text-[11px] font-semibold transition-all focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500/40">{{ $curr === 'CDF' ? 'CDF (FC)' : $curr }}</button>
                    @endforeach
                </div>

                <p class="gd-work-with-us__price flex flex-wrap items-baseline gap-x-1.5 gap-y-0.5"
                    data-estimate-values
                    data-estimate-min="{{ (int) $this->estimate['min_usd'] }}"
                    data-estimate-max="{{ (int) $this->estimate['max_usd'] }}"
                    x-bind:class="currency === 'CDF' ? '!text-[1.15rem] sm:!text-[1.22rem]' : ''">
                    <span class="gd-work-with-us__amount-counter whitespace-nowrap" x-text="formatMoney(animatedEstimateMin)">{{ number_format($this->estimate['min_usd'], 0, ',', ' ') }} USD</span>
                    <span class="font-normal text-[#6f867d]" aria-hidden="true">–</span>
                    <span class="gd-work-with-us__amount-counter whitespace-nowrap" x-text="formatMoney(animatedEstimateMax)">{{ number_format($this->estimate['max_usd'], 0, ',', ' ') }} USD</span>
                </p>
                @if (isset($this->estimate['promotion_percent']))
                    <p class="text-sm font-semibold text-emerald-700 dark:text-emerald-300">{{ __('Promotion de :percent % appliquée', ['percent' => $this->estimate['promotion_percent']]) }}</p>
                    <p class="text-sm text-zinc-500 line-through dark:text-zinc-400" x-text="formatMoney({{ $this->estimate['original_min_usd'] }}) + ' – ' + formatMoney({{ $this->estimate['original_max_usd'] }})">
                        {{ number_format($this->estimate['original_min_usd'], 0, ',', ' ') }} – {{ number_format($this->estimate['original_max_usd'], 0, ',', ' ') }} USD
                    </p>
                @endif
                <p class="gd-work-with-us__price-note">
                    <flux:icon.clock class="size-4" aria-hidden="true" />
                    {{ __('Fourchette indicative · ~:weeks semaines', ['weeks' => $this->estimate['estimated_weeks']]) }}
                </p>
                <div class="gd-work-with-us__range" role="progressbar"
                    aria-label="{{ __('Part de la fourchette maximale estimée') }}"
                    aria-valuemin="0" aria-valuemax="100"
                    x-bind:aria-valuenow="Math.round(estimateProgress())"
                    x-bind:aria-valuetext="formatMoney(animatedEstimateMin)">
                    <span style="width: {{ min(100, max(0, ($this->estimate['min_usd'] / 15000) * 100)) }}%"
                        x-bind:style="'width: ' + estimateProgress() + '%' "></span>
                </div>
                <div class="gd-work-with-us__range-labels">
                    <span x-text="formatMoney(0)">0 USD</span>
                    <span x-text="formatMoney(15000)">15 000 USD</span>
                </div>

                <dl class="gd-work-with-us__breakdown">
                    <div>
                        <dt><flux:icon.squares-2x2 aria-hidden="true" />{{ $this->projectTypes[$projectType]['label'] ?? __('Mission') }}</dt>
                        <dd class="whitespace-nowrap tabular-nums" x-text="'{{ __('dès') }} ' + formatMoney({{ (int) ($this->projectTypes[$projectType]['base_min'] ?? 0) }})">{{ __('dès :amount', ['amount' => number_format($this->projectTypes[$projectType]['base_min'] ?? 0, 0, ',', ' ')]) }}</dd>
                    </div>
                    @foreach ($this->addOnOptions as $key => $option)
                        @if (in_array($key, $selectedOptions, true))
                            <div wire:key="estimate-addon-{{ $key }}">
                                <dt>{{ $option['label'] }}</dt>
                                <dd class="whitespace-nowrap tabular-nums" x-text="'+ ' + formatMoney({{ (int) $option['cost'] }})">+ {{ number_format($option['cost'], 0, ',', ' ') }}</dd>
                            </div>
                        @endif
                    @endforeach
                    <div><dt><flux:icon.clock aria-hidden="true" />{{ __('Cadence') }}</dt><dd>{{ Str::before($this->timelines[$timeline]['label'] ?? '', ' (') }} · ×{{ $this->timelines[$timeline]['multiplier'] ?? '1' }}</dd></div>
                </dl>

                @php
                    $totalWeeks = max(1, (int) $this->estimate['estimated_weeks']);
                    $framingWeeks = max(1, (int) round($totalWeeks * 0.2));
                    $launchWeeks = max(1, (int) round($totalWeeks * 0.15));
                    $sprintWeeks = max(1, $totalWeeks - $framingWeeks - $launchWeeks);
                @endphp
                <div class="gd-work-with-us__roadmap">
                    <div class="flex items-center justify-between gap-2 text-[11px]">
                        <p class="font-semibold">{{ __('Feuille de route prévisionnelle') }}</p>
                        <span class="font-mono font-semibold text-emerald-700 dark:text-emerald-300">{{ $totalWeeks }} {{ __('sem.') }}</span>
                    </div>
                    <div class="gd-work-with-us__roadmap-track mt-2 flex h-2.5 w-full overflow-hidden" aria-hidden="true">
                        <span class="gd-work-with-us__roadmap-segment bg-emerald-500/80" style="width: {{ round(($framingWeeks / $totalWeeks) * 100) }}%"></span>
                        <span class="gd-work-with-us__roadmap-segment bg-teal-500/80" style="width: {{ round(($sprintWeeks / $totalWeeks) * 100) }}%"></span>
                        <span class="gd-work-with-us__roadmap-segment bg-cyan-500/80" style="width: {{ max(10, round(($launchWeeks / $totalWeeks) * 100)) }}%"></span>
                    </div>
                    <div class="gd-work-with-us__roadmap-labels mt-2">
                        <span>{{ __('Cadrage') }} ({{ $framingWeeks }}s)</span>
                        <span>{{ __('Sprints') }} ({{ $sprintWeeks }}s)</span>
                        <span>{{ __('Livraison') }} ({{ $launchWeeks }}s)</span>
                    </div>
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

        {{-- Sober Editorial FAQ Section --}}
        <section x-data="{ openFaq: 0 }" class="mt-14 border-t border-emerald-950/[0.08] pt-12 pb-4 sm:mt-18 sm:pt-14 dark:border-white/[0.08]" aria-labelledby="work-faq-heading">
            <div class="grid gap-10 lg:grid-cols-12 lg:gap-12">
                <div class="lg:col-span-4">
                    <p class="font-mono text-[10.5px] font-medium uppercase tracking-[0.18em] text-emerald-700/90 dark:text-emerald-400/90">{{ __('Questions fréquentes') }}</p>
                    <h2 id="work-faq-heading" class="mt-2.5 text-xl font-semibold tracking-tight text-[#0b1f1a] sm:text-[1.45rem] dark:text-white">{{ __('Avant de réserver votre appel') }}</h2>
                    <p class="mt-2.5 text-[13.5px] leading-6 text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Les réponses essentielles sur la propriété du code, les échéances et le déroulé.') }}</p>
                    <a href="{{ route('assistant') }}" wire:navigate class="mt-5 inline-flex items-center gap-1.5 rounded-full border border-emerald-950/[0.1] bg-white/80 px-3.5 py-1.5 text-xs font-medium text-[#173d31] transition hover:border-emerald-600/35 hover:text-emerald-800 dark:border-white/[0.1] dark:bg-white/[0.03] dark:text-[#d5e7df] dark:hover:border-emerald-400/35 dark:hover:text-emerald-300">
                        <flux:icon.sparkles class="size-3.5 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
                        <span>{{ __('Poser une question à l’Assistant IA') }}</span>
                    </a>
                </div>

                <div class="lg:col-span-8">
                    <div class="divide-y divide-emerald-950/[0.07] border-t border-b border-emerald-950/[0.07] dark:divide-white/[0.07] dark:border-white/[0.07]">
                        @foreach ([
                            [__('Suis-je propriétaire à 100 % du code source ?'), __('Oui. À chaque jalon réglé, le dépôt Git, la documentation technique et les accès de déploiement vous appartiennent intégralement.')],
                            [__('Comment fonctionnent les paiements et les échéances ?'), __('Nous fonctionnons par jalons transparents (démarrage, validation intermédiaire, mise en production). Les règlements sont possibles par Mobile Money RDC, Stripe ou virement.')],
                            [__('L’estimation affichée est-elle un devis définitif ?'), __('Il s’agit d’une fourchette indicative en temps réel. Un devis ferme et un planning détaillé vous sont remis sous 24 h ouvrées après l’appel de cadrage.')],
                            [__('Proposez-vous un suivi après la mise en ligne ?'), __('Oui, chaque livraison inclut une période de garantie corrective ainsi que des options de maintenance évolutive et de formation de vos équipes.')],
                        ] as $faqIndex => [$question, $answer])
                            <div class="group">
                                <button type="button"
                                    x-on:click="openFaq = openFaq === {{ $faqIndex }} ? -1 : {{ $faqIndex }}"
                                    x-bind:aria-expanded="openFaq === {{ $faqIndex }}"
                                    aria-controls="work-faq-panel-{{ $faqIndex }}"
                                    class="flex w-full items-center justify-between gap-4 py-4.5 text-left transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500/30">
                                    <span class="flex min-w-0 items-baseline gap-3.5">
                                        <span class="font-mono text-[10.5px] font-medium tabular-nums text-[#7c948b] dark:text-[#6f867d]">{{ str_pad((string) ($faqIndex + 1), 2, '0', STR_PAD_LEFT) }}</span>
                                        <span class="text-[14px] font-medium leading-snug text-[#0b1f1a] transition-colors group-hover:text-emerald-800 sm:text-[14.5px] dark:text-[#edf6f2] dark:group-hover:text-emerald-300">{{ $question }}</span>
                                    </span>
                                    <span class="grid size-6 shrink-0 place-items-center rounded-full border border-emerald-950/[0.08] text-[#5c7d71] transition-all duration-200 dark:border-white/[0.1] dark:text-[#8ea99e]"
                                        x-bind:class="openFaq === {{ $faqIndex }} ? 'rotate-45 border-emerald-600/30 bg-emerald-500/[0.07] text-emerald-700 dark:border-emerald-400/30 dark:bg-emerald-400/10 dark:text-emerald-300' : 'group-hover:border-emerald-950/[0.16] dark:group-hover:border-white/[0.18]'">
                                        <flux:icon.plus class="size-3.5" aria-hidden="true" />
                                    </span>
                                </button>
                                <div id="work-faq-panel-{{ $faqIndex }}"
                                    class="grid transition-[grid-template-rows,opacity] duration-200 ease-out"
                                    x-bind:class="openFaq === {{ $faqIndex }} ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0'">
                                    <div class="overflow-hidden">
                                        <p class="max-w-2xl pb-5 pl-7.5 pr-8 text-[13.5px] leading-6 text-[#4f6d63] dark:text-[#9cb2a9]">{{ $answer }}</p>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>
    </div>

    <a class="gd-work-with-us__mobile-estimate" href="#work-step-booking"
        aria-label="{{ __('Aller à la réservation') }}">
        <span class="gd-work-with-us__mobile-estimate-copy">
            <strong x-text="formatMoney(animatedEstimateMin) + ' – ' + formatMoney(animatedEstimateMax)">{{ number_format($this->estimate['min_usd'], 0, ',', ' ') }} – {{ number_format($this->estimate['max_usd'], 0, ',', ' ') }} USD</strong>
            <small>~ {{ $this->estimate['estimated_weeks'] }} {{ __('semaines') }}</small>
        </span>
        <span class="gd-work-with-us__mobile-estimate-action">{{ __('Réserver') }}</span>
    </a>

    <flux:modal :closable="false" :dismissible="false" :escapable="false" wire:model.self="confirmingInquiry" class="gd-work-with-us__success-modal gd-work-with-us__confirmation-modal w-full max-w-md !p-0">
        <div class="p-6 text-center sm:p-7">
            <div class="mx-auto grid size-12 place-items-center rounded-2xl bg-emerald-500/[0.09] text-emerald-700 ring-1 ring-emerald-600/15 dark:bg-emerald-400/10 dark:text-emerald-300 dark:ring-emerald-400/20">
                <flux:icon.paper-airplane class="size-5" aria-hidden="true" />
            </div>

            <p class="mt-4 font-mono text-[10px] font-semibold uppercase tracking-[0.18em] text-emerald-700 dark:text-emerald-400">{{ __('Récapitulatif') }}</p>
            <h2 class="mt-1 text-xl font-semibold tracking-tight text-[#0b1f1a] dark:text-white">{{ __('Confirmer votre demande') }}</h2>
            <p class="mx-auto mt-1.5 max-w-sm text-[13px] leading-5 text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Vérifiez ces informations avant l’envoi à l’équipe GauDev.') }}</p>

            <dl class="mt-5 divide-y divide-emerald-950/[0.06] overflow-hidden rounded-xl border border-emerald-950/[0.08] bg-[#f7faf8] text-left text-[13px] dark:divide-white/[0.07] dark:border-white/[0.09] dark:bg-white/[0.03]">
                <div class="flex items-start justify-between gap-4 px-4 py-3">
                    <dt class="shrink-0 text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Mission') }}</dt>
                    <dd class="text-right font-semibold text-[#0b1f1a] dark:text-white">{{ $this->projectTypes[$projectType]['label'] ?? $projectType }}</dd>
                </div>
                <div class="flex items-start justify-between gap-4 px-4 py-3">
                    <dt class="shrink-0 text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Estimation') }}</dt>
                    <dd class="text-right font-mono font-semibold tabular-nums text-emerald-800 dark:text-emerald-300">
                        {{ number_format($this->estimate['min_usd'], 0, ',', ' ') }} – {{ number_format($this->estimate['max_usd'], 0, ',', ' ') }} USD
                    </dd>
                </div>
                <div class="flex items-start justify-between gap-4 px-4 py-3">
                    <dt class="shrink-0 text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Appel') }}</dt>
                    <dd class="text-right font-medium text-[#0b1f1a] dark:text-[#eaf5f1]">
                        <span>{{ \Illuminate\Support\Carbon::parse($appointmentDate)->locale(app()->getLocale())->translatedFormat('D j M') }} · {{ $appointmentSlot }}</span>
                        <span class="block text-[11.5px] font-normal text-[#5c7d71] dark:text-[#8ea99e]">{{ $channelLabel ?? '' }}</span>
                    </dd>
                </div>
                <div class="flex items-start justify-between gap-4 px-4 py-3">
                    <dt class="shrink-0 text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Contact') }}</dt>
                    <dd class="min-w-0 text-right font-medium text-[#0b1f1a] dark:text-[#eaf5f1]">
                        <span class="block truncate">{{ $fullName }}</span>
                        <span class="block truncate text-[11.5px] font-normal text-[#5c7d71] dark:text-[#8ea99e]">{{ $email }}</span>
                    </dd>
                </div>
            </dl>

            <div class="mt-5 grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                <flux:button type="button" variant="outline" class="w-full justify-center whitespace-nowrap" wire:click="$set('confirmingInquiry', false)"
                    wire:loading.attr="disabled" wire:target="submitInquiry">
                    {{ __('Modifier') }}
                </flux:button>
                <flux:button type="button" variant="primary" icon="paper-airplane" class="w-full justify-center whitespace-nowrap" wire:click="submitInquiry"
                    wire:loading.attr="disabled" wire:target="submitInquiry">
                    <span wire:loading.remove wire:target="submitInquiry">{{ __('Confirmer et envoyer') }}</span>
                    <span wire:loading wire:target="submitInquiry">{{ __('Envoi en cours…') }}</span>
                </flux:button>
            </div>

            <p class="mt-3.5 text-[11px] text-[#7c948b] dark:text-[#6f867d]">{{ __('Aucun engagement financier · Réponse sous 24 h ouvrées.') }}</p>
        </div>
    </flux:modal>

    <flux:modal :closable="false" :dismissible="false" :escapable="false" wire:model.self="showSubmissionConfirmation" class="gd-work-with-us__success-modal w-full max-w-md !p-0">
        <div class="p-6 text-center sm:p-7">
            <div class="mx-auto grid size-12 place-items-center rounded-2xl bg-emerald-500/12 text-emerald-700 ring-1 ring-emerald-600/20 dark:bg-emerald-400/15 dark:text-emerald-300 dark:ring-emerald-400/25">
                <flux:icon.check class="size-6" aria-hidden="true" />
            </div>

            <p class="mt-4 font-mono text-[10px] font-semibold uppercase tracking-[0.18em] text-emerald-700 dark:text-emerald-400">{{ __('Dossier enregistré') }}</p>
            <h2 class="mt-1 text-xl font-semibold tracking-tight text-[#0b1f1a] dark:text-white">{{ __('Demande prête') }}</h2>
            <p class="mx-auto mt-1.5 max-w-sm text-[13px] leading-5 text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Votre demande a bien été enregistrée. Conservez cette référence pour le suivi de votre dossier.') }}</p>

            <div class="mt-4 inline-flex items-center gap-2 rounded-full border border-emerald-600/20 bg-emerald-500/[0.07] px-3.5 py-1.5 text-xs dark:border-emerald-400/20 dark:bg-emerald-400/10">
                <span class="text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Référence') }}</span>
                <strong class="font-mono font-semibold text-emerald-800 dark:text-emerald-300">{{ $submittedReference }}</strong>
            </div>

            <dl class="mt-5 divide-y divide-emerald-950/[0.06] overflow-hidden rounded-xl border border-emerald-950/[0.08] bg-[#f7faf8] text-left text-[13px] dark:divide-white/[0.07] dark:border-white/[0.09] dark:bg-white/[0.03]">
                <div class="flex items-start justify-between gap-4 px-4 py-3">
                    <dt class="shrink-0 text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Mission') }}</dt>
                    <dd class="text-right font-semibold text-[#0b1f1a] dark:text-white">{{ $this->projectTypes[$projectType]['label'] ?? $projectType }}</dd>
                </div>
                <div class="flex items-start justify-between gap-4 px-4 py-3">
                    <dt class="shrink-0 text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Estimation') }}</dt>
                    <dd class="text-right font-mono font-semibold tabular-nums text-emerald-800 dark:text-emerald-300">
                        {{ number_format($this->estimate['min_usd'], 0, ',', ' ') }} – {{ number_format($this->estimate['max_usd'], 0, ',', ' ') }} USD
                    </dd>
                </div>
                <div class="flex items-start justify-between gap-4 px-4 py-3">
                    <dt class="shrink-0 text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Appel') }}</dt>
                    <dd class="text-right font-medium text-[#0b1f1a] dark:text-[#eaf5f1]">
                        <span>{{ \Illuminate\Support\Carbon::parse($appointmentDate)->locale(app()->getLocale())->translatedFormat('D j M') }} · {{ $appointmentSlot }}</span>
                        <span class="block text-[11.5px] font-normal text-[#5c7d71] dark:text-[#8ea99e]">{{ $channelLabel ?? '' }}</span>
                    </dd>
                </div>
            </dl>

            <flux:button type="button" variant="primary" class="mt-5 w-full justify-center" wire:click="closeSubmissionConfirmation">
                {{ __('Fermer') }}
            </flux:button>
        </div>
    </flux:modal>
</section>
