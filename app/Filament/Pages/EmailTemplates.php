<?php

namespace App\Filament\Pages;

use App\Enums\NavigationGroup;
use App\Mail\ContactAutoReply;
use App\Mail\ContactFormSubmitted;
use App\Mail\NewsletterConfirmation;
use App\Mail\NewUserRegistered;
use App\Mail\PortfolioVisitAlert;
use App\Mail\WelcomeUser;
use App\Models\Contact;
use App\Models\Newsletter;
use App\Models\User;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class EmailTemplates extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Communication;

    protected static ?string $navigationLabel = 'Modèles d’e-mails';

    protected static ?string $title = 'Modèles d’e-mails';

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.pages.email-templates';

    public string $audience = 'visitors';

    public string $selectedTemplate = 'contact-auto-reply';

    public string $device = 'desktop';

    public string $appearance = 'light';

    public function selectAudience(string $audience): void
    {
        $catalog = $this->catalog();

        if (! array_key_exists($audience, $catalog)) {
            return;
        }

        $this->audience = $audience;
        $this->selectedTemplate = array_key_first($catalog[$audience]) ?? $this->selectedTemplate;
    }

    public function selectTemplate(string $template): void
    {
        $templates = $this->catalog()[$this->audience] ?? [];

        if (array_key_exists($template, $templates)) {
            $this->selectedTemplate = $template;
        }
    }

    public function setDevice(string $device): void
    {
        if (in_array($device, ['desktop', 'mobile'], true)) {
            $this->device = $device;
        }
    }

    public function setAppearance(string $appearance): void
    {
        if (in_array($appearance, ['light', 'dark'], true)) {
            $this->appearance = $appearance;
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $audiences = [
            'visitors' => __('Visiteurs'),
            'learners' => __('Apprenants'),
            'team' => __('Équipe'),
        ];

        $catalog = $this->catalog();
        $audience = array_key_exists($this->audience, $catalog) ? $this->audience : 'visitors';
        $templates = $catalog[$audience];
        $selectedTemplate = array_key_exists($this->selectedTemplate, $templates)
            ? $this->selectedTemplate
            : (string) array_key_first($templates);

        return [
            'audiences' => $audiences,
            'audience' => $audience,
            'templates' => $templates,
            'selectedTemplate' => $selectedTemplate,
            'selected' => $templates[$selectedTemplate],
            'device' => $this->device,
            'appearance' => $this->appearance,
            'previewHtml' => $this->renderPreviewHtml($selectedTemplate),
        ];
    }

    /**
     * @return array<string, array<string, array{title: string, subject: string, trigger: string, recipient: string}>>
     */
    private function catalog(): array
    {
        return [
            'visitors' => [
                'contact-auto-reply' => [
                    'title' => __('Accusé de réception de contact'),
                    'subject' => 'Confirmation de votre message - GauDev',
                    'trigger' => __('Envoyé automatiquement après soumission du formulaire de contact.'),
                    'recipient' => 'camille.durand@exemple.fr',
                ],
                'newsletter-confirmation' => [
                    'title' => __('Confirmation d’inscription à la newsletter'),
                    'subject' => 'Confirmez votre inscription à la newsletter GauDev',
                    'trigger' => __('Envoyé lors d’une nouvelle demande d’abonnement à la newsletter.'),
                    'recipient' => 'abonnee@exemple.fr',
                ],
            ],
            'learners' => [
                'welcome-user' => [
                    'title' => __('Bienvenue sur la plateforme'),
                    'subject' => 'Bienvenue sur GauDev !',
                    'trigger' => __('Envoyé juste après la création d’un compte apprenant.'),
                    'recipient' => 'alex.martin@exemple.fr',
                ],
            ],
            'team' => [
                'contact-form-submitted' => [
                    'title' => __('Nouveau message de contact'),
                    'subject' => 'Nouveau message de contact : Demande de devis plateforme web',
                    'trigger' => __('Envoyé à l’équipe dès qu’un visiteur envoie un message.'),
                    'recipient' => config('mail.from.address', 'contact@gaudev.fr'),
                ],
                'new-user-registered' => [
                    'title' => __('Nouvel utilisateur inscrit'),
                    'subject' => 'Nouvel utilisateur inscrit : Alex Martin',
                    'trigger' => __('Envoyé à l’administrateur lors d’une nouvelle inscription.'),
                    'recipient' => config('mail.from.address', 'contact@gaudev.fr'),
                ],
                'account-created-for-team' => [
                    'title' => __('Alerte équipe : nouveau compte'),
                    'subject' => 'Nouveau compte créé sur '.config('app.name'),
                    'trigger' => __('Notification envoyée à l’équipe pédagogique après inscription.'),
                    'recipient' => config('mail.from.address', 'contact@gaudev.fr'),
                ],
                'portfolio-visit-alert' => [
                    'title' => __('Alerte de visite du site'),
                    'subject' => 'Nouvelle visite de votre site GauDev',
                    'trigger' => __('Envoyé une fois par session lors de la visite d’une page publique.'),
                    'recipient' => config('mail.from.address', 'contact@gaudev.fr'),
                ],
            ],
        ];
    }

    private function renderPreviewHtml(string $templateKey): string
    {
        $sampleUser = (new User)->forceFill([
            'id' => '00000000-0000-0000-0000-000000000001',
            'name' => 'Alex Martin',
            'email' => 'alex.martin@exemple.fr',
            'created_at' => now(),
        ]);

        $sampleContact = (new Contact)->forceFill([
            'id' => '00000000-0000-0000-0000-000000000002',
            'prenom' => 'Camille',
            'nom' => 'Durand',
            'email' => 'camille.durand@exemple.fr',
            'telephone' => '+33 6 12 34 56 78',
            'categorie' => Contact::CATEGORIE_COMMERCIAL,
            'sujet' => 'Demande de devis plateforme web',
            'message' => "Bonjour,\nNous souhaitons concevoir une plateforme de formation en ligne avec espace apprenant et suivi de projets.",
        ]);

        $sampleSubscriber = (new Newsletter)->forceFill([
            'id' => '00000000-0000-0000-0000-000000000003',
            'email' => 'abonnee@exemple.fr',
            'token_confirmation' => 'preview-confirmation-token',
        ]);

        $previewHtml = match ($templateKey) {
            'contact-auto-reply' => (new ContactAutoReply($sampleContact))->render(),
            'newsletter-confirmation' => (new NewsletterConfirmation($sampleSubscriber))->render(),
            'welcome-user' => (new WelcomeUser($sampleUser))->render(),
            'contact-form-submitted' => (new ContactFormSubmitted($sampleContact))->render(),
            'new-user-registered' => (new NewUserRegistered($sampleUser))->render(),
            'account-created-for-team' => view('emails.account-created-for-team', ['newUser' => $sampleUser])->render(),
            'portfolio-visit-alert' => (new PortfolioVisitAlert(
                url('/'),
                now()->translatedFormat('j F Y à H:i'),
            ))->render(),
            default => abort(404),
        };

        $scrollbarStyles = <<<'HTML'
<style>
    html {
        scrollbar-color: #cbd5e1 transparent;
        scrollbar-width: thin;
    }

    html::-webkit-scrollbar {
        width: 8px;
        height: 8px;
    }

    html::-webkit-scrollbar-track {
        background: transparent;
    }

    html::-webkit-scrollbar-button {
        display: none;
        width: 0;
        height: 0;
    }

    html::-webkit-scrollbar-thumb {
        border: 2px solid transparent;
        border-radius: 999px;
        background-clip: content-box;
        background-color: #cbd5e1;
    }

    html::-webkit-scrollbar-thumb:hover {
        background-color: #94a3b8;
    }
</style>
HTML;

        return preg_replace('/<\/head>/i', $scrollbarStyles.'</head>', $previewHtml, 1) ?? $previewHtml;
    }
}
