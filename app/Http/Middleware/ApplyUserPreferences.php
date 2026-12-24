<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\WorldLocationService;
use App\ValueObjects\UserPreferences;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Number;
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
        Carbon::setLocale($locale);

        if (! session()->has('country')) {
            try {
                app(WorldLocationService::class)->detectLocation($request->ip());
            } catch (\Throwable) {
            }
        }

        $country = session('country');
        $numberLocale = is_string($country) && preg_match('/^[A-Za-z]{2}$/', $country) === 1
            ? $locale.'_'.strtoupper($country)
            : $locale;

        Number::useLocale($numberLocale);

        return $next($request);
    }
}
