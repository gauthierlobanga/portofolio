<?php

namespace App\Http\Controllers\Announcements;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\AnnouncementRegistration;
use App\Models\User;
use App\Services\AnnouncementEventAccessLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class StartAnnouncementRegistrationController extends Controller
{
    public function __invoke(Announcement $announcement): RedirectResponse|Response
    {
        $user = Auth::user();

        abort_unless($announcement->isPaidEvent(), 404);

        if (! $announcement->acceptsRegistrations()) {
            $message = ! $announcement->is_active
                ? __('L’organisateur a clôturé cet événement. Les inscriptions et les accès participants sont désactivés.')
                : __('La période d’inscription ou l’échéance de cet événement est passée. Les nouvelles demandes ne sont plus acceptées.');

            return response()->view('pages.announcements.event-access-unavailable', ['message' => $message], 410);
        }

        if ($announcement->target_audience !== 'all' && ! ($user instanceof User)) {
            return redirect()->guest(route('login'));
        }

        if ($announcement->target_audience !== 'all' && $user instanceof User && ! $user->hasVerifiedEmail()) {
            abort(403, 'Votre adresse e-mail doit être vérifiée avant de vous inscrire à cet événement.');
        }

        abort_unless(
            $announcement->target_audience === 'all'
                    || ($user instanceof User
                        && $user->hasVerifiedEmail()
                        && $announcement->isVisibleTo($user)),
            404,
        );

        if ($user instanceof User && ($registration = $announcement->registrationFor($user)) !== null) {
            return $this->redirectToExistingRegistration($announcement, $registration);
        }

        $token = Str::random(64);
        $expiresAt = now()->addMinutes(20);

        DB::transaction(function () use ($announcement, $expiresAt, $token): void {
            DB::table('announcement_registration_links')
                ->where('expires_at', '<=', now())
                ->delete();

            DB::table('announcement_registration_links')->insert([
                'id' => (string) Str::uuid(),
                'announcement_id' => $announcement->getKey(),
                'token_hash' => hash('sha256', $token),
                'expires_at' => $expiresAt,
                'used_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }, attempts: 3);

        $signedUrl = URL::temporarySignedRoute(
            'announcements.register',
            $expiresAt,
            ['announcement' => $announcement, 'token' => $token],
        );

        return redirect()->to($signedUrl);
    }

    private function redirectToExistingRegistration(Announcement $announcement, AnnouncementRegistration $registration): RedirectResponse
    {
        $eventAccessUrl = app(AnnouncementEventAccessLink::class)->make($announcement, $registration);
        $eventLocation = $announcement->localized('event_location');

        if (is_string($eventLocation) && filter_var($eventLocation, FILTER_VALIDATE_URL) !== false) {
            $eventLocation = __('Lien privé · ouvrir via le billet sécurisé');
        }

        session()->flash('announcement-registration-existing', $registration->payment_status);
        session()->flash('announcement-registration-ticket', [
            'id' => strtoupper(substr(str_replace('-', '', (string) $registration->getKey()), 0, 10)),
            'full_name' => $registration->full_name,
            'email' => $registration->email,
            'payment_status' => $registration->payment_status,
            'announcement' => [
                'title' => $announcement->localized('title'),
                'starts_at' => $announcement->event_starts_at?->toIso8601String(),
                'ends_at' => $announcement->event_ends_at?->toIso8601String(),
                'access_expires_at' => $announcement->eventAccessExpiresAt()?->toIso8601String(),
                'format' => Announcement::eventFormats()[$announcement->event_format] ?? $announcement->event_format,
                'location' => $eventLocation,
                'url' => $eventAccessUrl,
            ],
        ]);

        return redirect()->route('announcements.registration.complete');
    }
}
