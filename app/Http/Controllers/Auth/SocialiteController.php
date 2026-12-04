<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\SocialiteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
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
            $user = $socialite->findOrCreateUser(
                $socialUser,
                $provider,
                Auth::user() instanceof User ? Auth::user() : null,
            );
        } catch (Throwable $exception) {
            Log::notice('Échec de connexion OAuth.', ['provider' => $provider]);

            return redirect()->route('login')->withErrors([
                'social' => $exception instanceof RuntimeException
                    ? $exception->getMessage()
                    : 'La connexion a échoué. Réessayez ou utilisez votre adresse e-mail.',
            ]);
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }
}
