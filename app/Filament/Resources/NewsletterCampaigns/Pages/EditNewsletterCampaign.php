<?php

namespace App\Filament\Resources\NewsletterCampaigns\Pages;

use App\Filament\Resources\NewsletterCampaigns\NewsletterCampaignResource;
use App\Jobs\DispatchNewsletterCampaignJob;
use App\Models\NewsletterCampaign;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditNewsletterCampaign extends EditRecord
{
    protected static string $resource = NewsletterCampaignResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('send_now')
                ->label('Diffuser maintenant')
                ->icon('heroicon-o-paper-airplane')
                ->color('success')
                ->requiresConfirmation()
                ->visible(fn (): bool => in_array($this->record->status, [
                    NewsletterCampaign::STATUS_BROUILLON,
                    NewsletterCampaign::STATUS_PROGRAMME,
                ], true))
                ->action(function (): void {
                    DispatchNewsletterCampaignJob::dispatch((string) $this->record->getKey());

                    Notification::make()
                        ->title('Envoi de la campagne démarré')
                        ->success()
                        ->send();
                }),
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
