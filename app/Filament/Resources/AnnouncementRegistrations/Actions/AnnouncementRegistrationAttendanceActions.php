<?php

namespace App\Filament\Resources\AnnouncementRegistrations\Actions;

use App\Actions\Announcements\UpdateAnnouncementRegistrationAttendance;
use App\Models\AnnouncementRegistration;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;

class AnnouncementRegistrationAttendanceActions
{
    /** @return array<Action> */
    public static function make(): array
    {
        return [
            Action::make('update_attendance')
                ->label(__('Mettre à jour la présence'))
                ->icon('heroicon-o-clipboard-document-check')
                ->schema([
                    Select::make('attendance_status')
                        ->label(__('Statut de participation'))
                        ->options([
                            AnnouncementRegistration::ATTENDANCE_ATTENDED => __('Présent'),
                            AnnouncementRegistration::ATTENDANCE_ABSENT => __('Absent'),
                        ])
                        ->native(false)
                        ->required(),
                ])
                ->modalHeading(__('Enregistrer la présence'))
                ->action(function (AnnouncementRegistration $record, array $data, UpdateAnnouncementRegistrationAttendance $updateAttendance): void {
                    $actor = auth()->user();

                    abort_unless($actor instanceof User, 403);

                    $wasUpdated = $updateAttendance(
                        $record,
                        $actor,
                        (string) ($data['attendance_status'] ?? ''),
                    );

                    if (! $wasUpdated) {
                        Notification::make()
                            ->title(__('La présence ne peut pas être mise à jour pour le moment.'))
                            ->danger()
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->title(__('La présence a été mise à jour.'))
                        ->success()
                        ->send();
                })
                ->visible(fn (AnnouncementRegistration $record): bool => $record->canUpdateAttendance()),
        ];
    }
}
