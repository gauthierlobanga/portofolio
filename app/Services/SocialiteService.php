<?php

namespace App\Services;

use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use RuntimeException;

final class SocialiteService
{
    /** @var list<string> */
    private const ALLOWED_PROVIDERS = ['google', 'github', 'facebook'];

    public function isProviderEnabled(string $provider): bool
    {
        return in_array($provider, self::ALLOWED_PROVIDERS, true)
            && (bool) config("socialite.providers.{$provider}.enabled")
            && filled(config("services.{$provider}.client_id"))
            && filled(config("services.{$provider}.client_secret"));
    }

    /** @return array<string, array<string, mixed>> */
    public function getEnabledProviders(): array
    {
        return collect(self::ALLOWED_PROVIDERS)
            ->filter(fn (string $provider): bool => $this->isProviderEnabled($provider))
            ->mapWithKeys(fn (string $provider): array => [$provider => config("socialite.providers.{$provider}", [])])
            ->all();
    }

    public function findOrCreateUser(
        SocialiteUser $socialUser,
        string $provider,
        ?User $authenticatedUser = null,
    ): User {
        if (! in_array($provider, self::ALLOWED_PROVIDERS, true)) {
            throw new RuntimeException('Ce fournisseur de connexion n’est pas pris en charge.');
        }

        $providerId = trim((string) $socialUser->getId());
        $email = $this->providerEmail($socialUser, $provider);

        if ($providerId === '' || $email === null) {
            throw new RuntimeException('Le fournisseur doit confirmer votre adresse e-mail pour continuer.');
        }

        return DB::transaction(function () use ($authenticatedUser, $email, $provider, $providerId, $socialUser): User {
            $socialAccount = SocialAccount::query()
                ->where('provider', $provider)
                ->where('provider_id', $providerId)
                ->lockForUpdate()
                ->first();

            if ($socialAccount) {
                $user = $socialAccount->user;

                if (! $user || ! $user->is_active) {
                    throw new RuntimeException('Ce compte est indisponible. Contactez l’administrateur.');
                }

                if ($authenticatedUser && $socialAccount->user_id !== $authenticatedUser->getKey()) {
                    throw new RuntimeException('Ce compte social est déjà associé à un autre utilisateur.');
                }

                return $user;
            }

            if ($authenticatedUser) {
                if (strcasecmp($authenticatedUser->email, $email) !== 0) {
                    throw new RuntimeException('Utilisez la même adresse e-mail que celle de votre compte pour associer ce fournisseur.');
                }

                $user = $authenticatedUser;
            } else {
                $normalizedEmail = Str::lower($email);
                $user = User::query()
                    ->whereRaw('LOWER(email) = ?', [$normalizedEmail])
                    ->lockForUpdate()
                    ->first();

                if ($user && $user->email_verified_at === null) {
                    throw new RuntimeException('Connectez-vous avec votre mot de passe et vérifiez votre adresse avant d’associer ce compte social.');
                }

                $user ??= User::query()->create([
                    'name' => $socialUser->getName() ?: $socialUser->getNickname() ?: Str::before($email, '@'),
                    'email' => $normalizedEmail,
                    'password' => Str::random(64),
                    'email_verified_at' => now(),
                ]);
            }

            if (! $user->is_active) {
                throw new RuntimeException('Ce compte est indisponible. Contactez l’administrateur.');
            }

            $user->socialAccounts()->create([
                'provider' => $provider,
                'provider_id' => $providerId,
                'avatar_url' => $socialUser->getAvatar(),
            ]);

            return $user;
        }, attempts: 3);
    }

    private function providerEmail(SocialiteUser $socialUser, string $provider): ?string
    {
        if ($provider === 'google') {
            $isVerified = filter_var(data_get($socialUser->getRaw(), 'email_verified', false), FILTER_VALIDATE_BOOLEAN);
            $email = $socialUser->getEmail();

            return $isVerified && filter_var($email, FILTER_VALIDATE_EMAIL) ? Str::lower($email) : null;
        }

        if ($provider === 'facebook') {
            $email = $socialUser->getEmail();

            return filter_var($email, FILTER_VALIDATE_EMAIL) ? Str::lower($email) : null;
        }

        $token = $socialUser->token ?? null;

        if (! is_string($token) || $token === '') {
            return null;
        }

        $response = Http::withToken($token)
            ->acceptJson()
            ->withHeaders(['X-GitHub-Api-Version' => '2022-11-28'])
            ->timeout(8)
            ->get('https://api.github.com/user/emails');

        if (! $response->successful() || ! is_array($response->json())) {
            return null;
        }

        $email = collect($response->json())
            ->first(fn (mixed $item): bool => is_array($item)
                && ($item['primary'] ?? false) === true
                && ($item['verified'] ?? false) === true)['email'] ?? null;

        return is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
    }
}
