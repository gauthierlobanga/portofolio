<?php

namespace App\Console\Commands;

use App\Models\PortfolioAnalyticsEvent;
use App\Models\PortfolioAnalyticsPresence;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:prune-portfolio-analytics')]
#[Description('Delete old consent-based analytics events and inactive visitor presence.')]
class PrunePortfolioAnalytics extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $deletedCount = PortfolioAnalyticsEvent::query()
            ->where('created_at', '<', now()->subDays(90))
            ->delete();
        $deletedPresenceCount = PortfolioAnalyticsPresence::query()
            ->where('last_seen_at', '<', now()->subDays(30))
            ->delete();

        $this->components->info("Pruned {$deletedCount} analytics event(s) and {$deletedPresenceCount} stale presence record(s).");

        return self::SUCCESS;
    }
}
