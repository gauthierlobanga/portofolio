<?php

namespace App\Filament\Resources\UserProjectSubmissionReviews\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class UserProjectSubmissionReviewInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('user_project_submission_id')
                    ->numeric(),
                TextEntry::make('reviewer.name')
                    ->label('Reviewer')
                    ->placeholder('-'),
                TextEntry::make('status'),
                TextEntry::make('grade')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('feedback')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('published_at')
                    ->dateTime(),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
