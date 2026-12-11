<?php

namespace App\Filament\Resources\CompetitionRewardClaims\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class CompetitionRewardClaimInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('id')
                    ->label('ID'),
                TextEntry::make('announcement_registration_id'),
                TextEntry::make('announcement.title')
                    ->label('Announcement'),
                TextEntry::make('user.name')
                    ->label('User'),
                TextEntry::make('formation.title')
                    ->label('Formation')
                    ->placeholder('-'),
                TextEntry::make('formationRegistration.id')
                    ->label('Formation registration')
                    ->placeholder('-'),
                TextEntry::make('mentoring_mode'),
                TextEntry::make('availability')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('status'),
                TextEntry::make('confirmed_by')
                    ->placeholder('-'),
                TextEntry::make('requested_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('oral_verified_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('confirmed_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('completed_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('trainer_note')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
