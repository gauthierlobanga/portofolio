<?php

namespace App\Jobs;

use App\Mail\NewsletterCampaignMail;
use App\Models\Newsletter;
use App\Models\NewsletterCampaign;
use App\Models\NewsletterSend;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class DispatchNewsletterCampaignJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public function __construct(
        public string $campaignId,
    ) {}

    public function handle(): void
    {
        $lock = Cache::lock('newsletter-campaign-dispatch:'.$this->campaignId, 120);

        if (! $lock->get()) {
            return;
        }

        try {
            $campaign = NewsletterCampaign::query()->find($this->campaignId);

            if (! $campaign instanceof NewsletterCampaign) {
                return;
            }

            if (in_array($campaign->status, [NewsletterCampaign::STATUS_ENVOYE, NewsletterCampaign::STATUS_ANNULE], true)) {
                return;
            }

            $sentCount = 0;

            $campaign->targetSubscribersQuery()
                ->orderBy('id')
                ->chunkById(100, function ($subscribers) use ($campaign, &$sentCount): void {
                    foreach ($subscribers as $subscriber) {
                        /** @var Newsletter $subscriber */
                        $existing = NewsletterSend::query()
                            ->where('campaign_id', $campaign->getKey())
                            ->where('newsletter_id', $subscriber->getKey())
                            ->exists();

                        if ($existing) {
                            continue;
                        }

                        $send = NewsletterSend::query()->create([
                            'campaign_id' => $campaign->getKey(),
                            'newsletter_id' => $subscriber->getKey(),
                            'email' => $subscriber->email,
                            'status' => NewsletterSend::STATUS_ENVOYE,
                        ]);

                        try {
                            Mail::to($subscriber->email)->send(new NewsletterCampaignMail($campaign, $subscriber, $send));
                            $sentCount++;
                        } catch (Throwable $exception) {
                            $send->update([
                                'status' => NewsletterSend::STATUS_ERREUR,
                                'metadata' => ['error' => mb_substr($exception->getMessage(), 0, 250)],
                            ]);
                            Log::warning('Failed to send newsletter campaign email.', [
                                'campaign_id' => $campaign->getKey(),
                                'newsletter_id' => $subscriber->getKey(),
                                'message' => $exception->getMessage(),
                            ]);
                        }
                    }
                });

            if ($sentCount > 0) {
                $campaign->incrementerEnvoyes($sentCount);
            }

            $campaign->envoyer();
        } finally {
            $lock->release();
        }
    }
}
