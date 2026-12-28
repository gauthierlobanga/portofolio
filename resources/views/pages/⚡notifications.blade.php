<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use App\Services\PusherBeamsService;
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

    public function setPushReminderEnabled(bool $enabled): void
    {
        $user = Auth::user();
        abort_unless($user, 403);

        if ($enabled) {
            abort_unless(app(PusherBeamsService::class)->isConfigured(), 422, __('Les rappels push ne sont pas encore configurés.'));
        }

        $preferences = (array) $user->getPreference('notification_channels', []);
        $role = $user->canAccessTrainerDashboard() ? 'trainer' : 'learner';
        data_set($preferences, $role.'.push_reminders', $enabled);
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
            in_array($type, ['assessment_attempt_reviewed', 'assessment_attempt_submitted', 'project_submission_reviewed', 'project_deadline_reminder', 'learning_activity_available', 'module_project_submission_reminder'], true) => 'evaluations',
            $type === 'campus_update' && ($data['update_type'] ?? null) === 'group_invitation' => 'exchanges',
            str_contains($type, 'question') || $type === 'community_member_mentioned' => 'exchanges',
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

        if ($type === 'assessment_attempt_reviewed'
            && is_array($data['automated_feedback'] ?? null)
            && filled($data['automated_feedback']['message'] ?? null)) {
            return (string) $data['automated_feedback']['message'];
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
        $pushConfiguration = app(PusherBeamsService::class)->publicConfiguration();
        $role = $isTrainer ? 'trainer' : 'learner';

        $filteredNotifications = $allNotifications
            ->when($this->filter === 'unread', fn ($items) => $items->whereNull('read_at'))
            ->when($this->filter === 'read', fn ($items) => $items->whereNotNull('read_at'))
            ->when(! in_array($this->filter, ['all', 'unread', 'read'], true), fn ($items) => $items->filter(
                fn ($notification): bool => $this->categoryFor($notification->data ?? [], $isTrainer) === $this->filter,
            ))
            ->when($search !== '', function ($items) use ($search) {
                return $items->filter(function ($notification) use ($search): bool {
                    $data = collect($notification->data ?? [])
                        ->only(['project_title', 'assessment_title', 'formation_title', 'topic_title', 'event_title', 'group_name', 'contact_subject', 'title', 'type', 'status', 'feedback'])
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
            'pushConfiguration' => $pushConfiguration,
            'pushReminderEnabled' => (bool) data_get((array) $user->getPreference('notification_channels', []), $role.'.push_reminders', false),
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

<flux:main data-no-global-animations class="min-h-dvh bg-[#f4faf8] px-4 py-7 text-[#0b1f1a] dark:bg-[#050d0b] dark:text-[#eaf5f1] sm:px-6 lg:px-8 lg:py-10" wire:poll.20s x-data x-on:portfolio-notification-received.window="$wire.$refresh()">
    @php
        $tabs = $isTrainer
            ? [
                'all' => ['label' => __('Toutes'), 'icon' => 'inbox-stack'],
                'unread' => ['label' => __('Non lues'), 'icon' => 'envelope'],
                'submissions' => ['label' => __('À corriger'), 'icon' => 'pencil-square'],
                'questions' => ['label' => __('Questions'), 'icon' => 'chat-bubble-left-right'],
                'registrations' => ['label' => __('Inscriptions'), 'icon' => 'user-plus'],
                'alerts' => ['label' => __('Alertes'), 'icon' => 'exclamation-triangle'],
            ]
            : [
                'all' => ['label' => __('Toutes'), 'icon' => 'inbox-stack'],
                'unread' => ['label' => __('Non lues'), 'icon' => 'envelope'],
                'evaluations' => ['label' => __('Évaluations'), 'icon' => 'clipboard-document-check'],
                'exchanges' => ['label' => __('Échanges'), 'icon' => 'chat-bubble-left-right'],
                'formations' => ['label' => __('Formation'), 'icon' => 'academic-cap'],
                'system' => ['label' => __('Système'), 'icon' => 'cog-6-tooth'],
            ];
        $preferenceRows = $isTrainer
            ? [
                'submissions' => [__('Soumissions à corriger'), __('À chaque nouveau dépôt d’un apprenant.')],
                'questions' => [__('Nouvelles questions'), __('Questions sans réponse dans vos formations.')],
                'registrations' => [__('Inscriptions et réservations'), __('Formations en ligne et sessions en présentiel.')],
                'alerts' => [__('Alertes pédagogiques'), __('Apprenants en difficulté ou inactifs.')],
                'daily_summary' => [__('Résumé quotidien'), __('Un récapitulatif de vos priorités par e-mail.')],
            ]
            : [
                'evaluations' => [__('Évaluations et notes'), __('Résultats de quiz, d’exercices et d’examens.')],
                'deadlines' => [__('Rappels d’échéance'), __('Exercices à rendre et examens à venir.')],
                'questions' => [__('Réponses à mes questions'), __('Quand le formateur ou un apprenant répond.')],
                'announcements' => [__('Annonces et nouveautés'), __('Nouvelles leçons et sessions en présentiel.')],
                'security' => [__('Sécurité du compte'), __('Connexions et changements de mot de passe.')],
            ];
        $filterCount = fn (string $key): int => match ($key) {
            'all' => $totalCount,
            'unread' => $unreadCount,
            default => (int) ($categoryCounts[$key] ?? 0),
        };
    @endphp

    <div class="mx-auto w-full max-w-7xl space-y-6">
        <header class="rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-6">
            <div class="flex flex-col justify-between gap-5 xl:flex-row xl:items-end">
                <div class="min-w-0">
                    <nav class="mb-3 flex items-center gap-2 text-xs font-medium text-[#5c7d71] dark:text-[#8ea99e]" aria-label="{{ __('Fil d’Ariane') }}">
                        <a href="{{ route('dashboard') }}" wire:navigate class="hover:text-emerald-700 dark:hover:text-emerald-300">{{ __('Tableau de bord') }}</a>
                        <flux:icon.chevron-right class="size-3.5 opacity-60" aria-hidden="true" />
                        <span aria-current="page" class="font-semibold text-[#0b1f1a] dark:text-white">{{ __('Notifications') }}</span>
                    </nav>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-2xl font-bold tracking-tight text-[#0b1f1a] dark:text-white sm:text-3xl">{{ __('Centre de notifications') }}</h1>
                        @if ($unreadCount > 0)
                            <span class="inline-flex items-center gap-1 rounded-xs border border-emerald-600/25 bg-emerald-500/10 px-2 py-0.5 text-xs font-semibold tabular-nums text-emerald-800 dark:border-emerald-400/25 dark:text-emerald-300">
                                <flux:icon.bell-alert class="size-3.5" aria-hidden="true" />
                                {{ trans_choice(':count non lue|:count non lues', $unreadCount, ['count' => $unreadCount]) }}
                            </span>
                        @endif
                    </div>
                    <p class="mt-1.5 max-w-2xl text-sm leading-relaxed text-[#4f6d63] dark:text-[#9cb2a9]">
                        {{ $isTrainer ? __('Soumissions à corriger, questions des apprenants, inscriptions et alertes pédagogiques.') : __('Résultats, rappels d’échéance, mentions communautaires et réponses au même endroit.') }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    @if ($unreadCount > 0)
                        <flux:button type="button" variant="primary" size="sm" icon="check" wire:click="markAllAsRead" wire:target="markAllAsRead" class="rounded-xs!">
                            {{ __('Tout marquer comme lu') }}
                        </flux:button>
                    @endif
                    <a href="#notification-preferences"
                        class="inline-flex h-8 items-center gap-1.5 rounded-xs border border-emerald-950/[0.1] bg-[#f8fbf9] px-3 text-xs font-semibold text-[#173d31] transition-colors hover:border-emerald-600/35 hover:text-emerald-800 dark:border-white/[0.1] dark:bg-[#08120e] dark:text-[#d5e7df] dark:hover:text-emerald-300">
                        <flux:icon.adjustments-horizontal class="size-3.5 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
                        {{ __('Préférences') }}
                    </a>
                </div>
            </div>

            @if ($isTrainer)
                <section class="mt-5 grid gap-3 border-t border-emerald-950/[0.06] pt-5 dark:border-white/[0.06] sm:grid-cols-2 xl:grid-cols-4" aria-label="{{ __('Résumé des notifications') }}">
                    @foreach ([
                        [__('À corriger'), $trainerStats['submissions'], 'pencil-square', 'submissions'],
                        [__('Questions sans réponse'), $trainerStats['questions'], 'chat-bubble-left-right', 'questions'],
                        [__('Nouvelles inscriptions'), $trainerStats['registrations'], 'user-plus', 'registrations'],
                        [__('Alertes pédagogiques'), $trainerStats['alerts'], 'exclamation-triangle', 'alerts'],
                    ] as [$label, $count, $icon, $targetFilter])
                        <button type="button" wire:click="setFilter('{{ $targetFilter }}')"
                            class="flex items-center justify-between gap-3 rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-4 text-left transition-colors hover:border-emerald-600/35 dark:border-white/[0.08] dark:bg-[#08120e] dark:hover:border-emerald-400/35">
                            <div>
                                <p class="text-xs font-medium text-[#5c7d71] dark:text-[#8ea99e]">{{ $label }}</p>
                                <strong class="mt-1 block text-2xl font-bold tabular-nums text-[#0b1f1a] dark:text-white">{{ $count }}</strong>
                            </div>
                            <span class="grid size-9 place-items-center rounded-xs border border-emerald-600/20 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400">
                                <flux:icon :name="$icon" class="size-4" aria-hidden="true" />
                            </span>
                        </button>
                    @endforeach
                </section>
            @endif
        </header>

        <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_22rem]">
            <section class="min-w-0 space-y-5" aria-label="{{ __('Votre boîte de notifications') }}">
                {{-- Modern Tabs with Icons & Search Toolbar --}}
                <div class="rounded-sm border border-emerald-950/[0.08] bg-white p-4 dark:border-white/[0.08] dark:bg-[#0c1815]">
                    <div class="flex flex-wrap items-center gap-1.5" role="tablist" aria-label="{{ __('Filtrer les notifications') }}">
                        @foreach ($tabs as $key => $tab)
                            @php
                                $countVal = $filterCount($key);
                            @endphp
                            <button type="button" role="tab" wire:click="setFilter('{{ $key }}')"
                                aria-selected="{{ $filter === $key ? 'true' : 'false' }}"
                                class="inline-flex h-8 items-center gap-1.5 whitespace-nowrap rounded-xs border px-2.5 text-xs font-semibold transition-colors {{ $filter === $key ? 'border-emerald-600/35 bg-emerald-600 text-white dark:border-emerald-400/35 dark:bg-emerald-500 dark:text-[#05120d]' : 'border-emerald-950/[0.08] bg-[#f8fbf9] text-[#3d5c50] hover:border-emerald-600/30 dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#9cb2a9]' }}">
                                <flux:icon :name="$tab['icon']" class="size-3.5 shrink-0" aria-hidden="true" />
                                <span>{{ $tab['label'] }}</span>
                                <span class="rounded-xs px-1.5 py-0.5 text-[10px] font-bold tabular-nums {{ $filter === $key ? 'bg-black/15 text-white dark:bg-black/20 dark:text-[#05120d]' : 'bg-black/[0.05] text-[#4f6d63] dark:bg-white/[0.08] dark:text-[#b8cdc4]' }}">
                                    {{ $countVal }}
                                </span>
                            </button>
                        @endforeach
                    </div>

                    <div class="mt-3 flex flex-col gap-2.5 border-t border-emerald-950/[0.06] pt-3 dark:border-white/[0.06] sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0 flex-1 sm:max-w-sm">
                            <flux:input wire:model.live.debounce.250ms="search" icon="magnifying-glass"
                                :placeholder="__('Filtrer par titre, formation ou sujet…')" clearable />
                        </div>
                        <div class="flex items-center gap-3 text-xs text-[#5c7d71] dark:text-[#8ea99e]">
                            <span class="tabular-nums">{{ trans_choice(':count affichée|:count affichées', $visibleCount, ['count' => $visibleCount]) }}</span>
                            @if ($search !== '' || $filter !== 'all')
                                <button type="button" wire:click="clearFilters"
                                    class="inline-flex items-center gap-1 font-semibold text-emerald-700 hover:underline dark:text-emerald-300">
                                    <flux:icon.x-mark class="size-3.5" aria-hidden="true" />
                                    {{ __('Réinitialiser') }}
                                </button>
                            @endif
                        </div>
                    </div>
                </div>

                <div wire:key="notifications-feed-{{ $filter }}"
                    x-init="window.autoAnimate && window.autoAnimate($el, { duration: 200, easing: 'ease-out' })"
                    wire:loading.class="opacity-65 transition-opacity duration-150"
                    wire:target="setFilter,markAllAsRead,markAsRead,markAsUnread,loadOlder"
                    class="space-y-4 transition-opacity duration-200">
                    @forelse ($notificationGroups as $groupLabel => $groupNotifications)
                        <section wire:key="notification-group-{{ Str::slug($groupLabel) }}" aria-label="{{ $groupLabel }}" class="space-y-2.5">
                            <h2 class="px-1 font-mono text-[11px] font-semibold uppercase tracking-[0.14em] text-[#5c7d71] dark:text-[#8ea99e]">
                                {{ $groupLabel }}
                            </h2>
                            @foreach ($groupNotifications as $notification)
                                @php
                                    $data = $notification->data ?? [];
                                    $type = (string) ($data['type'] ?? '');
                                    $typeBadge = NotificationBadge::forData($data);
                                    $title = $data['title'] ?? $data['project_title'] ?? $data['assessment_title'] ?? $data['formation_title'] ?? __('Mise à jour de votre parcours');
                                    $icon = match (true) {
                                        str_contains($type, 'assessment') => 'clipboard-document-check',
                                        str_contains($type, 'submission') => 'pencil-square',
                                        str_contains($type, 'question') || $type === 'community_member_mentioned' => 'chat-bubble-left-right',
                                        str_contains($type, 'registration') => 'user-plus',
                                        str_contains($type, 'certificate') => 'trophy',
                                        default => 'bell',
                                    };
                                @endphp
                                <article wire:key="notification-{{ $notification->id }}"
                                    class="flex flex-col gap-4 rounded-sm border p-4 transition-colors sm:flex-row sm:items-start sm:p-5 {{ $notification->read_at ? 'border-emerald-950/[0.08] bg-white hover:border-emerald-600/30 dark:border-white/[0.08] dark:bg-[#0c1815] dark:hover:border-emerald-400/30' : 'border-emerald-600/35 bg-white dark:border-emerald-400/35 dark:bg-[#0c1815]' }}">
                                    <span class="grid size-10 shrink-0 place-items-center rounded-xs border {{ $notification->read_at ? 'border-emerald-950/[0.08] bg-[#f8fbf9] text-[#4f6d63] dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#9cb2a9]' : 'border-emerald-600/25 bg-emerald-500/10 text-emerald-700 dark:border-emerald-400/25 dark:text-emerald-300' }}">
                                        <flux:icon :name="$icon" class="size-5" aria-hidden="true" />
                                    </span>

                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-start justify-between gap-2">
                                            <div class="min-w-0">
                                                <div class="flex items-center gap-2">
                                                    @if (! $notification->read_at)
                                                        <span class="size-2 shrink-0 rounded-xs bg-emerald-600 dark:bg-emerald-400" title="{{ __('Non lue') }}"></span>
                                                    @endif
                                                    <h3 class="text-sm font-semibold leading-snug text-[#0b1f1a] dark:text-white">{{ $title }}</h3>
                                                </div>
                                            </div>
                                            <time datetime="{{ $notification->created_at?->toIso8601String() }}"
                                                class="shrink-0 font-mono text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">
                                                {{ $notification->created_at?->translatedFormat('H:i') }}
                                            </time>
                                        </div>

                                        <p class="mt-1.5 text-xs leading-relaxed text-[#4f6d63] dark:text-[#9cb2a9]">
                                            {{ $this->notificationSummary($data) }}
                                        </p>

                                        <div class="mt-3 flex flex-wrap items-center justify-between gap-3 border-t border-emerald-950/[0.06] pt-3 dark:border-white/[0.06]">
                                            <flux:badge size="sm" :color="$typeBadge['color']" :icon="$typeBadge['icon']" class="rounded-xs!">
                                                {{ $typeBadge['label'] }}
                                            </flux:badge>

                                            <div class="flex flex-wrap items-center gap-2">
                                                @if ($notification->read_at)
                                                    <button type="button" wire:click="markAsUnread('{{ $notification->id }}')"
                                                        class="inline-flex h-8 items-center gap-1.5 rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-2.5 text-xs font-medium text-[#345448] transition-colors hover:border-emerald-600/30 hover:text-emerald-700 dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#b8cdc4]">
                                                        <flux:icon.envelope class="size-3.5" aria-hidden="true" />
                                                        {{ __('Marquer comme non lue') }}
                                                    </button>
                                                @else
                                                    <button type="button" wire:click="markAsRead('{{ $notification->id }}')"
                                                        class="inline-flex h-8 items-center gap-1.5 rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-2.5 text-xs font-medium text-[#345448] transition-colors hover:border-emerald-600/30 hover:text-emerald-700 dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#b8cdc4]">
                                                        <flux:icon.check class="size-3.5" aria-hidden="true" />
                                                        {{ __('Marquer comme lue') }}
                                                    </button>
                                                @endif

                                                <a href="{{ route('notifications.show', ['notificationId' => $notification->id]) }}" wire:navigate
                                                    class="inline-flex h-8 items-center gap-1.5 rounded-xs bg-emerald-600 px-3 text-xs font-semibold text-white transition-colors hover:bg-emerald-700 dark:bg-emerald-500 dark:text-[#05120d] dark:hover:bg-emerald-400">
                                                    {{ in_array($type, ['project_submission_received', 'assessment_attempt_submitted'], true) ? __('Ouvrir') : __('Voir les détails') }}
                                                    <flux:icon.arrow-right class="size-3.5" aria-hidden="true" />
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                        </section>
                    @empty
                        <div class="rounded-sm border border-dashed border-emerald-950/[0.14] bg-white px-6 py-12 text-center dark:border-white/[0.14] dark:bg-[#0c1815]">
                            <div class="mx-auto grid size-11 place-items-center rounded-xs border border-emerald-600/20 bg-emerald-500/[0.08] text-emerald-700 dark:text-emerald-400">
                                <flux:icon.inbox class="size-5" aria-hidden="true" />
                            </div>
                            <h2 class="mt-3 text-base font-semibold text-[#0b1f1a] dark:text-white">{{ __('Aucune notification') }}</h2>
                            <p class="mt-1 text-xs text-[#4f6d63] dark:text-[#9cb2a9]">{{ __('Les mises à jour correspondant à ce filtre apparaîtront ici.') }}</p>
                        </div>
                    @endforelse
                </div>

                @if ($hasMore)
                    <div class="pt-2 text-center">
                        <flux:button type="button" size="sm" variant="outline" wire:click="loadOlder" class="rounded-xs!">
                            {{ __('Afficher les notifications plus anciennes') }}
                        </flux:button>
                    </div>
                @elseif ($filteredCount > 100)
                    <p class="text-center text-xs text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Les 100 notifications les plus récentes sont affichées.') }}</p>
                @endif
            </section>

            <aside id="notification-preferences" class="space-y-4 xl:sticky xl:top-5" aria-label="{{ __('Préférences des notifications') }}">
                <section
                    data-push-reminder-settings
                    data-instance-id="{{ $pushConfiguration['instance_id'] ?? '' }}"
                    data-user-id="{{ Auth::id() }}"
                    data-auth-url="{{ route('notifications.push.beams-auth', [], false) }}"
                    data-enabled="{{ $pushReminderEnabled ? 'true' : 'false' }}"
                    class="border border-emerald-700/15 bg-[#f2faf6] p-5 dark:border-emerald-400/15 dark:bg-[#0a1712]"
                >
                    <div class="flex items-start gap-3">
                        <span class="grid size-9 shrink-0 place-items-center border border-emerald-700/15 bg-emerald-600/[0.07] text-emerald-800 dark:border-emerald-300/15 dark:bg-emerald-400/[0.07] dark:text-emerald-300">
                            <flux:icon.bell-alert class="size-4" aria-hidden="true" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <h2 class="text-sm font-semibold text-[#0b1f1a] dark:text-white">{{ __('Rappels push GauDev') }}</h2>
                            <p class="mt-1 text-xs leading-relaxed text-[#4f6d63] dark:text-[#9cb2a9]">
                                {{ __('Recevez les rappels importants de votre parcours, même lorsque GauDev n’est pas ouvert.') }}
                            </p>
                        </div>
                    </div>
                    <p data-push-reminder-status role="status" aria-live="polite" class="mt-3 text-xs leading-5 text-[#4f6d63] dark:text-[#9cb2a9]">
                        @if (! $pushConfiguration['enabled'])
                            {{ __('Le service de rappels push doit d’abord être configuré par l’administration.') }}
                        @elseif ($pushReminderEnabled)
                            {{ __('Les rappels push sont activés pour votre compte. Vérifiez aussi l’autorisation du navigateur sur cet appareil.') }}
                        @else
                            {{ __('Activez les rappels puis autorisez les notifications dans votre navigateur.') }}
                        @endif
                    </p>
                    <button
                        type="button"
                        data-push-reminder-toggle
                        @disabled(! $pushConfiguration['enabled'])
                        class="mt-4 inline-flex min-h-9 items-center justify-center gap-2 border border-emerald-700/15 bg-emerald-700 px-3.5 text-xs font-semibold text-white transition-colors hover:bg-emerald-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-55 motion-reduce:transition-none dark:border-emerald-400/20 dark:bg-emerald-600 dark:hover:bg-emerald-500"
                    >
                        <flux:icon.bell class="size-3.5" aria-hidden="true" />
                        <span data-push-reminder-label>{{ $pushReminderEnabled ? __('Désactiver les rappels') : __('Activer les rappels') }}</span>
                    </button>
                </section>
                <section class="rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815]">
                    <div class="flex items-center gap-2">
                        <flux:icon.adjustments-horizontal class="size-4 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
                        <h2 class="text-sm font-semibold text-[#0b1f1a] dark:text-white">{{ __('Préférences de réception') }}</h2>
                    </div>
                    <p class="mt-1.5 text-xs leading-relaxed text-[#4f6d63] dark:text-[#9cb2a9]">
                        {{ __('Choisissez comment être prévenu pour chaque type d’événement.') }}
                    </p>
                    <div class="mt-4 grid grid-cols-[minmax(0,1fr)_3.25rem_3.25rem] items-center gap-2 border-b border-emerald-950/[0.08] pb-2 text-center text-[11px] font-semibold uppercase tracking-wider text-[#5c7d71] dark:border-white/[0.08] dark:text-[#8ea99e]">
                        <span></span>
                        <span>{{ __('App') }}</span>
                        <span>{{ __('E-mail') }}</span>
                    </div>
                    <div class="divide-y divide-emerald-950/[0.06] dark:divide-white/[0.06]">
                        @foreach ($preferenceRows as $key => [$label, $description])
                            <div wire:key="notification-preference-{{ $key }}" class="grid grid-cols-[minmax(0,1fr)_3.25rem_3.25rem] items-center gap-2 py-3.5">
                                <div class="min-w-0">
                                    <h3 class="text-xs font-semibold text-[#0b1f1a] dark:text-white">{{ $label }}</h3>
                                    <p class="mt-0.5 text-[11px] leading-snug text-[#5c7d71] dark:text-[#8ea99e]">{{ $description }}</p>
                                </div>
                                @foreach (['app' => 'App', 'email' => 'E-mail'] as $channel => $channelLabel)
                                    <button type="button" role="switch"
                                        aria-label="{{ $channelLabel }} : {{ $label }}"
                                        aria-checked="{{ $notificationPreferences[$key][$channel] ? 'true' : 'false' }}"
                                        wire:click="togglePreference('{{ $key }}', '{{ $channel }}')"
                                        class="relative mx-auto inline-flex h-6 w-10 items-center rounded-xs border transition-colors {{ $notificationPreferences[$key][$channel] ? 'border-emerald-600/40 bg-emerald-600' : 'border-emerald-950/[0.12] bg-[#e6efeb] dark:border-white/[0.12] dark:bg-[#14251f]' }}">
                                        <span class="size-4 rounded-xs bg-white transition-transform {{ $notificationPreferences[$key][$channel] ? 'translate-x-5' : 'translate-x-0.5' }}"></span>
                                    </button>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                    <p class="mt-3 text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Les préférences sont enregistrées automatiquement.') }}</p>
                </section>
            </aside>
        </div>
    </div>
</flux:main>
