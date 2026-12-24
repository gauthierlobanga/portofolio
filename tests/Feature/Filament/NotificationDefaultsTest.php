<?php

use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

it('adds localized titles descriptions and icons to notifications by status', function (
    string $status,
    string $expectedTitle,
    string $expectedBody,
    Heroicon $expectedIcon,
): void {
    app()->setLocale('fr');

    $notification = Notification::make()->status($status);

    expect($notification->getTitle())->toBe($expectedTitle)
        ->and($notification->getBody())->toBe($expectedBody)
        ->and($notification->getIcon())->toBe($expectedIcon);

    $notification->send();

    Notification::assertNotified($notification);
})->with([
    'success' => [
        'success',
        'Action effectuée',
        'L’opération a été effectuée avec succès.',
        Heroicon::OutlinedCheckCircle,
    ],
    'warning' => [
        'warning',
        'Vérification requise',
        'L’opération nécessite votre attention avant de continuer.',
        Heroicon::OutlinedExclamationCircle,
    ],
    'danger' => [
        'danger',
        'Action impossible',
        'L’opération n’a pas pu aboutir. Vérifiez les informations, puis réessayez.',
        Heroicon::OutlinedXCircle,
    ],
    'information' => [
        'info',
        'Information',
        'Votre demande a bien été prise en compte.',
        Heroicon::OutlinedInformationCircle,
    ],
]);

it('provides a default title body and icon when a notification has no status', function (): void {
    app()->setLocale('fr');

    $notification = Notification::make();

    expect($notification->getStatus())->toBe('info')
        ->and($notification->getTitle())->toBe('Information')
        ->and($notification->getBody())->toBe('Votre demande a bien été prise en compte.')
        ->and($notification->getIcon())->toBe(Heroicon::OutlinedInformationCircle);

    $notification->send();

    Notification::assertNotified($notification);
});

it('preserves action-specific notification content', function (): void {
    app()->setLocale('fr');

    $notification = Notification::make()
        ->success()
        ->title('Formation publiée')
        ->body('La formation est maintenant visible.');

    expect($notification->getTitle())->toBe('Formation publiée')
        ->and($notification->getBody())->toBe('La formation est maintenant visible.')
        ->and($notification->getIcon())->toBe(Heroicon::OutlinedCheckCircle);

    $notification->send();

    Notification::assertNotified($notification);
});
