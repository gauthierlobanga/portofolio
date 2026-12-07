<?php

namespace App\Filament\Resources\Announcements\RelationManagers;

use App\Filament\Resources\AnnouncementRegistrations\AnnouncementRegistrationResource;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class RegistrationsRelationManager extends RelationManager
{
    protected static string $relationship = 'registrations';

    public function form(Schema $schema): Schema
    {
        return AnnouncementRegistrationResource::form($schema);
    }

    public function table(Table $table): Table
    {
        return AnnouncementRegistrationResource::table($table);
    }
}
