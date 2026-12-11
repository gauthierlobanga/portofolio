<?php

namespace App\Filament\Resources\FormationQuestionReplies\Pages;

use App\Filament\Resources\FormationQuestionReplies\FormationQuestionReplyResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListFormationQuestionReplies extends ListRecords
{
    protected static string $resource = FormationQuestionReplyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
