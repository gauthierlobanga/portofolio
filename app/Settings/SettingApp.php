<?php

namespace App\Settings;

use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\LaravelSettings\Settings;

class SettingApp extends Settings
{
    public string $name = '';

    public string $address = '';

    public ?string $logo_url = null;

    public ?string $navbar_logo_url = null;

    public ?string $footer_logo_url = null;

    public ?string $navbar_logo_light_url = null;

    public ?string $navbar_logo_dark_url = null;

    public ?string $footer_logo_light_url = null;

    public ?string $footer_logo_dark_url = null;

    public ?string $favicon_ico_url = null;

    public ?string $favicon_svg_url = null;

    public ?string $secondary_email = null;

    public array $addresses = [];

    public string $phone = '';

    public string $email = '';

    public bool $filament_language_switcher_enabled = true;

    public bool $floating_assistant_enabled = true;

    public string $floating_assistant_audience = 'super_admin';

    public ?string $contact_hero_badge = null;

    public ?string $contact_hero_title = null;

    public ?string $contact_hero_subtitle = null;

    public ?string $contact_form_heading = null;

    public ?string $contact_form_description = null;

    public ?string $contact_support_title = null;

    public ?string $contact_support_description = null;

    public ?string $contact_offices_title = null;

    public bool $contact_auto_reply_enabled = true;

    public ?string $contact_auto_reply_message = null;

    public bool $notify_site_visits = true;

    // Réseaux sociaux
    public ?string $github_url = null;

    public ?string $facebook_url = null;

    public ?string $instagram_url = null;

    public ?string $x_url = null;

    public ?string $linkedin_url = null;

    public ?string $youtube_url = null;

    public ?string $stackoverflow_url = null;

    public ?string $cv_url = null;

    public function logoUrl(): ?string
    {
        return $this->navbarLogoUrl();
    }

    public function navbarLogoUrl(): ?string
    {
        return $this->navbarLogoLightUrl();
    }

    public function navbarLogoLightUrl(): ?string
    {
        return static::publicLogoUrl($this->navbar_logo_light_url ?: $this->navbar_logo_url ?: $this->logo_url);
    }

    public function navbarLogoDarkUrl(): ?string
    {
        return static::publicLogoUrl($this->navbar_logo_dark_url ?: $this->navbar_logo_light_url ?: $this->navbar_logo_url ?: $this->logo_url);
    }

    public function footerLogoUrl(): ?string
    {
        return $this->footerLogoLightUrl();
    }

    public function footerLogoLightUrl(): ?string
    {
        return static::publicLogoUrl($this->footer_logo_light_url ?: $this->footer_logo_url ?: $this->logo_url);
    }

    public function footerLogoDarkUrl(): ?string
    {
        return static::publicLogoUrl($this->footer_logo_dark_url ?: $this->footer_logo_light_url ?: $this->footer_logo_url ?: $this->logo_url);
    }

    public function faviconIcoUrl(): string
    {
        return static::publicLogoUrl($this->favicon_ico_url) ?: asset('favicon.ico');
    }

    public function faviconSvgUrl(): string
    {
        return static::publicLogoUrl($this->favicon_svg_url) ?: asset('favicon.svg');
    }

    public function canShowFloatingAssistantTo(?User $user): bool
    {
        if (! $this->floating_assistant_enabled || ! ($user instanceof User)) {
            return false;
        }

        return match ($this->floating_assistant_audience) {
            'super_admin' => $user->hasRole('super_admin'),
            'all' => true,
            default => false,
        };
    }

    public static function publicLogoUrl(?string $value): ?string
    {
        $path = static::normalizeLogoPath($value);

        if (blank($path)) {
            return null;
        }

        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }

        $disk = Storage::disk('public');

        if (config('filesystems.disks.public.driver') === 'local' && ! $disk->exists($path)) {
            return null;
        }

        return $disk->url($path);
    }

    public static function normalizeLogoPath(?string $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        $value = trim($value);

        if (Str::startsWith($value, ['http://', 'https://'])) {
            $path = parse_url($value, PHP_URL_PATH);

            if (is_string($path) && Str::startsWith($path, '/storage/')) {
                return ltrim(Str::after($path, '/storage/'), '/');
            }

            return $value;
        }

        $value = ltrim($value, '/');

        if (Str::startsWith($value, 'storage/')) {
            return ltrim(Str::after($value, 'storage/'), '/');
        }

        return $value;
    }

    public static function group(): string
    {
        return 'app';
    }
}
