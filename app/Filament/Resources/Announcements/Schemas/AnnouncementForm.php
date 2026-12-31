<?php

namespace App\Filament\Resources\Announcements\Schemas;

use App\Filament\Components\LocalizedContentTranslationsSection;
use App\Models\Announcement;
use App\Models\Assessment;
use App\Models\CompetitionSeason;
use App\Models\Formation;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class AnnouncementForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Informations principales')
                    ->icon('heroicon-o-megaphone')
                    ->description('Configurez le contenu et le type de votre annonce.')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                // Type avec boutons bascules pour un rendu plus visuel
                                ToggleButtons::make('type')
                                    ->label('Type d\'annonce')
                                    ->options([
                                        'info' => 'Information',
                                        'success' => 'Succès',
                                        'warning' => 'Avertissement',
                                        'danger' => 'Urgent',
                                        'promo' => 'Promotion',
                                        'feature' => 'Nouveauté',
                                    ])
                                    ->colors([
                                        'info' => 'info',
                                        'success' => 'success',
                                        'warning' => 'warning',
                                        'danger' => 'danger',
                                        'promo' => 'success',
                                        'feature' => 'primary',
                                    ])
                                    ->icons([
                                        'info' => 'heroicon-o-information-circle',
                                        'success' => 'heroicon-o-check-circle',
                                        'warning' => 'heroicon-o-exclamation-triangle',
                                        'danger' => 'heroicon-o-x-circle',
                                        'promo' => 'heroicon-o-gift',
                                        'feature' => 'heroicon-o-sparkles',
                                    ])
                                    ->inline()
                                    ->required()
                                    ->default('info')
                                    ->columnSpanFull(),

                                TextInput::make('title')
                                    ->label('Titre')
                                    ->required()
                                    ->maxLength(255)
                                    ->placeholder('Ex: Offre exceptionnelle sur les produits électroniques')
                                    ->helperText('Un titre court et percutant pour capter l’attention.')
                                    ->live(debounce: 500)
                                    ->afterStateUpdated(function ($state, callable $set) {
                                        // Optionnel : auto-générer un slug si vous en avez besoin
                                        // $set('slug', Str::slug($state));
                                    })->columnSpanFull(),

                                Textarea::make('message')
                                    ->label('Message')
                                    ->required()
                                    ->rows(4)
                                    ->maxLength(1000)
                                    ->placeholder('Décrivez votre annonce en détail...')
                                    ->helperText('Utilisez un langage clair et concis.')
                                    ->columnSpanFull(),

                                Toggle::make('is_active')
                                    ->label('Activer l’annonce')
                                    ->helperText('Si activée, l’annonce sera visible pour les acheteurs.')
                                    ->default(true)
                                    ->onColor('success')
                                    ->offColor('danger'),

                                Select::make('created_by')
                                    ->label('Créée par')
                                    ->relationship('creator', 'name')
                                    ->searchable()
                                    ->preload()
                                    ->default(fn (): ?string => auth()->id())
                                    ->nullable(),
                            ]),

                    ]),

                Section::make('Planification')
                    ->icon('heroicon-o-clock')
                    ->description('Définissez la période de diffusion de l’annonce.')
                    ->schema([
                        Fieldset::make('Période de validité')
                            ->schema([
                                Grid::make(1)
                                    ->schema([
                                        DateTimePicker::make('starts_at')
                                            ->label('Date de début')
                                            ->helperText('Laissez vide pour une diffusion immédiate.')
                                            ->displayFormat('d/m/Y H:i')
                                            ->native(false)
                                            ->seconds(false)
                                            ->timezone('Europe/Paris'),

                                        DateTimePicker::make('ends_at')
                                            ->label('Date de fin')
                                            ->helperText('Laissez vide pour une diffusion sans limite dans le temps.')
                                            ->displayFormat('d/m/Y H:i')
                                            ->native(false)
                                            ->seconds(false)
                                            ->timezone('Europe/Paris')
                                            ->after('starts_at')
                                            ->validationMessages([
                                                'after' => 'La date de fin doit être postérieure à la date de début.',
                                            ]),
                                        TextInput::make('action_text')
                                            ->label('Texte du bouton (optionnel)')
                                            ->maxLength(60)
                                            ->placeholder('Ex: En savoir plus')
                                            ->helperText('Texte qui apparaîtra sur le bouton d’appel à l’action.'),

                                        TextInput::make('action_url')
                                            ->label('Lien du bouton (optionnel)')
                                            ->url()
                                            ->rule('url:https')
                                            ->placeholder('https://example.com')
                                            ->helperText('Lien vers une page, un produit ou une offre.')
                                            ->suffixIcon('heroicon-o-link'),
                                    ])->columnSpanFull(),
                            ]),
                    ]),

                Section::make('Événement, Formation & Inscription')
                    ->icon('heroicon-o-calendar-days')
                    ->description('Transformez cette annonce en événement planifié avec calendrier et inscriptions.')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                Select::make('target_audience')
                                    ->label('Audience cible')
                                    ->options([
                                        'all' => 'Tous les utilisateurs',
                                        'buyers' => 'Apprenants',
                                        'vendors' => 'Formateurs',
                                    ])
                                    ->default('all')
                                    ->native(false),

                                Select::make('formation_id')
                                    ->label('Formation associée (optionnel)')
                                    ->relationship('formation', 'title')
                                    ->searchable()
                                    ->preload()
                                    ->nullable(),

                                Select::make('event_type')
                                    ->label('Type d’événement')
                                    ->options(Announcement::eventTypes())
                                    ->native(false)
                                    ->nullable()
                                    ->live()
                                    ->afterStateUpdated(function (?string $state, callable $set): void {
                                        if ($state === 'competition') {
                                            $set('requires_paid_registration', true);
                                            $set('price', 0);
                                            $set('payment_instructions', null);
                                        }
                                    }),

                                Select::make('event_format')
                                    ->label('Format')
                                    ->options(Announcement::eventFormats())
                                    ->native(false)
                                    ->visible(fn (Get $get): bool => filled($get('event_type'))),

                                TextInput::make('event_location')
                                    ->label('Lieu ou lien visio')
                                    ->maxLength(255)
                                    ->columnSpanFull()
                                    ->visible(fn (Get $get): bool => filled($get('event_type'))),

                                DateTimePicker::make('event_starts_at')
                                    ->label('Début de l’événement')
                                    ->native(false)
                                    ->seconds(false)
                                    ->visible(fn (Get $get): bool => filled($get('event_type'))),

                                DateTimePicker::make('event_ends_at')
                                    ->label('Fin de l’événement')
                                    ->native(false)
                                    ->seconds(false)
                                    ->after('event_starts_at')
                                    ->visible(fn (Get $get): bool => filled($get('event_type'))),
                            ]),

                        Toggle::make('requires_paid_registration')
                            ->label('Activer les inscriptions')
                            ->helperText('Active le formulaire d’inscription à cet événement.')
                            ->live()
                            ->disabled(fn (Get $get): bool => $get('event_type') === 'competition')
                            ->dehydrated()
                            ->visible(fn (Get $get): bool => filled($get('event_type'))),

                        Grid::make(2)
                            ->visible(fn (Get $get): bool => filled($get('event_type')) && $get('event_type') !== 'competition' && (bool) $get('requires_paid_registration'))
                            ->schema([
                                TextInput::make('price')
                                    ->label('Montant')
                                    ->numeric()
                                    ->minValue(0),

                                Select::make('currency')
                                    ->label('Devise')
                                    ->options(fn (Get $get): array => Formation::currencyOptions($get('currency')))
                                    ->required()
                                    ->default('USD')
                                    ->native(false),

                                Textarea::make('payment_instructions')
                                    ->label('Instructions de paiement')
                                    ->rows(3)
                                    ->columnSpanFull(),
                            ]),

                        Section::make('Paramètres du concours')
                            ->icon('heroicon-o-trophy')
                            ->description('Configurez les dates, les règles et les critères. Les récompenses restent entièrement paramétrables.')
                            ->visible(fn (Get $get): bool => $get('event_type') === 'competition')
                            ->schema([
                                Grid::make(2)
                                    ->schema([
                                        Select::make('competition_format')
                                            ->label('Format du concours')
                                            ->options(Announcement::competitionFormats())
                                            ->native(false)
                                            ->required()
                                            ->searchable(),

                                        Toggle::make('competition_show_leaderboard')
                                            ->label('Afficher le classement public')
                                            ->helperText('Le classement ne montre que les participants ayant donné leur accord.'),

                                        DateTimePicker::make('competition_registration_deadline')
                                            ->label('Fin des inscriptions')
                                            ->native(false)
                                            ->seconds(false)
                                            ->timezone('Europe/Paris'),

                                        DateTimePicker::make('competition_submission_deadline')
                                            ->label('Date limite de dépôt')
                                            ->native(false)
                                            ->seconds(false)
                                            ->timezone('Europe/Paris'),

                                        DateTimePicker::make('competition_results_published_at')
                                            ->label('Publication des résultats')
                                            ->native(false)
                                            ->seconds(false)
                                            ->timezone('Europe/Paris'),

                                        DateTimePicker::make('competition_reward_claim_deadline')
                                            ->label('Date limite de réclamation')
                                            ->native(false)
                                            ->seconds(false)
                                            ->timezone('Europe/Paris'),

                                        Select::make('competition_season_id')
                                            ->label('Saison')
                                            ->options(fn (): array => CompetitionSeason::query()->orderByDesc('starts_at')->pluck('title', 'id')->all())
                                            ->searchable()
                                            ->nullable(),

                                        Select::make('competition_assessment_id')
                                            ->label('Épreuve chronométrée')
                                            ->helperText('Choisissez une évaluation indépendante d’une formation.')
                                            ->options(fn (): array => Assessment::query()->where('is_active', true)->whereNull('formation_id')->whereNull('formation_module_id')->orderBy('title')->pluck('title', 'id')->all())
                                            ->searchable()
                                            ->nullable(),

                                        TextInput::make('competition_question_count')
                                            ->label('Questions tirées au sort')
                                            ->numeric()
                                            ->minValue(1)
                                            ->maxValue(100)
                                            ->default(5),

                                        TextInput::make('competition_duration_minutes')
                                            ->label('Durée de l’épreuve (minutes)')
                                            ->numeric()
                                            ->minValue(1)
                                            ->maxValue(240)
                                            ->default(30),

                                        TextInput::make('competition_max_participants')
                                            ->label('Nombre maximal de participants')
                                            ->numeric()
                                            ->minValue(1)
                                            ->nullable(),

                                        TextInput::make('competition_max_laureates')
                                            ->label('Lauréats maximum')
                                            ->numeric()
                                            ->minValue(1)
                                            ->maxValue(3)
                                            ->default(3),

                                        TextInput::make('competition_finalist_places')
                                            ->label('Places finalistes')
                                            ->helperText('Les participants classés après les lauréats et jusqu’à cette place reçoivent le coupon défini ci-dessous.')
                                            ->numeric()
                                            ->minValue(1)
                                            ->maxValue(25)
                                            ->rules(['gte:competition_max_laureates'])
                                            ->default(5),

                                        TextInput::make('competition_finalist_discount_percent')
                                            ->label('Réduction des finalistes (%)')
                                            ->numeric()
                                            ->minValue(0)
                                            ->maxValue(100)
                                            ->default(0),

                                        TextInput::make('competition_reward_sessions')
                                            ->label('Séances offertes')
                                            ->numeric()
                                            ->minValue(0)
                                            ->maxValue(50)
                                            ->default(4),

                                        Textarea::make('competition_prize')
                                            ->label('Récompense (facultatif)')
                                            ->rows(2)
                                            ->maxLength(2000)
                                            ->placeholder('Décrivez la récompense si elle est définie.'),

                                        Textarea::make('competition_judging_criteria')
                                            ->label('Critères d’évaluation')
                                            ->rows(2)
                                            ->maxLength(3000),

                                        Repeater::make('competition_rubric')
                                            ->label('Barème détaillé')
                                            ->schema([
                                                TextInput::make('label')->label('Critère')->required()->maxLength(120),
                                                TextInput::make('max_points')->label('Points')->required()->numeric()->minValue(1)->maxValue(100),
                                            ])
                                            ->columns(2)
                                            ->default([
                                                ['label' => 'Exactitude fonctionnelle', 'max_points' => 40],
                                                ['label' => 'Qualité du code', 'max_points' => 30],
                                                ['label' => 'Efficacité', 'max_points' => 15],
                                                ['label' => 'Clarté de l’explication', 'max_points' => 15],
                                            ])
                                            ->minItems(1)
                                            ->maxItems(10)
                                            ->columnSpanFull()
                                            ->rules([
                                                function () {
                                                    return function (string $attribute, mixed $value, \Closure $fail): void {
                                                        $total = collect($value)->sum(fn (array $criterion): int => (int) ($criterion['max_points'] ?? 0));
                                                        if ($total !== 100) {
                                                            $fail('Le total des points du barème doit être égal à 100.');
                                                        }
                                                    };
                                                },
                                            ]),

                                        Textarea::make('competition_rules')
                                            ->label('Règlement et consignes')
                                            ->rows(5)
                                            ->maxLength(10000)
                                            ->columnSpanFull(),
                                    ]),
                            ]),
                    ]),

                LocalizedContentTranslationsSection::make(Announcement::class),
            ]);
    }
}
