<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\ValueObjects\UserPreferences;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LocaleController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'locale' => ['required', 'string', Rule::in(UserPreferences::AVAILABLE_LANGUAGES)],
        ]);

        $locale = $validated['locale'];
        $request->session()->put('locale', $locale);

        $user = $request->user();

        if ($user instanceof User) {
            $user->setPreference(UserPreferences::KEY_LANGUAGE, $locale);
        }

        return redirect()->to($this->safeReturnUrl($request));
    }

    private function safeReturnUrl(Request $request): string
    {
        $referer = $request->headers->get('referer');
        $parts = is_string($referer) ? parse_url($referer) : false;

        if (! is_array($parts)
            || ! is_string($parts['host'] ?? null)
            || strcasecmp($parts['host'], $request->getHost()) !== 0
            || ! is_string($parts['path'] ?? null)
            || ! str_starts_with($parts['path'], '/')
            || ($parts['port'] ?? (($parts['scheme'] ?? null) === 'https' ? 443 : 80)) !== $request->getPort()) {
            return route('home');
        }

        $query = isset($parts['query']) ? '?'.$parts['query'] : '';

        return $request->getSchemeAndHttpHost().$parts['path'].$query;
    }
}
