<?php

namespace App\Filament\Resources\AnnouncementRegistrations;

use App\Actions\Announcements\ConfirmAnnouncementRegistrationPayment;
use App\Enums\NavigationGroup;
use App\Filament\Resources\AnnouncementRegistrations\Actions\AnnouncementRegistrationAttendanceActions;
use App\Filament\Resources\AnnouncementRegistrations\Pages\ManageAnnouncementRegistrations;
use App\Models\AnnouncementRegistration;
use App\Models\Formation;
use Filament\Actions\Action;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AnnouncementRegistrationResource extends Resource
{
    protected static ?string $navigationLabel = 'Inscriptions aux annonces';

    protected static \UnitEnum|string|null $navigationGroup = NavigationGroup::Announcements;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'inscription à une annonce';

    protected static ?string $pluralModelLabel = 'inscriptions aux annonces';

    protected static ?string $model = AnnouncementRegistration::class;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('Participant'))
                ->columns(2)
                ->schema([
                    TextInput::make('full_name')
                        ->label(__('Nom complet'))
                        ->required()
                        ->maxLength(255),
                    TextInput::make('email')
                        ->label(__('Adresse e-mail'))
                        ->email()
                        ->required()
                        ->maxLength(255),
                    TextInput::make('phone')
                        ->label(__('Téléphone / WhatsApp'))
                        ->tel()
                        ->minLength(7)
                        ->maxLength(40)
                        ->placeholder('+243 990 255 901'),
                    Select::make('participant_type')
                        ->label(__('Profil du participant'))
                        ->options(AnnouncementRegistration::participantTypes())
                        ->required()
                        ->native(false),
                    Toggle::make('reminders_opt_in')
                        ->label(__('Recevoir les rappels')),
                ]),
            Section::make(__('Paiement et présence'))
                ->columns(2)
                ->schema([
                    TextInput::make('amount')
                        ->label(__('Montant'))
                        ->numeric()
                        ->required(),
                    Select::make('currency')
                        ->label(__('Devise'))
                        ->options(fn (Get $get): array => Formation::currencyOptions($get('currency')))
                        ->required()
                        ->default('USD')
                        ->native(false),
                    Select::make('payment_status')
                        ->label(__('Paiement'))
                        ->options([
                            AnnouncementRegistration::PAYMENT_PENDING => __('À confirmer'),
                            AnnouncementRegistration::PAYMENT_PAID => __('Payé'),
                            AnnouncementRegistration::PAYMENT_FREE => __('Gratuit'),
                        ])
                        ->required()
                        ->native(false),
                    TextInput::make('payment_reference')
                        ->label(__('Référence de paiement'))
                        ->maxLength(255),
                    Select::make('attendance_status')
                        ->label(__('Présence'))
                        ->options(AnnouncementRegistration::attendanceStatuses())
                        ->required()
                        ->native(false),
                ]),
            Section::make(__('Dépôt et évaluation du concours'))
                ->columns(2)
                ->collapsed()
                ->schema([
                    TextInput::make('competition_submission_title')
                        ->label(__('Titre du dépôt'))
                        ->maxLength(160),
                    TextInput::make('competition_submission_url')
                        ->label(__('Lien du projet'))
                        ->url()
                        ->maxLength(2048),
                    Textarea::make('competition_submission_description')
                        ->label(__('Présentation du projet'))
                        ->rows(4)
                        ->maxLength(5000)
                        ->columnSpanFull(),
                    Toggle::make('competition_public_consent')
                        ->label(__('Autorise la publication au classement')),
                    TextInput::make('competition_score')
                        ->label(__('Score du concours'))
                        ->numeric()
                        ->minValue(0),
                    TextInput::make('competition_rank')
                        ->label(__('Rang'))
                        ->numeric()
                        ->integer()
                        ->minValue(1),
                    Textarea::make('competition_feedback')
                        ->label(__('Retour du jury'))
                        ->rows(4)
                        ->maxLength(5000)
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('announcement.title')
                    ->label(__('Annonce'))
                    ->searchable(),
                TextColumn::make('full_name')
                    ->label(__('Participant'))
                    ->searchable(),
                TextColumn::make('email')
                    ->label(__('Adresse e-mail'))
                    ->searchable(),
                TextColumn::make('participant_type')
                    ->label(__('Profil')),
                TextColumn::make('phone')
                    ->label(__('Téléphone'))
                    ->placeholder(__('Non renseigné')),
                TextColumn::make('amount')
                    ->label(__('Montant'))
                    ->money(fn (AnnouncementRegistration $record): string => $record->currency),
                TextColumn::make('payment_status')
                    ->label(__('Paiement'))
                    ->badge(),
                TextColumn::make('attendance_status')
                    ->label(__('Présence'))
                    ->badge(),
                TextColumn::make('competition_submission_title')
                    ->label(__('Dépôt'))
                    ->placeholder(__('Aucun'))
                    ->toggleable(),
                TextColumn::make('competition_score')
                    ->label(__('Score concours'))
                    ->placeholder('—')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('competition_rank')
                    ->label(__('Rang'))
                    ->placeholder('—')
                    ->sortable()
                    ->toggleable(),
                IconColumn::make('competition_public_consent')
                    ->label(__('Publication autorisée'))
                    ->boolean()
                    ->toggleable(),
                TextColumn::make('payment_reference')
                    ->label(__('Référence'))
                    ->placeholder(__('Non transmise')),
                IconColumn::make('reminders_opt_in')
                    ->label(__('Rappels'))
                    ->boolean(),
                TextColumn::make('created_at')
                    ->label(__('Inscription'))
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                TextColumn::make('paid_at')
                    ->label(__('Paiement confirmé le'))
                    ->dateTime('d/m/Y H:i')
                    ->placeholder(__('En attente')),
            ])
            ->filters([
                SelectFilter::make('payment_status')
                    ->label(__('Statut du paiement'))
                    ->options([
                        AnnouncementRegistration::PAYMENT_PENDING => __('À confirmer'),
                        AnnouncementRegistration::PAYMENT_PAID => __('Payé'),
                        AnnouncementRegistration::PAYMENT_FREE => __('Gratuit'),
                    ]),
                SelectFilter::make('attendance_status')
                    ->label(__('Statut de présence'))
                    ->options(AnnouncementRegistration::attendanceStatuses()),
                SelectFilter::make('participant_type')
                    ->label(__('Profil'))
                    ->options(AnnouncementRegistration::participantTypes()),
                SelectFilter::make('announcement')
                    ->label(__('Annonce'))
                    ->relationship('announcement', 'title')
                    ->searchable(),
            ])
            ->recordActions([
                Action::make('confirm_payment')
                    ->label(__('Confirmer le paiement et ouvrir l’accès'))
                    ->icon('heroicon-o-credit-card')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading(__('Confirmer le paiement ?'))
                    ->modalDescription(__('Le participant recevra les informations d’accès par e-mail.'))
                    ->visible(fn (AnnouncementRegistration $record): bool => $record->needsPaymentConfirmation())
                    ->action(function (AnnouncementRegistration $record, ConfirmAnnouncementRegistrationPayment $confirmPayment): void {
                        if (! $confirmPayment($record)) {
                            Notification::make()
                                ->title(__('Le paiement est déjà confirmé ou ne peut plus être confirmé.'))
                                ->warning()
                                ->send();

                            return;
                        }

                        Notification::make()
                            ->title(__('Paiement confirmé et accès envoyé.'))
                            ->success()
                            ->send();
                    }),
                ...AnnouncementRegistrationAttendanceActions::make(),
                EditAction::make()
                    ->label(__('Modifier les coordonnées')),
            ])
            ->toolbarActions([
                DeleteBulkAction::make()
                    ->label(__('Supprimer la sélection')),
            ])
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading(__('Aucune inscription'))
            ->emptyStateDescription(__('Les inscriptions aux annonces apparaîtront ici.'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAnnouncementRegistrations::route('/'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        $pendingCount = AnnouncementRegistration::query()
            ->where('payment_status', AnnouncementRegistration::PAYMENT_PENDING)
            ->count();

        return $pendingCount > 0 ? (string) $pendingCount : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'warning';
    }
}
