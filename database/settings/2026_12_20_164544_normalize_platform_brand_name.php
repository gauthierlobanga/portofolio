<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        if ($this->migrator->exists('app.name')) {
            $this->migrator->update('app.name', static function (mixed $value): mixed {
                if (! is_string($value)) {
                    return $value;
                }

                return in_array(mb_strtolower(trim($value)), [
                    'gaudev',
                    'gaudev & portofolio',
                    'gaudev & portfolio',
                ], true) ? 'GauDev' : $value;
            });
        }

        if ($this->migrator->exists('about.formation_banner_brand')) {
            $this->migrator->update('about.formation_banner_brand', static fn (mixed $value): mixed => $value === 'Gaudev Academy' ? 'GauDev' : $value);
        }
    }
};
