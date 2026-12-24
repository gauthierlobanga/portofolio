<?php

use App\Settings\AboutSettings;
use App\Settings\SettingApp;
use App\Support\ExternalUrl;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::main')] class extends Component
{
    public string $appName = 'Gauthier Lobanga';

    public array $socialLinks = [];

    // Nouvelles propriétés pour le footer
    public string $footerCopyright = 'Tous droits réservés.';

    public string $footerText = '';

    public function boot(SettingApp $appSettings): void
    {
        $this->appName = $appSettings->name ?: 'Gauthier Lobanga';
        $this->socialLinks = $this->buildSocialLinks($appSettings);

        // Récupération des paramètres du footer depuis AboutSettings
        $aboutSettings = app(AboutSettings::class);
        $this->footerCopyright = $aboutSettings->footer_copyright ?: 'Tous droits réservés.';
        $this->footerText = $aboutSettings->footer_text ?: '';
    }

    protected function buildSocialLinks(SettingApp $settings): array
    {
        $links = [];

        foreach ([
            'facebook' => $settings->facebook_url,
            'x' => $settings->x_url,
            'linkedin' => $settings->linkedin_url,
            'instagram' => $settings->instagram_url,
            'youtube' => $settings->youtube_url,
        ] as $network => $url) {
            if ($safeUrl = ExternalUrl::forHttp($url)) {
                $links[$network] = $safeUrl;
            }
        }

        return $links;
    }
};
