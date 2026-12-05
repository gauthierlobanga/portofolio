<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use App\Support\Notifications\NotificationBadge;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Notifications')] #[Layout('layouts::app.sidebar')] class extends Component
{
    public string $filter = 'all';

    public string $search = '';

    public int $pageSize = 8;

    #[On('dashboard-search-updated')]
    public function syncDashboardSearch(string $search): void
    {
        $this->search = mb_substr(Str::squish(strip_tags($search)), 0, 120);
    }

    public function setFilter(string $filter): void
    {
        $allowedFilters = [
            'all', 'unread', 'read', 'evaluations', 'exchanges', 'formations', 'system',
            'submissions', 'questions', 'registrations', 'alerts',
        ];
        $this->filter = in_array($filter, $allowedFilters, true) ? $filter : 'all';
        $this->pageSize = 8;
    }

    public function loadOlder(): void
    {
        $this->pageSize = min(100, $this->pageSize + 8);
    }

    public function togglePreference(string $category, string $channel): void
    {
        $user = Auth::user();
        $isTrainer = $user->canAccessTrainerDashboard();
        $allowedCategories = $isTrainer
            ? ['submissions', 'questions', 'registrations', 'alerts', 'daily_summary']
            : ['evaluations', 'deadlines', 'questions', 'announcements', 'security'];

        abort_unless(in_array($category, $allowedCategories, true), 403);
        abort_unless(in_array($channel, ['app', 'email'], true), 403);

        $preferences = (array) $user->getPreference('notification_channels', []);
        $role = $isTrainer ? 'trainer' : 'learner';
        $currentValue = (bool) data_get($preferences, $role.'.'.$category.'.'.$channel, $category !== 'daily_summary' || $channel === 'email');
        data_set($preferences, $role.'.'.$category.'.'.$channel, ! $currentValue);
        $user->setPreference('notification_channels', $preferences);
    }

    public function clearFilters(): void
    {
        $this->filter = 'all';
        $this->search = '';
        $this->dispatch('dashboard-search-cleared');
    }

    public function markAsRead(string $notificationId): void
    {
        $notification = Auth::user()
            ->notifications()
            ->whereKey($notificationId)
            ->firstOrFail();

        $notification->markAsRead();
    }

    public function markAsUnread(string $notificationId): void
    {
        $notification = Auth::user()
            ->notifications()
            ->whereKey($notificationId)
            ->firstOrFail();

        $notification->forceFill(['read_at' => null])->save();
    }

    public function markAllAsRead(): void
    {
        Auth::user()->unreadNotifications()->update(['read_at' => now()]);
    }

    /** @param array<string, mixed> $data */
    public function notificationDestination(array $data): string
    {
        $candidate = $data['url'] ?? null;

        if (! is_string($candidate) || trim($candidate) === '') {
            return route('formations.suivi');
        }

        if (str_starts_with($candidate, '/')
            && ! str_starts_with($candidate, '//')
            && ! str_contains($candidate, '\\')
            && ! preg_match('/[\x00-\x1F]/', $candidate)) {
            return $candidate;
        }

        $parts = parse_url($candidate);
        $scheme = is_array($parts) ? strtolower((string) ($parts['scheme'] ?? '')) : '';
        $host = is_array($parts) ? ($parts['host'] ?? null) : null;

        return in_array($scheme, ['http', 'https'], true)
            && is_string($host)
            && hash_equals(request()->getHost(), $host)
            ? $candidate
            : route('formations.suivi');
    }

    /** @param array<string, mixed> $data */
    public function categoryFor(array $data, bool $isTrainer): string
    {
        $type = (string) ($data['type'] ?? '');

        if ($isTrainer) {
            return match (true) {
                in_array($type, ['project_submission_received', 'assessment_attempt_submitted'], true) => 'submissions',
                str_contains($type, 'question') => 'questions',
                str_starts_with($type, 'formation_registration_'), str_starts_with($type, 'formation_module_purchase_') => 'registrations',
                default => 'alerts',
            };
        }

        return match (true) {
            in_array($type, ['assessment_attempt_reviewed', 'assessment_attempt_submitted', 'project_submission_reviewed', 'project_deadline_reminder'], true) => 'evaluations',
            str_contains($type, 'question') => 'exchanges',
            str_starts_with($type, 'formation_registration_'), str_starts_with($type, 'formation_module_purchase_'), str_starts_with($type, 'certificate_'), in_array($type, ['announcement_published', 'announcement_access_available', 'announcement_registration_paid'], true) => 'formations',
            default => 'system',
        };
    }

    /** @param array<string, mixed> $data */
    public function notificationSummary(array $data): string
    {
        $type = (string) ($data['type'] ?? '');

        if (filled($data['message'] ?? null)) {
            return (string) $data['message'];
        }

        return match ($type) {
            'assessment_attempt_reviewed' => 'Résultat : '.number_format((float) ($data['score'] ?? 0), 0, ',', ' ').' %. '.(($data['passed'] ?? false) ? 'Seuil de réussite atteint.' : 'Consultez le retour pour progresser.'),
            'project_submission_reviewed' => ($data['status'] ?? '') === 'graded'
                ? 'Projet corrigé : '.($data['grade'] ?? 0).' / '.($data['points'] ?? 0).' points.'
                : 'Le formateur demande une nouvelle version de votre projet.',
            'project_submission_received' => match ($data['workflow_status'] ?? 'submitted') {
                'graded' => 'Correction publiée : '.($data['grade'] ?? 0).' / '.($data['points'] ?? 0).' points.',
                'rejected' => 'Une nouvelle version de ce projet est demandée.',
                default => 'Une nouvelle remise attend votre correction.',
            },
            'assessment_attempt_submitted' => ($data['learner_name'] ?? 'Un apprenant').' a envoyé « '.($data['assessment_title'] ?? 'une évaluation').' » pour correction.',
            'certificate_published' => 'Votre certificat de réussite est disponible dans votre espace.',
            'certificate_ready_for_publication' => ($data['learner_name'] ?? 'Un apprenant').' a terminé sa formation. Le certificat attend votre validation.',
            'formation_registration_status_changed' => 'Le statut de votre inscription a été mis à jour : '.($data['status'] ?? 'mis à jour').'.',
            default => 'Une nouvelle mise à jour est disponible dans votre espace de formation.',
        };
    }

    /** @return array<string, mixed> */
    public function with(): array
    {
        $user = Auth::user();
        $allNotifications = $user->notifications()->latest()->limit(100)->get();
        $unreadCount = $user->unreadNotifications()->count();
        $readCount = $user->readNotifications()->count();
        $search = Str::lower(trim($this->search));
        $isTrainer = $user->canAccessTrainerDashboard();

        $filteredNotifications = $allNotifications
            ->when($this->filter === 'unread', fn ($items) => $items->whereNull('read_at'))
            ->when($this->filter === 'read', fn ($items) => $items->whereNotNull('read_at'))
            ->when(! in_array($this->filter, ['all', 'unread', 'read'], true), fn ($items) => $items->filter(
                fn ($notification): bool => $this->categoryFor($notification->data ?? [], $isTrainer) === $this->filter,
            ))
            ->when($search !== '', function ($items) use ($search) {
                return $items->filter(function ($notification) use ($search): bool {
                    $data = collect($notification->data ?? [])
                        ->only(['project_title', 'assessment_title', 'formation_title', 'contact_subject', 'title', 'type', 'status', 'feedback'])
                        ->filter(fn ($value): bool => is_scalar($value))
                        ->implode(' ');

                    return Str::contains(Str::lower($data), $search);
                });
            });

        $visibleNotifications = $filteredNotifications->take($this->pageSize);
        $notificationGroups = $visibleNotifications->groupBy(function ($notification): string {
            $createdAt = $notification->created_at;

            return $createdAt?->isToday()
                ? 'Aujourd’hui'
                : ($createdAt?->isYesterday() ? 'Hier' : Str::ucfirst((string) $createdAt?->translatedFormat('l j F')));
        });

        return [
            'notificationGroups' => $notificationGroups,
            'totalCount' => $user->notifications()->count(),
            'unreadCount' => $unreadCount,
            'readCount' => $readCount,
            'visibleCount' => $visibleNotifications->count(),
            'filteredCount' => $filteredNotifications->count(),
            'hasMore' => $filteredNotifications->count() > $visibleNotifications->count() && $this->pageSize < 100,
            'isTrainer' => $isTrainer,
            'notificationPreferences' => $this->notificationPreferenceValues($user->getPreference('notification_channels', []), $isTrainer),
            'categoryCounts' => $allNotifications->countBy(fn ($notification): string => $this->categoryFor($notification->data ?? [], $isTrainer)),
            'trainerStats' => [
                'submissions' => $allNotifications->filter(fn ($notification): bool => $this->categoryFor($notification->data ?? [], true) === 'submissions')->count(),
                'questions' => $allNotifications->filter(fn ($notification): bool => $this->categoryFor($notification->data ?? [], true) === 'questions')->count(),
                'registrations' => $allNotifications->filter(fn ($notification): bool => $this->categoryFor($notification->data ?? [], true) === 'registrations')->count(),
                'alerts' => $allNotifications->filter(fn ($notification): bool => $this->categoryFor($notification->data ?? [], true) === 'alerts')->count(),
            ],
        ];
    }

    /** @param array<string, mixed> $preferences
     *  @return array<string, array{app: bool, email: bool}>
     */
    private function notificationPreferenceValues(array $preferences, bool $isTrainer): array
    {
        $role = $isTrainer ? 'trainer' : 'learner';
        $categories = $isTrainer
            ? ['submissions', 'questions', 'registrations', 'alerts', 'daily_summary']
            : ['evaluations', 'deadlines', 'questions', 'announcements', 'security'];

        $values = [];

        foreach ($categories as $category) {
            $values[$category] = [
                'app' => (bool) data_get($preferences, $role.'.'.$category.'.app', $category !== 'daily_summary'),
                'email' => (bool) data_get($preferences, $role.'.'.$category.'.email', true),
            ];
        }

        return $values;
    }
};
?>

<flux:main data-no-global-animations class="min-h-dvh bg-[#f4faf8] px-4 py-7 text-[#0b1a16] dark:bg-[#050d0b] dark:text-[#e8f2ef] sm:px-6 lg:px-8 lg:py-10" wire:poll.20s x-data x-on:portfolio-notification-received.window="$wire.$refresh()">
    @php
        $tabs = $isTrainer
            ? ['all' => 'Toutes', 'unread' => 'Non lues', 'submissions' => 'À corriger', 'questions' => 'Questions', 'registrations' => 'Inscriptions', 'alerts' => 'Alertes']
            : ['all' => 'Toutes', 'unread' => 'Non lues', 'evaluations' => 'Évaluations', 'exchanges' => 'Échanges', 'formations' => 'Formation', 'system' => 'Système'];
        $preferenceRows = $isTrainer
            ? [
                'submissions' => ['Soumissions à corriger', 'À chaque nouveau dépôt d’un apprenant.'],
                'questions' => ['Nouvelles questions', 'Questions sans réponse dans vos formations.'],
                'registrations' => ['Inscriptions et réservations', 'Formations en ligne et sessions en présentiel.'],
                'alerts' => ['Alertes pédagogiques', 'Apprenants en difficulté ou inactifs.'],
                'daily_summary' => ['Résumé quotidien', 'Un récapitulatif de vos priorités par e-mail.'],
            ]
            : [
                'evaluations' => ['Évaluations et notes', 'Résultats de quiz, d’exercices et d’examens.'],
                'deadlines' => ['Rappels d’échéance', 'Exercices à rendre et examens à venir.'],
                'questions' => ['Réponses à mes questions', 'Quand le formateur ou un apprenant répond.'],
                'announcements' => ['Annonces et nouveautés', 'Nouvelles leçons et sessions en présentiel.'],
                'security' => ['Sécurité du compte', 'Connexions et changements de mot de passe.'],
            ];
        $filterCount = fn (string $key): int => match ($key) {
            'all' => $totalCount,
            'unread' => $unreadCount,
            default => (int) ($categoryCounts[$key] ?? 0),
        };
    @endphp

    <div class="mx-auto w-full max-w-7xl space-y-7">
        <header class="flex flex-col justify-between gap-5 xl:flex-row xl:items-end">
            <div>
                <nav class="mb-4 flex items-center gap-2 text-sm text-[#71877f] dark:text-[#8aa39c]" aria-label="{{ __('Fil d’Ariane') }}">
                    <a href="{{ route('dashboard') }}" wire:navigate class="hover:text-emerald-700 dark:hover:text-emerald-300">{{ __('Tableau de bord') }}</a>
                    <flux:icon.chevron-right class="size-4" />
                    <span aria-current="page" class="text-[#0b1a16] dark:text-[#e8f2ef]">{{ __('Notifications') }}</span>
                </nav>
                <h1 class="text-3xl font-semibold tracking-tight sm:text-4xl">{{ __('Notifications') }}</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-[#587068] dark:text-[#8aa39c]">{{ $isTrainer ? 'Soumissions à corriger, questions des apprenants, inscriptions et alertes pédagogiques.' : 'Résultats, rappels d’échéance et réponses à vos questions au même endroit.' }}</p>
            </div>
            <div class="flex flex-wrap gap-3">
                @if ($unreadCount > 0)
                    <flux:button type="button" variant="primary" icon="check" wire:click="markAllAsRead" wire:target="markAllAsRead">{{ __('Tout marquer comme lu') }}</flux:button>
                @endif
                <a href="#notification-preferences" class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-[#cfe3dc] bg-white px-4 text-sm font-semibold hover:border-emerald-500 dark:border-[#1a332c] dark:bg-[#0c1815]"> <flux:icon.sun class="size-4" /> {{ __('Préférences') }}</a>
            </div>
        </header>

        @if ($isTrainer)
            <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="{{ __('Résumé des notifications') }}">
                @foreach ([['À corriger', $trainerStats['submissions'], 'pencil-square'], ['Questions sans réponse', $trainerStats['questions'], 'chat-bubble-left-right'], ['Nouvelles inscriptions', $trainerStats['registrations'], 'user-plus'], ['Alertes pédagogiques', $trainerStats['alerts'], 'exclamation-triangle']] as [$label, $count, $icon])
                    <article class="rounded-2xl border border-[#cfe3dc] bg-white p-5 dark:border-[#1a332c] dark:bg-[#0c1815]"><p class="text-sm text-[#587068] dark:text-[#8aa39c]">{{ $label }}</p><div class="mt-3 flex items-end justify-between"><strong class="text-3xl tabular-nums">{{ $count }}</strong><flux:icon :name="$icon" class="size-5 text-emerald-700 dark:text-emerald-400" /></div></article>
                @endforeach
            </section>
        @endif

        <div class="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_23rem]">
            <section class="min-w-0 space-y-5" aria-label="{{ __('Votre boîte de notifications') }}">
                <div class="overflow-x-auto border-b border-[#cfe3dc] dark:border-[#1a332c]">
                    <nav class="flex min-w-max gap-5" aria-label="{{ __('Filtrer les notifications') }}">
                        @foreach ($tabs as $key => $label)
                            <button type="button" wire:click="setFilter('{{ $key }}')" aria-current="{{ $filter === $key ? 'page' : 'false' }}" class="inline-flex min-h-12 items-center gap-2 border-b-2 px-1 text-sm font-semibold {{ $filter === $key ? 'border-emerald-600 text-emerald-800 dark:border-emerald-400 dark:text-emerald-300' : 'border-transparent text-[#71877f] hover:text-[#0b1a16] dark:text-[#8aa39c] dark:hover:text-white' }}">{{ $label }}<span class="rounded-full border border-[#cfe3dc] px-2 py-0.5 text-xs dark:border-[#1a332c]">{{ $filterCount($key) }}</span></button>
                        @endforeach
                    </nav>
                </div>

                @if ($search !== '')
                    <div class="flex items-center justify-between gap-3 text-sm text-[#587068] dark:text-[#8aa39c]"><span>Résultats pour « {{ $search }} »</span><button type="button" wire:click="clearFilters" class="font-semibold text-emerald-800 dark:text-emerald-300">{{ __('Effacer') }}</button></div>
                @endif

                <div wire:key="notifications-feed-{{ $filter }}"
                    x-init="window.autoAnimate && window.autoAnimate($el, { duration: 200, easing: 'ease-out' })"
                    wire:loading.class="opacity-65 transition-opacity duration-150"
                    wire:target="setFilter,markAllAsRead,markAsRead,markAsUnread,loadOlder"
                    class="space-y-3 transition-opacity duration-200">
                    @forelse ($notificationGroups as $groupLabel => $groupNotifications)
                        <section wire:key="notification-group-{{ Str::slug($groupLabel) }}" aria-label="{{ $groupLabel }}" class="space-y-3">
                            <h2 class="pt-2 font-mono text-xs font-semibold uppercase tracking-[0.14em] text-[#71877f] dark:text-[#8aa39c]">{{ $groupLabel }}</h2>
                            @foreach ($groupNotifications as $notification)
                                @php
                                    $data = $notification->data ?? [];
                                    $type = (string) ($data['type'] ?? '');
                                    $typeBadge = NotificationBadge::forData($data);
                                    $title = $data['title'] ?? $data['project_title'] ?? $data['assessment_title'] ?? $data['formation_title'] ?? 'Mise à jour de votre parcours';
                                    $icon = match (true) {
                                        str_contains($type, 'assessment') => 'clipboard-document-check',
                                        str_contains($type, 'submission') => 'pencil-square',
                                        str_contains($type, 'question') => 'chat-bubble-left-right',
                                        str_contains($type, 'registration') => 'user-plus',
                                        str_contains($type, 'certificate') => 'trophy',
                                        default => 'bell',
                                    };
                                @endphp
                                <article wire:key="notification-{{ $notification->id }}" class="flex gap-4 rounded-2xl border p-4 transition-all duration-200 sm:p-5 {{ $notification->read_at ? 'border-[#cfe3dc]/80 bg-white dark:border-[#1a332c]/80 dark:bg-[#0c1815]' : 'border-emerald-700/60 bg-emerald-50/50 dark:border-emerald-700/70 dark:bg-[#0d211a]' }}">
                                    <span class="relative grid size-11 shrink-0 place-items-center rounded-xl bg-emerald-100 text-emerald-800 dark:bg-emerald-950/70 dark:text-emerald-300"><flux:icon :name="$icon" class="size-5" />@if (! $notification->read_at)<span class="absolute -right-1 -top-1 size-2.5 rounded-full bg-emerald-500" aria-label="{{ __('Non lue') }}"></span>@endif</span>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-start justify-between gap-2"><h3 class="font-semibold leading-6">{{ $title }}</h3>@if (! $notification->read_at)<span class="size-2.5 rounded-full bg-emerald-500" aria-hidden="true"></span>@endif</div>
                                        <p class="mt-1 text-sm leading-6 text-[#587068] dark:text-[#a6b9b1]">{{ $this->notificationSummary($data) }}</p>
                                        <div class="mt-3 flex flex-wrap items-center gap-2 text-xs text-[#71877f] dark:text-[#8aa39c]"><flux:badge size="sm" :color="$typeBadge['color']" :icon="$typeBadge['icon']">{{ $typeBadge['label'] }}</flux:badge><time datetime="{{ $notification->created_at?->toIso8601String() }}">{{ $notification->created_at?->translatedFormat('H:i') }}</time></div>
                                        <div class="mt-3 flex flex-wrap gap-2">
                                            <a href="{{ route('notifications.show', ['notificationId' => $notification->id]) }}" wire:navigate class="inline-flex min-h-9 items-center gap-2 rounded-lg bg-emerald-700 px-3 text-sm font-semibold text-white hover:bg-emerald-800 dark:bg-emerald-500 dark:text-[#06100d]">{{ in_array($type, ['project_submission_received', 'assessment_attempt_submitted'], true) ? 'Ouvrir' : 'Voir les détails' }} <flux:icon.arrow-right class="size-4" /></a>
                                            @if ($notification->read_at)
                                                <button type="button" wire:click="markAsUnread('{{ $notification->id }}')" class="inline-flex min-h-9 items-center gap-2 rounded-lg border border-[#cfe3dc] px-3 text-sm font-semibold dark:border-[#1a332c]">{{ __('Marquer comme non lue') }}</button>
                                            @else
                                                <button type="button" wire:click="markAsRead('{{ $notification->id }}')" class="inline-flex min-h-9 items-center gap-2 rounded-lg border border-[#cfe3dc] px-3 text-sm font-semibold dark:border-[#1a332c]">{{ __('Marquer comme lue') }}</button>
                                            @endif
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                        </section>
                    @empty
                        <div class="rounded-2xl border border-dashed border-[#b7d1c7] px-6 py-14 text-center dark:border-[#1a332c]"><flux:icon.inbox class="mx-auto size-8 text-emerald-700 dark:text-emerald-400" /><h2 class="mt-4 text-lg font-semibold">{{ __('Aucune notification') }}</h2><p class="mt-2 text-sm text-[#587068] dark:text-[#8aa39c]">{{ __('Les mises à jour correspondant à ce filtre apparaîtront ici.') }}</p></div>
                    @endforelse
                </div>

                @if ($hasMore)
                    <div class="pt-2 text-center"><flux:button type="button" variant="outline" wire:click="loadOlder">{{ __('Afficher les notifications plus anciennes') }}</flux:button></div>
                @elseif ($filteredCount > 100)
                    <p class="text-center text-xs text-[#71877f] dark:text-[#8aa39c]">{{ __('Les 100 notifications les plus récentes sont affichées.') }}</p>
                @endif
            </section>

            <aside id="notification-preferences" class="space-y-4 xl:sticky xl:top-5" aria-label="{{ __('Préférences des notifications') }}">
                <section class="rounded-2xl border border-[#cfe3dc] bg-white p-5 dark:border-[#1a332c] dark:bg-[#0c1815] sm:p-6">
                    <h2 class="text-xl font-semibold">{{ __('Préférences') }}</h2>
                    <p class="mt-2 text-sm leading-6 text-[#587068] dark:text-[#8aa39c]">{{ __('Choisissez comment être prévenu pour chaque type d’événement.') }}</p>
                    <div class="mt-5 grid grid-cols-[minmax(0,1fr)_3.5rem_3.5rem] items-center gap-2 border-b border-[#cfe3dc] pb-2 text-center text-xs font-semibold text-[#71877f] dark:border-[#1a332c] dark:text-[#8aa39c]"><span></span><span>{{ __('App') }}</span><span>{{ __('E-mail') }}</span></div>
                    <div class="divide-y divide-[#e3eee9] dark:divide-[#1a332c]">
                        @foreach ($preferenceRows as $key => [$label, $description])
                            <div wire:key="notification-preference-{{ $key }}" class="grid grid-cols-[minmax(0,1fr)_3.5rem_3.5rem] items-center gap-2 py-4">
                                <div class="min-w-0"><h3 class="text-sm font-semibold">{{ $label }}</h3><p class="mt-1 text-xs leading-5 text-[#71877f] dark:text-[#8aa39c]">{{ $description }}</p></div>
                                @foreach (['app' => 'App', 'email' => 'E-mail'] as $channel => $channelLabel)
                                    <button type="button" role="switch" aria-label="{{ $channelLabel }} : {{ $label }}" aria-checked="{{ $notificationPreferences[$key][$channel] ? 'true' : 'false' }}" wire:click="togglePreference('{{ $key }}', '{{ $channel }}')" class="relative mx-auto inline-flex h-7 w-12 items-center rounded-full transition {{ $notificationPreferences[$key][$channel] ? 'bg-emerald-600' : 'bg-[#d5e1dc] dark:bg-[#243831]' }}"><span class="size-5 rounded-full bg-white shadow transition {{ $notificationPreferences[$key][$channel] ? 'translate-x-6' : 'translate-x-1' }}"></span></button>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                    <p class="mt-3 text-xs text-[#71877f] dark:text-[#8aa39c]">{{ __('Les préférences sont enregistrées sur votre compte.') }}</p>
                </section>
            </aside>
        </div>
    </div>
</flux:main>
