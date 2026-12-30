<?php

namespace App\Filament\Resources\RewardRedemptions\Schemas;

use App\Models\RewardRedemption;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class RewardRedemptionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Demande de récompense')
                    ->columns(2)
                    ->schema([
                        Select::make('user_id')
                            ->relationship('user', 'name')
                            ->searchable()
                            ->required(),
                        Select::make('reward_catalog_item_id')
                            ->label('Récompense')
                            ->relationship('catalogItem', 'title')
                            ->searchable()
                            ->preload()
                            ->required(),
                        TextInput::make('points_spent')
                            ->required()
                            ->numeric()
                            ->minValue(0),
                        Select::make('status')
                            ->options(RewardRedemption::statusOptions())
                            ->required()
                            ->default(RewardRedemption::STATUS_FULFILLED),
                        TextInput::make('code'),
                        DateTimePicker::make('fulfilled_at'),
                    ]),
                Section::make('Élément accordé')
                    ->columns(2)
                    ->schema([
                        Select::make('granted_coupon_id')
                            ->relationship('grantedCoupon', 'name')
                            ->searchable()
                            ->preload(),
                        Select::make('granted_registration_id')
                            ->relationship('grantedRegistration', 'id')
                            ->searchable(),
                        Select::make('granted_module_purchase_id')
                            ->relationship('grantedModulePurchase', 'id')
                            ->searchable(),
                        Select::make('granted_subscription_id')
                            ->relationship('grantedSubscription', 'id')
                            ->searchable(),
                    ]),
                Section::make('Notes internes')
                    ->schema([
                        Textarea::make('notes')
                            ->rows(3)
                            ->columnSpanFull(),
                    ])
                    ->collapsed(),
            ]);
    }
}
