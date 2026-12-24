<?php

namespace App\Actions\Newsletter;

use App\Mail\NewsletterConfirmation;
use App\Models\Newsletter;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class SubscribeToNewsletter
{
    public function __invoke(string $email, string $source = 'formulaire', ?string $origin = null): bool
    {
        $rateLimitKey = 'newsletter-subscribe:'.hash('sha256', (string) request()->ip());

        if (RateLimiter::tooManyAttempts($rateLimitKey, 3)) {
            throw ValidationException::withMessages([
                'email' => 'Trop de demandes. Réessayez dans une minute.',
            ]);
        }

        RateLimiter::hit($rateLimitKey, 60);

        $normalizedEmail = Str::lower(trim($email));
        $emailRateLimitKey = 'newsletter-confirmation-email:'.hash('sha256', $normalizedEmail);

        if (RateLimiter::tooManyAttempts($emailRateLimitKey, 3)) {
            throw ValidationException::withMessages([
                'email' => 'Trop de courriels de confirmation ont été demandés pour cette adresse. Réessayez plus tard.',
            ]);
        }

        $subscriber = Newsletter::withTrashed()->where('email', $normalizedEmail)->first();

        if ($subscriber?->confirmed_at && $subscriber->is_active) {
            return true;
        }

        $subscriber ??= new Newsletter(['email' => $normalizedEmail]);

        if ($subscriber->trashed()) {
            $subscriber->restore();
        }

        if ($subscriber->confirmed_at && ! $subscriber->is_active) {
            $subscriber->confirmed_at = null;
        }

        $subscriber->token_confirmation = Str::random(60);
        $subscriber->confirmation_sent_at = now();
        $subscriber->confirmation_expires_at = now()->addHours(48);
        $subscriber->is_active = false;
        $subscriber->source = in_array($source, ['formulaire', 'compte', 'import'], true) ? $source : 'formulaire';
        $subscriber->ip_address = request()->ip();
        $subscriber->user_agent = Str::limit((string) request()->userAgent(), 255, '');
        $subscriber->metadata = array_merge($subscriber->metadata ?? [], array_filter(['origin' => $origin]));
        $subscriber->save();

        RateLimiter::hit($emailRateLimitKey, 3600);

        try {
            Mail::to($subscriber->email)->send(new NewsletterConfirmation($subscriber));
        } catch (Throwable $exception) {
            Log::warning('Newsletter confirmation email could not be sent.', [
                'newsletter_id' => $subscriber->getKey(),
                'exception' => $exception,
            ]);

            return false;
        }

        return true;
    }
}
