<?php

namespace App\Console\Commands;

use App\Jobs\DispatchNewsletterCampaignJob;
use App\Models\NewsletterCampaign;
use Illuminate\Console\Command;

class ProcessScheduledNewsletterCampaigns extends Command
{
    protected $signature = 'app:process-newsletter-campaigns';

    protected $description = 'Dispatch scheduled newsletter campaigns whose send time has arrived';

    public function handle(): int
    {
        $campaigns = NewsletterCampaign::query()
            ->where('status', NewsletterCampaign::STATUS_PROGRAMME)
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<=', now())
            ->get(['id', 'titre']);

        foreach ($campaigns as $campaign) {
            DispatchNewsletterCampaignJob::dispatch((string) $campaign->getKey());
        }

        $this->info("{$campaigns->count()} campagne(s) planifiée(s) mise(s) en file d’envoi.");

        return self::SUCCESS;
    }
}
