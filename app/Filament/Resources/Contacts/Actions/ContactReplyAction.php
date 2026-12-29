<?php

namespace App\Filament\Resources\Contacts\Actions;

use App\Mail\ContactReply;
use App\Models\Contact;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class ContactReplyAction
{
    public static function make(): Action
    {
        return Action::make('reply')
            ->label('Répondre par e-mail')
            ->icon(Heroicon::OutlinedEnvelope)
            ->color('success')
            ->modalHeading(fn (Contact $record): string => 'Répondre à '.$record->full_name)
            ->modalDescription(fn (Contact $record): string => 'Votre réponse sera envoyée directement à '.$record->email.'.')
            ->modalSubmitActionLabel('Envoyer la réponse')
            ->modalCancelActionLabel('Annuler')
            ->visible(fn (Contact $record): bool => ! in_array($record->status, [Contact::STATUS_ARCHIVE, Contact::STATUS_SPAM], true))
            ->disabled(fn (Contact $record): bool => ! filter_var($record->email, FILTER_VALIDATE_EMAIL))
            ->tooltip(fn (Contact $record): ?string => filter_var($record->email, FILTER_VALIDATE_EMAIL) ? null : 'Adresse e-mail invalide')
            ->fillForm(fn (Contact $record): array => [
                'subject' => 'Re : '.$record->sujet,
            ])
            ->schema([
                Placeholder::make('recipient')
                    ->label('Destinataire')
                    ->content(fn (Contact $record): string => $record->full_name.' · '.$record->email),
                Placeholder::make('original_message')
                    ->label('Message reçu')
                    ->content(fn (Contact $record): string => Str::limit($record->message, 600)),
                TextInput::make('subject')
                    ->label('Objet de l’e-mail')
                    ->required()
                    ->maxLength(255),
                Textarea::make('response')
                    ->label('Votre réponse')
                    ->required()
                    ->minLength(3)
                    ->maxLength(10000)
                    ->rows(9)
                    ->placeholder('Rédigez votre réponse professionnelle…')
                    ->helperText('Le message est envoyé depuis l’application et conservé dans la fiche du contact.'),
            ])
            ->action(function (Contact $record, array $data): void {
                $sender = Auth::user();

                abort_unless($sender instanceof User, 403);

                $response = trim($data['response']);

                try {
                    Mail::to($record->email)->send(new ContactReply(
                        contact: $record,
                        subjectLine: trim($data['subject']),
                        response: $response,
                        senderName: $sender->name,
                    ));
                } catch (Throwable $exception) {
                    report($exception);

                    Notification::make()
                        ->danger()
                        ->title('La réponse n’a pas été envoyée')
                        ->body('Vérifiez la configuration e-mail puis réessayez. La fiche du contact n’a pas été marquée comme répondue.')
                        ->send();

                    return;
                }

                $record->marquerRepondu($sender, $response);

                Notification::make()
                    ->success()
                    ->title('Réponse envoyée')
                    ->body('Votre e-mail a été envoyé à '.$record->email.'.')
                    ->send();
            });
    }
}
