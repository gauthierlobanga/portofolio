<?php

namespace App\Http\Controllers;

use App\Actions\Newsletter\SubscribeToNewsletter;
use App\Models\Newsletter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        $subscriber->desactiver();

        return redirect()->route('home')->with('flash', 'Vous vous êtes désinscrit de la newsletter.');
    }
}
