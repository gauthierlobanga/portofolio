<?php

namespace App\Http\Controllers;

use App\Actions\Newsletter\SubscribeToNewsletter;
use App\Models\Newsletter;
use App\Models\NewsletterSend;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;

class NewsletterController extends Controller
{
    public function subscribe(Request $request, SubscribeToNewsletter $subscribeToNewsletter): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email:rfc', 'max:254'],
        ]);

        $subscribeToNewsletter($validated['email'], 'formulaire', 'formulaire');

        return back()->with('flash', 'Si cette adresse peut être inscrite, vous recevrez un courriel de confirmation.');
    }

    public function confirm(string $token): RedirectResponse
    {
        $subscriber = Newsletter::where('token_confirmation', $token)->firstOrFail();

        if (! $subscriber->confirmed_at) {
            if ($subscriber->confirmationExpired()) {
                return redirect()->route('home')->with('flash', 'Ce lien de confirmation a expiré. Renseignez à nouveau votre adresse dans le formulaire de newsletter pour recevoir un nouveau lien.');
            }

            $subscriber->confirmer();

            return redirect()->route('home')->with('flash', 'Votre inscription a été confirmée avec succès.');
        }

        $message = $subscriber->is_active
            ? 'Cette inscription avait déjà été confirmée.'
            : 'Cette adresse est désabonnée. Vous pouvez envoyer une nouvelle demande depuis le site.';

        return redirect()->route('home')->with('flash', $message);
    }

    public function showPreferences(string $token): View
    {
        $subscriber = Newsletter::where('token_confirmation', $token)->firstOrFail();

        return view('pages.newsletters.preferences', [
            'subscriber' => $subscriber,
            'token' => $token,
        ]);
    }

    public function updatePreferences(Request $request, string $token): RedirectResponse
    {
        $subscriber = Newsletter::where('token_confirmation', $token)->firstOrFail();

        $validated = $request->validate([
            'categories' => ['nullable', 'array'],
            'categories.*' => ['in:formations,projets,articles,evenements'],
            'frequence' => ['required', 'in:toutes,hebdomadaire,mensuel'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $preferences = is_array($subscriber->preferences) ? $subscriber->preferences : [];
        $preferences['categories'] = array_values($validated['categories'] ?? []);
        $preferences['frequence'] = $validated['frequence'];

        $subscriber->preferences = $preferences;

        if ($request->boolean('is_active', true)) {
            $subscriber->is_active = true;
            $subscriber->confirmed_at ??= now();
        } else {
            $subscriber->is_active = false;
        }

        $subscriber->save();

        return back()->with('flash', __('Vos préférences de newsletter ont été enregistrées.'));
    }

    public function trackOpen(NewsletterSend $send): Response
    {
        $send->loadMissing('campaign');
        $send->marquerOuvert();

        $transparentGif = base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7');

        return response($transparentGif, 200, [
            'Content-Type' => 'image/gif',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
        ]);
    }

    public function trackClick(Request $request, NewsletterSend $send): RedirectResponse
    {
        $send->loadMissing('campaign');
        $send->marquerOuvert();
        $send->marquerClique();

        $targetUrl = (string) $request->query('url', route('home'));
        $scheme = strtolower((string) parse_url($targetUrl, PHP_URL_SCHEME));

        if (! in_array($scheme, ['http', 'https'], true) || ! filter_var($targetUrl, FILTER_VALIDATE_URL)) {
            return redirect()->route('home');
        }

        return redirect()->away($targetUrl);
    }

    public function showUnsubscribe(string $token): View
    {
        Newsletter::where('token_confirmation', $token)->firstOrFail();

        return view('pages.newsletters.unsubscribe', ['token' => $token]);
    }

    public function unsubscribe(string $token): RedirectResponse
    {
        $subscriber = Newsletter::where('token_confirmation', $token)->firstOrFail();

        if (! $subscriber->confirmed_at) {
            $subscriber->token_confirmation = Str::random(60);
            $subscriber->save();
        }

        $latestSend = $subscriber->envois()->latest('created_at')->first();
        if ($latestSend instanceof NewsletterSend && $latestSend->status !== NewsletterSend::STATUS_DESABONNE) {
            $latestSend->loadMissing('campaign', 'newsletter');
            $latestSend->marquerDesabonne();
        } else {
            $subscriber->desactiver();
        }

        return redirect()->route('home')->with('flash', 'Vous vous êtes désinscrit de la newsletter.');
    }
}
