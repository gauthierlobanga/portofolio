<?php

namespace App\Filament\Resources\CampusCohortMembers\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class CampusCohortMemberForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('campus_cohort_id')
                    ->required(),
                Select::make('user_id')
                    ->relationship('user', 'name')
                    ->required(),
                TextInput::make('role')
                    ->required()
                    ->default('learner'),
                TextInput::make('status')
                    ->required()
                    ->default('active'),
                DateTimePicker::make('joined_at'),
            ]);
    }
}
