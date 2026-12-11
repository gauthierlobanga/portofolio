<?php

namespace App\Filament\Resources\RewardRedemptions\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class RewardRedemptionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('id')
                    ->label('ID'),
                TextEntry::make('user.name')
                    ->label('User'),
                TextEntry::make('reward_catalog_item_id'),
                TextEntry::make('points_spent')
                    ->numeric(),
                TextEntry::make('status'),
                TextEntry::make('code')
                    ->placeholder('-'),
                TextEntry::make('grantedCoupon.name')
                    ->label('Granted coupon')
                    ->placeholder('-'),
                TextEntry::make('grantedRegistration.id')
                    ->label('Granted registration')
                    ->placeholder('-'),
                TextEntry::make('grantedModulePurchase.id')
                    ->label('Granted module purchase')
                    ->placeholder('-'),
                TextEntry::make('grantedSubscription.id')
                    ->label('Granted subscription')
                    ->placeholder('-'),
                TextEntry::make('notes')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('fulfilled_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
