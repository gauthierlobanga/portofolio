<?php

namespace App\Mail;

use App\Models\Newsletter;
use App\Models\NewsletterCampaign;
use App\Models\NewsletterSend;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

class NewsletterCampaignMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public NewsletterCampaign $campaign,
        public Newsletter $subscriber,
        public ?NewsletterSend $send = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->campaign->sujet,
        );
    }

    public function content(): Content
    {
        $openTrackingUrl = $this->send
            ? URL::signedRoute('newsletter.track.open', ['send' => $this->send->getKey()])
            : null;

        $bodyHtml = $this->rewriteLinksForTracking((string) str($this->campaign->contenu_html)->sanitizeHtml());

        return new Content(
            view: 'emails.newsletter-campaign',
            with: [
                'campaign' => $this->campaign,
                'subscriber' => $this->subscriber,
                'bodyHtml' => $bodyHtml,
                'openTrackingUrl' => $openTrackingUrl,
                'preferencesUrl' => route('newsletter.preferences', ['token' => $this->subscriber->token_confirmation]),
                'unsubscribeUrl' => route('newsletter.unsubscribe', ['token' => $this->subscriber->token_confirmation]),
            ],
        );
    }

    private function rewriteLinksForTracking(string $html): string
    {
        if (! $this->send) {
            return $html;
        }

        return (string) preg_replace_callback(
            '/href=("|\')(https?:\/\/[^"\']+)\1/i',
            function (array $matches): string {
                $url = html_entity_decode($matches[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

                if (! in_array($scheme, ['http', 'https'], true)) {
                    return $matches[0];
                }

                $tracked = URL::signedRoute('newsletter.track.click', [
                    'send' => $this->send->getKey(),
                    'url' => $url,
                ]);

                return 'href="'.e($tracked).'"';
            },
            $html
        );
    }
}
