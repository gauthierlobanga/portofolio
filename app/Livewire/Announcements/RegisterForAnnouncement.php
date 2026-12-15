<?php

namespace App\Livewire\Announcements;

use App\Models\Announcement;
use App\Models\AnnouncementRegistration;
use App\Models\User;
use App\Notifications\AnnouncementAccessAvailable;
use App\Notifications\AnnouncementRegistrationReceived;
use App\Services\AnnouncementEventAccessLink;
use App\Services\CompetitionService;
use App\Services\PhoneInputService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Propaganistas\LaravelPhone\Rules\Phone;

class RegisterForAnnouncement extends Component
{
    #[Locked]
    public string $announcementId;

    #[Locked]
    public string $token;

    #[Locked]
    public string $fullName = '';

    #[Locked]
    public string $email = '';

    public string $phone = '';

    public string $phoneCountry = 'CD';

    public string $participantType = 'student';

    public string $paymentReference = '';

    public bool $termsAccepted = false;

    public bool $remindersOptIn = false;

    public string $reminderChannel = 'email';

    public function mount(Announcement $announcement, string $token): void
    {
        $this->announcementId = (string) $announcement->getKey();
        $this->token = $token;

        $user = Auth::user();
        abort_unless($user instanceof User && $user->is_active && $user->hasVerifiedEmail(), 403);

        if ($user instanceof User && ($registration = $announcement->registrationFor($user)) !== null) {
            $this->consumeCurrentLink();
            $this->flashRegistrationTicket($registration->loadMissing('announcement'));
            session()->flash('announcement-registration-existing', $registration->payment_status);
            $this->redirectRoute('announcements.registration.complete');

            return;
        }

        $this->assertUsableLink($announcement);
        $this->phoneCountry = app(PhoneInputService::class)->defaultCountry(session('country'));

        if ($user instanceof User) {
            $this->fullName = $user->name;
            $this->email = $user->email;
            $phoneParts = app(PhoneInputService::class)->split($user->telephone, $this->phoneCountry);
            $this->phone = $phoneParts['number'];
            $this->phoneCountry = $phoneParts['country'];
        }
    }

    public function submit(): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->is_active && $user->hasVerifiedEmail(), 403);

        $announcement = $this->announcement();
        $requiresPayment = (float) $announcement->price > 0;
        $availableReminderChannels = $this->availableReminderChannels();
        $requiresPhoneReminder = $this->remindersOptIn && $this->reminderChannel !== 'email';

        $phoneRules = $requiresPhoneReminder
            ? ['required', 'string', 'max:40', (new Phone)->countryField('phoneCountry')]
            : ['nullable', 'string', 'max:40', (new Phone)->countryField('phoneCountry')];

        $validated = $this->validate([
            'fullName' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email:rfc',
                'max:255',
                Rule::unique('announcement_registrations', 'email')->where(
                    fn ($query) => $query->where('announcement_id', $announcement->getKey()),
                ),
            ],
            'phone' => $phoneRules,
            'phoneCountry' => app(PhoneInputService::class)->countryRules('phone'),
            'participantType' => ['required', Rule::in(array_keys(AnnouncementRegistration::participantTypes()))],
            'paymentReference' => $requiresPayment
                ? ['required', 'string', 'max:255']
                : ['nullable', 'string', 'max:255'],
            'termsAccepted' => ['accepted'],
            'remindersOptIn' => ['boolean'],
            'reminderChannel' => [
                Rule::excludeIf(! $this->remindersOptIn),
                'required',
                Rule::in(array_keys($availableReminderChannels)),
            ],
        ], [
            'fullName.required' => 'Indiquez votre nom complet pour finaliser votre inscription.',
            'email.required' => 'Saisissez votre adresse e-mail pour recevoir la confirmation.',
            'email.email' => 'Saisissez une adresse e-mail valide.',
            'participantType.required' => 'Choisissez votre profil.',
            'termsAccepted.accepted' => 'Vous devez accepter de recevoir le lien de la session et les informations relatives à votre inscription.',
            'paymentReference.required' => 'Effectuez le règlement en suivant les consignes, puis saisissez sa référence.',
            'email.unique' => 'Une inscription avec cette adresse e-mail existe déjà pour cet événement.',
            'phone.required' => 'Un numéro international est requis pour recevoir un rappel par SMS ou WhatsApp.',
            'phone.phone' => 'Saisissez un numéro valide pour le pays sélectionné.',
            'reminderChannel.in' => 'Ce canal de rappel n’est pas disponible actuellement.',
        ], [
            'fullName' => 'nom complet',
            'email' => 'adresse e-mail',
            'phone' => 'téléphone ou WhatsApp',
            'participantType' => 'statut',
            'paymentReference' => 'référence de paiement',
            'reminderChannel' => 'canal de rappel',
        ]);

        $validated['email'] = mb_strtolower(trim($user->email));
        $validated['fullName'] = trim($user->name);
        $validated['paymentReference'] = trim((string) ($validated['paymentReference'] ?? ''));
        $validated['phone'] = app(PhoneInputService::class)->normalize(
            $validated['phone'] ?? null,
            $validated['phoneCountry'] ?? null,
        );

        try {
            $registration = DB::transaction(function () use ($validated): AnnouncementRegistration {
                $lockedAnnouncement = Announcement::query()
                    ->whereKey($this->announcementId)
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->firstOrFail();

                abort_unless($lockedAnnouncement->isPaidEvent(), 404);

                if (! $lockedAnnouncement->acceptsRegistrations()) {
                    throw ValidationException::withMessages([
                        'registration' => 'Les inscriptions pour cet événement sont fermées.',
                    ]);
                }

                if ($lockedAnnouncement->isCompetition()
                    && $lockedAnnouncement->competition_max_participants !== null
                    && $lockedAnnouncement->registrations()->count() >= $lockedAnnouncement->competition_max_participants) {
                    throw ValidationException::withMessages([
                        'registration' => 'Le nombre maximal de participants est atteint.',
                    ]);
                }

                $link = $this->assertUsableLink($lockedAnnouncement, lockForUpdate: true);
                $user = Auth::user();
                $matchingUserId = $user instanceof User
                    && mb_strtolower($user->email) === $validated['email']
                    ? $user->getKey()
                    : null;

                $registrationData = [
                    'user_id' => $matchingUserId,
                    'full_name' => $validated['fullName'],
                    'email' => $validated['email'],
                    'phone' => trim((string) ($validated['phone'] ?? '')) ?: null,
                    'participant_type' => $validated['participantType'],
                    'amount' => $lockedAnnouncement->price,
                    'currency' => $lockedAnnouncement->currency ?: 'USD',
                    'payment_status' => (float) $lockedAnnouncement->price > 0
                        ? AnnouncementRegistration::PAYMENT_PENDING
                        : AnnouncementRegistration::PAYMENT_FREE,
                    'payment_reference' => $validated['paymentReference'] ?: null,
                    'terms_accepted_at' => now(),
                    'reminders_opt_in' => (bool) $validated['remindersOptIn'],
                    'reminder_channel' => $validated['reminderChannel'] ?? null,
                ];

                if ($lockedAnnouncement->isCompetition()) {
                    $registrationData['competition_pseudonym'] = app(CompetitionService::class)->pseudonym();
                }

                $registration = $lockedAnnouncement->registrations()->create($registrationData);

                DB::table('announcement_registration_links')
                    ->where('id', $link->id)
                    ->update([
                        'used_at' => now(),
                        'updated_at' => now(),
                    ]);

                return $registration->load('announcement');
            }, attempts: 3);
        } catch (QueryException $exception) {
            if ((string) $exception->getCode() === '23000') {
                throw ValidationException::withMessages([
                    'email' => 'Une inscription avec cette adresse e-mail existe déjà pour cet événement.',
                ]);
            }

            throw $exception;
        }

        Notification::route('mail', $registration->email)
            ->notify(new AnnouncementRegistrationReceived($registration));

        if ($registration->payment_status === AnnouncementRegistration::PAYMENT_FREE && $registration->user_id !== null) {
            $registration->loadMissing('user');
            $registration->user?->notify(new AnnouncementAccessAvailable($registration));
        }

        $this->flashRegistrationTicket($registration);
        session()->flash(
            'announcement-registration-free',
            $registration->payment_status === AnnouncementRegistration::PAYMENT_FREE,
        );
        $this->redirectRoute('announcements.registration.complete');
    }

    public function announcement(): Announcement
    {
        $announcement = Announcement::query()
            ->whereKey($this->announcementId)
            ->firstOrFail();

        abort_unless($announcement->isPaidEvent(), 404);
        abort_unless($this->userCanView($announcement), 404);

        return $announcement;
    }

    public function render(): View
    {
        return view('livewire.announcements.register-for-announcement', [
            'availableReminderChannels' => $this->availableReminderChannels(),
        ])
            ->layout('layouts.announcement-registration', ['title' => 'Réserver une place']);
    }

    /** @return array<string, string> */
    private function availableReminderChannels(): array
    {
        $channels = ['email' => 'E-mail'];
        $accountSid = trim((string) config('services.twilio.account_sid'));
        $authToken = trim((string) config('services.twilio.auth_token'));
        $twilioConfigured = preg_match('/^AC[0-9a-f]{32}$/i', $accountSid) === 1 && $authToken !== '';
        $smsFrom = trim((string) config('services.twilio.sms_from'));
        $smsMessagingServiceSid = trim((string) config('services.twilio.sms_messaging_service_sid'));
        $hasSmsSender = preg_match('/^\+[1-9]\d{7,14}$/D', $smsFrom) === 1
            || preg_match('/^MG[0-9a-f]{32}$/i', $smsMessagingServiceSid) === 1;

        if ($twilioConfigured && $hasSmsSender) {
            $channels['sms'] = 'SMS';
        }

        $whatsappFrom = preg_replace('/^whatsapp:/i', '', trim((string) config('services.twilio.whatsapp_from'))) ?? '';
        $whatsappContentSid = trim((string) config('services.twilio.whatsapp_content_sid'));

        if ($twilioConfigured
            && preg_match('/^\+[1-9]\d{7,14}$/D', $whatsappFrom) === 1
            && preg_match('/^HX[A-Z0-9]{32}$/i', $whatsappContentSid) === 1) {
            $channels['whatsapp'] = 'WhatsApp';
        }

        return $channels;
    }

    private function flashRegistrationTicket(AnnouncementRegistration $registration): void
    {
        $announcement = $registration->announcement;
        $eventAccessUrl = app(AnnouncementEventAccessLink::class)->make($announcement, $registration);
        $eventLocation = $announcement->localized('event_location');

        if (is_string($eventLocation) && filter_var($eventLocation, FILTER_VALIDATE_URL) !== false) {
            $eventLocation = __('Lien privé · ouvrir via le billet sécurisé');
        }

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
    }

    /**
     * @return object{id: string, announcement_id: string, token_hash: string, expires_at: string, used_at: string|null, created_at: string|null, updated_at: string|null}
     */
    private function assertUsableLink(Announcement $announcement, bool $lockForUpdate = false): object
    {
        $query = DB::table('announcement_registration_links')
            ->where('announcement_id', $announcement->getKey())
            ->where('token_hash', hash('sha256', $this->token))
            ->whereNull('used_at')
            ->where('expires_at', '>', now());

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        $link = $query->first();

        abort_unless($link !== null, 410, 'Ce lien privé a expiré ou a déjà été utilisé. Demandez un nouveau lien depuis l’annonce.');
        abort_unless($this->userCanView($announcement), 404);

        return $link;
    }

    private function userCanView(Announcement $announcement): bool
    {
        if ($announcement->target_audience === 'all') {
            return true;
        }

        $user = Auth::user();

        return $user instanceof User
            && $user->hasVerifiedEmail()
            && $announcement->isVisibleTo($user);
    }

    private function consumeCurrentLink(): void
    {
        DB::table('announcement_registration_links')
            ->where('announcement_id', $this->announcementId)
            ->where('token_hash', hash('sha256', $this->token))
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->update([
                'used_at' => now(),
                'updated_at' => now(),
            ]);
    }
}
