<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->update('app.floating_assistant_audience', static function (mixed $value): string {
            return $value === 'super_admin' ? 'all' : (string) $value;
        });
    }
};
