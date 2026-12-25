<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\SocialiteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Laravel\Socialite\Facades\Socialite;
use RuntimeException;
use Throwable;

final class SocialiteController extends Controller
{
    public function redirect(string $provider, SocialiteService $socialite): RedirectResponse
    {
        abort_unless($socialite->isProviderEnabled($provider), 404);

        $driver = Socialite::driver($provider);

        if ($provider === 'github') {
            $driver->scopes(['user:email']);
        }

        return $driver->redirect();
    }

    public function callback(Request $request, string $provider, SocialiteService $socialite): RedirectResponse
    {
        abort_unless($socialite->isProviderEnabled($provider), 404);

        if ($request->filled('error')) {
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

            return redirect()->route('login')->withErrors([
                'social' => __('Le service de connexion :provider est temporairement indisponible. Réessayez ou utilisez votre adresse e-mail.', [
                    'provider' => $provider === 'google' ? 'Google' : 'GitHub',
                ]),
            ]);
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

        if ($user->wasRecentlyCreated && $user->passkeys()->doesntExist()) {
            $request->session()->put([
                'passkey-enrollment-prompt-user-id' => $user->getKey(),
                'auth.password_confirmed_at' => now()->unix(),
            ]);
        }

        return redirect()->intended(route('dashboard'));
    }

    public function requestPasswordSetup(Request $request): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);
        abort_unless(
            $user->socialAccounts()->whereIn('provider', ['google', 'github'])->exists(),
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
