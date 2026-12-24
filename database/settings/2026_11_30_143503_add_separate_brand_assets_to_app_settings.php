<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('app.navbar_logo_url', null);
        $this->migrator->add('app.footer_logo_url', null);
        $this->migrator->add('app.favicon_ico_url', null);
        $this->migrator->add('app.favicon_svg_url', null);
    }
};
