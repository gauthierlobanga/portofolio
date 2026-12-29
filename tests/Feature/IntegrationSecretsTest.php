<?php

use App\Filament\Pages\ManageIntegrationSecrets;
use App\Http\Middleware\ApplyRuntimeIntegrationSettings;
use App\Models\Role;
use App\Models\User;
use App\Settings\IntegrationSecrets;
use App\Support\DatabaseReverbApplicationProvider;
use App\Support\RuntimeIntegrationSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Symfony\Component\HttpFoundation\Response;

it('keeps provider API keys out of the environment template', function (): void {
    $environmentTemplate = file_get_contents(base_path('.env.example'));

    expect($environmentTemplate)
        ->not->toMatch('/^[A-Z0-9_]*API_KEY=/m');
});

it('encrypts integration credentials at rest and applies them to runtime services', function (): void {
    $settings = app(IntegrationSecrets::class);
    $settings->credentials = [
        'ai' => ['providers' => ['openai' => ['key' => 'openai-test-secret']]],
        'reverb' => [
            'app_id' => 'reverb-test-app',
            'app_key' => 'reverb-public-test-key',
            'app_secret' => 'reverb-test-private-secret',
        ],
        'mail' => ['smtp_password' => 'smtp-test-secret'],
        'security' => ['web_risk_api_key' => 'web-risk-test-secret'],
        'maps' => ['google_maps_embed_api_key' => 'google-maps-test-api-key'],
        'runtime' => ['web_risk' => ['enabled' => true]],
    ];
    $settings->save();

    $storedPayload = (string) DB::table('settings')
        ->where('group', IntegrationSecrets::group())
        ->where('name', 'credentials')
        ->value('payload');

    expect($storedPayload)
        ->not->toContain('openai-test-secret')
        ->not->toContain('reverb-test-private-secret')
        ->not->toContain('smtp-test-secret')
        ->not->toContain('web-risk-test-secret')
        ->not->toContain('google-maps-test-api-key');

    app(RuntimeIntegrationSettings::class)->apply($settings);

    expect(config('ai.providers.openai.key'))->toBe('openai-test-secret')
        ->and(config('broadcasting.connections.reverb.key'))->toBe('reverb-public-test-key')
        ->and(config('broadcasting.connections.reverb.secret'))->toBe('reverb-test-private-secret')
        ->and(config('mail.mailers.smtp.password'))->toBe('smtp-test-secret')
        ->and(config('services.web_risk.runtime_api_key'))->toBe('web-risk-test-secret')
        ->and(config('services.web_risk.enabled'))->toBeTrue()
        ->and(config('services.google_maps.embed_api_key'))->toBe('google-maps-test-api-key');

    $application = app(DatabaseReverbApplicationProvider::class)->findByKey('reverb-public-test-key');

    expect($application->secret())->toBe('reverb-test-private-secret')
        ->and($application->key())->toBe('reverb-public-test-key');
});

it('preserves environment mail credentials when the integration vault has no replacement', function (): void {
    config([
        'mail.default' => 'smtp',
        'mail.mailers.smtp.username' => 'environment-user',
        'mail.mailers.smtp.password' => 'environment-password',
    ]);

    $settings = app(IntegrationSecrets::class);
    $settings->credentials = [
        'runtime' => ['mail' => ['default' => 'smtp']],
    ];

    app(RuntimeIntegrationSettings::class)->apply($settings);

    expect(config('mail.default'))->toBe('smtp')
        ->and(config('mail.mailers.smtp.username'))->toBe('environment-user')
        ->and(config('mail.mailers.smtp.password'))->toBe('environment-password');
});

it('applies the configured Ollama endpoint and text model from the integration vault', function (): void {
    $settings = app(IntegrationSecrets::class);
    $settings->credentials = [
        'runtime' => [
            'ai' => [
                'providers' => [
                    'ollama' => [
                        'url' => 'https://ollama.example.test',
                        'models' => ['text' => ['default' => 'llama3.2:latest']],
                    ],
                    'openrouter' => [
                        'models' => ['text' => ['default' => 'openrouter/free']],
                    ],
                ],
            ],
        ],
    ];

    app(RuntimeIntegrationSettings::class)->apply($settings);

    expect(config('ai.providers.ollama.url'))->toBe('https://ollama.example.test')
        ->and(config('ai.providers.ollama.models.text.default'))->toBe('llama3.2:latest')
        ->and(config('ai.providers.openrouter.models.text.default'))->toBe('openrouter/free');
});

it('does not hydrate an existing secret into the Filament form', function (): void {
    $secret = 'never-return-this-stored-api-key';
    $settings = app(IntegrationSecrets::class);
    $settings->credentials = ['ai' => ['providers' => ['openai' => ['key' => $secret]]]];
    $settings->save();

    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));

    $this->actingAs($admin)
        ->get('/admin/integration-secrets')
        ->assertOk()
        ->assertDontSee($secret)
        ->assertSee('Valeur enregistrée.');
});

it('shows secure Gmail SMTP setup guidance in integration secrets', function (): void {
    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));

    $this->actingAs($admin)
        ->get('/admin/integration-secrets')
        ->assertOk()
        ->assertSee('Configurer Gmail SMTP')
        ->assertSee('smtp.gmail.com')
        ->assertSee('mot de passe d’application de 16 caractères sans espaces');
});

it('falls back to a non-network broadcaster until Reverb credentials are complete', function (): void {
    config(['services.broadcast_connection' => 'reverb']);

    $settings = app(IntegrationSecrets::class);
    $settings->credentials = ['reverb' => ['app_id' => 'partial-app', 'app_key' => 'partial-key']];
    $settings->save();

    app(RuntimeIntegrationSettings::class)->apply($settings);

    expect(config('broadcasting.default'))->toBe('log')
        ->and(app(DatabaseReverbApplicationProvider::class)->all())->toBeEmpty();
});

it('does not activate Pusher or Ably when their integration credentials are incomplete', function (): void {
    $settings = app(IntegrationSecrets::class);
    $settings->credentials = [
        'broadcasting' => [
            'pusher' => ['app_id' => 'partial-pusher-app', 'key' => 'partial-pusher-key'],
            'ably' => [],
        ],
    ];
    $settings->save();

    config(['services.broadcast_connection' => 'pusher']);
    app(RuntimeIntegrationSettings::class)->apply($settings);

    expect(config('broadcasting.default'))->toBe('log');

    config(['services.broadcast_connection' => 'ably']);
    app(RuntimeIntegrationSettings::class)->apply($settings);

    expect(config('broadcasting.default'))->toBe('log');
});

it('activates Pusher Channels and exposes its public client configuration when credentials and cluster are complete', function (): void {
    config([
        'services.broadcast_connection' => 'log',
        'broadcasting.connections.pusher.options.cluster' => null,
        'broadcasting.connections.pusher.options.host' => 'api-mt1.pusher.com',
    ]);

    $settings = app(IntegrationSecrets::class);
    $settings->credentials = [
        'broadcasting' => [
            'pusher' => [
                'app_id' => 'pusher-test-app',
                'key' => 'pusher-public-test-key',
                'secret' => 'pusher-private-test-secret',
            ],
        ],
        'runtime' => [
            'services' => ['broadcast_connection' => 'pusher'],
            'broadcasting' => [
                'connections' => [
                    'pusher' => ['options' => ['cluster' => 'eu']],
                ],
            ],
        ],
    ];
    $settings->save();

    app(RuntimeIntegrationSettings::class)->apply($settings);

    app(ApplyRuntimeIntegrationSettings::class)->handle(
        Request::create('/admin'),
        fn (): Response => new Response,
    );

    expect(config('broadcasting.default'))->toBe('pusher')
        ->and(config('broadcasting.connections.pusher.options.host'))->toBe('api-eu.pusher.com')
        ->and(config('filament.broadcasting.echo'))->toMatchArray([
            'broadcaster' => 'pusher',
            'key' => 'pusher-public-test-key',
            'cluster' => 'eu',
            'authEndpoint' => '/broadcasting/auth',
        ])
        ->and(config('filament.broadcasting.echo'))->not->toHaveKey('secret')
        ->and(app(RuntimeIntegrationSettings::class)->publicBroadcastConfiguration())->toBe([
            'enabled' => true,
            'driver' => 'pusher',
            'key' => 'pusher-public-test-key',
            'host' => null,
            'port' => 443,
            'scheme' => 'https',
            'cluster' => 'eu',
        ]);
});

it('rejects access to integration secrets for non-administrator users', function (): void {
    $this->actingAs(User::factory()->create())
        ->get('/admin/integration-secrets')
        ->assertForbidden();
});

it('allows an active super administrator to rotate a secret without reading the old value', function (): void {
    $settings = app(IntegrationSecrets::class);
    $settings->credentials = ['ai' => ['providers' => ['openai' => ['key' => 'previous-api-key']]]];
    $settings->save();

    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));

    Livewire::actingAs($admin)
        ->test(ManageIntegrationSecrets::class)
        ->assertSet('data.secrets.ai.providers.openai.key', '')
        ->set('data.configuration.web_risk.enabled', true)
        ->set('data.configuration.ai.providers.ollama.url', 'https://ollama.example.test')
        ->set('data.configuration.ai.providers.ollama.models.text.default', 'llama3.2:latest')
        ->set('data.configuration.ai.providers.openrouter.models.text.default', 'openrouter/free')
        ->set('data.secrets.ai.providers.openai.key', 'rotated-api-key')
        ->set('data.secrets.security.web_risk_api_key', 'rotated-web-risk-key')
        ->set('data.secrets.maps.google_maps_embed_api_key', 'rotated-google-maps-key')
        ->call('save')
        ->assertHasNoErrors();

    expect(app(IntegrationSecrets::class)->refresh()->credentials['ai']['providers']['openai']['key'])
        ->toBe('rotated-api-key')
        ->and(app(IntegrationSecrets::class)->refresh()->credentials['security']['web_risk_api_key'])
        ->toBe('rotated-web-risk-key')
        ->and(app(IntegrationSecrets::class)->refresh()->credentials['maps']['google_maps_embed_api_key'])
        ->toBe('rotated-google-maps-key')
        ->and(app(IntegrationSecrets::class)->refresh()->credentials['runtime']['web_risk']['enabled'])
        ->toBeTrue()
        ->and(app(IntegrationSecrets::class)->refresh()->credentials['runtime']['ai']['providers']['ollama']['url'])
        ->toBe('https://ollama.example.test')
        ->and(config('ai.providers.ollama.models.text.default'))
        ->toBe('llama3.2:latest')
        ->and(app(IntegrationSecrets::class)->refresh()->credentials['runtime']['ai']['providers']['openrouter']['models']['text']['default'])
        ->toBe('openrouter/free')
        ->and(config('ai.providers.openrouter.models.text.default'))
        ->toBe('openrouter/free')
        ->and(config('services.web_risk.enabled'))
        ->toBeTrue()
        ->and(config('services.web_risk.runtime_api_key'))->toBe('rotated-web-risk-key')
        ->and(config('services.google_maps.embed_api_key'))->toBe('rotated-google-maps-key');

    Livewire::actingAs($admin)
        ->test(ManageIntegrationSecrets::class)
        ->set('data.configuration.web_risk.enabled', false)
        ->call('save')
        ->assertHasNoErrors();

    expect(app(IntegrationSecrets::class)->refresh()->credentials['runtime']['web_risk']['enabled'])
        ->toBeFalse()
        ->and(config('services.web_risk.enabled'))
        ->toBeFalse();
});

it('imports environment credentials into encrypted settings without storing plaintext in the settings payload', function (): void {
    $environmentName = 'OPENAI_API_KEY';
    $secret = 'imported-openai-test-secret';
    $originalProcessValue = getenv($environmentName);
    $hadEnvironmentValue = array_key_exists($environmentName, $_ENV);
    $originalEnvironmentValue = $_ENV[$environmentName] ?? null;
    $hadServerValue = array_key_exists($environmentName, $_SERVER);
    $originalServerValue = $_SERVER[$environmentName] ?? null;

    putenv($environmentName.'='.$secret);
    $_ENV[$environmentName] = $secret;
    $_SERVER[$environmentName] = $secret;

    try {
        expect(Artisan::call('secrets:import-environment'))->toBe(0);

        $storedPayload = (string) DB::table('settings')
            ->where('group', IntegrationSecrets::group())
            ->where('name', 'credentials')
            ->value('payload');

        expect(app(IntegrationSecrets::class)->refresh()->credentials['ai']['providers']['openai']['key'])
            ->toBe($secret)
            ->and($storedPayload)->not->toContain($secret);
    } finally {
        if ($originalProcessValue === false) {
            putenv($environmentName);
        } else {
            putenv($environmentName.'='.$originalProcessValue);
        }

        if ($hadEnvironmentValue) {
            $_ENV[$environmentName] = $originalEnvironmentValue;
        } else {
            unset($_ENV[$environmentName]);
        }

        if ($hadServerValue) {
            $_SERVER[$environmentName] = $originalServerValue;
        } else {
            unset($_SERVER[$environmentName]);
        }
    }
});
