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
                Mail::to($recipient)->send(new \App\Mail\ContactFormSubmitted($contact));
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
                Mail::to($contact->email)->send(new \App\Mail\ContactAutoReply(
                    $contact,
                    $settings->contact_auto_reply_message,
                ));
            }
        } catch (\Throwable $exception) {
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

<div>
    {{-- ==================== HERO CONTACT ==================== --}}
    <section class="relative isolate overflow-hidden border-b border-[#d7e4dd] bg-[#edf5f1] dark:border-white/[0.07] dark:bg-[#07100d]">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0">
            <div class="absolute inset-0 bg-[linear-gradient(to_right,rgba(16,55,39,.035)_1px,transparent_1px),linear-gradient(to_bottom,rgba(16,55,39,.035)_1px,transparent_1px)] bg-[size:52px_52px] dark:bg-[linear-gradient(to_right,rgba(148,163,184,.045)_1px,transparent_1px),linear-gradient(to_bottom,rgba(148,163,184,.045)_1px,transparent_1px)]"></div>
            <div class="absolute -right-48 -top-52 size-[42rem] rounded-full border-[5rem] border-emerald-500/[0.06]"></div>
            <div class="absolute -right-16 top-1/2 hidden size-[27rem] -translate-y-1/2 rounded-full border border-emerald-700/10 dark:border-emerald-300/15 lg:block"></div>
            <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_15%_30%,rgba(16,185,129,.09),transparent_48%)] dark:bg-[radial-gradient(ellipse_at_15%_30%,rgba(16,185,129,.12),transparent_48%)]"></div>
        </div>

        <div class="relative z-10 mx-auto max-w-7xl px-5 pb-14 pt-9 sm:px-8 sm:pb-16 sm:pt-11 lg:px-12 lg:pb-20">
            <nav aria-label="{{ __('Fil d’Ariane') }}" class="mb-8 flex items-center gap-3 text-sm text-[#62786d] sm:mb-10 dark:text-[#91a89f]">
                <a href="{{ route('home') }}" wire:navigate class="transition hover:text-emerald-700 dark:hover:text-emerald-300">{{ __('Accueil') }}</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page" class="font-medium text-[#10231c] dark:text-white">{{ $supportMode ? 'Support' : 'Contact' }}</span>
            </nav>

            <div class="grid items-center gap-8 lg:grid-cols-12 lg:gap-12">
                <div class="max-w-3xl lg:col-span-7" @if (! $supportMode) x-data="{ shown: false }" x-intersect.once="shown = true" @endif>
                    @if ($supportMode)
                        <span class="inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-white/80 px-3 py-1.5 text-xs font-semibold uppercase tracking-[0.12em] text-emerald-900 shadow-sm dark:border-emerald-900/70 dark:bg-[#0c1815] dark:text-emerald-200">
                            <flux:icon.lifebuoy class="size-4 text-emerald-700 dark:text-emerald-300" />
                            {{ __('Centre d’assistance GauDev') }}
                        </span>
                        <h1 class="mt-5 text-balance text-4xl font-semibold leading-[1.08] tracking-tight text-[#0b1a16] sm:text-5xl lg:text-6xl dark:text-white">
                            {{ __('Un souci ?') }} <span class="text-emerald-700 dark:text-emerald-400">{{ __('On avance ensemble.') }}</span>
                        </h1>
                        <p class="mt-5 max-w-2xl text-base leading-7 text-[#587068] sm:text-lg sm:leading-8 dark:text-[#a6b9b1]">
                            {{ __('Décrivez votre demande et notre équipe vous guidera. Gardez votre numéro de ticket pour retrouver facilement son avancement.') }}
                        </p>
                        <div class="mt-6 flex flex-wrap gap-2" aria-label="{{ __('Sujets pris en charge') }}">
                            @foreach ([__('Compte'), __('Formations'), __('Paiements'), __('Problème technique')] as $supportTopic)
                                <span class="inline-flex items-center gap-1.5 rounded-full border border-[#cfe3dc] bg-white/80 px-3 py-1.5 text-xs font-medium text-[#36524a] dark:border-[#24483c] dark:bg-[#0c1815] dark:text-[#c5d4ce]">
                                    <span class="size-1.5 rounded-full bg-emerald-500" aria-hidden="true"></span>{{ $supportTopic }}
                                </span>
                            @endforeach
                        </div>
                    @else
                    <p class="inline-flex items-center gap-3 text-xs font-bold uppercase tracking-[0.18em] text-emerald-800 dark:text-emerald-400">
                        <span class="h-px w-8 bg-emerald-600 dark:bg-emerald-400" aria-hidden="true"></span>
                        {{ $settings->contact_hero_badge ?: 'Contact' }}
                    </p>

                    @if ($settings->contact_hero_title)
                        <h1 class="mt-5 text-balance text-4xl font-bold leading-[1.08] tracking-tight text-[#10231c] transition-all duration-500 dark:text-white sm:text-5xl lg:text-6xl"
                            :class="shown ? 'translate-y-0 opacity-100' : 'translate-y-4 opacity-0'">
                            {{ $settings->contact_hero_title }}
                        </h1>
                    @else
                        <h1 class="mt-5 text-balance text-4xl font-bold leading-[1.08] tracking-tight text-[#10231c] transition-all duration-500 dark:text-white sm:text-5xl lg:text-6xl"
                            :class="shown ? 'translate-y-0 opacity-100' : 'translate-y-4 opacity-0'">
                            {{ __('Parlons de') }} <span class="text-emerald-700 dark:text-emerald-400">{{ __('votre projet.') }}</span>
                        </h1>
                    @endif

                    <p class="mt-5 max-w-2xl text-base leading-7 text-[#526b60] transition-all delay-100 duration-500 dark:text-[#b8c9c2] sm:text-lg sm:leading-8"
                        :class="shown ? 'translate-y-0 opacity-100' : 'translate-y-4 opacity-0'">
                        {{ $settings->contact_hero_subtitle ?: 'Un projet web, une question sur les formations GauDev ou besoin d’un accompagnement ? Présentez votre objectif ; nous vous répondrons avec les prochaines étapes.' }}
                    </p>
                    <div class="mt-7 flex flex-wrap items-center gap-3 transition-all delay-150 duration-500"
                        :class="shown ? 'translate-y-0 opacity-100' : 'translate-y-4 opacity-0'">
                        <a href="#support-request-form" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-emerald-700 px-5 py-3 text-sm font-semibold text-white shadow-[0_10px_24px_-14px_rgba(4,120,87,.8)] transition hover:-translate-y-0.5 hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:bg-emerald-400 dark:text-[#07110d] dark:hover:bg-emerald-300 dark:focus-visible:ring-offset-[#07100d]">
                            {{ __('Écrire un message') }}
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" /></svg>
                        </a>
                        <span class="inline-flex items-center gap-2 px-2 text-xs font-medium text-[#62786d] dark:text-[#91a89f]">
                            <span class="size-2 rounded-full bg-emerald-500 ring-4 ring-emerald-500/10" aria-hidden="true"></span>
                            {{ __('Réponse par e-mail') }}
                        </span>
                    </div>
                    @endif
                </div>

                @if ($supportMode)
                    <aside class="relative overflow-hidden rounded-3xl border border-[#cfe3dc] bg-white/90 p-5 shadow-sm shadow-emerald-950/5 dark:border-[#24483c] dark:bg-[#0c1815]/95 dark:shadow-black/20 sm:p-6 lg:col-span-5">
                        <div aria-hidden="true" class="pointer-events-none absolute -right-12 -top-16 size-40 rounded-full bg-emerald-300/15 blur-2xl dark:bg-emerald-400/10"></div>
                        <div class="relative flex items-start gap-4">
                            <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-emerald-50 text-emerald-800 ring-1 ring-emerald-100 dark:bg-emerald-950/50 dark:text-emerald-200 dark:ring-emerald-900/60"><flux:icon.chat-bubble-left-right class="size-6" /></span>
                            <div class="min-w-0">
                                <p class="text-xs font-semibold uppercase tracking-[0.12em] text-emerald-800 dark:text-emerald-300">{{ __('Un accompagnement simple') }}</p>
                                <h2 class="mt-1 text-lg font-semibold tracking-tight text-[#0b1a16] dark:text-white">{{ __('Votre demande, suivie de bout en bout') }}</h2>
                            </div>
                        </div>
                        <ol class="relative mt-5 space-y-4">
                            @foreach ([__('Décrivez le problème et les étapes déjà essayées.'), __('Recevez une référence pour retrouver votre ticket.'), __('Consultez son statut depuis cette page.')] as $stepIndex => $supportStep)
                                <li class="flex items-start gap-3">
                                    <span class="grid size-7 shrink-0 place-items-center rounded-lg border border-emerald-200 bg-emerald-50 text-xs font-bold text-emerald-900 dark:border-emerald-900/70 dark:bg-emerald-950/50 dark:text-emerald-200">{{ str_pad((string) ($stepIndex + 1), 2, '0', STR_PAD_LEFT) }}</span>
                                    <span class="pt-1 text-sm leading-5 text-[#587068] dark:text-[#a6b9b1]">{{ $supportStep }}</span>
                                </li>
                            @endforeach
                        </ol>
                        <a href="#support-request-form" class="relative mt-6 inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:bg-emerald-400 dark:text-[#07110d] dark:hover:bg-emerald-300 dark:focus-visible:ring-offset-[#0c1815]">
                            <flux:icon.ticket class="size-4" /> {{ __('Ouvrir un ticket') }} <flux:icon.arrow-down class="size-4" />
                        </a>
                    </aside>
                @else
                    <aside class="relative overflow-hidden rounded-2xl border border-[#d7e4dd] bg-white/90 p-5 shadow-[0_24px_60px_-48px_rgba(16,55,39,.6)] backdrop-blur sm:p-6 lg:col-span-5 dark:border-white/[0.08] dark:bg-[#0c1914]/90 dark:shadow-black/20">
                        <div aria-hidden="true" class="pointer-events-none absolute -right-16 -top-20 size-56 rounded-full border-[2.5rem] border-emerald-500/[0.06] dark:border-emerald-400/[0.06]"></div>
                        <div class="relative flex items-start gap-4">
                            <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-emerald-700 text-white shadow-lg shadow-emerald-950/10 dark:bg-emerald-400 dark:text-[#07110d]">
                                <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8v.5Z" /></svg>
                            </span>
                            <div class="min-w-0 flex-1 pt-0.5">
                                <p class="font-mono text-[10px] font-semibold uppercase tracking-[.16em] text-emerald-800 dark:text-emerald-300">{{ __('Espace contact') }}</p>
                                <h2 class="mt-1 text-lg font-semibold tracking-tight text-[#10231c] dark:text-white">{{ __('Un premier échange, simplement') }}</h2>
                                <p class="mt-1 text-sm leading-6 text-[#62786d] dark:text-[#a9c0b5]">{{ __('Quelques repères pour nous aider à comprendre votre demande.') }}</p>
                            </div>
                        </div>
                        <ol class="relative mt-5 space-y-3 border-t border-[#d7e4dd] pt-4 dark:border-white/[0.08]">
                            @foreach ([__('Choisissez le sujet qui correspond à votre besoin.'), __('Décrivez le contexte et le résultat souhaité.'), __('Nous vous répondons par e-mail avec la suite à donner.')] as $contactStepIndex => $contactStep)
                                <li class="flex items-start gap-3">
                                    <span class="grid size-7 shrink-0 place-items-center rounded-lg border border-emerald-700/15 bg-emerald-50 font-mono text-[10px] font-semibold text-emerald-800 dark:border-emerald-300/15 dark:bg-emerald-400/[0.08] dark:text-emerald-300">{{ str_pad((string) ($contactStepIndex + 1), 2, '0', STR_PAD_LEFT) }}</span>
                                    <span class="pt-1 text-sm leading-5 text-[#526b60] dark:text-[#b8c9c2]">{{ $contactStep }}</span>
                                </li>
                            @endforeach
                        </ol>
                    </aside>
                @endif
            </div>
        </div>
    </section>

    @if ($supportMode)
        <x-help-tabs active="support" />
    @endif

    {{-- ==================== MAIN CONTENT ==================== --}}
    <section class="relative z-0 mx-auto grid max-w-7xl grid-cols-1 items-start gap-6 px-5 py-12 sm:px-8 sm:py-16 lg:grid-cols-[minmax(0,1.65fr)_minmax(16rem,0.95fr)] lg:gap-8 lg:px-12">
        <div class="order-2 space-y-5 lg:col-start-2 lg:row-start-1">
        {{-- ADRESSES AVEC BORDURE SUBTILE --}}
        @if (! $supportMode && !empty($this->addresses))
            <div class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
                <h3 class="mb-4 flex items-center gap-2 text-sm font-semibold text-zinc-900 dark:text-white">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                    {{ $settings->contact_offices_title ?: 'Nos bureaux' }}
                </h3>

                <div class="grid gap-3">
                    @foreach ($this->addresses as $addr)
                        <div class="group flex items-start gap-3 rounded-xl bg-zinc-50 p-3.5 dark:bg-zinc-950">
                            <div class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                            </div>
                            <div class="text-left">
                                <h4 class="font-semibold text-zinc-900 dark:text-white">{{ $addr['label'] }}</h4>
                                <p class="mt-1 text-sm leading-5 text-zinc-600 dark:text-zinc-400">{{ $addr['address'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="rounded-3xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
            <p class="text-xs font-semibold uppercase tracking-[0.12em] text-emerald-800 dark:text-emerald-300">{{ $supportMode ? 'Nous contacter' : 'Contact direct' }}</p>
            <div class="mt-4 grid gap-3">
                @if ($phone)
                    <a href="tel:{{ $phone }}" class="flex items-center gap-3 rounded-xl bg-zinc-50 px-3.5 py-3 text-sm font-medium text-zinc-800 transition-colors hover:bg-emerald-50 hover:text-emerald-900 dark:bg-zinc-950 dark:text-zinc-200 dark:hover:bg-emerald-950/50 dark:hover:text-emerald-200">
                        <flux:icon.phone class="size-4 shrink-0 text-emerald-700 dark:text-emerald-300" />
                        <span>{{ $phone }}</span>
                    </a>
                @endif
                @if ($contactEmail)
                    <a href="mailto:{{ $contactEmail }}" class="flex min-w-0 items-center gap-3 rounded-xl bg-zinc-50 px-3.5 py-3 text-sm font-medium text-zinc-800 transition-colors hover:bg-emerald-50 hover:text-emerald-900 dark:bg-zinc-950 dark:text-zinc-200 dark:hover:bg-emerald-950/50 dark:hover:text-emerald-200">
                        <flux:icon.envelope class="size-4 shrink-0 text-emerald-700 dark:text-emerald-300" />
                        <span class="truncate">{{ $contactEmail }}</span>
                    </a>
                @endif
                @if ($secondaryEmail)
                    <a href="mailto:{{ $secondaryEmail }}" class="flex min-w-0 items-center gap-3 rounded-xl bg-zinc-50 px-3.5 py-3 text-sm font-medium text-zinc-800 transition-colors hover:bg-emerald-50 hover:text-emerald-900 dark:bg-zinc-950 dark:text-zinc-200 dark:hover:bg-emerald-950/50 dark:hover:text-emerald-200">
                        <flux:icon.envelope class="size-4 shrink-0 text-emerald-700 dark:text-emerald-300" />
                        <span class="truncate">{{ $secondaryEmail }}</span>
                    </a>
                @endif
            </div>
            <p class="mt-4 border-t border-zinc-200 pt-4 text-sm leading-6 text-zinc-600 dark:border-zinc-800 dark:text-zinc-400">{{ __('Présentez votre besoin, son contexte et le résultat souhaité pour faciliter notre premier échange.') }}</p>
        </div>

        @if ($supportMode)
            <div class="rounded-3xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
                <h3 class="text-lg font-semibold text-zinc-950 dark:text-white">{{ __('Après l’envoi') }}</h3>
                <p class="mt-2 text-sm leading-6 text-zinc-600 dark:text-zinc-400">Votre demande est enregistrée. Une référence s’affiche après l’envoi ; conservez-la si vous devez nous recontacter.</p>
                <p class="mt-3 text-sm leading-6 text-zinc-600 dark:text-zinc-400">{{ __('Pour accélérer le diagnostic, indiquez le nom de la formation et les étapes déjà essayées.') }}</p>
            </div>

            <div class="rounded-3xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
                <h3 class="text-lg font-semibold text-zinc-950 dark:text-white">{{ __('Suivre une demande') }}</h3>
                <form wire:submit="lookupTicket" novalidate class="mt-4 space-y-3">
                    <flux:input id="support-ticket-number" wire:model="ticketNumber" type="text" autocomplete="off" icon:leading="ticket" :label="__('Numéro du ticket')" :placeholder="__('#xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx')" />
                    <flux:error name="ticketNumber" />

                    <flux:input id="support-ticket-email" wire:model="ticketEmail" type="email" autocomplete="email" icon:leading="envelope" :label="__('Adresse e-mail')" placeholder="vous@exemple.com" />
                    <flux:error name="ticketEmail" />

                    <flux:button type="submit" variant="primary" color="emerald" icon:trailing="arrow-right" wire:loading.attr="disabled" wire:target="lookupTicket" class="min-h-12 w-full justify-center">
                        {{ __('Suivre') }}
                    </flux:button>
                </form>
                @if ($ticketLookupMessage !== '')
                    <div role="status" class="mt-4 rounded-2xl border p-4 text-sm leading-6 {{ $ticketLookupSucceeded ? 'border-emerald-200/80 bg-emerald-50/70 text-emerald-950 dark:border-emerald-900/60 dark:bg-emerald-950/30 dark:text-emerald-100' : 'border-zinc-200 bg-zinc-100 text-zinc-700 dark:border-zinc-800 dark:bg-zinc-800/80 dark:text-zinc-200' }}">
                        @if ($ticketLookupSucceeded && is_array($ticketLookupDetails))
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-mono text-xs font-semibold uppercase tracking-wider text-emerald-700 dark:text-emerald-300">
                                    #{{ $ticketLookupDetails['reference'] }}
                                </span>
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-600/15 px-2.5 py-0.5 text-xs font-semibold text-emerald-800 dark:bg-emerald-400/15 dark:text-emerald-200">
                                    {{ $ticketLookupDetails['status_label'] }}
                                </span>
                            </div>

                            <div class="mt-3 grid grid-cols-3 gap-1.5" aria-hidden="true">
                                <div class="h-1.5 rounded-full {{ $ticketLookupDetails['step'] >= 1 ? 'bg-emerald-600 dark:bg-emerald-400' : 'bg-zinc-200 dark:bg-zinc-700' }}"></div>
                                <div class="h-1.5 rounded-full {{ $ticketLookupDetails['step'] >= 2 ? 'bg-emerald-600 dark:bg-emerald-400' : 'bg-zinc-200 dark:bg-zinc-700' }}"></div>
                                <div class="h-1.5 rounded-full {{ $ticketLookupDetails['step'] >= 3 ? 'bg-emerald-600 dark:bg-emerald-400' : 'bg-zinc-200 dark:bg-zinc-700' }}"></div>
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

        @if (! $supportMode && !empty($socialLinks))
            <div class="rounded-3xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
                <h3 class="text-lg font-semibold text-zinc-950 dark:text-white">{{ __('Retrouvez-moi aussi sur') }}</h3>
                <div class="mt-4 flex flex-wrap gap-2.5">
                    @foreach ($socialLinks as $platform => $url)
                        <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" aria-label="{{ ucfirst($platform) }}"
                            class="grid size-12 place-items-center rounded-xl border border-zinc-200 text-zinc-600 transition hover:border-emerald-500 hover:text-emerald-700 dark:border-zinc-700 dark:text-zinc-300 dark:hover:border-emerald-500 dark:hover:text-emerald-300">
                            <span class="font-mono text-sm font-bold" aria-hidden="true">{{ match ($platform) { 'github' => 'GH', 'linkedin' => 'in', 'youtube' => '▶', 'facebook' => 'f', 'instagram' => '◎', 'x' => 'X', default => '↗' } }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
        </div>

        {{-- FORMULAIRE --}}
        <div id="support-request-form" class="order-1 overflow-hidden rounded-3xl border border-zinc-200 bg-white p-6 shadow-sm sm:p-8 lg:col-start-1 lg:row-start-1 dark:border-zinc-800 dark:bg-zinc-900">
            
            <div class="mb-7 border-b border-zinc-200 pb-5 dark:border-zinc-800">
                <h2 class="text-xl font-semibold tracking-tight text-zinc-950 dark:text-white sm:text-2xl">
                    {{ $supportMode ? 'Ouvrir un ticket' : ($settings->contact_form_heading ?: 'Envoyez-moi un message') }}
                </h2>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-zinc-600 dark:text-zinc-400">
                    {{ $supportMode ? 'Plus votre demande est précise, plus notre réponse sera utile.' : ($settings->contact_form_description ?: 'Remplissez le formulaire ci-dessous, nous vous répondrons dans les plus brefs délais.') }}
                </p>
            </div>

            {{-- Succès --}}
            @if ($sent)
                <div wire:key="success-message" wire:transition class="flex flex-col items-center justify-center py-12 text-center">
                    <div class="flex h-20 w-20 items-center justify-center rounded-full bg-emerald-100 text-emerald-500 dark:bg-emerald-900/30">
                        <svg class="h-10 w-10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                    </div>
                    <h3 class="mt-6 text-2xl font-bold text-zinc-900 dark:text-white">{{ $supportMode ? 'Demande enregistrée' : ($emailDeliveryFailed ? 'Message enregistré' : 'Message envoyé !') }}</h3>
                    @if ($emailDeliveryFailed)
                        <p class="mt-2 max-w-xl text-zinc-600 dark:text-zinc-400">Votre message a bien été sauvegardé. L’envoi d’un courriel de notification a échoué ; réessayez plus tard ou contactez-nous directement par e-mail.</p>
                    @else
                        <p class="mt-2 text-zinc-600 dark:text-zinc-400">{{ $supportMode ? 'Votre demande a bien été transmise à notre équipe.' : 'Nous avons bien reçu votre message et vous répondrons rapidement.' }}</p>
                    @endif
                    @if ($supportMode && filled($ticketReference))
                        <p class="mt-3 max-w-full break-all rounded-xl bg-zinc-100 px-4 py-3 font-mono text-xs text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">Référence : #{{ $ticketReference }}</p>
                    @endif
                    <flux:button variant="outline" type="button" wire:click="$set('sent', false)" class="mt-8">
                        {{ __('Envoyer un autre message') }}
                    </flux:button>
                </div>
            @else
                {{-- Formulaire --}}
                <form wire:key="contact-form" wire:submit="submit" novalidate class="space-y-5">
                    @if ($errors->hasAny(['nomComplet', 'email', 'telephone', 'sujet', 'categorie', 'message']))
                        <flux:callout variant="danger" icon="exclamation-triangle" :heading="__('Vérifiez les champs du formulaire')">
                            <flux:callout.text>{{ $errors->first() }}</flux:callout.text>
                        </flux:callout>
                    @endif
                    @if ($supportMode)
                        <fieldset>
                            <legend class="mb-3 text-sm font-semibold text-zinc-900 dark:text-white">{{ __('Type de demande') }}</legend>
                            <div class="grid gap-2 sm:grid-cols-2">
                                @foreach ([['Problème technique', 'Support technique', '⌘'], ['Accès à une formation', 'Formation', '▣'], ['Paiement et facturation', 'Demande de devis', '▤'], ['Évaluation ou correction', 'Question générale', '✓'], ['Autre demande', 'Autre', '?']] as [$label, $subject, $icon])
                                    <button type="button" wire:click="selectSupportSubject('{{ $subject }}')" aria-pressed="{{ $sujet === $subject ? 'true' : 'false' }}" class="flex min-h-16 items-center gap-3 rounded-xl border px-4 py-3 text-left text-sm font-semibold transition {{ $sujet === $subject ? 'border-emerald-600 bg-emerald-50 text-zinc-950 dark:border-emerald-500 dark:bg-emerald-950/40 dark:text-white' : 'border-zinc-200 bg-white text-zinc-700 hover:border-emerald-500/60 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-300' }}">
                                        <span class="grid size-10 shrink-0 place-items-center rounded-lg bg-emerald-100 font-mono text-lg text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300" aria-hidden="true">{{ $icon }}</span>{{ $label }}
                                    </button>
                                @endforeach
                            </div>
                        </fieldset>
                    @endif
                    <div class="grid gap-5 sm:grid-cols-2">
                        <flux:input wire:model.live.debounce.300ms="nomComplet" label="{{ __('Nom complet') }}" placeholder="{{ __('Votre nom') }}" />
                        <flux:input type="email" wire:model.live.debounce.300ms="email" label="{{ __('Adresse e-mail') }}" placeholder="vous@exemple.com" />
                    </div>

                    @if ($supportMode)
                        <flux:callout variant="secondary" color="emerald" icon="information-circle" :heading="__('Sujet sélectionné')">
                            <flux:callout.text><span class="font-semibold">{{ $sujet }}</span></flux:callout.text>
                        </flux:callout>
                    @else
                        <div>
                            <x-responsive-select id="contact-subject" label="{{ __('Sujet') }}" model="sujet" :value="$sujet" :options="['Demande de devis' => 'Demande de devis', 'Question générale' => 'Question générale', 'Formation' => 'Formation', 'Support technique' => 'Support technique', 'Autre' => 'Autre']" />
                            <flux:error name="sujet" />
                        </div>
                    @endif

                    <flux:textarea wire:model.live.debounce.300ms="message" label="{{ __('Description') }}" rows="6" :placeholder="$supportMode ? 'Décrivez le problème : ce que vous essayez de faire, ce qui se passe et le message d’erreur éventuel.' : 'Décrivez votre besoin en quelques lignes'" />

                    <div class="flex flex-col-reverse items-start justify-between gap-4 border-t border-zinc-200 pt-5 dark:border-zinc-800 sm:flex-row sm:items-center">
                        <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ $supportMode ? 'Vos coordonnées servent uniquement au traitement de votre demande.' : 'Je vous réponds dès que possible.' }}</p>
                        <flux:button variant="primary" type="submit" wire:loading.attr="disabled" class="w-full sm:w-auto">
                            {{ $supportMode ? 'Envoyer ma demande' : 'Envoyer le message' }}
                            <span class="ml-2 inline-grid size-7 place-items-center rounded-full bg-white/15" aria-hidden="true">→</span>
                        </flux:button>
                    </div>
                </form>
            @endif
        </div>
    </section>

    {{-- ==================== FAQ ==================== --}}
    <livewire:faq.faq badge="Questions fréquentes" heading="Avant de m’écrire" description="{{ __('Retrouvez ici les réponses aux questions qui reviennent le plus souvent avant de prendre contact.') }}" />
</div>
