<?php

namespace App\Http\Controllers\Events;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\AnnouncementRegistration;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AnnouncementEventAccessController extends Controller
{
    public function __invoke(
        Request $request,
        Announcement $announcement,
        ?AnnouncementRegistration $registration = null,
    ): RedirectResponse|Response {
        if (! $request->hasValidSignature()) {
            return $this->unavailable(
                __('Ce lien sécurisé a expiré ou n’est plus valide. Revenez à votre espace pour consulter l’état de l’événement.'),
                410,
            );
        }

        if ($announcement->eventAccessIsExpired()) {
            $message = ! $announcement->is_active
                ? __('L’organisateur a clôturé cet événement. Les liens de session et les accès participants sont désactivés.')
                : __('La période ou l’échéance de cet événement est passée. Les liens de session et les accès participants ont expiré.');

            return $this->unavailable($message, 410);
        }

        $user = $request->user();
        $isEventOwner = $user instanceof User
            && $user->canAccessTrainerDashboard()
            && ($user->hasAnyRole(['super_admin', 'admin', 'Manager'])
                || (string) $announcement->created_by === (string) $user->getKey()
                || (string) $announcement->formation?->user_id === (string) $user->getKey());

        if ($registration === null && $user instanceof User) {
            $registration = $announcement->registrationFor($user);
        }

        if ($registration !== null) {
            abort_unless((string) $registration->announcement_id === (string) $announcement->getKey(), 404);

            if (! in_array($registration->payment_status, [
                AnnouncementRegistration::PAYMENT_FREE,
                AnnouncementRegistration::PAYMENT_PAID,
            ], true)) {
                return $this->unavailable(__('L’accès sera activé après confirmation de votre inscription.'), 403);
            }
        }

        $hasConfirmedEventRegistration = $registration !== null && in_array($registration->payment_status, [
            AnnouncementRegistration::PAYMENT_FREE,
            AnnouncementRegistration::PAYMENT_PAID,
        ], true);

        if ($announcement->isPaidEvent() && ! $isEventOwner && ! $hasConfirmedEventRegistration) {
            return $this->unavailable(__('Cet événement nécessite une inscription confirmée avant d’ouvrir le lien de session.'), 403);
        }

        if ($announcement->target_audience !== 'all' && ! $isEventOwner) {
            if (! $user instanceof User) {
                return redirect()->guest(route('login'));
            }

            abort_unless($announcement->isVisibleTo($user)
                || ($announcement->target_audience === 'buyers' && $hasConfirmedEventRegistration), 403, __('Vous ne pouvez pas accéder à cet événement.'));
        }

        $targetUrl = $announcement->eventAccessTargetUrl();
        abort_unless($targetUrl !== null, 404);

        return redirect()->away($targetUrl);
    }

    private function unavailable(string $message, int $status): Response
    {
        return response()->view('pages.announcements.event-access-unavailable', [
            'message' => $message,
        ], $status);
    }
}
