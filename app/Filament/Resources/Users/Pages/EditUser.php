<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\Schemas\UserForm;
use App\Filament\Resources\Users\UserResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use STS\FilamentImpersonate\Actions\Impersonate;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return UserForm::mergeHiddenCampusAttributes($data, $this->getRecord());
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        unset($data['telephone_country']);

        $record = $this->getRecord();
        $originalName = trim((string) $record->getRawOriginal('name'));
        $submittedName = trim((string) ($data['name'] ?? ''));
        $originalFirstName = trim((string) $record->getRawOriginal('first_name'));
        $submittedFirstName = trim((string) ($data['first_name'] ?? ''));
        $originalLastName = trim((string) $record->getRawOriginal('last_name'));
        $submittedLastName = trim((string) ($data['last_name'] ?? ''));
        $namePartsChanged = $originalFirstName !== $submittedFirstName
            || $originalLastName !== $submittedLastName;

        if ($submittedName === $originalName && $namePartsChanged) {
            $fullName = trim($submittedFirstName.' '.$submittedLastName);

            if ($fullName !== '') {
                $data['name'] = $fullName;
            }
        }

        return $data;
    }

    protected function getSavedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title('Utilisateur enregistré')
            ->body('Les modifications ont bien été enregistrées.');
    }

    protected function getRedirectUrl(): ?string
    {
        return UserResource::getUrl('index');
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make()
                ->label('Voir')
                ->icon('heroicon-m-eye'),

            DeleteAction::make(),

            Impersonate::make()
                ->record($this->getRecord())
                ->label('Impersonner')
                ->icon(Heroicon::Swatch)
                ->color('warning')
                ->requiresConfirmation(),
        ];
    }
}
