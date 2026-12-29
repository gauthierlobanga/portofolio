<?php

namespace App\Filament\Pages;

use App\Enums\NavigationGroup;
use App\Models\User;
use App\Settings\IntegrationSecrets;
use App\Support\RuntimeIntegrationSettings;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Arr;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class ManageIntegrationSecrets extends Page implements HasSchemas
{
    use InteractsWithSchemas;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Settings;

    protected static ?string $navigationLabel = 'Secrets et intégrations';

    protected static ?string $title = 'Secrets & intégrations';

    protected static ?string $slug = 'integration-secrets';

    protected static ?int $navigationSort = 8;

    protected string $view = 'filament.pages.manage-integration-secrets';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    /** @var array<int, string> */
    private const SECRET_PATHS = [
        'ai.providers.openai.key',
        'ai.providers.anthropic.key',
        'ai.providers.gemini.key',
        'ai.providers.azure.key',
        'ai.providers.bedrock.key',
        'ai.providers.bedrock.access_key_id',
        'ai.providers.bedrock.secret_access_key',
        'ai.providers.bedrock.session_token',
        'ai.providers.cohere.key',
        'ai.providers.deepseek.key',
        'ai.providers.eleven.key',
        'ai.providers.groq.key',
        'ai.providers.jina.key',
        'ai.providers.mistral.key',
        'ai.providers.ollama.key',
        'ai.providers.openai-compatible.key',
        'ai.providers.openrouter.key',
        'ai.providers.voyageai.key',
        'ai.providers.xai.key',
        'mail.smtp_username',
        'mail.smtp_password',
        'mail.smtp_url',
        'mail.postmark_api_key',
        'mail.resend_api_key',
        'aws.access_key_id',
        'aws.secret_access_key',
        'aws.session_token',
        'reverb.app_id',
        'reverb.app_key',
        'reverb.app_secret',
        'broadcasting.pusher.app_id',
        'broadcasting.pusher.key',
        'broadcasting.pusher.secret',
        'broadcasting.ably.key',
        'pusher_beams.instance_id',
        'pusher_beams.secret_key',
        'socialite.providers.google.client_id',
        'socialite.providers.google.client_secret',
        'socialite.providers.github.client_id',
        'socialite.providers.github.client_secret',
        'socialite.providers.facebook.client_id',
        'socialite.providers.facebook.client_secret',
        'socialite.providers.instagram.client_id',
        'socialite.providers.instagram.client_secret',
        'socialite.providers.microsoft.client_id',
        'socialite.providers.microsoft.client_secret',
        'judge0.api_key',
        'slack.bot_user_oauth_token',
        'maxmind.license_key',
        'security.web_risk_api_key',
        'maps.google_maps_embed_api_key',
        'infrastructure.redis_url',
        'infrastructure.redis_password',
        'infrastructure.memcached_username',
        'infrastructure.memcached_password',
    ];

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasRole('super_admin');
    }

    public function mount(): void
    {
        $this->fillFormFromSettings();
    }

    public function form(Schema $schema): Schema
    {
        $storedCredentials = app(RuntimeIntegrationSettings::class)->storedCredentials();

        return $schema
            ->statePath('data')
            ->components([
                Section::make('Configuration des services')
                    ->description(__('Choisissez les transports utilisés par le site. Les clés sont stockées dans le coffre chiffré. Pour Reverb en production, configurez aussi le DNS, le certificat HTTPS et le proxy WebSocket sur l’hébergement, puis gardez `php artisan reverb:start` actif avec un gestionnaire de processus.'))
                    ->schema([
                        Grid::make(2)->schema([
                            Select::make('configuration.mail.default')
                                ->label(__('Transport e-mail (MAIL_MAILER)'))
                                ->options([
                                    'log' => 'log (journal)',
                                    'array' => 'array (test)',
                                    'smtp' => 'smtp',
                                    'postmark' => 'postmark',
                                    'resend' => 'resend',
                                    'ses' => 'ses (Amazon SES)',
                                ])
                                ->native(false)
                                ->helperText(__('Correspond à MAIL_MAILER. Le mode test et le journal ne remettent aucun e-mail. Choisissez SMTP, Postmark, Resend ou Amazon SES pour la livraison.')),
                            TextInput::make('configuration.mail.from.address')
                                ->label(__('Adresse d’expédition (MAIL_FROM_ADDRESS)'))
                                ->email()
                                ->maxLength(255)
                                ->placeholder(__('MAIL_FROM_ADDRESS · ex. contact@exemple.com'))
                                ->helperText(__('Adresse qui apparaît comme expéditeur dans les e-mails envoyés.')),
                            TextInput::make('configuration.mail.from.name')
                                ->label(__('Nom d’expédition (MAIL_FROM_NAME)'))
                                ->maxLength(255)
                                ->placeholder(__('MAIL_FROM_NAME · ex. Mon Application'))
                                ->helperText(__('Nom affiché à côté de l’adresse d’expédition dans les clients de messagerie.')),
                            TextInput::make('configuration.mail.mailers.smtp.host')
                                ->label(__('Hôte SMTP (MAIL_HOST)'))
                                ->maxLength(255)
                                ->placeholder(__('MAIL_HOST · smtp.gmail.com'))
                                ->helperText(__('Nom de domaine du serveur SMTP de votre fournisseur (Gmail, OVH, Brevo, etc.).')),
                            TextInput::make('configuration.mail.mailers.smtp.port')
                                ->label(__('Port SMTP (MAIL_PORT)'))
                                ->numeric()
                                ->minValue(1)
                                ->maxValue(65535)
                                ->placeholder(__('MAIL_PORT · 587'))
                                ->helperText(__('587 pour STARTTLS, 465 pour SSL/TLS, 25 en relais non chiffré.')),
                            Select::make('configuration.mail.mailers.smtp.scheme')
                                ->label(__('Sécurité SMTP (MAIL_SCHEME)'))
                                ->options([
                                    'smtp' => 'smtp — STARTTLS (587)',
                                    'smtps' => 'smtps — SSL/TLS (465)',
                                ])
                                ->native(false)
                                ->helperText(__('MAIL_SCHEME=smtp négocie STARTTLS automatiquement sur le port 587. MAIL_ENCRYPTION=tls est une ancienne variable et n’est pas lue séparément par cette configuration.')),
                            Select::make('configuration.services.broadcast_connection')
                                ->label(__('Diffusion temps réel'))
                                ->options([
                                    'log' => 'log (désactivé)',
                                    'reverb' => 'reverb',
                                    'pusher' => 'pusher',
                                    'ably' => 'ably',
                                ])
                                ->native(false)
                                ->helperText(__('Reverb nécessite un serveur WebSocket accessible; Pusher nécessite les identifiants d’une application Channels, son cluster et éventuellement un hôte personnalisé. Si des identifiants ou le cluster manquent, l’application revient au transport log.')),
                            Select::make('configuration.ai.default')
                                ->label(__('Fournisseur IA par défaut'))
                                ->options([
                                    'openai' => 'OpenAI',
                                    'anthropic' => 'Anthropic',
                                    'gemini' => 'Gemini',
                                    'azure' => 'Azure OpenAI',
                                    'bedrock' => 'AWS Bedrock',
                                    'cohere' => 'Cohere',
                                    'deepseek' => 'DeepSeek',
                                    'groq' => 'Groq',
                                    'mistral' => 'Mistral',
                                    'ollama' => 'Ollama',
                                    'openrouter' => 'OpenRouter',
                                    'xai' => 'xAI',
                                ])
                                ->native(false)
                                ->helperText(__('Fournisseur d’IA utilisé par défaut pour les résumés, la traduction, les embeddings, etc.')),
                            TextInput::make('configuration.google_analytics.measurement_id')
                                ->label(__('Identifiant Google Analytics 4'))
                                ->maxLength(30)
                                ->placeholder('G-XXXXXXXXXX')
                                ->rules(['nullable', 'regex:/^G-[A-Z0-9]+$/i'])
                                ->helperText(__('Identifiant de mesure public G-… de votre flux Web GA4. Chargement après consentement, pages privées exclues et navigation Livewire suivie sans paramètres d’URL. Dans GA4, désactivez « Changements de page basés sur les événements d’historique du navigateur » dans la mesure améliorée pour éviter les pages vues en double.')),
                            TextInput::make('configuration.broadcasting.connections.reverb.options.host')
                                ->label(__('Hôte Reverb'))
                                ->maxLength(255)
                                ->placeholder(__('Ex. ws.gaudev.com'))
                                ->helperText(__('Nom DNS public du WebSocket, sans https:// (ex. ws.gaudev.com). Le proxy HTTPS public doit transmettre les connexions WebSocket au serveur Reverb interne.')),
                            TextInput::make('configuration.broadcasting.connections.reverb.options.port')
                                ->label(__('Port Reverb'))
                                ->numeric()
                                ->minValue(1)
                                ->maxValue(65535)
                                ->placeholder(__('Ex. 443'))
                                ->helperText(__('Port public utilisé par le navigateur : 443 derrière le proxy HTTPS, ou 8080 si Reverb est exposé directement. Le port interne d’écoute est configuré séparément sur l’hébergement.')),
                            Select::make('configuration.broadcasting.connections.reverb.options.scheme')
                                ->label(__('Protocole Reverb'))
                                ->options([
                                    'http' => 'http',
                                    'https' => 'https',
                                ])
                                ->native(false)
                                ->helperText(__('Utilisez https en production : le navigateur ouvrira une connexion sécurisée wss://. Le certificat TLS est généralement terminé par le proxy HTTPS.')),
                            TextInput::make('configuration.broadcasting.connections.pusher.options.cluster')
                                ->label(__('Cluster Pusher'))
                                ->maxLength(30)
                                ->placeholder(__('PUSHER_CLUSTER · ex. eu'))
                                ->helperText(__('Cluster Pusher de votre application (visible dans le tableau de bord Pusher).')),
                            TextInput::make('configuration.broadcasting.connections.pusher.options.host')
                                ->label(__('Hôte Pusher personnalisé'))
                                ->maxLength(255)
                                ->placeholder(__('PUSHER_HOST · ex. ws.exemple.com'))
                                ->helperText(__('Uniquement si vous hébergez votre propre passerelle compatible Pusher.')),
                            TextInput::make('configuration.broadcasting.connections.pusher.options.port')
                                ->label(__('Port Pusher'))
                                ->numeric()
                                ->minValue(1)
                                ->maxValue(65535)
                                ->placeholder(__('PUSHER_PORT · ex. 443'))
                                ->helperText(__('Port du serveur Pusher personnalisé (443 en standard).')),
                        ]),
                    ]),
                Section::make('Fournisseurs IA')
                    ->collapsible()
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('configuration.ai.providers.ollama.url')
                                ->label(__('URL du serveur Ollama'))
                                ->url()
                                ->maxLength(255)
                                ->placeholder('https://ollama.exemple.com')
                                ->helperText(__('URL accessible depuis le serveur GauDev. En production, localhost désigne le serveur web et non votre ordinateur.')),
                            TextInput::make('configuration.ai.providers.ollama.models.text.default')
                                ->label(__('Modèle texte Ollama'))
                                ->maxLength(120)
                                ->placeholder('qwen3.5:4b')
                                ->helperText(__('Nom exact du modèle installé ou disponible sur votre serveur Ollama.')),
                            TextInput::make('configuration.ai.providers.openrouter.models.text.default')
                                ->label(__('Modèle texte OpenRouter'))
                                ->maxLength(160)
                                ->placeholder('openrouter/free')
                                ->helperText(__('openrouter/free utilise le routeur gratuit. Un modèle OpenRouter dédié peut nécessiter un solde de crédits.')),
                            $this->secretField('ai.providers.openai.key', __('Clé API OpenAI'), $storedCredentials, __('OPENAI_API_KEY · ex. sk-...'), __('Nécessaire pour ChatGPT, GPT-4, embeddings, DALL·E et Whisper.')),
                            $this->secretField('ai.providers.anthropic.key', __('Clé API Anthropic'), $storedCredentials, __('ANTHROPIC_API_KEY · ex. sk-ant-...'), __('Nécessaire pour les modèles Claude (Opus, Sonnet, Haiku).')),
                            $this->secretField('ai.providers.gemini.key', __('Clé API Gemini'), $storedCredentials, __('GEMINI_API_KEY · ex. AIza...'), __('Nécessaire pour les modèles Google Gemini.')),
                            $this->secretField('ai.providers.azure.key', __('Clé API Azure OpenAI'), $storedCredentials, __('AZURE_OPENAI_API_KEY · ex. 32 caractères hexadécimaux'), __('Clé d’une ressource Azure OpenAI (endpoint à configurer séparément).')),
                            $this->secretField('ai.providers.mistral.key', __('Clé API Mistral'), $storedCredentials, __('MISTRAL_API_KEY · ex. xxxxxxxx'), __('Nécessaire pour les modèles Mistral (Mistral Large, Codestral).')),
                            $this->secretField('ai.providers.deepseek.key', __('Clé API DeepSeek'), $storedCredentials, __('DEEPSEEK_API_KEY · ex. sk-...'), __('Nécessaire pour les modèles DeepSeek Chat et Coder.')),
                            $this->secretField('ai.providers.groq.key', __('Clé API Groq'), $storedCredentials, __('GROQ_API_KEY · ex. gsk_...'), __('Nécessaire pour l’inférence rapide Groq (Llama, Mixtral, Gemma).')),
                            $this->secretField('ai.providers.cohere.key', __('Clé API Cohere'), $storedCredentials, __('COHERE_API_KEY · ex. xxxxxxxx'), __('Nécessaire pour les modèles Cohere (Command, Embed).')),
                            $this->secretField('ai.providers.eleven.key', __('Clé API ElevenLabs'), $storedCredentials, __('ELEVENLABS_API_KEY · ex. xxxxxxxx'), __('Nécessaire pour la synthèse vocale ElevenLabs.')),
                            $this->secretField('ai.providers.jina.key', __('Clé API Jina'), $storedCredentials, __('JINA_API_KEY · ex. jina_...'), __('Nécessaire pour les embeddings et rerankers Jina.')),
                            $this->secretField('ai.providers.openrouter.key', __('Clé API OpenRouter'), $storedCredentials, __('OPENROUTER_API_KEY · ex. sk-or-...'), __('Passerelle unifiée vers de nombreux fournisseurs d’IA.')),
                            $this->secretField('ai.providers.voyageai.key', __('Clé API VoyageAI'), $storedCredentials, __('VOYAGEAI_API_KEY · ex. pa-...'), __('Nécessaire pour les embeddings VoyageAI.')),
                            $this->secretField('ai.providers.xai.key', __('Clé API xAI'), $storedCredentials, __('XAI_API_KEY · ex. xai-...'), __('Nécessaire pour les modèles Grok.')),
                            $this->secretField('ai.providers.ollama.key', __('Clé API Ollama'), $storedCredentials, __('OLLAMA_API_KEY · (facultatif en local)'), __('Facultatif pour une instance Ollama locale (souvent non requise).')),
                            $this->secretField('ai.providers.openai-compatible.key', __('Clé API OpenAI Compatible'), $storedCredentials, __('OPENAI_COMPATIBLE_API_KEY · ex. sk-...'), __('Pour tout fournisseur exposant une API compatible OpenAI.')),
                            $this->secretField('ai.providers.bedrock.key', __('Jeton Bedrock'), $storedCredentials, __('AWS_BEARER_TOKEN_BEDROCK · facultatif si IAM'), __('Jeton Bearer pour AWS Bedrock. Facultatif si vous utilisez l’authentification IAM.')),
                        ]),
                    ]),
                Section::make('E-mail, AWS & Diffusion')
                    ->collapsible()
                    ->schema([
                        Grid::make(2)->schema([
                            $this->secretField('mail.smtp_username', __('Identifiant SMTP'), $storedCredentials, __('MAIL_USERNAME · ex. user@exemple.com'), __('Pour Gmail, saisissez l’adresse Gmail complète.')),
                            $this->secretField('mail.smtp_password', __('Mot de passe SMTP'), $storedCredentials, __('MAIL_PASSWORD · mot de passe d’application'), __('Pour Gmail, utilisez un mot de passe d’application, pas le mot de passe principal du compte.')),
                            $this->secretField('mail.smtp_url', __('URL SMTP'), $storedCredentials, __('MAIL_URL · ex. smtp://user:pass@smtp.exemple.com:587'), __('URL SMTP complète, alternative à la configuration hôte/port/identifiants.')),
                            $this->secretField('mail.postmark_api_key', __('Clé API Postmark'), $storedCredentials, __('POSTMARK_API_KEY · ex. xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx'), __('Clé d’API serveur Postmark pour l’envoi d’e-mails.')),
                            $this->secretField('mail.resend_api_key', __('Clé API Resend'), $storedCredentials, __('RESEND_API_KEY · ex. re_...'), __('Clé d’API Resend pour l’envoi d’e-mails transactionnels.')),
                            $this->secretField('aws.access_key_id', __('AWS Access Key ID'), $storedCredentials, __('AWS_ACCESS_KEY_ID · ex. AKIA...'), __('Identifiant de la paire de clés IAM pour AWS (SES, S3, Bedrock).')),
                            $this->secretField('aws.secret_access_key', __('AWS Secret Access Key'), $storedCredentials, __('AWS_SECRET_ACCESS_KEY · 40 caractères'), __('Secret associé à l’Access Key ID.')),
                            $this->secretField('aws.session_token', __('AWS Session Token'), $storedCredentials, __('AWS_SESSION_TOKEN · jeton temporaire (STS)'), __('Uniquement pour les identifiants temporaires STS.')),
                            $this->secretField('reverb.app_id', __('Reverb App ID'), $storedCredentials, __('Identifiant fourni par Reverb'), __('Identifiant stable de cette application. Les identifiants sont créés lors de l’installation Reverb (`php artisan reverb:install`), pas au démarrage du serveur.')),
                            $this->secretField('reverb.app_key', __('Reverb App Key'), $storedCredentials, __('REVERB_APP_KEY · ex. abcdef123456'), __('Clé publique utilisée par le client JS Reverb.')),
                            $this->secretField('reverb.app_secret', __('Reverb App Secret'), $storedCredentials, __('REVERB_APP_SECRET · chaîne aléatoire'), __('Clé privée utilisée côté serveur, ne jamais exposer au client.')),
                            $this->secretField('broadcasting.pusher.app_id', __('Pusher App ID'), $storedCredentials, __('PUSHER_APP_ID · ex. 123456'), __('Identifiant de votre application dans le tableau de bord Pusher.')),
                            $this->secretField('broadcasting.pusher.key', __('Pusher App Key'), $storedCredentials, __('PUSHER_APP_KEY · ex. abcdef123456'), __('Clé publique Pusher utilisée par le client.')),
                            $this->secretField('broadcasting.pusher.secret', __('Pusher App Secret'), $storedCredentials, __('PUSHER_APP_SECRET · chaîne aléatoire'), __('Clé secrète Pusher pour signer les requêtes serveur.')),
                            $this->secretField('broadcasting.ably.key', __('Clé Ably'), $storedCredentials, __('ABLY_KEY · ex. xxxxxxxx.xxxxxxxx:xxxxxxxx'), __('Clé complète Ably au format `app.key:secret`.')),
                        ]),
                    ]),
                Section::make('Notifications push · Pusher Beams')
                    ->description(__('Beams envoie les rappels aux appareils associés au compte. Le secret reste côté serveur et ne doit jamais être ajouté au code JavaScript.'))
                    ->collapsible()
                    ->schema([
                        Grid::make(2)->schema([
                            $this->secretField('pusher_beams.instance_id', __('Pusher Beams Instance ID'), $storedCredentials, __('Instance ID · visible dans Pusher Beams'), __('Identifiant public de l’instance Beams, différent de l’App ID de Pusher Channels.')),
                            $this->secretField('pusher_beams.secret_key', __('Pusher Beams Secret Key'), $storedCredentials, __('Secret Key · onglet Clés de l’instance Beams'), __('Clé serveur privée utilisée pour signer l’authentification des utilisateurs et envoyer les notifications. Ne la partagez jamais.')),
                        ]),
                    ]),
                Section::make('Protection anti-hameçonnage')
                    ->description(__('Activez cette protection ici après avoir configuré Google Web Risk. Quand elle est désactivée, les liens ne sont pas contrôlés et ne sont pas envoyés à Google.'))
                    ->collapsible()
                    ->schema([
                        Grid::make(2)->schema([
                            Toggle::make('configuration.web_risk.enabled')
                                ->label(__('Activer la vérification des liens externes'))
                                ->helperText(__('Quand elle est désactivée, les liens ne sont pas contrôlés. Une fois activée, Web Risk vérifie chaque lien. Si la clé manque ou si le service est indisponible, la publication contenant un lien est refusée.')),
                            $this->secretField('security.web_risk_api_key', __('Clé API Google Web Risk'), $storedCredentials, __('GOOGLE_WEB_RISK_API_KEY · clé créée dans Google Cloud'), __('Clé conservée dans le coffre chiffré. Enregistrez aussi l’interrupteur pour activer le contrôle.')),
                        ]),
                    ]),
                Section::make('Carte des formations · Google Maps')
                    ->description(__('Cette clé permet d’afficher la carte interactive des formations en présentiel. Elle est enregistrée dans le coffre chiffré. Comme le navigateur l’utilise pour charger la carte, restreignez-la dans Google Cloud au domaine GauDev et à l’API Maps Embed.'))
                    ->collapsible()
                    ->schema([
                        Grid::make(2)->schema([
                            $this->secretField('maps.google_maps_embed_api_key', __('Clé API Google Maps Embed'), $storedCredentials, __('Clé créée dans Google Cloud · Maps Embed API'), __('Clé utilisée uniquement pour intégrer la carte des lieux de formation.')),
                        ]),
                    ]),
                Section::make('OAuth, services tiers & infrastructure')
                    ->collapsible()
                    ->schema([
                        Grid::make(2)->schema([
                            $this->secretField('socialite.providers.google.client_id', __('Google Client ID'), $storedCredentials, __('GOOGLE_CLIENT_ID · ex. xxxxxxxx.apps.googleusercontent.com'), __('Identifiant OAuth 2.0 pour Google Sign-In (console Google Cloud).')),
                            $this->secretField('socialite.providers.google.client_secret', __('Google Client Secret'), $storedCredentials, __('GOOGLE_CLIENT_SECRET · ex. GOCSPX-...'), __('Secret OAuth 2.0 associé au Client ID Google.')),
                            $this->secretField('socialite.providers.github.client_id', __('GitHub Client ID'), $storedCredentials, __('GITHUB_CLIENT_ID · ex. Iv1.xxxxxxxx'), __('Identifiant OAuth 2.0 GitHub (Settings → Developer settings → OAuth Apps).')),
                            $this->secretField('socialite.providers.github.client_secret', __('GitHub Client Secret'), $storedCredentials, __('GITHUB_CLIENT_SECRET · chaîne aléatoire'), __('Secret OAuth 2.0 GitHub.')),
                            $this->secretField('socialite.providers.facebook.client_id', __('Facebook Client ID'), $storedCredentials, __('FACEBOOK_CLIENT_ID · ex. 1234567890'), __('App ID Facebook pour Facebook Login.')),
                            $this->secretField('socialite.providers.facebook.client_secret', __('Facebook Client Secret'), $storedCredentials, __('FACEBOOK_CLIENT_SECRET · chaîne aléatoire'), __('App Secret Facebook.')),
                            $this->secretField('socialite.providers.instagram.client_id', __('Instagram Client ID'), $storedCredentials, __('INSTAGRAM_CLIENT_ID · ex. 1234567890'), __('App ID Instagram Basic Display.')),
                            $this->secretField('socialite.providers.instagram.client_secret', __('Instagram Client Secret'), $storedCredentials, __('INSTAGRAM_CLIENT_SECRET · chaîne aléatoire'), __('App Secret Instagram.')),
                            $this->secretField('socialite.providers.microsoft.client_id', __('Microsoft Client ID'), $storedCredentials, __('MICROSOFT_CLIENT_ID · ex. xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx'), __('Application (client) ID dans Azure AD.')),
                            $this->secretField('socialite.providers.microsoft.client_secret', __('Microsoft Client Secret'), $storedCredentials, __('MICROSOFT_CLIENT_SECRET · chaîne aléatoire'), __('Secret client Azure AD.')),
                            $this->secretField('judge0.api_key', __('Clé API Judge0'), $storedCredentials, __('JUDGE0_API_KEY · ex. xxxxxxxx'), __('Clé d’API Judge0 pour l’exécution de code en sandbox.')),
                            $this->secretField('slack.bot_user_oauth_token', __('Jeton Bot Slack'), $storedCredentials, __('SLACK_BOT_TOKEN · ex. xoxb-...'), __('Token bot Slack commençant par `xoxb-`.')),
                            $this->secretField('maxmind.license_key', __('Clé de licence MaxMind'), $storedCredentials, __('MAXMIND_LICENSE_KEY · ex. xxxxxxxx'), __('Clé de licence MaxMind pour GeoIP2.')),
                            $this->secretField('infrastructure.redis_url', __('URL Redis'), $storedCredentials, __('REDIS_URL · ex. redis://user:pass@host:6379'), __('URL complète de connexion Redis (alternative aux paramètres séparés).')),
                            $this->secretField('infrastructure.redis_password', __('Mot de passe Redis'), $storedCredentials, __('REDIS_PASSWORD · mot de passe du serveur Redis'), __('Mot de passe Redis si `requirepass` est activé.')),
                            $this->secretField('infrastructure.memcached_username', __('Utilisateur Memcached'), $storedCredentials, __('MEMCACHED_USERNAME · ex. memcached'), __('Utilisateur SASL Memcached (rarement utilisé).')),
                            $this->secretField('infrastructure.memcached_password', __('Mot de passe Memcached'), $storedCredentials, __('MEMCACHED_PASSWORD · mot de passe SASL'), __('Mot de passe SASL Memcached.')),
                        ]),
                    ]),
            ]);
    }

    public function save(): void
    {
        $state = $this->form->getState();
        $settings = app(IntegrationSecrets::class);
        $credentials = is_array($settings->credentials) ? $settings->credentials : [];

        $configuration = data_get($state, 'configuration', []);
        if (is_array($configuration)) {
            $credentials['runtime'] = array_replace_recursive(
                is_array($credentials['runtime'] ?? null) ? $credentials['runtime'] : [],
                $configuration,
            );
        }

        foreach (self::SECRET_PATHS as $path) {
            if ((bool) data_get($state, "clear.{$path}", false)) {
                Arr::forget($credentials, $path);

                continue;
            }

            $incoming = trim((string) data_get($state, "secrets.{$path}", ''));

            if ($incoming !== '') {
                data_set($credentials, $path, $incoming);
            }
        }

        $settings->credentials = $credentials;
        $settings->save();

        app(RuntimeIntegrationSettings::class)->apply($settings);

        $this->fillFormFromSettings($credentials);

        Notification::make()
            ->title(__('Intégrations enregistrées.'))
            ->success()
            ->send();
    }

    /**
     * @param  array<string, mixed>  $storedCredentials
     */
    private function secretField(
        string $path,
        string $label,
        array $storedCredentials,
        string $placeholder = '',
        string $helperText = '',
    ): Group {
        $hasValue = filled(data_get($storedCredentials, $path));

        $helper = $hasValue
            ? '✓ '.__('Valeur enregistrée.').($helperText !== '' ? ' '.$helperText : '')
            : $helperText;

        return Group::make([
            TextInput::make("secrets.{$path}")
                ->label($label)
                ->password()
                ->revealable()
                ->autocomplete('new-password')
                ->prefixIcon($this->secretFieldIcon($path))
                ->placeholder($placeholder)
                ->helperText($helper !== '' ? $helper : null)
                ->dehydrateStateUsing(fn (mixed $state): string => trim((string) $state)),
            Toggle::make("clear.{$path}")
                ->label(__('Supprimer le secret enregistré'))
                ->visible($hasValue),
        ]);
    }

    /**
     * @param  array<string, mixed>|null  $credentials
     */
    private function fillFormFromSettings(?array $credentials = null): void
    {
        $storedCredentials = $credentials ?? app(RuntimeIntegrationSettings::class)->storedCredentials();
        $runtime = data_get($storedCredentials, 'runtime', []);

        $configuration = [
            'mail' => [
                'default' => data_get($runtime, 'mail.default', config('mail.default', 'log')),
                'from' => [
                    'address' => data_get($runtime, 'mail.from.address', config('mail.from.address')),
                    'name' => data_get($runtime, 'mail.from.name', config('mail.from.name')),
                ],
                'mailers' => [
                    'smtp' => [
                        'host' => data_get($runtime, 'mail.mailers.smtp.host', config('mail.mailers.smtp.host')),
                        'port' => data_get($runtime, 'mail.mailers.smtp.port', config('mail.mailers.smtp.port')),
                        'scheme' => data_get($runtime, 'mail.mailers.smtp.scheme', config('mail.mailers.smtp.scheme')),
                    ],
                ],
            ],
            'services' => [
                'broadcast_connection' => data_get($runtime, 'services.broadcast_connection', config('services.broadcast_connection', 'log')),
            ],
            'google_analytics' => [
                'measurement_id' => data_get($runtime, 'google_analytics.measurement_id', config('services.google_analytics.measurement_id')),
            ],
            'web_risk' => [
                'enabled' => data_get($runtime, 'web_risk.enabled', config('services.web_risk.enabled', false)),
            ],
            'ai' => [
                'default' => data_get($runtime, 'ai.default', config('ai.default', 'openai')),
                'providers' => [
                    'ollama' => [
                        'url' => data_get($runtime, 'ai.providers.ollama.url', config('ai.providers.ollama.url')),
                        'models' => [
                            'text' => [
                                'default' => data_get($runtime, 'ai.providers.ollama.models.text.default', config('ai.providers.ollama.models.text.default', 'qwen3.5:4b')),
                            ],
                        ],
                    ],
                    'openrouter' => [
                        'models' => [
                            'text' => [
                                'default' => data_get($runtime, 'ai.providers.openrouter.models.text.default', config('ai.providers.openrouter.models.text.default', 'openrouter/free')),
                            ],
                        ],
                    ],
                ],
            ],
            'broadcasting' => [
                'connections' => [
                    'reverb' => [
                        'options' => [
                            'host' => data_get($runtime, 'broadcasting.connections.reverb.options.host', config('broadcasting.connections.reverb.options.host')),
                            'port' => data_get($runtime, 'broadcasting.connections.reverb.options.port', config('broadcasting.connections.reverb.options.port')),
                            'scheme' => data_get($runtime, 'broadcasting.connections.reverb.options.scheme', config('broadcasting.connections.reverb.options.scheme')),
                        ],
                    ],
                    'pusher' => [
                        'options' => [
                            'cluster' => data_get($runtime, 'broadcasting.connections.pusher.options.cluster', config('broadcasting.connections.pusher.options.cluster')),
                            'host' => data_get($runtime, 'broadcasting.connections.pusher.options.host'),
                            'port' => data_get($runtime, 'broadcasting.connections.pusher.options.port', config('broadcasting.connections.pusher.options.port')),
                        ],
                    ],
                ],
            ],
        ];

        $secrets = [];
        $clear = [];

        foreach (self::SECRET_PATHS as $path) {
            data_set($secrets, $path, '');
            data_set($clear, $path, false);
        }

        $this->form->fill([
            'configuration' => $configuration,
            'secrets' => $secrets,
            'clear' => $clear,
        ]);
    }

    private function secretFieldIcon(string $path): Heroicon
    {
        return match (true) {
            str_starts_with($path, 'ai.providers.') => Heroicon::OutlinedCpuChip,
            str_starts_with($path, 'socialite.providers.') => Heroicon::OutlinedGlobeAlt,
            str_starts_with($path, 'mail.') => Heroicon::OutlinedEnvelope,
            str_starts_with($path, 'aws.') => Heroicon::OutlinedCloud,
            str_starts_with($path, 'broadcasting.'), str_starts_with($path, 'reverb.'), str_starts_with($path, 'pusher_beams.') => Heroicon::OutlinedSignal,
            str_starts_with($path, 'infrastructure.') => Heroicon::OutlinedServerStack,
            str_starts_with($path, 'security.') => Heroicon::OutlinedShieldCheck,
            default => Heroicon::OutlinedKey,
        };
    }
}
