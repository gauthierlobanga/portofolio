<?php

namespace App\Filament\Resources\UserProjectSubmissionReviews\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class UserProjectSubmissionReviewForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_project_submission_id')
                    ->label('Projet remis')
                    ->relationship('submission', 'id')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('reviewer_id')
                    ->label('Correcteur')
                    ->relationship('reviewer', 'name')
                    ->searchable()
                    ->preload(),
                Select::make('status')
                    ->options(['draft' => 'Brouillon', 'published' => 'Publié', 'revision_requested' => 'Révision demandée'])
                    ->required()
                    ->default('draft'),
                TextInput::make('grade')
                    ->numeric(),
                Textarea::make('feedback')
                    ->columnSpanFull(),
                DateTimePicker::make('published_at')
                    ->native(false),
            ]);
    }
}
