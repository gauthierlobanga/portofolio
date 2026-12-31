<?php

use App\Actions\Assistant\BuildPortfolioSemanticIndex;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Planification de la génération du sitemap XML
Schedule::command('sitemap:generate')->daily();

Schedule::command('app:prune-portfolio-analytics')->daily()->at('03:15')->withoutOverlapping();

Schedule::command('app:send-trainer-daily-summary')->dailyAt('08:00')->withoutOverlapping();

Schedule::command('app:send-project-deadline-reminders')->dailyAt('08:00')->withoutOverlapping();

Schedule::command('app:send-campus-meeting-reminders')->everyMinute()->withoutOverlapping();

Schedule::command('app:send-learning-lifecycle-reminders')->dailyAt('08:00')->withoutOverlapping();

Schedule::command('app:send-available-learning-activity-notifications')->everyMinute()->withoutOverlapping();

Schedule::command('app:finalize-expired-assessment-attempts')->everyMinute()->withoutOverlapping();

Schedule::command('campus:purge-expired-private-messages')->everyMinute()->withoutOverlapping();

Schedule::command('app:send-weekly-learning-digest')
    ->weeklyOn(1, '08:00')
    ->timezone('Africa/Kinshasa')
    ->withoutOverlapping();

Schedule::command('app:send-announcement-event-reminders')
    ->dailyAt('08:00')
    ->timezone('Africa/Kinshasa')
    ->withoutOverlapping();

Schedule::command('app:send-active-announcement-notifications')->everyMinute()->withoutOverlapping();

Schedule::command('app:process-newsletter-campaigns')->everyMinute()->withoutOverlapping();

Artisan::command('portfolio:search-index', function (): int {
    try {
        $indexedCount = app(BuildPortfolioSemanticIndex::class)->execute();
        $this->info("{$indexedCount} contenus publics indexés pour la recherche sémantique.");

        return 0;
    } catch (Throwable $exception) {
        report($exception);
        $this->error('L’index sémantique n’a pas pu être créé. Consultez les journaux applicatifs.');

        return 1;
    }
})->purpose('Indexe les contenus publics pour la recherche sémantique');

Schedule::command('portfolio:search-index')
    ->daily()
    ->at('03:30')
    ->withoutOverlapping()
    ->when(fn (): bool => filled(config('ai.providers.openai.key')));
