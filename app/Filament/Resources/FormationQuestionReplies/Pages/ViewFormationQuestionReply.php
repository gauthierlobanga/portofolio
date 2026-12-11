<?php

namespace App\Filament\Resources\FormationQuestionReplies\Pages;

use App\Filament\Resources\FormationQuestionReplies\FormationQuestionReplyResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewFormationQuestionReply extends ViewRecord
{
    protected static string $resource = FormationQuestionReplyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
