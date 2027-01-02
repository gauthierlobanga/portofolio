<?php

use App\Settings\ProjectEstimateSettings;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('project_estimate.hero_badge', 'Studio disponible · réponse sous 24 h ouvrées');
        $this->migrator->add('project_estimate.hero_title', 'Travaillons ensemble');
        $this->migrator->add('project_estimate.hero_accent', 'sur votre solution sur mesure.');
        $this->migrator->add('project_estimate.hero_description', 'Composez votre projet web, SaaS, e-learning ou IA, obtenez une fourchette budgétaire immédiate et réservez votre appel de cadrage avec Gauthier Lobanga.');
        $this->migrator->add('project_estimate.project_types', ProjectEstimateSettings::PROJECT_TYPES);
        $this->migrator->add('project_estimate.timelines', ProjectEstimateSettings::TIMELINES);
        $this->migrator->add('project_estimate.options', ProjectEstimateSettings::OPTIONS);
        $this->migrator->add('project_estimate.promotion_percent', min(100, max(0, (int) config('services.project_estimate.promotion_percent', 0))));
    }
};
