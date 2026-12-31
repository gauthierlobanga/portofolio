<?php

namespace App\Actions\Seo;

use App\Models\Announcement;
use App\Models\Formation;
use App\Models\Post;
use App\Models\Project;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Route;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;

class BuildPublicSitemap
{
    public function handle(): Sitemap
    {
        $sitemap = Sitemap::create();

        $staticPages = [
            ['route' => 'home', 'priority' => 1.0, 'frequency' => Url::CHANGE_FREQUENCY_DAILY],
            ['route' => 'formations.index', 'priority' => 0.9, 'frequency' => Url::CHANGE_FREQUENCY_WEEKLY],
            ['route' => 'formateurs.index', 'priority' => 0.7, 'frequency' => Url::CHANGE_FREQUENCY_MONTHLY],
            ['route' => 'posts.index', 'priority' => 0.9, 'frequency' => Url::CHANGE_FREQUENCY_DAILY],
            ['route' => 'services.index', 'priority' => 0.8, 'frequency' => Url::CHANGE_FREQUENCY_WEEKLY],
            ['route' => 'projects.index', 'priority' => 0.8, 'frequency' => Url::CHANGE_FREQUENCY_WEEKLY],
            ['route' => 'community', 'priority' => 0.7, 'frequency' => Url::CHANGE_FREQUENCY_DAILY],
            ['route' => 'concours.index', 'priority' => 0.7, 'frequency' => Url::CHANGE_FREQUENCY_DAILY],
            ['route' => 'concours.leaderboard', 'priority' => 0.5, 'frequency' => Url::CHANGE_FREQUENCY_DAILY],
            ['route' => 'about', 'priority' => 0.6, 'frequency' => Url::CHANGE_FREQUENCY_MONTHLY],
            ['route' => 'work-with-us', 'priority' => 0.6, 'frequency' => Url::CHANGE_FREQUENCY_MONTHLY],
            ['route' => 'help.center', 'priority' => 0.6, 'frequency' => Url::CHANGE_FREQUENCY_MONTHLY],
            ['route' => 'faq', 'priority' => 0.6, 'frequency' => Url::CHANGE_FREQUENCY_MONTHLY],
            ['route' => 'contact', 'priority' => 0.6, 'frequency' => Url::CHANGE_FREQUENCY_MONTHLY],
            ['route' => 'gallery', 'priority' => 0.5, 'frequency' => Url::CHANGE_FREQUENCY_MONTHLY],
            ['route' => 'skill', 'priority' => 0.5, 'frequency' => Url::CHANGE_FREQUENCY_MONTHLY],
            ['route' => 'learners.index', 'priority' => 0.5, 'frequency' => Url::CHANGE_FREQUENCY_WEEKLY],
            ['route' => 'premium.index', 'priority' => 0.5, 'frequency' => Url::CHANGE_FREQUENCY_MONTHLY],
            ['route' => 'legal', 'priority' => 0.2, 'frequency' => Url::CHANGE_FREQUENCY_YEARLY],
            ['route' => 'privacy', 'priority' => 0.2, 'frequency' => Url::CHANGE_FREQUENCY_YEARLY],
            ['route' => 'terms', 'priority' => 0.2, 'frequency' => Url::CHANGE_FREQUENCY_YEARLY],
            ['route' => 'cookies', 'priority' => 0.2, 'frequency' => Url::CHANGE_FREQUENCY_YEARLY],
        ];

        foreach ($staticPages as $page) {
            if (! Route::has($page['route'])) {
                continue;
            }

            $sitemap->add(Url::create(route($page['route']))
                ->setChangeFrequency($page['frequency'])
                ->setPriority($page['priority']));
        }

        Post::published()->latest('published_at')->each(function (Post $post) use ($sitemap): void {
            $sitemap->add($post->toSitemapTag());
        });

        Project::active()->latest()->each(function (Project $project) use ($sitemap): void {
            $sitemap->add($project->toSitemapTag());
        });

        Service::active()->latest()->each(function (Service $service) use ($sitemap): void {
            $sitemap->add($service->toSitemapTag());
        });

        Formation::published()->latest('published_at')->each(function (Formation $formation) use ($sitemap): void {
            $sitemap->add($formation->toSitemapTag());
        });

        Announcement::query()
            ->where('event_type', 'competition')
            ->where('target_audience', 'all')
            ->where('is_active', true)
            ->where(function (Builder $query): void {
                $query->whereNull('starts_at')->orWhere('starts_at', '<=', now());
            })
            ->latest('updated_at')
            ->each(function (Announcement $competition) use ($sitemap): void {
                $sitemap->add(Url::create(route('concours.show', $competition))
                    ->setLastModificationDate($competition->updated_at)
                    ->setChangeFrequency(Url::CHANGE_FREQUENCY_WEEKLY)
                    ->setPriority(0.7));
            });

        User::query()
            ->where('public_learning_profile', true)
            ->where('is_active', true)
            ->whereNotNull('email_verified_at')
            ->latest('updated_at')
            ->each(function (User $learner) use ($sitemap): void {
                $sitemap->add(Url::create(route('learners.show', $learner))
                    ->setLastModificationDate($learner->updated_at)
                    ->setChangeFrequency(Url::CHANGE_FREQUENCY_MONTHLY)
                    ->setPriority(0.4));
            });

        User::query()
            ->publicTrainer()
            ->select(['id', 'updated_at'])
            ->latest('updated_at')
            ->each(function (User $trainer) use ($sitemap): void {
                $sitemap->add(Url::create(route('formateurs.show', $trainer))
                    ->setLastModificationDate($trainer->updated_at)
                    ->setChangeFrequency(Url::CHANGE_FREQUENCY_MONTHLY)
                    ->setPriority(0.5));
            });

        return $sitemap;
    }
}
