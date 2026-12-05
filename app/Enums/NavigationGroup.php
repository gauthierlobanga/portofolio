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
            self::Shop => null, // Heroicon::OutlinedShoppingCart,
            self::Blog => null,
            self::Settings => null,
            self::Profile => null, // Heroicon::OutlinedUsers,
            self::Shield => null, // Heroicon::OutlinedShieldCheck,
            self::Contact => null, // Heroicon::OutlinedChatBubbleLeftRight,
            self::Notification => null, // Heroicon::OutlinedBellAlert,
            self::About => null, // Heroicon::OutlinedInformationCircle,
            self::Help => null, // Heroicon::OutlinedQuestionMarkCircle,
            self::Terms => null, // Heroicon::OutlinedDocumentText,
            self::PrivacyPolicy => null, // Heroicon::OutlinedShieldCheck,
            self::SupportTechnique => null, // Heroicon::OutlinedLifebuoy,
            self::SupportClient => null, // Heroicon::OutlinedChatBubbleOvalLeftEllipsis,
            self::Share => null,
            self::Vitrine => null, // Heroicon::OutlinedPresentationChartLine,
            self::Content => null,
            self::CRM => null, // Heroicon::OutlinedUserGroup,
            self::World => null,
            self::Organisation => null // Heroicon::OutlinedBuildingStorefront,
        };
    }
}
