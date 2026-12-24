<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Filament\Forms\Components\PhoneInput;
use App\Models\User;
use App\Services\PhoneInputService;
use Closure;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Propaganistas\LaravelPhone\PhoneNumber;
use Throwable;

class UserForm
{
    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function mergeHiddenCampusAttributes(array $data, Model $record): array
    {
        foreach ([
            'campus_university',
            'campus_faculty',
            'campus_program',
            'campus_promotion',
            'campus_email',
            'campus_status',
            'campus_semester_goal',
            'campus_consent_at',
            'campus_verified_at',
        ] as $attribute) {
            $data[$attribute] = $record->getAttribute($attribute);
        }

        return $data;
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make()
                    ->columnSpan(2)
                    ->components([
                        Section::make('Informations personnelles')
                            ->icon('heroicon-o-user')
                            ->components([
                                Grid::make(2)
                                    ->components([
                                        TextInput::make('name')
                                            ->label('Nom complet')
                                            ->required()
                                            ->maxLength(255)
                                            ->placeholder('Jean Dupont')
                                            ->autofocus(),
                                        TextInput::make('first_name')
                                            ->label('Prénom')
                                            ->maxLength(100)
                                            ->placeholder('Jean'),

                                    ]),

                                Grid::make(2)
                                    ->components([
                                        TextInput::make('last_name')
                                            ->label('Nom')
                                            ->maxLength(100)
                                            ->placeholder('Dupont'),

                                        PhoneInput::make('telephone')
                                            ->label('Téléphone')
                                            ->countryField('telephone_country')
                                            ->helperText(function (PhoneInput $component, Get $get): string {
                                                $selectedCountry = $get($component->getCountryStatePath(), true);
                                                $country = app(PhoneInputService::class)->defaultCountry(
                                                    is_string($selectedCountry) ? $selectedCountry : null,
                                                );

                                                return $country === 'CD'
                                                    ? 'Pour la RDC, saisissez les 9 chiffres du numéro après +243 (ex. 990 255 901).'
                                                    : 'Saisissez le numéro complet du pays sélectionné.';
                                            })
                                            ->validatePhone(false)
                                            ->rules([
                                                fn (PhoneInput $component, Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($component, $get): void {
                                                    if (blank($value)) {
                                                        return;
                                                    }

                                                    $selectedCountry = $get($component->getCountryStatePath(), true);
                                                    $country = app(PhoneInputService::class)->defaultCountry(
                                                        is_string($selectedCountry) ? $selectedCountry : null,
                                                    );

                                                    try {
                                                        $phoneNumber = new PhoneNumber((string) $value, $country);

                                                        if (! $phoneNumber->isValid() || $phoneNumber->getCountry() !== $country) {
                                                            $fail(__('filament-phone-input::validation.phone'));
                                                        }
                                                    } catch (Throwable) {
                                                        $fail(__('filament-phone-input::validation.phone'));
                                                    }
                                                },
                                            ]),

                                        Hidden::make('telephone_country')
                                            ->default(fn (): string => app(PhoneInputService::class)
                                                ->defaultCountry(session('country')))
                                            ->dehydrated(false),

                                    ]),
                                TextInput::make('email')
                                    ->label('Adresse email')
                                    ->email()
                                    ->required()
                                    ->maxLength(255)
                                    ->unique(ignoreRecord: true)
                                    ->placeholder('jean@exemple.com')
                                    ->suffixIcon('heroicon-m-envelope'),

                            ]),

                        Section::make('Avatar & Profil professionnel')
                            ->icon('heroicon-o-photo')
                            ->components([
                                SpatieMediaLibraryFileUpload::make('avatar')
                                    ->label('Photo de profil')
                                    ->avatar()
                                    ->image()
                                    ->imageEditor()
                                    ->circleCropper()
                                    ->collection('avatar')
                                    ->disk('public')
                                    ->directory('users/avatars')
                                    ->visibility('public')
                                    ->maxSize(2048)
                                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                                    ->columnSpanFull(),

                                TextInput::make('professional_title')
                                    ->label('Titre / Rôle professionnel')
                                    ->placeholder('Ex : Software Engineer & Formateur Laravel')
                                    ->maxLength(120)
                                    ->columnSpanFull(),

                                Textarea::make('bio')
                                    ->label('Courte biographie')
                                    ->rows(3)
                                    ->maxLength(600)
                                    ->columnSpanFull(),

                                KeyValue::make('social_links')
                                    ->label('Réseaux sociaux')
                                    ->keyLabel('Plateforme (github, linkedin, x, youtube, website)')
                                    ->valueLabel('URL')
                                    ->addActionLabel('Ajouter un lien')
                                    ->columnSpanFull(),
                            ]),

                        Section::make('Préférences')
                            ->icon('heroicon-o-cog-8-tooth')
                            ->components([
                                Hidden::make('preferences_types')
                                    ->default([])
                                    ->dehydrated(false),

                                KeyValue::make('preferences')
                                    ->label('Préférences utilisateur')
                                    ->keyLabel('Paramètre')
                                    ->valueLabel('Valeur')
                                    ->addActionLabel('Ajouter une préférence')
                                    ->reorderable()
                                    ->afterStateHydrated(function (KeyValue $component, Set $set): void {
                                        $preferences = $component->getState();
                                        $preferences = is_array($preferences) ? $preferences : [];
                                        $set('preferences_types', self::preferenceValueTypes($preferences));
                                        $component->state(self::formatPreferenceValues($preferences));
                                    })
                                    ->dehydrateStateUsing(fn (mixed $state, Get $get): array => self::restorePreferenceValues(
                                        is_array($state) ? $state : [],
                                        $get('preferences_types'),
                                    ))
                                    ->validationMessages([
                                        'string' => 'Chaque valeur doit être du texte ou un objet JSON valide.',
                                    ])
                                    ->helperText('Les valeurs structurées s’affichent en JSON. Exemples : country (CD), currency (CDF), locale (fr).'),
                            ]),
                    ]),

                Group::make()
                    ->columnSpan(1)
                    ->components([
                        Section::make('Authentification')
                            ->icon('heroicon-o-lock-closed')
                            ->components([
                                TextInput::make('password')
                                    ->label('Mot de passe')
                                    ->password()
                                    ->revealable()
                                    ->minLength(8)
                                    ->same('passwordConfirmation')
                                    ->dehydrated(fn ($state) => filled($state))
                                    ->dehydrateStateUsing(fn ($state) => Hash::make($state))
                                    ->required(fn (string $operation): bool => $operation === 'create')
                                    ->placeholder('••••••••'),

                                TextInput::make('passwordConfirmation')
                                    ->label('Confirmer le mot de passe')
                                    ->password()
                                    ->revealable()
                                    ->dehydrated(false)
                                    ->required(fn (string $operation): bool => $operation === 'create'),
                            ]),

                        Section::make('Statut du compte')
                            ->icon('heroicon-o-shield-check')
                            ->components([
                                Toggle::make('is_active')
                                    ->label('Compte activé')
                                    ->default(true)
                                    ->helperText('Désactiver pour bloquer l\'accès à l\'utilisateur')
                                    ->onColor('success')
                                    ->offColor('danger'),

                                DateTimePicker::make('email_verified_at')
                                    ->label('Email vérifié le')
                                    ->native(false)
                                    ->displayFormat('d/m/Y H:i')
                                    ->placeholder('Non vérifié'),
                            ]),

                        Section::make('Rôles')
                            ->icon('heroicon-o-shield-exclamation')
                            ->components([
                                Select::make('roles')
                                    ->relationship('roles', 'name')
                                    ->multiple()
                                    ->preload()
                                    ->searchable()
                                    ->native(false)
                                    ->placeholder('Sélectionner des rôles')
                                    ->helperText('Attribuer des rôles à l\'utilisateur'),
                            ]),

                        Section::make('Espace Campus')
                            ->icon('heroicon-o-academic-cap')
                            ->description('Les demandes sont vérifiées manuellement. Les notes et pièces d’identité ne sont pas collectées.')
                            ->components([
                                Select::make('campus_status')
                                    ->label('Statut Campus')
                                    ->options(User::campusStatuses())
                                    ->required()
                                    ->default('not_requested')
                                    ->native(false)
                                    ->live()
                                    ->afterStateUpdated(function (?string $state, callable $set): void {
                                        $set('campus_verified_at', $state === 'verified' ? now() : null);
                                    }),

                                DateTimePicker::make('campus_verified_at')
                                    ->label('Vérifié le')
                                    ->native(false)
                                    ->displayFormat('d/m/Y H:i')
                                    ->disabled()
                                    ->dehydrated(),

                                TextInput::make('campus_university')
                                    ->label('Établissement')
                                    ->disabled(),
                                TextInput::make('campus_faculty')
                                    ->label('Faculté')
                                    ->disabled(),
                                TextInput::make('campus_program')
                                    ->label('Filière / programme')
                                    ->disabled(),
                                TextInput::make('campus_promotion')
                                    ->label('Promotion / année')
                                    ->disabled(),
                                TextInput::make('campus_email')
                                    ->label('E-mail étudiant (facultatif)')
                                    ->disabled(),
                                Textarea::make('campus_semester_goal')
                                    ->label('Objectif du semestre')
                                    ->rows(3)
                                    ->disabled()
                                    ->columnSpanFull(),
                                DateTimePicker::make('campus_consent_at')
                                    ->label('Consentement donné le')
                                    ->native(false)
                                    ->displayFormat('d/m/Y H:i')
                                    ->disabled()
                                    ->dehydrated(),
                            ]),

                    ]),

                Textarea::make('two_factor_secret')
                    ->columnSpanFull()
                    ->hidden(),

                Textarea::make('two_factor_recovery_codes')
                    ->columnSpanFull()
                    ->hidden(),

                DateTimePicker::make('two_factor_confirmed_at')
                    ->hidden(),
            ]);
    }

    /**
     * @param  array<string, mixed>  $preferences
     * @return array<string, string>
     */
    private static function formatPreferenceValues(array $preferences): array
    {
        $values = [];

        foreach ($preferences as $key => $value) {
            $values[(string) $key] = match (true) {
                is_array($value), is_object($value) => json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '',
                is_bool($value) => $value ? 'true' : 'false',
                is_null($value) => '',
                is_scalar($value) => (string) $value,
                default => '',
            };
        }

        return $values;
    }

    /**
     * @param  array<string, mixed>  $preferences
     * @return array<string, string>
     */
    private static function preferenceValueTypes(array $preferences): array
    {
        $types = [];

        foreach ($preferences as $key => $value) {
            $types[(string) $key] = match (true) {
                is_array($value) => 'array',
                is_object($value) => 'object',
                is_bool($value) => 'bool',
                is_int($value) => 'int',
                is_float($value) => 'float',
                is_null($value) => 'null',
                default => 'string',
            };
        }

        return $types;
    }

    /**
     * @param  array<string, mixed>  $preferences
     * @return array<string, mixed>
     */
    private static function restorePreferenceValues(array $preferences, mixed $types): array
    {
        if (! is_array($types)) {
            return $preferences;
        }

        foreach ($preferences as $key => $value) {
            if (! is_string($value)) {
                continue;
            }

            $preferences[$key] = match ($types[$key] ?? 'string') {
                'array', 'object' => self::decodePreferenceJson($value) ?? $value,
                'bool' => filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? $value,
                'int' => filter_var($value, FILTER_VALIDATE_INT) !== false ? (int) $value : $value,
                'float' => is_numeric($value) ? (float) $value : $value,
                'null' => trim($value) === '' ? null : $value,
                default => $value,
            };
        }

        return $preferences;
    }

    private static function decodePreferenceJson(string $value): mixed
    {
        try {
            $decoded = json_decode($value, associative: true, flags: JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }

        return is_array($decoded) ? $decoded : null;
    }
}
