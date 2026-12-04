<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('app.navbar_logo_light_url', null);
        $this->migrator->add('app.navbar_logo_dark_url', null);
        $this->migrator->add('app.footer_logo_light_url', null);
        $this->migrator->add('app.footer_logo_dark_url', null);
    }
};
