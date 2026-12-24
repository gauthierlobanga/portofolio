<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        if ($this->migrator->exists('app.contact_hero_subtitle')) {
            $this->migrator->update('app.contact_hero_subtitle', static function ($subtitle): string {
                return $subtitle === 'Notre équipe est disponible pour répondre à toutes vos questions et vous accompagner dans vos projets de développement rural.'
                    ? 'Un projet web, une question sur les formations GauDev ou besoin d’un accompagnement ? Présentez votre objectif ; nous vous répondrons avec les prochaines étapes.'
                    : (string) $subtitle;
            });
        }
    }
};
