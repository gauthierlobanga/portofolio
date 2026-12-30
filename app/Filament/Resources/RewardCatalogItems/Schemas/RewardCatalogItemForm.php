<?php

namespace App\Filament\Resources\RewardCatalogItems\Schemas;

use App\Filament\Components\LocalizedContentTranslationsSection;
use App\Models\RewardCatalogItem;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class RewardCatalogItemForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Récompense GauDev Rewards')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->label(__('Titre'))
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn ($set, ?string $state) => $set('slug', Str::slug((string) $state))),

                        TextInput::make('slug')
                            ->label(__('Slug'))
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),

                        Select::make('reward_type')
                            ->label(__('Type de récompense'))
                            ->options(RewardCatalogItem::typeOptions())
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (Set $set): void {
                                $set('formation_id', null);
                                $set('formation_module_id', null);
                                $set('discount_percent', null);
                                $set('subscription_days', null);
                            }),

                        TextInput::make('points_cost')
                            ->label(__('Coût en points'))
                            ->numeric()
                            ->required()
                            ->minValue(10),

                        Select::make('formation_id')
                            ->label(__('Formation liée'))
                            ->relationship('formation', 'title')
                            ->searchable()
                            ->preload()
                            ->nullable()
                            ->required(fn (Get $get): bool => $get('reward_type') === RewardCatalogItem::TYPE_FORMATION_ACCESS)
                            ->visible(fn (Get $get): bool => $get('reward_type') === RewardCatalogItem::TYPE_FORMATION_ACCESS),

                        Select::make('formation_module_id')
                            ->label(__('Module payant lié'))
                            ->relationship('module', 'title')
                            ->searchable()
                            ->preload()
                            ->nullable()
                            ->required(fn (Get $get): bool => $get('reward_type') === RewardCatalogItem::TYPE_MODULE_ACCESS)
                            ->visible(fn (Get $get): bool => $get('reward_type') === RewardCatalogItem::TYPE_MODULE_ACCESS),

                        Select::make('media_id')
                            ->label(__('Image de la récompense'))
                            ->relationship('media', 'name')
                            ->getOptionLabelFromRecordUsing(fn ($record): string => $record->name.' · '.$record->file_name)
                            ->searchable()
                            ->preload()
                            ->nullable(),

                        TextInput::make('discount_percent')
                            ->label(__('Réduction générée (%)'))
                            ->numeric()
                            ->minValue(5)
                            ->maxValue(100)
                            ->nullable()
                            ->required(fn (Get $get): bool => $get('reward_type') === RewardCatalogItem::TYPE_DISCOUNT_COUPON)
                            ->visible(fn (Get $get): bool => $get('reward_type') === RewardCatalogItem::TYPE_DISCOUNT_COUPON),

                        TextInput::make('subscription_days')
                            ->label(__('Jours Premium offerts'))
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(365)
                            ->nullable()
                            ->required(fn (Get $get): bool => $get('reward_type') === RewardCatalogItem::TYPE_SUBSCRIPTION_DAYS)
                            ->visible(fn (Get $get): bool => $get('reward_type') === RewardCatalogItem::TYPE_SUBSCRIPTION_DAYS),

                        TextInput::make('stock_limit')
                            ->label(__('Stock maximum (vide = illimité)'))
                            ->numeric()
                            ->nullable(),

                        TextInput::make('badge_label')
                            ->label(__('Badge'))
                            ->maxLength(80),

                        Textarea::make('description')
                            ->label(__('Description'))
                            ->rows(3)
                            ->columnSpanFull(),

                        Toggle::make('is_active')
                            ->label(__('Disponible'))
                            ->default(true),

                        TextInput::make('sort_order')
                            ->label(__('Ordre'))
                            ->numeric()
                            ->default(0),
                    ]),
                LocalizedContentTranslationsSection::make(RewardCatalogItem::class),
            ]);
    }
}
