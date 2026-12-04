<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $properties = [
            'app.contact_auto_reply_enabled' => true,
            'app.contact_auto_reply_message' => null,
            'app.notify_site_visits' => true,
        ];

        foreach ($properties as $property => $defaultValue) {
            if (! $this->migrator->exists($property)) {
                $this->migrator->add($property, $defaultValue);
            }
        }
    }
};
