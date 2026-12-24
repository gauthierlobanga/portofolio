<?php

namespace App\Filament\Resources\RewardRedemptions\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class RewardRedemptionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->relationship('user', 'name')
                    ->required(),
                Select::make('reward_catalog_item_id')
                    ->label('Récompense')
                    ->relationship('catalogItem', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('points_spent')
                    ->required()
                    ->numeric(),
                Select::make('status')
                    ->options(['pending' => 'En attente', 'fulfilled' => 'Accordée', 'cancelled' => 'Annulée'])
                    ->required()
                    ->default('fulfilled'),
                TextInput::make('code'),
                Select::make('granted_coupon_id')
                    ->relationship('grantedCoupon', 'name'),
                Select::make('granted_registration_id')
                    ->relationship('grantedRegistration', 'id'),
                Select::make('granted_module_purchase_id')
                    ->relationship('grantedModulePurchase', 'id'),
                Select::make('granted_subscription_id')
                    ->relationship('grantedSubscription', 'id'),
                Textarea::make('notes')
                    ->columnSpanFull(),
                DateTimePicker::make('fulfilled_at'),
            ]);
    }
}
