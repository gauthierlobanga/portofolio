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

    protected static ?string $navigationLabel = 'Secrets & intégrations';

    protected static ?string $title = 'Secrets & intégrations';

    protected static ?string $slug = 'integration-secrets';

    protected static ?int $navigationSort = 25;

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
                    ->description(__('Choisissez les transports utilisés par le site. Ces réglages sont stockés dans le coffre chiffré avec les clés d’intégration.'))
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
                                ->placeholder(__('MAIL_FROM_ADDRESS · ex. contact@exemple.com')),
                            TextInput::make('configuration.mail.from.name')
                                ->label(__('Nom d’expédition (MAIL_FROM_NAME)'))
                                ->maxLength(255),
                            TextInput::make('configuration.mail.mailers.smtp.host')
                                ->label(__('Hôte SMTP (MAIL_HOST)'))
                                ->maxLength(255)
                                ->placeholder(__('MAIL_HOST · smtp.gmail.com')),
                            TextInput::make('configuration.mail.mailers.smtp.port')
                                ->label(__('Port SMTP (MAIL_PORT)'))
                                ->numeric()
                                ->minValue(1)
                                ->maxValue(65535)
                                ->placeholder(__('MAIL_PORT · 587')),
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
                                ->native(false),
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
                                ->native(false),
                            TextInput::make('configuration.broadcasting.connections.reverb.options.host')
                                ->label(__('Hôte Reverb'))
                                ->maxLength(255),
                            TextInput::make('configuration.broadcasting.connections.reverb.options.port')
                                ->label(__('Port Reverb'))
                                ->numeric()
                                ->minValue(1)
                                ->maxValue(65535),
                            Select::make('configuration.broadcasting.connections.reverb.options.scheme')
                                ->label(__('Protocole Reverb'))
                                ->options([
                                    'http' => 'http',
                                    'https' => 'https',
                                ])
                                ->native(false),
                            TextInput::make('configuration.broadcasting.connections.pusher.options.cluster')
                                ->label(__('Cluster Pusher'))
                                ->maxLength(30),
                            TextInput::make('configuration.broadcasting.connections.pusher.options.host')
                                ->label(__('Hôte Pusher personnalisé'))
                                ->maxLength(255),
                            TextInput::make('configuration.broadcasting.connections.pusher.options.port')
                                ->label(__('Port Pusher'))
                                ->numeric()
                                ->minValue(1)
                                ->maxValue(65535),
                        ]),
                    ]),
                Section::make('Fournisseurs IA')
                    ->collapsible()
                    ->schema([
                        Grid::make(2)->schema([
                            $this->secretField('ai.providers.openai.key', __('Clé API OpenAI'), $storedCredentials),
                            $this->secretField('ai.providers.anthropic.key', __('Clé API Anthropic'), $storedCredentials),
                            $this->secretField('ai.providers.gemini.key', __('Clé API Gemini'), $storedCredentials),
                            $this->secretField('ai.providers.azure.key', __('Clé API Azure OpenAI'), $storedCredentials),
                            $this->secretField('ai.providers.mistral.key', __('Clé API Mistral'), $storedCredentials),
                            $this->secretField('ai.providers.deepseek.key', __('Clé API DeepSeek'), $storedCredentials),
                            $this->secretField('ai.providers.groq.key', __('Clé API Groq'), $storedCredentials),
                            $this->secretField('ai.providers.cohere.key', __('Clé API Cohere'), $storedCredentials),
                            $this->secretField('ai.providers.eleven.key', __('Clé API ElevenLabs'), $storedCredentials),
                            $this->secretField('ai.providers.jina.key', __('Clé API Jina'), $storedCredentials),
                            $this->secretField('ai.providers.openrouter.key', __('Clé API OpenRouter'), $storedCredentials),
                            $this->secretField('ai.providers.voyageai.key', __('Clé API VoyageAI'), $storedCredentials),
                            $this->secretField('ai.providers.xai.key', __('Clé API xAI'), $storedCredentials),
                            $this->secretField('ai.providers.ollama.key', __('Clé API Ollama'), $storedCredentials),
                            $this->secretField('ai.providers.openai-compatible.key', __('Clé API OpenAI Compatible'), $storedCredentials),
                            $this->secretField('ai.providers.bedrock.key', __('Jeton Bedrock'), $storedCredentials),
                        ]),
                    ]),
                Section::make('E-mail, AWS & Diffusion')
                    ->collapsible()
                    ->schema([
                        Grid::make(2)->schema([
                            $this->secretField('mail.smtp_username', __('Identifiant SMTP'), $storedCredentials),
                            $this->secretField('mail.smtp_password', __('Mot de passe SMTP'), $storedCredentials),
                            $this->secretField('mail.smtp_url', __('URL SMTP'), $storedCredentials),
                            $this->secretField('mail.postmark_api_key', __('Clé API Postmark'), $storedCredentials),
                            $this->secretField('mail.resend_api_key', __('Clé API Resend'), $storedCredentials),
                            $this->secretField('aws.access_key_id', __('AWS Access Key ID'), $storedCredentials),
                            $this->secretField('aws.secret_access_key', __('AWS Secret Access Key'), $storedCredentials),
                            $this->secretField('aws.session_token', __('AWS Session Token'), $storedCredentials),
                            $this->secretField('reverb.app_id', __('Reverb App ID'), $storedCredentials),
                            $this->secretField('reverb.app_key', __('Reverb App Key'), $storedCredentials),
                            $this->secretField('reverb.app_secret', __('Reverb App Secret'), $storedCredentials),
                            $this->secretField('broadcasting.pusher.app_id', __('Pusher App ID'), $storedCredentials),
                            $this->secretField('broadcasting.pusher.key', __('Pusher App Key'), $storedCredentials),
                            $this->secretField('broadcasting.pusher.secret', __('Pusher App Secret'), $storedCredentials),
                            $this->secretField('broadcasting.ably.key', __('Clé Ably'), $storedCredentials),
                        ]),
                    ]),
                Section::make('OAuth, services tiers & infrastructure')
                    ->collapsible()
                    ->schema([
                        Grid::make(2)->schema([
                            $this->secretField('socialite.providers.google.client_id', __('Google Client ID'), $storedCredentials),
                            $this->secretField('socialite.providers.google.client_secret', __('Google Client Secret'), $storedCredentials),
                            $this->secretField('socialite.providers.github.client_id', __('GitHub Client ID'), $storedCredentials),
                            $this->secretField('socialite.providers.github.client_secret', __('GitHub Client Secret'), $storedCredentials),
                            $this->secretField('socialite.providers.facebook.client_id', __('Facebook Client ID'), $storedCredentials),
                            $this->secretField('socialite.providers.facebook.client_secret', __('Facebook Client Secret'), $storedCredentials),
                            $this->secretField('socialite.providers.instagram.client_id', __('Instagram Client ID'), $storedCredentials),
                            $this->secretField('socialite.providers.instagram.client_secret', __('Instagram Client Secret'), $storedCredentials),
                            $this->secretField('socialite.providers.microsoft.client_id', __('Microsoft Client ID'), $storedCredentials),
                            $this->secretField('socialite.providers.microsoft.client_secret', __('Microsoft Client Secret'), $storedCredentials),
                            $this->secretField('judge0.api_key', __('Clé API Judge0'), $storedCredentials),
                            $this->secretField('slack.bot_user_oauth_token', __('Jeton Bot Slack'), $storedCredentials),
                            $this->secretField('maxmind.license_key', __('Clé de licence MaxMind'), $storedCredentials),
                            $this->secretField('infrastructure.redis_url', __('URL Redis'), $storedCredentials),
                            $this->secretField('infrastructure.redis_password', __('Mot de passe Redis'), $storedCredentials),
                            $this->secretField('infrastructure.memcached_username', __('Utilisateur Memcached'), $storedCredentials),
                            $this->secretField('infrastructure.memcached_password', __('Mot de passe Memcached'), $storedCredentials),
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
    private function secretField(string $path, string $label, array $storedCredentials): Group
    {
        $hasValue = filled(data_get($storedCredentials, $path));

        return Group::make([
            TextInput::make("secrets.{$path}")
                ->label($label)
                ->password()
                ->revealable()
                ->autocomplete('new-password')
                ->prefixIcon($this->secretFieldIcon($path))
                ->helperText($hasValue ? __('Valeur enregistrée.') : null)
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
            'ai' => [
                'default' => data_get($runtime, 'ai.default', config('ai.default', 'openai')),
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
                            'host' => data_get($runtime, 'broadcasting.connections.pusher.options.host', config('broadcasting.connections.pusher.options.host')),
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
            str_starts_with($path, 'broadcasting.'), str_starts_with($path, 'reverb.') => Heroicon::OutlinedSignal,
            str_starts_with($path, 'infrastructure.') => Heroicon::OutlinedServerStack,
            default => Heroicon::OutlinedKey,
        };
    }
}
