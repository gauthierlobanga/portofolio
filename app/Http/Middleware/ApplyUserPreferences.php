<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\ValueObjects\UserPreferences;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ApplyUserPreferences
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = session('locale', config('app.locale'));

        if (Auth::check() && Auth::user() instanceof User) {
            $user = Auth::user();
            $locale = $user->getPreferencesObject()->getLanguage();
            session(['locale' => $locale]);

            if (! session()->has('country') && $user->getPreference('country')) {
                session(['country' => $user->getPreference('country')]);
            }
            if (! session()->has('currency') && $user->getPreference(UserPreferences::KEY_CURRENCY)) {
                session(['currency' => $user->getPreference(UserPreferences::KEY_CURRENCY)]);
            }
        }

        if (! in_array($locale, UserPreferences::AVAILABLE_LANGUAGES, true)) {
            $locale = config('app.locale');
        }

        App::setLocale($locale);

        return $next($request);
    }
}
