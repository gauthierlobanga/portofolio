<?php

namespace App\Filament\Pages;

use App\Enums\NavigationGroup;
use App\Filament\Forms\Components\PhoneInput;
use App\Services\PhoneInputService;
use App\Settings\SettingApp;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Propaganistas\LaravelPhone\Rules\Phone;
use UnitEnum;

class ManageAppSettings extends SettingsPage
{
    private const BRAND_ASSET_FIELDS = [
        'logo_url',
        'navbar_logo_url',
        'footer_logo_url',
        'navbar_logo_light_url',
        'navbar_logo_dark_url',
        'footer_logo_light_url',
        'footer_logo_dark_url',
        'favicon_ico_url',
        'favicon_svg_url',
    ];

    protected static string $settings = SettingApp::class;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Settings;

    protected static ?string $navigationLabel = 'Paramètres';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?int $navigationSort = 1;

    protected static ?string $title = 'Paramètres de l’application';

    protected function mutateFormDataBeforeFill(array $data): array
    {
        foreach ([
            'navbar_logo_light_url' => 'navbar_logo_url',
            'footer_logo_light_url' => 'footer_logo_url',
        ] as $field => $legacyField) {
            if (blank($data[$field] ?? null) && filled($data[$legacyField] ?? null)) {
                $data[$field] = $data[$legacyField];
            }
        }

        foreach (self::BRAND_ASSET_FIELDS as $field) {
            $value = $data[$field] ?? null;
            $data[$field] = SettingApp::normalizeLogoPath(is_string($value) ? $value : null);
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $settings = app(SettingApp::class);

        foreach (self::BRAND_ASSET_FIELDS as $field) {
            if (array_key_exists($field, $data)) {
                $value = $data[$field];
                $data[$field] = SettingApp::normalizeLogoPath(is_string($value) ? $value : null);
            }
        }

        $data['navbar_logo_url'] = null;
        $data['footer_logo_url'] = null;

        $previousAssets = collect(self::BRAND_ASSET_FIELDS)
            ->map(fn (string $field): ?string => SettingApp::normalizeLogoPath($settings->{$field}))
            ->filter()
            ->unique();
        $retainedAssets = collect(self::BRAND_ASSET_FIELDS)
            ->map(function (string $field) use ($data, $settings): ?string {
                $value = array_key_exists($field, $data) ? $data[$field] : $settings->{$field};

                return SettingApp::normalizeLogoPath(is_string($value) ? $value : null);
            })
            ->filter()
            ->unique();

        $previousAssets->diff($retainedAssets)->each(function (string $path): void {
            if (! Str::startsWith($path, ['http://', 'https://'])) {
                Storage::disk('public')->delete($path);
            }
        });

        $data['phone'] = app(PhoneInputService::class)->normalize(
            is_string($data['phone'] ?? null) ? $data['phone'] : null,
            is_string($data['phone_country'] ?? null) ? $data['phone_country'] : null,
        ) ?? '';
        $data['address'] = is_string($data['address'] ?? null) ? $data['address'] : '';
        unset($data['phone_country']);

        return $data;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Langue de la plateforme')
                    ->icon(Heroicon::OutlinedLanguage)
                    ->description('Le choix de langue reste individuel pour chaque utilisateur.')
                    ->columnSpanFull()
                    ->schema([
                        Toggle::make('filament_language_switcher_enabled')
                            ->label('Afficher le sélecteur de langue sur la plateforme')
                            ->helperText('Contrôle global : ce réglage affiche ou masque le sélecteur sur le site, les espaces utilisateurs, les pages d’authentification et Filament.')
                            ->live()
                            ->afterStateUpdated(function (?bool $state): void {
                                $settings = app(SettingApp::class);
                                $settings->filament_language_switcher_enabled = (bool) $state;
                                $settings->save();

                                Notification::make()
                                    ->success()
                                    ->title($state
                                        ? 'Le sélecteur de langue est activé globalement.'
                                        : 'Le sélecteur de langue est désactivé globalement.')
                                    ->send();
                            }),
                    ]),

                Section::make('Assistant GauDev')
                    ->icon(Heroicon::OutlinedCpuChip)
                    ->description('Testez l’assistant en privé avec le super administrateur, puis ouvrez-le à tous les utilisateurs.')
                    ->columnSpanFull()
                    ->schema([
                        Toggle::make('floating_assistant_enabled')
                            ->label('Afficher le bouton flottant de l’Assistant GauDev')
                            ->helperText('Désactivé, le bouton et le panneau de l’assistant ne sont plus chargés dans les espaces utilisateurs.')
                            ->live()
                            ->afterStateUpdated(function (?bool $state): void {
                                $settings = app(SettingApp::class);
                                $settings->floating_assistant_enabled = (bool) $state;
                                $settings->save();

                                Notification::make()
                                    ->success()
                                    ->title($state
                                        ? 'Le bouton de l’Assistant GauDev est activé.'
                                        : 'Le bouton de l’Assistant GauDev est désactivé.')
                                    ->send();
                            }),
                        Select::make('floating_assistant_audience')
                            ->label('Disponibilité de l’assistant')
                            ->options([
                                'super_admin' => 'Super admin uniquement · phase de test',
                                'all' => 'Tous les utilisateurs · publication',
                            ])
                            ->default('super_admin')
                            ->native(false)
                            ->required()
                            ->rules(['in:super_admin,all'])
                            ->disabled(fn (Get $get): bool => ! (bool) $get('floating_assistant_enabled'))
                            ->helperText('Gardez « Super admin uniquement » pendant les essais, puis choisissez « Tous les utilisateurs » pour publier le bouton.')
                            ->live()
                            ->afterStateUpdated(function (?string $state): void {
                                if (! in_array($state, ['super_admin', 'all'], true)) {
                                    return;
                                }

                                $settings = app(SettingApp::class);
                                $settings->floating_assistant_audience = $state;
                                $settings->save();

                                Notification::make()
                                    ->success()
                                    ->title($state === 'super_admin'
                                        ? 'L’assistant est réservé aux super administrateurs.'
                                        : 'L’assistant est disponible pour tous les utilisateurs.')
                                    ->send();
                            }),
                    ]),

                // Colonne de gauche
                Section::make('Identité de l’entreprise')
                    ->icon('heroicon-o-building-office')
                    ->columnSpanFull()
                    ->description('Nom, logo et coordonnées principales.')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nom de l’application')
                            ->required()
                            ->maxLength(255),
                        FileUpload::make('logo_url')
                            ->label('Logo principal de repli')
                            ->image()
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->disk('public')
                            ->directory('settings')
                            ->visibility('public')
                            ->maxSize(2048)
                            ->helperText('Utilisé lorsqu’aucun logo spécifique à l’en-tête ou au pied de page n’est défini.'),
                        FileUpload::make('cv_url')
                            ->label('Curriculum Vitae (PDF)')
                            ->acceptedFileTypes(['application/pdf'])
                            ->disk('public')
                            ->directory('settings/cv')
                            ->visibility('public')
                            ->maxSize(5120),

                        Group::make()
                            ->columns(2)
                            ->schema([
                                TextInput::make('address')
                                    ->label('Adresse principale')
                                    ->maxLength(255),
                                PhoneInput::make('phone')
                                    ->label('Téléphone')
                                    ->countryStatePath('data.phone_country', isAbsolute: true)
                                    ->defaultCountry(fn (): string => app(PhoneInputService::class)->defaultCountry(session('country')))
                                    ->rules(fn (Get $get): array => [
                                        'nullable',
                                        (new Phone)->country(app(PhoneInputService::class)->defaultCountry(
                                            is_string($country = $get('data.phone_country', true)) ? $country : null,
                                        )),
                                    ]),
                                Hidden::make('phone_country')
                                    ->default(fn (): string => app(PhoneInputService::class)->defaultCountry(session('country')))
                                    ->rules(app(PhoneInputService::class)->countryRules('data.phone'))
                                    ->dehydrated(false),
                                TextInput::make('email')
                                    ->label('Email principal')
                                    ->email()
                                    ->maxLength(255),
                                TextInput::make('secondary_email')
                                    ->label('Email secondaire')
                                    ->email()
                                    ->maxLength(255),
                            ]),
                    ]),

                Section::make('Logos de l’interface')
                    ->icon(Heroicon::OutlinedPhoto)
                    ->description('Définissez des variantes de logo pour l’en-tête et le pied de page, selon le thème clair ou sombre.')
                    ->columnSpanFull()
                    ->schema([
                        Group::make()
                            ->columns(2)
                            ->schema([
                                FileUpload::make('navbar_logo_light_url')
                                    ->label('En-tête · thème clair')
                                    ->image()
                                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/svg+xml'])
                                    ->disk('public')
                                    ->directory('settings/branding/navbar')
                                    ->visibility('public')
                                    ->maxSize(2048)
                                    ->helperText('PNG, JPG, WEBP ou SVG · 2 Mo max. Laissez vide pour utiliser le logo principal.'),
                                FileUpload::make('navbar_logo_dark_url')
                                    ->label('En-tête · thème sombre')
                                    ->image()
                                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/svg+xml'])
                                    ->disk('public')
                                    ->directory('settings/branding/navbar')
                                    ->visibility('public')
                                    ->maxSize(2048)
                                    ->helperText('Préférez un logo clair avec un contraste suffisant sur fond sombre.'),
                            ]),
                        Group::make()
                            ->columns(2)
                            ->schema([
                                FileUpload::make('footer_logo_light_url')
                                    ->label('Pied de page · thème clair')
                                    ->image()
                                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/svg+xml'])
                                    ->disk('public')
                                    ->directory('settings/branding/footer')
                                    ->visibility('public')
                                    ->maxSize(2048)
                                    ->helperText('Laissez vide pour reprendre le logo principal.'),
                                FileUpload::make('footer_logo_dark_url')
                                    ->label('Pied de page · thème sombre')
                                    ->image()
                                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/svg+xml'])
                                    ->disk('public')
                                    ->directory('settings/branding/footer')
                                    ->visibility('public')
                                    ->maxSize(2048)
                                    ->helperText('Choisissez une version lisible sur fond sombre.'),
                            ]),
                    ]),

                Section::make('Favicons')
                    ->icon(Heroicon::OutlinedGlobeAlt)
                    ->description('Les icônes du navigateur remplacent les fichiers par défaut lorsqu’elles sont définies.')
                    ->columnSpanFull()
                    ->schema([
                        Group::make()
                            ->columns(2)
                            ->schema([
                                FileUpload::make('favicon_ico_url')
                                    ->label('Favicon classique (.ico)')
                                    ->acceptedFileTypes(['image/vnd.microsoft.icon', 'image/x-icon'])
                                    ->disk('public')
                                    ->directory('settings/branding/favicons')
                                    ->visibility('public')
                                    ->maxSize(1024)
                                    ->helperText('Fichier ICO · 1 Mo max.'),
                                FileUpload::make('favicon_svg_url')
                                    ->label('Favicon vectoriel (.svg)')
                                    ->acceptedFileTypes(['image/svg+xml'])
                                    ->disk('public')
                                    ->directory('settings/branding/favicons')
                                    ->visibility('public')
                                    ->maxSize(512)
                                    ->helperText('Fichier SVG · 512 Ko max.'),
                            ]),
                    ]),

                // Colonne de droite
                Section::make('Réseaux sociaux')
                    ->columnSpanFull()
                    ->icon('heroicon-o-share')
                    ->schema([
                        Group::make()
                            ->columns(2)
                            ->schema([
                                TextInput::make('facebook_url')->url()->label('Facebook')
                                    ->url()
                                    ->suffixIcon(Heroicon::GlobeAlt),
                                TextInput::make('instagram_url')->url()->label('Instagram')
                                    ->url()
                                    ->suffixIcon(Heroicon::GlobeAlt),
                            ]),
                        Group::make()
                            ->columns(3)
                            ->schema([
                                TextInput::make('x_url')->url()->label('X (Twitter)')
                                    ->url()
                                    ->suffixIcon(Heroicon::GlobeAlt),
                                TextInput::make('linkedin_url')->url()->label('LinkedIn')
                                    ->url()
                                    ->suffixIcon(Heroicon::GlobeAlt),
                                TextInput::make('youtube_url')->url()->label('YouTube')
                                    ->url()
                                    ->suffixIcon(Heroicon::GlobeAlt),
                                TextInput::make('stackoverflow_url')->url()->label('Stack Overflow')
                                    ->url()
                                    ->suffixIcon(Heroicon::GlobeAlt),
                            ]),
                    ]),

                // Pleine largeur
                Section::make('Bureaux / Adresses supplémentaires')
                    ->icon('heroicon-o-map-pin')
                    ->description('Ajoutez les différents bureaux de l’organisation.')
                    ->columnSpanFull()
                    ->schema([
                        Repeater::make('addresses')
                            ->label('Liste des bureaux')
                            ->addActionLabel('Ajouter un bureau')
                            ->schema([
                                Group::make()
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('label')
                                            ->label('Nom du bureau')
                                            ->required()
                                            ->placeholder('Ex: Siège National - Bukavu'),
                                        TextInput::make('address')
                                            ->label('Adresse complète')
                                            ->required()
                                            ->placeholder('Av. Mbaki N° 041, Q. Ndedere, Commune d’Ibanda, Sud-Kivu'),

                                    ]),
                            ])
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => $state['label'] ?? null)
                            ->defaultItems(0),
                    ]),

                Section::make('Contenu du formulaire de contact')
                    ->icon('heroicon-o-chat-bubble-bottom-center-text')
                    ->description('Texte dynamique utilisé sur la page de contact.')
                    ->columnSpanFull()
                    ->schema([
                        Group::make()
                            ->columns(2)
                            ->schema([
                                TextInput::make('contact_hero_badge')
                                    ->label('Badge du hero contact')
                                    ->maxLength(100),
                                TextInput::make('contact_hero_title')
                                    ->label('Titre du hero contact')
                                    ->maxLength(255),
                            ]),
                        TextInput::make('contact_hero_subtitle')
                            ->label('Sous-titre du hero contact')
                            ->maxLength(255),
                        Group::make()
                            ->columns(2)
                            ->schema([
                                TextInput::make('contact_form_heading')
                                    ->label('Titre du formulaire')
                                    ->maxLength(255),
                                TextInput::make('contact_form_description')
                                    ->label('Description du formulaire')
                                    ->maxLength(255),
                            ]),
                        Group::make()
                            ->columns(2)
                            ->schema([
                                TextInput::make('contact_support_title')
                                    ->label('Titre du bloc support')
                                    ->maxLength(255),
                                TextInput::make('contact_support_description')
                                    ->label('Description du bloc support')
                                    ->maxLength(255),
                            ]),
                        TextInput::make('contact_offices_title')
                            ->label('Titre de la section bureaux')
                            ->maxLength(255),
                    ]),
            ]);
    }
}
