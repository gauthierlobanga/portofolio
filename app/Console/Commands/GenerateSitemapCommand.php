<?php

namespace App\Console\Commands;

use App\Actions\Seo\BuildPublicSitemap;
use Illuminate\Console\Command;

class GenerateSitemapCommand extends Command
{
    protected $signature = 'sitemap:generate';

    protected $description = 'Génère le sitemap XML du site';

    public function handle(BuildPublicSitemap $buildPublicSitemap): int
    {
        $this->info('Génération du sitemap...');
        $buildPublicSitemap->handle()->writeToFile(public_path('sitemap.xml'));

        $this->info('Sitemap généré : public/sitemap.xml');

        return self::SUCCESS;
    }
}
