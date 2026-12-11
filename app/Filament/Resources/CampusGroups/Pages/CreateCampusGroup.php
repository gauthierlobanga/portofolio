<?php

namespace App\Filament\Resources\CampusGroups\Pages;

use App\Filament\Resources\CampusGroups\CampusGroupResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCampusGroup extends CreateRecord
{
    protected static string $resource = CampusGroupResource::class;
}
