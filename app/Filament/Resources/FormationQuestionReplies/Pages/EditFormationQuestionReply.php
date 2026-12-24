<?php

namespace App\Filament\Resources\FormationQuestionReplies\Pages;

use App\Filament\Resources\FormationQuestionReplies\FormationQuestionReplyResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditFormationQuestionReply extends EditRecord
{
    protected static string $resource = FormationQuestionReplyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
