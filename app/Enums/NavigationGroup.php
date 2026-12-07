<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum NavigationGroup implements HasLabel
{
    case Pilotage;

    case Announcements;

    case Shop;

    case Blog;

    case Settings;

    case Users;

    case Communication;

    case Share;

    case World;

    case Content;

    case Security;

    case Portfolio;

    public function getLabel(): string
    {
        return match ($this) {
            self::Pilotage => __('Pilotage'),
            self::Announcements => __('Annonces'),
            self::Shop => __('Boutique'),
            self::Blog => __('Blog'),
            self::Settings => __('Paramètres'),
            self::Users => __('Utilisateurs'),
            self::Communication => __('Communication'),
            self::Share => __('Partage'),
            self::World => __('Monde'),
            self::Content => __('Contenu'),
            self::Security => __('Sécurité'),
            self::Portfolio => __('Portfolio'),
        };
    }
}
