<?php

namespace App\Enums;

use BackedEnum;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

enum NavigationGroup implements HasIcon, HasLabel
{
    case Shop;

    case Blog;

    case Settings;

    case Profile;

    case Shield;

    case Contact;

    case Notification;

    case About;

    case Help;

    case Terms;

    case PrivacyPolicy;

    case SupportTechnique;

    case SupportClient;

    case Share;

    case World;

    case Organisation;

    case Content;

    case CRM;

    case Vitrine;

    public function getLabel(): string
    {
        return match ($this) {
            self::Shop => __('Boutique'),
            self::Blog => __('Blog'),
            self::Settings => __('Paramètres'),
            self::Profile => __('Compte'),
            self::Shield => __('Sécurité'),
            self::Contact => __('Contacts'),
            self::Notification => __('Notifications'),
            self::About => __('À propos'),
            self::Help => __('Aide'),
            self::Terms => __('Conditions d’utilisation'),
            self::PrivacyPolicy => __('Confidentialité'),
            self::SupportTechnique => __('Assistance technique'),
            self::SupportClient => __('Assistance client'),
            self::Share => __('Partage'),
            self::Vitrine => __('Vitrine'),
            self::Content => __('Contenu'),
            self::CRM => __('CRM'),
            self::World => __('Monde'),
            self::Organisation => __('Entreprise'),
        };
    }

    public function getIcon(): string|BackedEnum|Htmlable|null
    {
        return match ($this) {
            self::Shop => Heroicon::OutlinedShoppingCart,
            self::Blog => null,
            self::Settings => null,
            self::Profile => Heroicon::OutlinedUsers,
            self::Shield => Heroicon::OutlinedShieldCheck,
            self::Contact => Heroicon::OutlinedChatBubbleLeftRight,
            self::Notification => Heroicon::OutlinedBellAlert,
            self::About => Heroicon::OutlinedInformationCircle,
            self::Help => Heroicon::OutlinedQuestionMarkCircle,
            self::Terms => Heroicon::OutlinedDocumentText,
            self::PrivacyPolicy => Heroicon::OutlinedShieldCheck,
            self::SupportTechnique => Heroicon::OutlinedLifebuoy,
            self::SupportClient => Heroicon::OutlinedChatBubbleOvalLeftEllipsis,
            self::Share => null,
            self::Vitrine => Heroicon::OutlinedPresentationChartLine,
            self::Content => null,
            self::CRM => Heroicon::OutlinedUserGroup,
            self::World => null,
            self::Organisation => Heroicon::OutlinedBuildingStorefront,
        };
    }
}
