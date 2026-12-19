<?php

namespace App\Filament\Resources\LearningPeerReviews\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class LearningPeerReviewForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('reviewer_id')
                    ->relationship('reviewer', 'name')
                    ->required(),
                Select::make('reviewed_user_id')
                    ->relationship('reviewedUser', 'name')
                    ->required(),
                TextInput::make('module_project_id')
                    ->required(),
                TextInput::make('submission_id'),
                TextInput::make('score')
                    ->numeric(),
                Textarea::make('feedback')
                    ->columnSpanFull(),
                DateTimePicker::make('published_at'),
            ]);
    }
}
