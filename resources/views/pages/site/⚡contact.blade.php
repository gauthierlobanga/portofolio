<?php

use App\Actions\Analytics\TrackPortfolioEvent;
use App\Models\Contact;
use App\Models\User;
use App\Notifications\ContactReceived;
use App\Settings\SettingApp;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Validate;
use Livewire\Component;

new #[Layout('layouts::main')] class extends Component
{
    #[Validate('required|string|min:2|max:255', as: 'nom complet')]
    public string $nomComplet = '';

    public string $nom = '';

    public string $prenom = '';

    #[Validate('required|email')]
    public string $email = '';

    #[Locked]
    public string $contactEmail = '';

    #[Validate('nullable|string|min:9')]
    public string $telephone = '';

    #[Validate('required|string|in:general,commercial,technique,support,reclamation')]
    public string $categorie = 'commercial';

    #[Validate('required|string|in:Demande de devis,Question générale,Formation,Support technique,Autre')]
    public string $sujet = 'Demande de devis';

    #[Validate('required|string|min:10|max:5000')]
    public string $message = '';

    public bool $sent = false;

    public bool $emailDeliveryFailed = false;

    public string $appName = 'GauDev';

    public ?string $logoUrl = null;

    public array $socialLinks = [];

    public ?string $phone = null;

    public ?string $secondaryEmail = null;

    public array $addresses = [];

    #[Locked]
    public string $ticketReference = '';

    #[Locked]
    public bool $supportMode = false;

    public string $ticketNumber = '';

    public string $ticketEmail = '';

    public string $ticketLookupMessage = '';

    public bool $ticketLookupSucceeded = false;

    /** @var array{reference: string, status: string, status_label: string, step: int, created_at: string, answered_at: ?string}|null */
    public ?array $ticketLookupDetails = null;

    public function mount(bool $support = false): void
    {
        $this->supportMode = $support || request()->routeIs('support');

        if ($this->supportMode) {
            $this->sujet = 'Support technique';
            $this->categorie = 'technique';
        }
    }

    public function rendering(View $view): void
    {
        $view->title($this->supportMode ? 'Support' : 'Contact');
        $view->layoutData([
            'seoDescription' => $this->supportMode
                ? 'Ouvrez une demande de support et contactez l’équipe GauDev.'
                : 'Contactez GauDev pour un projet, une formation ou une question.',
            'seoType' => 'website',
        ]);
    }

    public function boot(SettingApp $appSettings): void
    {
        $this->appName = $appSettings->name;
        $this->logoUrl = $appSettings->logoUrl();
        $this->socialLinks = $this->buildSocialLinks($appSettings);
        $this->phone = $appSettings->phone;
        $this->contactEmail = $appSettings->email; // ← modifié
        $this->secondaryEmail = $appSettings->secondary_email;
        $this->addresses = $appSettings->addresses ?? [];
    }

    protected function buildSocialLinks(SettingApp $settings): array
    {
        $links = [];
        if ($settings->github_url) {
            $links['github'] = $settings->github_url;
        }
        if ($settings->facebook_url) {
            $links['facebook'] = $settings->facebook_url;
        }
        if ($settings->x_url) {
            $links['x'] = $settings->x_url;
        }
        if ($settings->linkedin_url) {
            $links['linkedin'] = $settings->linkedin_url;
        }
        if ($settings->instagram_url) {
            $links['instagram'] = $settings->instagram_url;
        }
        if ($settings->youtube_url) {
            $links['youtube'] = $settings->youtube_url;
        }

        return $links;
    }

    public function with(SettingApp $settings): array
    {
        return [
            'settings' => $settings,
            'addresses' => $settings->addresses ?? [],
        ];
    }

    /**
     * Messages de validation personnalisés
     */
    public function messages(): array
    {
        return [
            'nomComplet.required' => 'Le nom complet est obligatoire.',
            'nomComplet.string' => 'Le nom complet doit être une chaîne de caractères.',
            'nomComplet.min' => 'Le nom complet doit contenir au moins 2 caractères.',

            'email.required' => 'L\'adresse email est obligatoire.',
            'email.email' => 'Veuillez saisir une adresse email valide.',

            'telephone.string' => 'Le numéro de téléphone doit être une chaîne de caractères.',
            'telephone.min' => 'Le numéro de téléphone doit contenir au moins 9 caractères.',

            'categorie.required' => 'Veuillez sélectionner une catégorie.',
            'categorie.in' => 'La catégorie sélectionnée n\'est pas valide.',

            'sujet.required' => 'Veuillez sélectionner un sujet.',
            'sujet.in' => 'Le sujet sélectionné n’est pas valide.',

            'message.required' => 'Le message est obligatoire.',
            'message.string' => 'Le message doit être une chaîne de caractères.',
            'message.min' => 'Le message doit contenir au moins 10 caractères.',
            'message.max' => 'Le message ne peut pas dépasser 5000 caractères.',
        ];
    }

    public function submit(TrackPortfolioEvent $trackPortfolioEvent): void
    {
        $this->emailDeliveryFailed = false;
        $this->nomComplet = preg_replace('/\s+/u', ' ', trim($this->nomComplet)) ?? '';
        $this->categorie = $this->categoryForSubject($this->sujet, $this->supportMode);
        $this->validate();

        $nameParts = preg_split('/\s+/u', trim($this->nomComplet), 2, PREG_SPLIT_NO_EMPTY) ?: [];
        $this->prenom = count($nameParts) > 1 ? $nameParts[0] : '';
        $this->nom = count($nameParts) > 1 ? $nameParts[1] : ($nameParts[0] ?? '');

        $contact = Contact::create([
            'nom' => $this->nom,
            'prenom' => $this->prenom,
            'email' => $this->email,
            'telephone' => $this->telephone,
            'categorie' => $this->categorie,
            'sujet' => $this->sujet,
            'message' => $this->message,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        $this->ticketReference = (string) $contact->getKey();

        $trackPortfolioEvent('contact_submitted');

        $admins = collect();

        try {
            $admins = User::query()
                ->whereHas('roles', fn ($query) => $query->whereIn('name', ['super_admin', 'admin', 'Manager']))
                ->get();

            Notification::send($admins, new ContactReceived($contact, ownerAlert: true));
            Auth::user()?->notify(new ContactReceived($contact));
        } catch (\Throwable $exception) {
            \Illuminate\Support\Facades\Log::error('Erreur lors de la notification du formulaire de contact : '.$exception->getMessage());
        }

        $settings = app(SettingApp::class);
        $recipients = collect([
            $settings->email,
            $settings->secondary_email,
            config('mail.from.address'),
        ])
            ->merge($admins->pluck('email'))
            ->filter(fn (?string $address): bool => filled($address) && filter_var($address, FILTER_VALIDATE_EMAIL) !== false)
            ->unique(fn (string $address): string => mb_strtolower($address))
            ->values()
            ->all();

        $this->emailDeliveryFailed = $recipients === [];

        foreach ($recipients as $recipient) {
            try {
                Mail::to($recipient)->queue(new \App\Mail\ContactFormSubmitted($contact));
            } catch (\Throwable $exception) {
                $this->emailDeliveryFailed = true;
                Log::error('Le message de contact a été enregistré, mais un e-mail administrateur n’a pas été expédié.', [
                    'contact_id' => $contact->getKey(),
                    'exception' => $exception::class,
                ]);
            }
        }

        try {
            if ($settings->contact_auto_reply_enabled) {
                Mail::to($contact->email)->queue(new \App\Mail\ContactAutoReply(
                    $contact,
                    $settings->contact_auto_reply_message,
                ));
            }
        } catch (\Throwable $exception) {
            $this->emailDeliveryFailed = true;
            Log::warning('La confirmation e-mail du formulaire de contact n’a pas été expédiée.', [
                'contact_id' => $contact->getKey(),
                'exception' => $exception::class,
            ]);
        }

        $this->reset(['nomComplet', 'nom', 'prenom', 'email', 'telephone', 'categorie', 'sujet', 'message']);
        $this->sent = true;
    }

    public function updatedSujet(string $value): void
    {
        $this->categorie = $this->categoryForSubject($value, $this->supportMode);
    }

    public function selectSupportSubject(string $subject): void
    {
        abort_unless($this->supportMode, 404);
        abort_unless(in_array($subject, ['Demande de devis', 'Question générale', 'Formation', 'Support technique', 'Autre'], true), 422);

        $this->sujet = $subject;
        $this->categorie = $this->categoryForSubject($subject, true);
    }

    public function lookupTicket(): void
    {
        abort_unless($this->supportMode, 404);

        $this->ticketNumber = ltrim(trim($this->ticketNumber), '#');
        $validated = $this->validate([
            'ticketNumber' => ['required', 'uuid'],
            'ticketEmail' => ['required', 'email', 'max:255'],
        ], [], [
            'ticketNumber' => 'numéro de ticket',
            'ticketEmail' => 'adresse e-mail',
        ]);

        $rateLimitKey = 'support-ticket-lookup:'.hash('sha256', (string) request()->ip());

        if (RateLimiter::tooManyAttempts($rateLimitKey, 5)) {
            $this->ticketLookupSucceeded = false;
            $this->ticketLookupMessage = 'Trop de tentatives. Réessayez dans une minute.';

            return;
        }

        RateLimiter::increment($rateLimitKey, 60);

        $contact = Contact::query()
            ->whereKey($validated['ticketNumber'])
            ->whereRaw('LOWER(email) = ?', [mb_strtolower($validated['ticketEmail'])])
            ->first();

        if (! $contact instanceof Contact || $contact->status === Contact::STATUS_SPAM) {
            $this->ticketLookupSucceeded = false;
            $this->ticketLookupDetails = null;
            $this->ticketLookupMessage = 'Aucune demande correspondante. Vérifiez la référence et l’adresse e-mail.';
            $this->reset(['ticketNumber', 'ticketEmail']);

            return;
        }

        $this->ticketLookupSucceeded = true;
        $this->ticketLookupMessage = match ($contact->status) {
            Contact::STATUS_LU => 'Votre demande a été prise en charge. L’équipe vous répondra par e-mail.',
            Contact::STATUS_REPONDU => 'Une réponse a été envoyée à l’adresse e-mail associée à cette demande.',
            Contact::STATUS_ARCHIVE => 'Cette demande est clôturée.',
            default => 'Votre demande a été enregistrée. L’équipe vous recontactera par e-mail.',
        };
        $this->ticketLookupDetails = [
            'reference' => strtoupper(substr((string) $contact->getKey(), 0, 8)),
            'status' => (string) $contact->status,
            'status_label' => match ($contact->status) {
                Contact::STATUS_LU => __('En cours d’examen'),
                Contact::STATUS_REPONDU => __('Réponse envoyée'),
                Contact::STATUS_ARCHIVE => __('Clôturée'),
                default => __('Enregistrée'),
            },
            'step' => match ($contact->status) {
                Contact::STATUS_LU => 2,
                Contact::STATUS_REPONDU, Contact::STATUS_ARCHIVE => 3,
                default => 1,
            },
            'created_at' => $contact->created_at?->translatedFormat('d M Y · H:i') ?? '',
            'answered_at' => $contact->repondu_at?->translatedFormat('d M Y · H:i'),
        ];

        $this->reset(['ticketNumber', 'ticketEmail']);
    }

    private function categoryForSubject(string $subject, bool $supportMode = false): string
    {
        if ($supportMode) {
            return match ($subject) {
                'Support technique' => 'technique',
                default => 'support',
            };
        }

        return match ($subject) {
            'Demande de devis' => 'commercial',
            'Support technique' => 'technique',
            default => 'general',
        };
    }

    public function getCategoryIcon(string $category): string
    {
        return match ($category) {
            'general' => '',
            'commercial' => '',
            'technique' => '',
            'support' => '',
            'reclamation' => '',
            default => '',
        };
    }
};
?>

<div class="bg-[#f7faf8] text-[#11221b] antialiased dark:bg-[#060f0c] dark:text-[#eaf3ef]">
    {{-- ==================== HERO ==================== --}}
    <section class="relative isolate overflow-hidden border-b border-[#dde7e1] bg-white/70 dark:border-white/[0.06] dark:bg-[#07110e]">
        {{-- Fine architectural grid & soft ambient wash --}}
        <div aria-hidden="true" class="pointer-events-none absolute inset-0">
            <div class="absolute inset-0 bg-[linear-gradient(to_right,rgba(16,55,39,.035)_1px,transparent_1px),linear-gradient(to_bottom,rgba(16,55,39,.035)_1px,transparent_1px)] bg-[size:48px_48px] [mask-image:radial-gradient(ellipse_78%_75%_at_50%_0%,#000_35%,transparent_100%)] dark:bg-[linear-gradient(to_right,rgba(167,243,208,.04)_1px,transparent_1px),linear-gradient(to_bottom,rgba(167,243,208,.04)_1px,transparent_1px)]"></div>
            <div class="absolute -left-24 -top-28 h-[26rem] w-[38rem] rounded-full bg-emerald-400/[0.07] blur-3xl dark:bg-emerald-500/[0.09]"></div>
            <div class="absolute -right-24 top-8 h-[20rem] w-[28rem] rounded-full bg-teal-300/[0.06] blur-3xl dark:bg-emerald-400/[0.05]"></div>
        </div>

        <div class="relative z-10 mx-auto max-w-7xl px-5 pb-14 pt-8 sm:px-8 sm:pb-16 sm:pt-10 lg:px-12 lg:pb-20 lg:pt-12">
            {{-- Breadcrumb --}}
            <nav aria-label="{{ __('Fil d’Ariane') }}" class="mb-9 flex items-center gap-2.5 text-[13px] text-[#647a70] sm:mb-12 dark:text-[#8ea59b]">
                <a href="{{ route('home') }}" wire:navigate class="transition-colors hover:text-emerald-700 dark:hover:text-emerald-300">{{ __('Accueil') }}</a>
                <span aria-hidden="true" class="text-[#b6c8be] dark:text-white/20">/</span>
                <span aria-current="page" class="font-medium text-[#11221b] dark:text-white/90">{{ $supportMode ? __('Support') : __('Contact') }}</span>
            </nav>

            <div class="grid items-end gap-10 lg:grid-cols-12 lg:gap-14">
                {{-- Left editorial intro --}}
                <div class="max-w-2xl lg:col-span-7" @if (! $supportMode) x-data="{ shown: false }" x-intersect.once="shown = true" @endif>
                    @if ($supportMode)
                        <span class="inline-flex items-center gap-2 rounded-md border border-emerald-900/[0.09] bg-emerald-50/70 px-3 py-1 text-[11px] font-medium tracking-[0.08em] text-emerald-900 uppercase dark:border-emerald-400/20 dark:bg-emerald-400/[0.08] dark:text-emerald-200">
                            <flux:icon.lifebuoy class="size-3.5 text-emerald-700 dark:text-emerald-300" aria-hidden="true" />
                            {{ __('Centre d’assistance GauDev') }}
                        </span>
                        <h1 class="site-public-hero-title mt-5 text-balance font-semibold tracking-[-0.03em] text-[#0c1c16] dark:text-white">
                            {{ __('Un souci ?') }} <span class="text-emerald-700 dark:text-emerald-400">{{ __('On avance ensemble.') }}</span>
                        </h1>
                        <p class="site-public-hero-subtitle mt-4 max-w-xl leading-relaxed text-[#576e64] dark:text-[#9eb5ab]">
                            {{ __('Décrivez votre demande et notre équipe vous guidera. Gardez votre numéro de ticket pour retrouver facilement son avancement.') }}
                        </p>
                        <div class="mt-6 flex flex-wrap gap-2" aria-label="{{ __('Sujets pris en charge') }}">
                            @foreach ([__('Compte'), __('Formations'), __('Paiements'), __('Problème technique')] as $topicIndex => $supportTopic)
                                <span wire:key="support-topic-{{ $topicIndex }}" class="inline-flex items-center gap-2 rounded-md border border-[#dce6e0] bg-white/80 px-3 py-1 text-xs font-medium text-[#3c544a] dark:border-white/[0.09] dark:bg-white/[0.03] dark:text-[#b9ccc4]">
                                    <span class="size-1.5 rounded-full bg-emerald-500/80" aria-hidden="true"></span>
                                    {{ $supportTopic }}
                                </span>
                            @endforeach
                        </div>
                    @else
                        <div class="inline-flex items-center gap-2.5 rounded-md border border-emerald-900/[0.09] bg-emerald-50/75 px-3 py-1 text-[11px] font-medium tracking-[0.1em] text-emerald-900 uppercase dark:border-emerald-400/20 dark:bg-emerald-400/[0.08] dark:text-emerald-200">
                            <span class="size-1.5 rounded-full bg-emerald-600 dark:bg-emerald-400" aria-hidden="true"></span>
                            {{ $settings->contact_hero_badge ?: __('Contact') }}
                        </div>

                        @if ($settings->contact_hero_title)
                            <h1 class="site-public-hero-title mt-5 text-balance font-semibold tracking-[-0.03em] text-[#0c1c16] transition-all duration-500 dark:text-white"
                                :class="shown ? 'translate-y-0 opacity-100' : 'translate-y-3 opacity-0'">
                                {{ $settings->contact_hero_title }}
                            </h1>
                        @else
                            <h1 class="site-public-hero-title mt-5 text-balance font-semibold tracking-[-0.03em] text-[#0c1c16] transition-all duration-500 dark:text-white"
                                :class="shown ? 'translate-y-0 opacity-100' : 'translate-y-3 opacity-0'">
                                {{ __('Parlons de') }} <span class="text-emerald-700 dark:text-emerald-400">{{ __('votre projet.') }}</span>
                            </h1>
                        @endif

                        <p class="site-public-hero-subtitle mt-4 max-w-xl leading-relaxed text-[#576e64] transition-all delay-75 duration-500 dark:text-[#9eb5ab]"
                            :class="shown ? 'translate-y-0 opacity-100' : 'translate-y-3 opacity-0'">
                            {{ $settings->contact_hero_subtitle ?: 'Un projet web, une question sur les formations GauDev ou besoin d’un accompagnement ? Présentez votre objectif ; nous vous répondrons avec les prochaines étapes.' }}
                        </p>

                        <div class="mt-7 flex flex-wrap items-center gap-4 transition-all delay-150 duration-500"
                            :class="shown ? 'translate-y-0 opacity-100' : 'translate-y-3 opacity-0'">
                            <a href="#support-request-form"
                                class="inline-flex min-h-11 items-center justify-center gap-2 rounded-md bg-emerald-700 px-5 py-2.5 text-sm font-medium text-white transition-colors duration-200 hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 motion-reduce:transition-none dark:bg-emerald-400 dark:text-[#06140f] dark:hover:bg-emerald-300 dark:focus-visible:ring-offset-[#07110e]">
                                {{ __('Écrire un message') }}
                                <flux:icon.arrow-down class="size-4" aria-hidden="true" />
                            </a>
                            <span class="inline-flex items-center gap-2 text-xs font-medium text-[#5f766c] dark:text-[#8ea59b]">
                                <span class="relative flex size-2" aria-hidden="true">
                                    <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-50 motion-reduce:animate-none"></span>
                                    <span class="relative inline-flex size-2 rounded-full bg-emerald-500"></span>
                                </span>
                                {{ __('Réponse par e-mail sous 24–48 h ouvrées') }}
                            </span>
                        </div>
                    @endif
                </div>

                {{-- Right subtle process rail --}}
                <aside class="lg:col-span-5">
                    <div class="rounded-lg border border-[#dde7e1] bg-[#f8fbf9]/90 p-5 sm:p-6 dark:border-white/[0.07] dark:bg-white/[0.025]">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p class="text-[11px] font-medium tracking-[0.12em] text-emerald-800 uppercase dark:text-emerald-300">
                                    {{ $supportMode ? __('Un accompagnement simple') : __('Espace contact') }}
                                </p>
                                <h2 class="mt-1 text-base font-semibold tracking-[-0.015em] text-[#0f211a] dark:text-white">
                                    {{ $supportMode ? __('Votre demande, suivie de bout en bout') : __('Un premier échange, simplement') }}
                                </h2>
                            </div>
                            <span class="grid size-9 shrink-0 place-items-center rounded-md border border-emerald-900/[0.08] bg-white text-emerald-700 dark:border-white/[0.08] dark:bg-white/[0.04] dark:text-emerald-300" aria-hidden="true">
                                @if ($supportMode)
                                    <flux:icon.chat-bubble-left-right class="size-4" />
                                @else
                                    <flux:icon.sparkles class="size-4" />
                                @endif
                            </span>
                        </div>

                        <ol class="mt-5 divide-y divide-[#e3ece7] border-t border-[#e3ece7] dark:divide-white/[0.06] dark:border-white/[0.06]">
                            @php
                                $heroSteps = $supportMode
                                    ? [
                                        __('Décrivez le problème et les étapes déjà essayées.'),
                                        __('Recevez une référence unique pour retrouver votre ticket.'),
                                        __('Consultez son avancement directement depuis cette page.'),
                                    ]
                                    : [
                                        __('Choisissez le sujet qui correspond à votre besoin.'),
                                        __('Décrivez le contexte et le résultat souhaité.'),
                                        __('Nous vous répondons par e-mail avec la suite à donner.'),
                                    ];
                            @endphp
                            @foreach ($heroSteps as $stepIndex => $stepText)
                                <li wire:key="hero-step-{{ $stepIndex }}" class="flex items-start gap-3.5 py-3 first:pt-3.5 last:pb-0">
                                    <span class="mt-0.5 font-mono text-[11px] font-medium tabular-nums text-emerald-700/90 dark:text-emerald-300/90">
                                        {{ str_pad((string) ($stepIndex + 1), 2, '0', STR_PAD_LEFT) }}
                                    </span>
                                    <span class="text-[13.5px] leading-relaxed text-[#4f665c] dark:text-[#a2b9af]">{{ $stepText }}</span>
                                </li>
                            @endforeach
                        </ol>

                        @if ($supportMode)
                            <a href="#support-request-form"
                                class="mt-5 inline-flex min-h-10 w-full items-center justify-center gap-2 rounded-md bg-emerald-700 px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:bg-emerald-400 dark:text-[#06140f] dark:hover:bg-emerald-300 dark:focus-visible:ring-offset-[#07110e]">
                                <flux:icon.ticket class="size-4" aria-hidden="true" />
                                {{ __('Ouvrir un ticket') }}
                                <flux:icon.arrow-down class="size-3.5" aria-hidden="true" />
                            </a>
                        @endif
                    </div>
                </aside>
            </div>
        </div>
    </section>

    @if ($supportMode)
        <x-help-tabs active="support" />
    @endif

    {{-- ==================== MAIN CONTENT ==================== --}}
    <section class="relative z-0 mx-auto max-w-7xl px-5 py-12 sm:px-8 sm:py-16 lg:px-12 lg:py-20">
        <div class="grid grid-cols-1 items-start gap-8 lg:grid-cols-[minmax(0,1.6fr)_minmax(19rem,1fr)] lg:gap-10">

            {{-- FORMULAIRE --}}
            <div id="support-request-form"
                class="scroll-mt-24 overflow-hidden rounded-lg border border-[#dce6e0] bg-white p-6 sm:p-8 lg:p-10 dark:border-white/[0.08] dark:bg-[#0b1612]">

                <div class="mb-8 border-b border-[#e6eee9] pb-6 dark:border-white/[0.07]">
                    <p class="text-[11px] font-medium tracking-[0.12em] text-emerald-800 uppercase dark:text-emerald-300">
                        {{ $supportMode ? __('Nouvelle demande') : __('Formulaire') }}
                    </p>
                    <h2 class="mt-2 text-2xl font-semibold tracking-[-0.025em] text-[#0c1c16] sm:text-[1.75rem] dark:text-white">
                        {{ $supportMode ? __('Ouvrir un ticket') : ($settings->contact_form_heading ?: __('Envoyez-moi un message')) }}
                    </h2>
                    <p class="mt-2 max-w-xl text-sm leading-relaxed text-[#5c7369] dark:text-[#98afa5]">
                        {{ $supportMode ? __('Plus votre demande est précise, plus notre réponse sera utile.') : ($settings->contact_form_description ?: __('Remplissez le formulaire ci-dessous, nous vous répondrons dans les plus brefs délais.')) }}
                    </p>
                </div>

                {{-- État succès --}}
                @if ($sent)
                    <div wire:key="success-message" wire:transition class="flex flex-col items-center justify-center py-10 text-center sm:py-14">
                        <div class="grid size-16 place-items-center rounded-full border border-emerald-200/80 bg-emerald-50 text-emerald-700 ring-8 ring-emerald-500/[0.06] dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-300 dark:ring-emerald-400/[0.05]">
                            <flux:icon.check class="size-8" aria-hidden="true" />
                        </div>
                        <h3 class="mt-6 text-2xl font-semibold tracking-[-0.02em] text-[#0c1c16] dark:text-white">
                            {{ $supportMode ? 'Demande enregistrée' : ($emailDeliveryFailed ? 'Message enregistré' : 'Message reçu !') }}
                        </h3>
                        @if ($emailDeliveryFailed)
                            <p class="mt-2.5 max-w-lg text-sm leading-relaxed text-[#5c7369] dark:text-[#98afa5]">
                                {{ __('Votre message a bien été sauvegardé. L’envoi d’un ou plusieurs courriels de notification a échoué ; réessayez plus tard ou contactez-nous directement par e-mail.') }}
                            </p>
                        @else
                            <p class="mt-2.5 max-w-md text-sm leading-relaxed text-[#5c7369] dark:text-[#98afa5]">
                                {{ $supportMode ? 'Votre demande a bien été transmise à notre équipe.' : 'Votre message est enregistré. L’envoi des notifications e-mail est en cours.' }}
                            </p>
                        @endif

                        @if ($supportMode && filled($ticketReference))
                            <div x-data="{ copied: false }" class="mt-5 inline-flex max-w-full items-center gap-2 rounded-md border border-[#dce6e0] bg-[#f7faf8] px-3.5 py-2 dark:border-white/[0.08] dark:bg-white/[0.03]">
                                <span class="truncate font-mono text-xs text-[#314a40] dark:text-[#c7d9d1]">
                                    Référence : #{{ $ticketReference }}
                                </span>
                                <button type="button"
                                    x-on:click="navigator.clipboard?.writeText('{{ $ticketReference }}'); copied = true; setTimeout(() => copied = false, 1800)"
                                    class="inline-flex shrink-0 items-center gap-1 rounded-md px-2 py-1 text-[11px] font-medium text-emerald-700 transition hover:bg-emerald-500/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:text-emerald-300"
                                    :aria-label="copied ? '{{ __('Référence copiée') }}' : '{{ __('Copier la référence') }}'">
                                    <span x-show="!copied">{{ __('Copier') }}</span>
                                    <span x-show="copied" x-cloak>{{ __('Copié') }}</span>
                                </button>
                            </div>
                        @endif

                        <button type="button" wire:click="$set('sent', false)"
                            class="mt-8 inline-flex min-h-10 items-center justify-center gap-2 rounded-md border border-[#d6e2db] bg-white px-5 py-2 text-sm font-medium text-[#1b3128] transition-colors hover:border-emerald-600/40 hover:bg-[#f4f9f6] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:border-white/[0.12] dark:bg-white/[0.03] dark:text-white dark:hover:border-emerald-400/40 dark:hover:bg-white/[0.06]">
                            <flux:icon.arrow-uturn-left class="size-4 text-emerald-700 dark:text-emerald-300" aria-hidden="true" />
                            {{ __('Envoyer un autre message') }}
                        </button>
                    </div>
                @else
                    {{-- Formulaire actif --}}
                    <form wire:key="contact-form" wire:submit="submit" novalidate class="space-y-6">
                        @if ($errors->hasAny(['nomComplet', 'email', 'telephone', 'sujet', 'categorie', 'message']))
                            <div role="alert" class="flex items-start gap-3 rounded-md border border-rose-200/80 bg-rose-50/60 p-3.5 text-sm text-rose-950 dark:border-rose-400/20 dark:bg-rose-400/[0.06] dark:text-rose-100">
                                <flux:icon.exclamation-triangle class="mt-0.5 size-4 shrink-0 text-rose-600 dark:text-rose-400" aria-hidden="true" />
                                <div class="min-w-0">
                                    <p class="font-medium">{{ __('Vérifiez les champs du formulaire') }}</p>
                                    <p class="mt-0.5 text-rose-900/75 dark:text-rose-100/75">{{ $errors->first() }}</p>
                                </div>
                            </div>
                        @endif

                        {{-- Sélecteur de sujet --}}
                        @if ($supportMode)
                            <fieldset>
                                <legend class="mb-3 text-sm font-medium text-[#142820] dark:text-[#e1ece7]">{{ __('Type de demande') }}</legend>
                                <div class="grid gap-2.5 sm:grid-cols-2">
                                    @php
                                        $supportOptions = [
                                            ['label' => __('Problème technique'), 'subject' => 'Support technique', 'icon' => 'wrench-screwdriver'],
                                            ['label' => __('Accès à une formation'), 'subject' => 'Formation', 'icon' => 'academic-cap'],
                                            ['label' => __('Paiement et facturation'), 'subject' => 'Demande de devis', 'icon' => 'credit-card'],
                                            ['label' => __('Évaluation ou correction'), 'subject' => 'Question générale', 'icon' => 'clipboard-document-check'],
                                            ['label' => __('Autre demande'), 'subject' => 'Autre', 'icon' => 'chat-bubble-oval-left-ellipsis'],
                                        ];
                                    @endphp
                                    @foreach ($supportOptions as $option)
                                        @php $isSelected = $sujet === $option['subject']; @endphp
                                        <button wire:key="support-subject-{{ \Illuminate\Support\Str::slug($option['subject']) }}"
                                            type="button"
                                            wire:click="selectSupportSubject('{{ $option['subject'] }}')"
                                            aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
                                            @class([
                                                'group flex min-h-14 items-center gap-3 rounded-lg border px-3.5 py-3 text-left text-sm font-medium transition-colors duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600/50 motion-reduce:transition-none',
                                                'border-emerald-700/45 bg-emerald-50 text-emerald-900 dark:border-emerald-300/30 dark:bg-emerald-300/[0.10] dark:text-emerald-100' => $isSelected,
                                                'border-[#dde7e1] bg-[#fafcfb] text-[#3a5248] hover:border-emerald-600/35 hover:bg-emerald-50/35 dark:border-white/[0.08] dark:bg-white/[0.02] dark:text-[#b7cac2] dark:hover:border-emerald-400/30 dark:hover:bg-white/[0.04]' => ! $isSelected,
                                            ])>
                                            <span @class([
                                                'grid size-9 shrink-0 place-items-center rounded-md border transition-colors',
                                                'border-emerald-600/20 bg-white text-emerald-700 dark:border-emerald-400/20 dark:bg-emerald-400/15 dark:text-emerald-300' => $isSelected,
                                                'border-[#e1ebe5] bg-white text-[#647a70] group-hover:text-emerald-700 dark:border-white/[0.07] dark:bg-white/[0.04] dark:text-[#8fa69c] dark:group-hover:text-emerald-300' => ! $isSelected,
                                            ]) aria-hidden="true">
                                                <flux:icon :name="$option['icon']" class="size-4" />
                                            </span>
                                            <span class="min-w-0 flex-1">{{ $option['label'] }}</span>
                                            @if ($isSelected)
                                                <flux:icon.check-circle class="size-4 shrink-0 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
                                            @endif
                                        </button>
                                    @endforeach
                                </div>
                            </fieldset>
                        @else
                            <fieldset aria-describedby="contact-subject-error" @if ($errors->has('sujet')) aria-invalid="true" @endif>
                                <legend class="mb-3 flex items-center justify-between gap-3 text-sm font-medium text-[#142820] dark:text-[#e1ece7]">
                                    <span>{{ __('Objet de votre message') }}</span>
                                    <span wire:loading wire:target="sujet" aria-live="polite" class="text-xs font-normal text-[#6b8278] dark:text-[#8fa69c]">{{ __('Mise à jour…') }}</span>
                                </legend>
                                @php
                                    $subjectOptions = [
                                        ['label' => __('Demande de devis'), 'value' => 'Demande de devis', 'icon' => 'credit-card'],
                                        ['label' => __('Question générale'), 'value' => 'Question générale', 'icon' => 'question-mark-circle'],
                                        ['label' => __('Formation'), 'value' => 'Formation', 'icon' => 'academic-cap'],
                                        ['label' => __('Support technique'), 'value' => 'Support technique', 'icon' => 'wrench-screwdriver'],
                                        ['label' => __('Autre'), 'value' => 'Autre', 'icon' => 'chat-bubble-oval-left-ellipsis'],
                                    ];
                                @endphp
                                <div class="grid grid-cols-1 gap-2 min-[420px]:grid-cols-2 sm:grid-cols-3">
                                    @foreach ($subjectOptions as $subjectOption)
                                        <label wire:key="contact-subject-{{ \Illuminate\Support\Str::slug($subjectOption['value']) }}" class="group block cursor-pointer">
                                            <input type="radio"
                                                name="contact-subject"
                                                value="{{ $subjectOption['value'] }}"
                                                wire:model.live="sujet"
                                                @checked($sujet === $subjectOption['value'])
                                                class="peer sr-only"
                                                aria-describedby="contact-subject-error">
                                            <span class="flex min-h-12 items-center gap-2.5 rounded-md border border-[#dbe5df] bg-[#fbfcfb] px-3 py-2 text-[13px] font-medium text-[#41594f] transition-colors duration-150 group-hover:border-emerald-600/40 group-hover:bg-emerald-50/50 peer-focus-visible:ring-2 peer-focus-visible:ring-emerald-600/50 peer-checked:border-emerald-700/45 peer-checked:bg-emerald-50/70 peer-checked:text-emerald-950 motion-reduce:transition-none dark:border-white/[0.09] dark:bg-white/[0.025] dark:text-[#b2c6bd] dark:group-hover:border-emerald-400/35 dark:group-hover:bg-white/[0.04] dark:peer-checked:border-emerald-300/30 dark:peer-checked:bg-emerald-300/[0.10] dark:peer-checked:text-emerald-100">
                                                <span class="grid size-8 shrink-0 place-items-center rounded-md border border-[#e5ece8] bg-white/80 text-current dark:border-white/[0.07] dark:bg-white/[0.04]">
                                                    <flux:icon :name="$subjectOption['icon']" class="size-4" aria-hidden="true" />
                                                </span>
                                                <span class="min-w-0 flex-1 text-left leading-snug">{{ $subjectOption['label'] }}</span>
                                                <span class="grid size-4 shrink-0 place-items-center text-emerald-700 opacity-0 transition-opacity group-has-[:checked]:opacity-100 motion-reduce:transition-none dark:text-emerald-300" aria-hidden="true">
                                                    <flux:icon.check-circle class="size-4" />
                                                </span>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                                <div id="contact-subject-error" aria-live="polite" class="mt-2">
                                    <flux:error name="sujet" />
                                </div>
                            </fieldset>
                        @endif

                        {{-- Coordonnées --}}
                        <div class="grid gap-5 sm:grid-cols-2">
                            <flux:input wire:model.live.debounce.300ms="nomComplet"
                                autocomplete="name"
                                label="{{ __('Nom complet') }}"
                                placeholder="{{ __('Ex. Jean Mbuyi') }}" />

                            <flux:input type="email"
                                wire:model.live.debounce.300ms="email"
                                autocomplete="email"
                                label="{{ __('Adresse e-mail') }}"
                                placeholder="vous@exemple.com" />
                        </div>

                        <div class="sm:max-w-[calc(50%-0.625rem)]">
                            <flux:input type="tel"
                                wire:model.live.debounce.300ms="telephone"
                                autocomplete="tel"
                                :label="__('Téléphone')"
                                :badge="__('Optionnel')"
                                placeholder="+243 ..." />
                        </div>

                        {{-- Message avec compteur discret --}}
                        <div x-data="{ get length() { return ($wire.message ?? '').length } }">
                            <div class="relative">
                                <flux:textarea wire:model.live.debounce.300ms="message"
                                    label="{{ __('Message') }}"
                                    rows="6"
                                    maxlength="5000"
                                    :placeholder="$supportMode ? __('Décrivez le problème : ce que vous essayez de faire, ce qui se passe et le message d’erreur éventuel.') : __('Présentez brièvement votre projet, vos objectifs, vos délais ou votre question…')" />
                            </div>
                            <div class="mt-2 flex items-center justify-between gap-3 text-xs text-[#698076] dark:text-[#869d93]">
                                <span x-show="length > 0 && length < 10" x-cloak class="text-amber-700 dark:text-amber-300">
                                    {{ __('Encore quelques caractères pour préciser votre demande.') }}
                                </span>
                                <span x-show="length === 0 || length >= 10">
                                    {{ __('Minimum 10 caractères.') }}
                                </span>
                                <span class="font-mono tabular-nums" x-text="length + ' / 5000'"></span>
                            </div>
                        </div>

                        {{-- Pied du formulaire --}}
                        <div class="flex flex-col-reverse items-start justify-between gap-4 border-t border-[#e6eee9] pt-6 sm:flex-row sm:items-center dark:border-white/[0.07]">
                            <p class="flex items-center gap-2 text-xs leading-5 text-[#62796f] dark:text-[#8ea59b]">
                                <flux:icon.lock-closed class="size-3.5 shrink-0 text-emerald-700/80 dark:text-emerald-400/80" aria-hidden="true" />
                                {{ $supportMode ? __('Vos coordonnées servent uniquement au traitement de votre demande.') : __('Vos informations restent strictement confidentielles.') }}
                            </p>

                            <button type="submit"
                                wire:loading.attr="disabled"
                                wire:target="submit"
                                class="inline-flex min-h-11 w-full shrink-0 items-center justify-center gap-2.5 rounded-md bg-emerald-700 px-6 py-2.5 text-sm font-medium text-white transition-colors duration-200 hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-65 motion-reduce:transition-none sm:w-auto dark:bg-emerald-400 dark:text-[#06140f] dark:hover:bg-emerald-300 dark:focus-visible:ring-offset-[#0b1612]">
                                <span wire:loading.remove wire:target="submit" class="inline-flex items-center gap-2">
                                    <span>{{ $supportMode ? __('Envoyer ma demande') : __('Envoyer le message') }}</span>
                                    <flux:icon.arrow-right class="size-4" aria-hidden="true" />
                                </span>
                                <span wire:loading.inline-flex wire:target="submit" class="items-center gap-2">
                                    <svg class="size-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                                        <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4Z"></path>
                                    </svg>
                                    <span>{{ __('Envoi en cours…') }}</span>
                                </span>
                            </button>
                        </div>
                    </form>
                @endif
            </div>

            {{-- SIDEBAR COORDONNÉES --}}
            <div class="space-y-5 lg:sticky lg:top-24">

                {{-- Contact direct --}}
                <div class="rounded-lg border border-[#dce6e0] bg-white p-6 dark:border-white/[0.08] dark:bg-[#0b1612]">
                    <p class="text-[11px] font-medium tracking-[0.12em] text-emerald-800 uppercase dark:text-emerald-300">
                        {{ $supportMode ? __('Nous contacter') : __('Contact direct') }}
                    </p>
                    <p class="mt-2 text-sm leading-relaxed text-[#5c7369] dark:text-[#98afa5]">
                        {{ __('Vous préférez un échange direct ? Écrivez-moi ou appelez-moi aux coordonnées ci-dessous.') }}
                    </p>

                    <div class="mt-5 divide-y divide-[#e6eee9] border-t border-[#e6eee9] dark:divide-white/[0.06] dark:border-white/[0.06]">
                        @if ($contactEmail)
                            <div x-data="{ copied: false }" class="flex items-center justify-between gap-2 py-3.5">
                                <a href="mailto:{{ $contactEmail }}" class="group flex min-w-0 items-center gap-3 text-sm font-medium text-[#162a22] transition hover:text-emerald-700 dark:text-[#e3eee9] dark:hover:text-emerald-300">
                                    <span class="grid size-9 shrink-0 place-items-center rounded-md border border-[#e0eae4] bg-[#f7faf8] text-emerald-700 transition group-hover:border-emerald-600/25 group-hover:bg-emerald-50 dark:border-white/[0.07] dark:bg-white/[0.03] dark:text-emerald-300" aria-hidden="true">
                                        <flux:icon.envelope class="size-4" />
                                    </span>
                                    <span class="truncate">{{ $contactEmail }}</span>
                                </a>
                                <button type="button"
                                    x-on:click="navigator.clipboard?.writeText(@js($contactEmail)); copied = true; setTimeout(() => copied = false, 1800)"
                                    class="grid size-8 shrink-0 place-items-center rounded-md text-[#6b8278] transition hover:bg-emerald-500/10 hover:text-emerald-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:text-[#889f95] dark:hover:text-emerald-300"
                                    :aria-label="copied ? '{{ __('E-mail copié') }}' : '{{ __('Copier l’adresse e-mail') }}'"
                                    :title="copied ? '{{ __('Copié') }}' : '{{ __('Copier') }}'">
                                    <flux:icon.clipboard-document x-show="!copied" class="size-4" aria-hidden="true" />
                                    <flux:icon.check x-show="copied" x-cloak class="size-4 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
                                </button>
                            </div>
                        @endif

                        @if ($secondaryEmail)
                            <div x-data="{ copied: false }" class="flex items-center justify-between gap-2 py-3.5">
                                <a href="mailto:{{ $secondaryEmail }}" class="group flex min-w-0 items-center gap-3 text-sm font-medium text-[#162a22] transition hover:text-emerald-700 dark:text-[#e3eee9] dark:hover:text-emerald-300">
                                    <span class="grid size-9 shrink-0 place-items-center rounded-md border border-[#e0eae4] bg-[#f7faf8] text-emerald-700 transition group-hover:border-emerald-600/25 group-hover:bg-emerald-50 dark:border-white/[0.07] dark:bg-white/[0.03] dark:text-emerald-300" aria-hidden="true">
                                        <flux:icon.envelope class="size-4" />
                                    </span>
                                    <span class="truncate">{{ $secondaryEmail }}</span>
                                </a>
                                <button type="button"
                                    x-on:click="navigator.clipboard?.writeText(@js($secondaryEmail)); copied = true; setTimeout(() => copied = false, 1800)"
                                    class="grid size-8 shrink-0 place-items-center rounded-md text-[#6b8278] transition hover:bg-emerald-500/10 hover:text-emerald-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:text-[#889f95] dark:hover:text-emerald-300"
                                    :aria-label="copied ? '{{ __('E-mail secondaire copié') }}' : '{{ __('Copier l’e-mail secondaire') }}'"
                                    :title="copied ? '{{ __('Copié') }}' : '{{ __('Copier') }}'">
                                    <flux:icon.clipboard-document x-show="!copied" class="size-4" aria-hidden="true" />
                                    <flux:icon.check x-show="copied" x-cloak class="size-4 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
                                </button>
                            </div>
                        @endif

                        @if ($phone)
                            <div x-data="{ copied: false }" class="flex items-center justify-between gap-2 py-3.5 last:pb-0">
                                <a href="tel:{{ $phone }}" class="group flex min-w-0 items-center gap-3 text-sm font-medium text-[#162a22] transition hover:text-emerald-700 dark:text-[#e3eee9] dark:hover:text-emerald-300">
                                    <span class="grid size-9 shrink-0 place-items-center rounded-md border border-[#e0eae4] bg-[#f7faf8] text-emerald-700 transition group-hover:border-emerald-600/25 group-hover:bg-emerald-50 dark:border-white/[0.07] dark:bg-white/[0.03] dark:text-emerald-300" aria-hidden="true">
                                        <flux:icon.phone class="size-4" />
                                    </span>
                                    <span class="truncate tabular-nums">{{ $phone }}</span>
                                </a>
                                <button type="button"
                                    x-on:click="navigator.clipboard?.writeText(@js($phone)); copied = true; setTimeout(() => copied = false, 1800)"
                                    class="grid size-8 shrink-0 place-items-center rounded-md text-[#6b8278] transition hover:bg-emerald-500/10 hover:text-emerald-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:text-[#889f95] dark:hover:text-emerald-300"
                                    :aria-label="copied ? '{{ __('Numéro copié') }}' : '{{ __('Copier le numéro de téléphone') }}'"
                                    :title="copied ? '{{ __('Copié') }}' : '{{ __('Copier') }}'">
                                    <flux:icon.clipboard-document x-show="!copied" class="size-4" aria-hidden="true" />
                                    <flux:icon.check x-show="copied" x-cloak class="size-4 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
                                </button>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Bureaux / Adresses --}}
                @if (! $supportMode && ! empty($this->addresses))
                <div class="rounded-lg border border-[#dce6e0] bg-white p-6 dark:border-white/[0.08] dark:bg-[#0b1612]">
                        <h3 class="flex items-center gap-2 text-[11px] font-medium tracking-[0.12em] text-emerald-800 uppercase dark:text-emerald-300">
                            <flux:icon.map-pin class="size-3.5" aria-hidden="true" />
                            {{ $settings->contact_offices_title ?: __('Nos bureaux') }}
                        </h3>

                        <div class="mt-4 space-y-3">
                            @foreach ($this->addresses as $addrIndex => $addr)
                                <div wire:key="contact-address-{{ $addrIndex }}" class="flex items-start gap-3 rounded-md border border-[#e6eee9] bg-[#f8fbf9] p-3.5 dark:border-white/[0.06] dark:bg-white/[0.02]">
                                    <span class="mt-0.5 grid size-8 shrink-0 place-items-center rounded-md bg-emerald-500/10 text-emerald-700 dark:bg-emerald-400/10 dark:text-emerald-300" aria-hidden="true">
                                        <flux:icon.map-pin class="size-4" />
                                    </span>
                                    <div class="min-w-0">
                                        <h4 class="text-sm font-semibold text-[#11221b] dark:text-white">{{ $addr['label'] }}</h4>
                                        <p class="mt-0.5 text-[13px] leading-relaxed text-[#5c7369] dark:text-[#98afa5]">{{ $addr['address'] }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Support : suivi de ticket --}}
                @if ($supportMode)
                    <div class="rounded-lg border border-[#dce6e0] bg-white p-6 dark:border-white/[0.08] dark:bg-[#0b1612]">
                        <h3 class="text-base font-semibold tracking-[-0.015em] text-[#0c1c16] dark:text-white">{{ __('Après l’envoi') }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-[#5c7369] dark:text-[#98afa5]">
                            {{ __('Votre demande est enregistrée. Une référence s’affiche après l’envoi ; conservez-la si vous devez nous recontacter.') }}
                        </p>
                        <p class="mt-2.5 text-sm leading-relaxed text-[#5c7369] dark:text-[#98afa5]">
                            {{ __('Pour accélérer le diagnostic, indiquez le nom de la formation et les étapes déjà essayées.') }}
                        </p>
                    </div>

                    <div class="rounded-lg border border-[#dce6e0] bg-white p-6 dark:border-white/[0.08] dark:bg-[#0b1612]">
                        <h3 class="text-base font-semibold tracking-[-0.015em] text-[#0c1c16] dark:text-white">{{ __('Suivre une demande') }}</h3>
                        <p class="mt-1 text-xs leading-relaxed text-[#647a70] dark:text-[#8fa69c]">
                            {{ __('Renseignez votre référence et votre adresse e-mail pour voir le statut.') }}
                        </p>
                        <form wire:submit="lookupTicket" novalidate class="mt-4 space-y-3.5">
                            <div>
                                <flux:input id="support-ticket-number" wire:model="ticketNumber" type="text" autocomplete="off" icon:leading="ticket" :label="__('Numéro du ticket')" :placeholder="__('#xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx')" />
                                <flux:error name="ticketNumber" />
                            </div>
                            <div>
                                <flux:input id="support-ticket-email" wire:model="ticketEmail" type="email" autocomplete="email" icon:leading="envelope" :label="__('Adresse e-mail')" placeholder="vous@exemple.com" />
                                <flux:error name="ticketEmail" />
                            </div>

                            <button type="submit"
                                wire:loading.attr="disabled"
                                wire:target="lookupTicket"
                                class="inline-flex min-h-10 w-full items-center justify-center gap-2 rounded-md bg-emerald-700 px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 disabled:opacity-65 dark:bg-emerald-400 dark:text-[#06140f] dark:hover:bg-emerald-300 dark:focus-visible:ring-offset-[#0b1612]">
                                <span>{{ __('Vérifier le statut') }}</span>
                                <flux:icon.arrow-right class="size-4" aria-hidden="true" />
                            </button>
                        </form>

                        @if ($ticketLookupMessage !== '')
                            <div role="status" class="mt-4 rounded-md border p-4 text-sm leading-relaxed {{ $ticketLookupSucceeded ? 'border-emerald-200/80 bg-emerald-50/60 text-emerald-950 dark:border-emerald-400/20 dark:bg-emerald-400/[0.07] dark:text-emerald-100' : 'border-[#dde7e1] bg-[#f7faf8] text-[#455c52] dark:border-white/[0.08] dark:bg-white/[0.03] dark:text-[#c0d1c9]' }}">
                                @if ($ticketLookupSucceeded && is_array($ticketLookupDetails))
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="font-mono text-xs font-medium tracking-wider text-emerald-800 uppercase dark:text-emerald-300">
                                            #{{ $ticketLookupDetails['reference'] }}
                                        </span>
                                        <span class="inline-flex items-center gap-1.5 rounded-md bg-emerald-600/12 px-2.5 py-0.5 text-xs font-medium text-emerald-800 dark:bg-emerald-400/15 dark:text-emerald-200">
                                            {{ $ticketLookupDetails['status_label'] }}
                                        </span>
                                    </div>

                                    <div class="mt-3 grid grid-cols-3 gap-1.5" aria-hidden="true">
                                        <div class="h-1 rounded-full {{ $ticketLookupDetails['step'] >= 1 ? 'bg-emerald-600 dark:bg-emerald-400' : 'bg-[#d8e3dd] dark:bg-white/10' }}"></div>
                                        <div class="h-1 rounded-full {{ $ticketLookupDetails['step'] >= 2 ? 'bg-emerald-600 dark:bg-emerald-400' : 'bg-[#d8e3dd] dark:bg-white/10' }}"></div>
                                        <div class="h-1 rounded-full {{ $ticketLookupDetails['step'] >= 3 ? 'bg-emerald-600 dark:bg-emerald-400' : 'bg-[#d8e3dd] dark:bg-white/10' }}"></div>
                                    </div>

                                    <p class="mt-3">{{ $ticketLookupMessage }}</p>
                                    @if ($ticketLookupDetails['created_at'] !== '')
                                        <p class="mt-2 text-xs text-emerald-800/75 dark:text-emerald-300/75">
                                            {{ __('Créé le') }} {{ $ticketLookupDetails['created_at'] }}
                                            @if ($ticketLookupDetails['answered_at'])
                                                · {{ __('Répondu le') }} {{ $ticketLookupDetails['answered_at'] }}
                                            @endif
                                        </p>
                                    @endif
                                @else
                                    <p>{{ $ticketLookupMessage }}</p>
                                @endif
                            </div>
                        @endif
                    </div>
                @endif

                {{-- Réseaux sociaux --}}
                @if (! $supportMode && ! empty($socialLinks))
                    <div class="rounded-lg border border-[#dce6e0] bg-white/75 p-6 dark:border-white/[0.08] dark:bg-white/[0.02]">
                        <h3 class="text-[11px] font-medium tracking-[0.12em] text-emerald-800 uppercase dark:text-emerald-300">
                            {{ __('Retrouvez-moi aussi sur') }}
                        </h3>
                        <x-social-links-horizontal :links="$socialLinks" appearance="transparent" class="mt-3.5" list-class="gap-1.5" />
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- ==================== FAQ ==================== --}}
    <livewire:faq.faq badge="Questions fréquentes" heading="Avant de m’écrire" description="{{ __('Retrouvez ici les réponses aux questions qui reviennent le plus souvent avant de prendre contact.') }}" />
</div>
