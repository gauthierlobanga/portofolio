<?php

namespace App\Filament\Resources\PostRevisions\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class PostRevisionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('post.title')
                    ->label('Article'),
                TextEntry::make('editor.name')
                    ->label('Modifié par')
                    ->placeholder('-'),
                TextEntry::make('title'),
                TextEntry::make('excerpt')
                    ->formatStateUsing(fn ($state): string => json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?: '—')
                    ->columnSpanFull(),
                TextEntry::make('content')
                    ->formatStateUsing(fn ($state): string => json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?: '—')
                    ->columnSpanFull(),
                TextEntry::make('status')->badge(),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
