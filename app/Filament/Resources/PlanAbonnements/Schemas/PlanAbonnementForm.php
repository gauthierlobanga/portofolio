<?php

namespace App\Filament\Resources\PlanAbonnements\Schemas;

use App\Filament\Components\LocalizedContentTranslationsSection;
use App\Models\Formation;
use App\Models\PlanAbonnement;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class PlanAbonnementForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Offre Premium')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label(__('Nom du plan'))
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn ($set, ?string $state) => $set('slug', Str::slug((string) $state))),

                        TextInput::make('slug')
                            ->label(__('Slug'))
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),

                        TextInput::make('tagline')
                            ->label(__('Sous-titre'))
                            ->maxLength(255),

                        TextInput::make('badge_label')
                            ->label(__('Badge marketing'))
                            ->placeholder('Populaire / -25 %')
                            ->maxLength(80),

                        Select::make('billing_cycle')
                            ->label(__('Périodicité'))
                            ->options(PlanAbonnement::billingCycleOptions())
                            ->required()
                            ->default(PlanAbonnement::CYCLE_MONTHLY),

                        Select::make('currency')
                            ->label(__('Devise'))
                            ->options(fn (Get $get): array => Formation::currencyOptions($get('currency')))
                            ->required()
                            ->default('USD')
                            ->native(false),

                        TextInput::make('price')
                            ->label(__('Tarif'))
                            ->numeric()
                            ->required()
                            ->minValue(0),

                        TextInput::make('discount_percent')
                            ->label(__('Économie affichée (%)'))
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(95)
                            ->default(0),

                        Textarea::make('description')
                            ->label(__('Description'))
                            ->rows(3)
                            ->columnSpanFull(),

                        TagsInput::make('features')
                            ->label(__('Avantages inclus'))
                            ->placeholder(__('Ajouter un avantage et valider'))
                            ->columnSpanFull(),

                        Toggle::make('is_featured')
                            ->label(__('Mettre en avant'))
                            ->default(false),

                        Toggle::make('is_active')
                            ->label(__('Actif'))
                            ->default(true),

                        TextInput::make('sort_order')
                            ->label(__('Ordre d’affichage'))
                            ->numeric()
                            ->default(0),
                    ]),
                LocalizedContentTranslationsSection::make(PlanAbonnement::class),
            ]);
    }
}
