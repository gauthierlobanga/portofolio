<?php

namespace App\Filament\Resources\UserAssessmentAttempts\Pages;

use App\Actions\Formations\AutoGradeAssessmentAttempt;
use App\Filament\Resources\UserAssessmentAttempts\UserAssessmentAttemptResource;
use App\Models\FormationRegistration;
use App\Models\UserAssessmentAttempt;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditUserAssessmentAttempt extends EditRecord
{
    protected static string $resource = UserAssessmentAttemptResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('auto_grade')
                ->label('Exécuter l’auto-correction')
                ->icon('heroicon-o-sparkles')
                ->color('info')
                ->action(function (): void {
                    /** @var UserAssessmentAttempt $attempt */
                    $attempt = $this->record;
                    app(AutoGradeAssessmentAttempt::class)->execute($attempt);
                    $this->refreshFormData(['status', 'score', 'passed', 'answers']);

                    Notification::make()
                        ->title('Auto-correction effectuée')
                        ->success()
                        ->send();
                }),
            DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        /** @var UserAssessmentAttempt $attempt */
        $attempt = $this->record;
        $attempt->recalculateScore();
        $attempt->refresh();

        if ($attempt->status === 'graded' && $attempt->passed && $attempt->assessment?->type === 'admission' && $attempt->assessment->formation_id) {
            $registration = FormationRegistration::query()
                ->where('user_id', $attempt->user_id)
                ->where('formation_id', $attempt->assessment->formation_id)
                ->first();

            if ($registration) {
                $notes = $registration->admin_notes ? $registration->admin_notes."\n" : '';
                $registration->update([
                    'admin_notes' => $notes.'Test d’admission réussi avec un score de '.number_format((float) $attempt->score, 2).'% le '.now()->format('d/m/Y H:i'),
                ]);
            }
        }
    }
}
