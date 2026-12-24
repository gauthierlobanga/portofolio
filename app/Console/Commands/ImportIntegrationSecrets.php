<?php

namespace App\Console\Commands;

use App\Settings\IntegrationSecrets;
use App\Support\RuntimeIntegrationSettings;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

#[Signature('secrets:import-environment {--prune-env : Remove imported integration credentials from the local .env file after verification}')]
#[Description('Importe les secrets des intégrations vers le coffre Spatie chiffré en base de données.')]
final class ImportIntegrationSecrets extends Command
{
    /** @var array<string, array<int, string>> */
    private const ENVIRONMENT_CREDENTIALS = [
        'ANTHROPIC_API_KEY' => ['ai.providers.anthropic.key'],
        'AZURE_OPENAI_API_KEY' => ['ai.providers.azure.key'],
        'AWS_BEARER_TOKEN_BEDROCK' => ['ai.providers.bedrock.key'],
        'AWS_ACCESS_KEY_ID' => ['aws.access_key_id'],
        'AWS_SECRET_ACCESS_KEY' => ['aws.secret_access_key'],
        'AWS_SESSION_TOKEN' => ['aws.session_token'],
        'COHERE_API_KEY' => ['ai.providers.cohere.key'],
        'DEEPSEEK_API_KEY' => ['ai.providers.deepseek.key'],
        'ELEVENLABS_API_KEY' => ['ai.providers.eleven.key'],
        'GEMINI_API_KEY' => ['ai.providers.gemini.key'],
        'GROQ_API_KEY' => ['ai.providers.groq.key'],
        'JINA_API_KEY' => ['ai.providers.jina.key'],
        'MISTRAL_API_KEY' => ['ai.providers.mistral.key'],
        'OLLAMA_API_KEY' => ['ai.providers.ollama.key'],
        'OPENAI_API_KEY' => ['ai.providers.openai.key'],
        'OPENAI_COMPATIBLE_API_KEY' => ['ai.providers.openai-compatible.key'],
        'OPENROUTER_API_KEY' => ['ai.providers.openrouter.key'],
        'VOYAGEAI_API_KEY' => ['ai.providers.voyageai.key'],
        'XAI_API_KEY' => ['ai.providers.xai.key'],
        'REVERB_APP_ID' => ['reverb.app_id'],
        'REVERB_APP_KEY' => ['reverb.app_key'],
        'REVERB_APP_SECRET' => ['reverb.app_secret'],
        'VITE_REVERB_APP_KEY' => ['reverb.app_key'],
        'PUSHER_APP_ID' => ['broadcasting.pusher.app_id'],
        'PUSHER_APP_KEY' => ['broadcasting.pusher.key'],
        'PUSHER_APP_SECRET' => ['broadcasting.pusher.secret'],
        'ABLY_KEY' => ['broadcasting.ably.key'],
        'JUDGE0_API_KEY' => ['judge0.api_key'],
        'MAIL_USERNAME' => ['mail.smtp_username'],
        'MAIL_PASSWORD' => ['mail.smtp_password'],
        'MAIL_URL' => ['mail.smtp_url'],
        'POSTMARK_API_KEY' => ['mail.postmark_api_key'],
        'RESEND_API_KEY' => ['mail.resend_api_key'],
        'GOOGLE_CLIENT_ID' => ['socialite.providers.google.client_id'],
        'GOOGLE_CLIENT_SECRET' => ['socialite.providers.google.client_secret'],
        'FACEBOOK_CLIENT_ID' => ['socialite.providers.facebook.client_id'],
        'FACEBOOK_CLIENT_SECRET' => ['socialite.providers.facebook.client_secret'],
        'INSTAGRAM_CLIENT_ID' => ['socialite.providers.instagram.client_id'],
        'INSTAGRAM_CLIENT_SECRET' => ['socialite.providers.instagram.client_secret'],
        'MICROSOFT_CLIENT_ID' => ['socialite.providers.microsoft.client_id'],
        'MICROSOFT_CLIENT_SECRET' => ['socialite.providers.microsoft.client_secret'],
        'GITHUB_CLIENT_ID' => ['socialite.providers.github.client_id'],
        'GITHUB_CLIENT_SECRET' => ['socialite.providers.github.client_secret'],
        'SLACK_BOT_USER_OAUTH_TOKEN' => ['slack.bot_user_oauth_token'],
        'MAXMIND_LICENSE_KEY' => ['maxmind.license_key'],
        'REDIS_PASSWORD' => ['infrastructure.redis_password'],
        'REDIS_URL' => ['infrastructure.redis_url'],
        'MEMCACHED_USERNAME' => ['infrastructure.memcached_username'],
        'MEMCACHED_PASSWORD' => ['infrastructure.memcached_password'],
    ];

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $settings = app(IntegrationSecrets::class);
        $credentials = $settings->credentials;
        $importedPaths = [];

        foreach (self::ENVIRONMENT_CREDENTIALS as $environmentName => $paths) {
            $value = env($environmentName);

            if (! is_string($value) || trim($value) === '') {
                continue;
            }

            foreach ($paths as $path) {
                if (filled(data_get($credentials, $path))) {
                    continue;
                }

                data_set($credentials, $path, $value);
                $importedPaths[] = $path;
            }
        }

        if ($importedPaths !== []) {
            $settings->credentials = $credentials;
            $settings->save();

            $storedCredentials = app(IntegrationSecrets::class)->refresh()->credentials;

            foreach ($importedPaths as $path) {
                if (! hash_equals((string) data_get($credentials, $path), (string) data_get($storedCredentials, $path))) {
                    $this->error('La vérification du coffre chiffré a échoué. Le fichier .env n’a pas été modifié.');

                    return self::FAILURE;
                }
            }

            app(RuntimeIntegrationSettings::class)->apply(app(IntegrationSecrets::class));
            Artisan::call('queue:restart');
            Log::notice('Des secrets de services ont été importés dans le coffre chiffré.', [
                'credential_paths' => array_values(array_unique($importedPaths)),
            ]);
        }

        if ($this->option('prune-env')) {
            return $this->pruneEnvironmentFile();
        }

        $this->info(count(array_unique($importedPaths)).' secret(s) de services importé(s) et vérifié(s) dans le coffre chiffré.');

        return self::SUCCESS;
    }

    private function pruneEnvironmentFile(): int
    {
        $path = base_path('.env');

        if (! is_file($path) || ! is_writable($path)) {
            $this->error('Le fichier .env local est absent ou non modifiable. Aucun secret n’a été supprimé.');

            return self::FAILURE;
        }

        $contents = file_get_contents($path);

        if (! is_string($contents)) {
            $this->error('Le fichier .env local ne peut pas être lu.');

            return self::FAILURE;
        }

        $updatedContents = $contents;

        foreach (array_keys(self::ENVIRONMENT_CREDENTIALS) as $environmentName) {
            $pattern = '/^[ \t]*(?:export[ \t]+)?'.preg_quote($environmentName, '/').'[ \t]*=.*(?:\r?\n|$)/m';
            $updatedContents = preg_replace($pattern, '', $updatedContents) ?? $updatedContents;
        }

        if ($updatedContents !== $contents && file_put_contents($path, $updatedContents, LOCK_EX) === false) {
            $this->error('Les secrets sont dans le coffre, mais le fichier .env n’a pas pu être nettoyé.');

            return self::FAILURE;
        }

        $this->info('Les variables d’intégration ont été retirées du .env local. APP_KEY et les identifiants DB restent des secrets de démarrage externes au coffre.');

        return self::SUCCESS;
    }
}
