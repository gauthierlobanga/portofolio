<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('about.formation_banner_brand', 'Gaudev Academy');
        $this->migrator->add('about.formation_banner_logo', null);
    }
};
