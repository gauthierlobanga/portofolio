<?php

namespace App\Filament\Resources\UserProjectSubmissionVersions\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class UserProjectSubmissionVersionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('user_project_submission_id')
                    ->required()
                    ->numeric(),
                TextInput::make('attempt_number')
                    ->required()
                    ->numeric(),
                TextInput::make('submission_url')
                    ->url(),
                Textarea::make('source_code')
                    ->columnSpanFull(),
                Textarea::make('notes')
                    ->columnSpanFull(),
                DateTimePicker::make('submitted_at')
                    ->required(),
            ]);
    }
}
