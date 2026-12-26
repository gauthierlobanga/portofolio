<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\SocialAccount;
use App\Models\User;
use App\Services\SocialiteService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\AbstractProvider;
use RuntimeException;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Throwable;

final class SocialiteController extends Controller
{
    public function redirect(string $provider, SocialiteService $socialite): RedirectResponse
    {
        abort_unless($socialite->isProviderEnabled($provider), 404);

        $driver = Socialite::driver($provider);

        if ($driver instanceof AbstractProvider) {
            if ($provider === 'github') {
                $driver->scopes(['user:email']);
            } elseif ($provider === 'facebook') {
                $driver->scopes(['email']);
            }
        }

        return $driver->redirect();
    }

    public function callback(Request $request, string $provider, SocialiteService $socialite): RedirectResponse
    {
        abort_unless($socialite->isProviderEnabled($provider), 404);

        if ($request->filled('error')) {
            if ($request->session()->get('socialite.reauthentication_provider') === $provider) {
                $request->session()->forget('socialite.reauthentication_provider');

                return redirect()->route('password.confirm')->withErrors([
                    'social_reauthentication' => __('La confirmation via le fournisseur a été annulée.'),
                ]);
            }

            return redirect()->route('login')->withErrors([
                'social' => 'La connexion avec ce fournisseur a été annulée.',
            ]);
        }

        try {
            $socialUser = Socialite::driver($provider)->user();
        } catch (Throwable $exception) {
            Log::notice('Échec de communication avec un fournisseur OAuth.', [
                'provider' => $provider,
                'exception' => $exception::class,
            ]);

            if ($request->session()->get('socialite.reauthentication_provider') === $provider) {
                $request->session()->forget('socialite.reauthentication_provider');

                return redirect()->route('password.confirm')->withErrors([
                    'social_reauthentication' => __('La confirmation a échoué. Réessayez ou utilisez une autre méthode.'),
                ]);
            }

            return redirect()->route('login')->withErrors([
                'social' => __('Le service de connexion :provider est temporairement indisponible. Réessayez ou utilisez votre adresse e-mail.', [
                    'provider' => match ($provider) {
                        'google' => 'Google',
                        'github' => 'GitHub',
                        'facebook' => 'Facebook',
                        default => __('ce fournisseur'),
                    },
                ]),
            ]);
        }

        if ($request->session()->pull('socialite.reauthentication_provider') === $provider) {
            return $this->completeReauthentication($request, $provider, trim((string) $socialUser->getId()));
        }

        $authenticatedUser = Auth::user() instanceof User ? Auth::user() : null;

        try {
            $user = $socialite->findOrCreateUser(
                $socialUser,
                $provider,
                $authenticatedUser,
            );
        } catch (RuntimeException $exception) {
            Log::notice('Échec de connexion OAuth.', ['provider' => $provider]);

            return redirect()->route('login')->withErrors([
                'social' => $exception->getMessage(),
            ]);
        } catch (Throwable $exception) {
            Log::notice('Échec de connexion OAuth.', [
                'provider' => $provider,
                'exception' => $exception::class,
            ]);

            return redirect()->route('login')->withErrors([
                'social' => __('La connexion a échoué. Réessayez ou utilisez votre adresse e-mail.'),
            ]);
        }

        if ($authenticatedUser === null && $user->hasEnabledTwoFactorAuthentication()) {
            $request->session()->regenerate();
            $request->session()->put([
                'login.id' => $user->getKey(),
                'login.remember' => false,
            ]);

            return redirect()->route('two-factor.login');
        }

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('auth.password_confirmed_at', now()->unix());

        if ($user->wasRecentlyCreated && $user->passkeys()->doesntExist()) {
            $request->session()->put('passkey-enrollment-prompt-user-id', $user->getKey());
        }

        return redirect()->intended(route('dashboard'));
    }

    public function reauthRedirect(Request $request, string $provider, SocialiteService $socialite): RedirectResponse
    {
        abort_unless($socialite->isProviderEnabled($provider), 404);

        $user = $request->user();
        abort_unless($user instanceof User, 403);
        abort_unless($user->socialAccounts()->where('provider', $provider)->exists(), 404);

        $driver = Socialite::driver($provider);

        if ($provider === 'google' && $driver instanceof AbstractProvider) {
            $driver->with(['prompt' => 'login', 'max_age' => '0']);
        }

        $request->session()->put('socialite.reauthentication_provider', $provider);

        return $driver->redirect();
    }

    private function completeReauthentication(Request $request, string $provider, string $providerId): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $isLinkedIdentity = $providerId !== '' && SocialAccount::query()
            ->where('user_id', $user->getKey())
            ->where('provider', $provider)
            ->where('provider_id', $providerId)
            ->exists();

        if (! $isLinkedIdentity) {
            return redirect()->route('password.confirm')->withErrors([
                'social_reauthentication' => __('Le compte choisi ne correspond pas au fournisseur déjà associé à GauDev.'),
            ]);
        }

        $request->session()->regenerate();
        $request->session()->put('auth.password_confirmed_at', now()->unix());

        return redirect()->intended(route('dashboard'));
    }

    public function requestPasswordSetup(Request $request): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);
        abort_unless(
            $user->socialAccounts()->whereIn('provider', ['google', 'github', 'facebook'])->exists(),
            404,
        );

        try {
            $status = Password::sendResetLink(['email' => $user->email]);
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors([
                'password_setup' => __('Impossible d’envoyer le lien pour le moment. Réessayez plus tard.'),
            ]);
        }

        if ($status !== Password::RESET_LINK_SENT) {
            return back()->withErrors([
                'password_setup' => __($status),
            ]);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', __('Un lien sécurisé pour définir votre mot de passe GauDev a été envoyé à l’adresse vérifiée de votre compte. Ouvrez-le, choisissez votre mot de passe, puis reconnectez-vous pour confirmer votre identité et terminer la configuration de la sécurité.'));
    }
}
