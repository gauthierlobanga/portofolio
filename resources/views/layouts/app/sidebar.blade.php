<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    @include('partials.head')
</head>

@php
    $broadcastClient = app(\App\Support\RuntimeIntegrationSettings::class)->publicBroadcastConfiguration();
    $isPrivateMessages = request()->routeIs('dashboard.community.groups.messages.show');
    $isQuestionsPage = request()->routeIs('questions.index');
    $isRestrictedLearnerDashboard =
        auth()->check() &&
        request()->routeIs('dashboard') &&
        ! auth()->user()->canAccessTrainerDashboard() &&
        ! auth()->user()->canAccessLearnerDashboard();
    $showDashboardSearch =
        auth()->check() &&
        request()->routeIs(
            'dashboard',
            'dashboard.favorites',
            'dashboard.events',
            'dashboard.rewards',
            'dashboard.campus',
            'dashboard.community.manage',
            'dashboard.billing',
            'learning.tasks',
            'learning.guide',
            'notifications',
            'notifications.show',
            'assessments.index',
            'assessments.take',
            'formations.suivi',
            'trainer.portfolio-analytics',
            'trainer.learners',
            'trainer.exams',
            'trainer.exams.review',
            'trainer.events',
            'trainer.submissions.index',
            'trainer.campus',
            'trainer.competitions',
            'trainer.competitions.corrections',
            'trainer.submissions.reviewed',
            'trainer.submissions.review',
            'questions.index',
            'formations.projects.show',
        ) &&
        (auth()->user()->canAccessTrainerDashboard() || auth()->user()->canAccessLearnerDashboard());
@endphp

<body
    class="site-theme app-shell min-h-dvh min-w-0 {{ $isRestrictedLearnerDashboard ? 'learner-v2-shell bg-[#f7faf9] dark:bg-[#040d0a]' : 'bg-[#f4faf8] dark:bg-[#050d0b]' }} {{ $showDashboardSearch ? 'dashboard-search-layout' : '' }} {{ $isPrivateMessages ? 'private-messages-shell' : '' }} {{ $isQuestionsPage ? 'questions-page' : '' }}"
    @auth data-authenticated-user-id="{{ auth()->id() }}"
        data-pusher-beams-instance-id="{{ config('services.pusher_beams.instance_id') }}"
        data-push-enabled="{{ data_get((array) auth()->user()->getPreference('notification_channels', []), (auth()->user()->canAccessTrainerDashboard() ? 'trainer' : 'learner').'.push_reminders', false) ? 'true' : 'false' }}"
        data-instance-id="{{ config('services.pusher_beams.instance_id') }}"
        data-user-id="{{ auth()->id() }}"
        data-auth-url="{{ route('notifications.push.beams-auth') }}" @endauth
    @if ($broadcastClient['enabled']) data-broadcast-driver="{{ $broadcastClient['driver'] }}"
        data-broadcast-app-key="{{ $broadcastClient['key'] }}"
        data-broadcast-host="{{ $broadcastClient['host'] }}"
        data-broadcast-port="{{ $broadcastClient['port'] }}"
        data-broadcast-scheme="{{ $broadcastClient['scheme'] }}"
        data-broadcast-cluster="{{ $broadcastClient['cluster'] }}" @endif>
    <a class="skip-link" href="#main-content">{{ __('Passer au contenu principal') }}</a>
    <flux:sidebar sticky collapsible="mobile"
        class="site-sidebar h-screen max-h-screen overflow-y-auto top-0 border-e border-[#cfe3dc] bg-[#eaf5f1] dark:border-[#1a332c] dark:bg-[#0c1815]">
        <flux:sidebar.header class="shrink-0">
            <x-app-logo :sidebar="true" :animated="true" href="{{ route('dashboard') }}" wire:navigate />
            <flux:sidebar.collapse class="lg:hidden" />
        </flux:sidebar.header>

        <flux:sidebar.nav class="mb-3 min-h-0 overflow-y-auto">
            <flux:sidebar.group
                :heading="auth()->user()->canAccessTrainerDashboard() ? __('Espace Formateur') : __('Espace Apprenant')"
                class="grid">
                <flux:sidebar.item icon="user-circle" :href="route('profile.edit')"
                    :current="request()->routeIs('profile.edit', 'security.edit', 'appearance.edit')" wire:navigate>
                    {{ __('Mon profil') }}
                </flux:sidebar.item>

                @if (auth()->user()->canAccessTrainerDashboard())
                    <flux:sidebar.item icon="squares-2x2" :href="route('dashboard')"
                        :current="request()->routeIs('dashboard')" wire:navigate>
                        {{ __('Vue d’ensemble') }}
                    </flux:sidebar.item>

                    <flux:sidebar.item icon="queue-list" :href="route('learning.tasks')"
                        :current="request()->routeIs('learning.tasks')" wire:navigate>
                        {{ __('Tâches à suivre') }}
                    </flux:sidebar.item>

                    <flux:sidebar.item icon="user-group" :href="route('trainer.learners')"
                        :current="request()->routeIs('trainer.learners')" wire:navigate>
                        {{ __('Suivi des apprenants') }}
                    </flux:sidebar.item>

                    <flux:sidebar.item icon="bell" :href="route('notifications')"
                        :current="request()->routeIs('notifications')" wire:navigate>
                        {{ __('Notifications') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="clipboard-document-check" :href="route('trainer.submissions.index')"
                        :current="request()->routeIs('trainer.submissions.*')" wire:navigate>
                        {{ __('Remises et corrections') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="document-check" :href="route('trainer.exams')"
                        :current="request()->routeIs('trainer.exams*')" wire:navigate>
                        {{ __('Examens finaux') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="calendar-days" :href="route('trainer.events')"
                        :current="request()->routeIs('trainer.events')" wire:navigate>
                        {{ __('Calendrier & événements') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="building-library" :href="route('trainer.campus')"
                        :current="request()->routeIs('trainer.campus')" wire:navigate>
                        {{ __('Suivi Campus') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="user-group" :href="route('dashboard.community.manage')"
                        :current="request()->routeIs('dashboard.community.manage')" wire:navigate>
                        {{ __('Gestion de la communauté') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="trophy" :href="route('trainer.competitions')"
                        :current="request()->routeIs('trainer.competitions*')" wire:navigate>
                        {{ __('Gestion des concours') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="chat-bubble-left-right" :href="route('questions.index')"
                        :current="request()->routeIs('questions.index')">
                        {{ __('Questions-réponses') }}
                    </flux:sidebar.item>
                @elseif (auth()->user()->canAccessLearnerDashboard())
                    <flux:sidebar.item icon="squares-2x2" :href="route('dashboard')"
                        :current="request()->routeIs('dashboard') && request()->query('section') !== 'certificates'"
                        wire:navigate>
                        {{ __('Vue d’ensemble') }}
                    </flux:sidebar.item>

                    <flux:sidebar.item icon="queue-list" :href="route('learning.tasks')"
                        :current="request()->routeIs('learning.tasks')" wire:navigate>
                        {{ __('Tâches à suivre') }}
                    </flux:sidebar.item>

                    <flux:sidebar.item icon="academic-cap" :href="route('formations.suivi')"
                        :current="request()->routeIs('formations.suivi')" wire:navigate>
                        {{ __('Mes formations') }}
                    </flux:sidebar.item>

                    <flux:sidebar.item icon="trophy"
                        :href="route('dashboard', ['section' => 'certificates']).
                        '#mes-certificats'"
                        :current="request()->routeIs('dashboard') && request()->query('section') === 'certificates'"
                        wire:navigate>
                        {{ __('Mes certificats') }}
                    </flux:sidebar.item>

                    <flux:sidebar.item icon="clipboard-document-check" :href="route('assessments.index')"
                        :current="request()->routeIs('assessments.index', 'assessments.take')" wire:navigate>
                        {{ __('Évaluations') }}
                    </flux:sidebar.item>

                    <flux:sidebar.item icon="chat-bubble-left-right" :href="route('questions.index')"
                        :current="request()->routeIs('questions.index')">
                        {{ __('Questions-réponses') }}
                    </flux:sidebar.item>

                    <flux:sidebar.item icon="bell" :href="route('notifications')"
                        :current="request()->routeIs('notifications')" wire:navigate>
                        {{ __('Notifications') }}
                    </flux:sidebar.item>
                @else
                    <flux:sidebar.item icon="squares-2x2" :href="route('dashboard')"
                        :current="request()->routeIs('dashboard')" wire:navigate>
                        {{ __('Accueil') }}
                    </flux:sidebar.item>
                @endif
                <flux:sidebar.item icon="book-open" :href="route('learning.guide')"
                    :current="request()->routeIs('learning.guide')" wire:navigate>
                    {{ __('Guide d’utilisation') }}
                </flux:sidebar.item>
                @unless (auth()->user()->canAccessTrainerDashboard())
                    <flux:sidebar.item icon="building-library" :href="route('dashboard.campus')"
                        :current="request()->routeIs('dashboard.campus')" wire:navigate>
                        {{ __('Espace Campus') }}
                    </flux:sidebar.item>
                @endunless
                <flux:sidebar.item icon="heart" :href="route('dashboard.favorites')"
                    :current="request()->routeIs('dashboard.favorites')" wire:navigate>
                    {{ __('Mes favoris') }}
                </flux:sidebar.item>

                <flux:sidebar.item icon="calendar-days" :href="route('dashboard.events')"
                    :current="request()->routeIs('dashboard.events')" wire:navigate>
                    {{ __('Mes événements') }}
                </flux:sidebar.item>

                <flux:sidebar.item icon="trophy" :href="route('dashboard.rewards')"
                    :current="request()->routeIs('dashboard.rewards')"
                    :badge="(string) ((int) (auth()->user()->getAttributes()['reward_points_balance'] ?? 0))"
                    badge:color="amber" wire:navigate>
                    {{ __('Récompenses') }}
                </flux:sidebar.item>

                <flux:sidebar.item icon="credit-card" :href="route('dashboard.billing')"
                    :current="request()->routeIs('dashboard.billing')" wire:navigate>
                    {{ __('Paiements & Factures') }}
                </flux:sidebar.item>

                <flux:sidebar.item icon="sparkles" :href="route('premium.index')"
                    :current="request()->routeIs('premium.*')" wire:navigate>
                    {{ __('Abonnement Premium') }}
                </flux:sidebar.item>

                <flux:sidebar.item icon="shield-check" :href="route('security.edit')"
                    :current="request()->routeIs('security.edit')" wire:navigate>
                    {{ __('Sécurité') }}
                </flux:sidebar.item>
            </flux:sidebar.group>
        </flux:sidebar.nav>

        <flux:spacer />

        <flux:sidebar.nav class="shrink-0">
            <flux:sidebar.item icon="arrow-top-right-on-square" href="{{ route('home') }}" target="_blank"
                rel="noopener noreferrer">
                {{ __('Retour au site') }}
            </flux:sidebar.item>
        </flux:sidebar.nav>

        @if ($settings->filament_language_switcher_enabled)
            <div class="flex shrink-0 items-center justify-between gap-3 px-3 py-1">
                <span class="text-xs font-medium text-[#71877f] dark:text-[#8aa39c]">{{ __('Langue') }}</span>
                <x-language-switcher />
            </div>
        @endif

        <x-desktop-user-menu :show-name="true" position="top" align="start" />
    </flux:sidebar>

    <!-- Mobile User Menu -->
    @unless ($isPrivateMessages)
        <flux:header
            class="sticky top-0 z-10 border-b border-[#cfe3dc] bg-white/95 backdrop-blur lg:hidden dark:border-[#1a332c] dark:bg-[#0c1815]/95">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <flux:spacer />

            <div class="flex items-center gap-1.5">
                @unless ($showDashboardSearch || $isRestrictedLearnerDashboard)
                    <a href="{{ route('search') }}" wire:navigate aria-label="{{ __('Rechercher sur le site') }}"
                        class="inline-flex size-9 items-center justify-center rounded-xl text-zinc-500 transition hover:bg-emerald-50 hover:text-emerald-700 dark:text-zinc-400 dark:hover:bg-emerald-900/20 dark:hover:text-emerald-300">
                        <flux:icon.magnifying-glass class="size-5" />
                    </a>
                @endunless
                <x-theme-toggle size="compact" variant="subtle" />

                @if ($showDashboardSearch)
                    <flux:modal.trigger name="dashboard-notifications">
                        <button
                            type="button"
                            x-data="{ unreadCount: @js((int) (auth()->user()?->unreadNotifications()->count() ?? 0)) }"
                            x-on:dashboard-notification-count-updated.window="unreadCount = Number($event.detail.count || 0)"
                            x-bind:aria-label="unreadCount > 0 ? '{{ __('Notifications') }} (' + unreadCount + ')' : '{{ __('Notifications') }}'"
                            aria-haspopup="dialog"
                            class="relative inline-flex size-10 shrink-0 items-center justify-center rounded-xl border border-[#cfe3dc] bg-white text-[#20362f] shadow-[0_2px_10px_rgba(16,42,33,0.04)] transition hover:border-emerald-700 hover:bg-[#f4faf7] hover:text-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:border-[#1b362e] dark:bg-[#0b1814] dark:text-[#d5e1dc] dark:hover:border-emerald-500 dark:hover:bg-[#11241e] dark:hover:text-emerald-300 dark:focus-visible:ring-emerald-400"
                        >
                            <flux:icon.bell class="size-4.5" />
                            <span
                                x-cloak
                                x-show="unreadCount > 0"
                                x-text="unreadCount > 9 ? '9+' : unreadCount"
                                aria-hidden="true"
                                class="absolute -right-1 -top-1 inline-flex min-h-5 min-w-5 items-center justify-center rounded-full bg-emerald-600 px-1 text-[10px] font-bold leading-none text-white ring-2 ring-white dark:bg-emerald-400 dark:text-[#06100d] dark:ring-[#0c1815]"
                            ></span>
                        </button>
                    </flux:modal.trigger>
                @endif
            </div>

            <x-desktop-user-menu position="top" align="end" />
        </flux:header>
        <div class="dashboard-banner-row min-w-0">
            <x-announcement-banner />
        </div>
    @endunless

    @if ($showDashboardSearch)
        <section aria-label="{{ __('Recherche dans votre espace') }}"
            class="dashboard-search-row min-w-0 border-b border-[#dce9e4] bg-white/75 px-4 py-2 dark:border-[#1a332c] dark:bg-[#08120f]/90 sm:px-6 sm:py-3 lg:px-8">
            <div class="mx-auto w-full min-w-0 max-w-7xl">
                <livewire:dashboard.learning-search :context="request()->routeIs('notifications', 'notifications.show')
                    ? 'notifications'
                    : (request()->routeIs('dashboard.favorites')
                        ? 'favorites'
                        : 'learning')" :unread-count="auth()->user()->unreadNotifications()->count()"
                    wire:key="dashboard-learning-search-{{ auth()->id() }}-{{ request()->route()->getName() }}" />
            </div>
        </section>
    @endif

    {{ $slot }}

    <div class="app-shell-utilities">
    @unless ($isPrivateMessages)
        @auth
            @if (auth()->user()->canAccessTrainerDashboard() || auth()->user()->canAccessLearningWorkspace())
                <livewire:learning-release-guide />
            @endif
        @endauth
        @auth
            @if ($settings->canShowFloatingAssistantTo(auth()->user()))
                <livewire:assistant.floating-coach />
            @endif
        @endauth
        <livewire:scroll-to-top />
    @endunless

    @unless ($isPrivateMessages)
        @php
            $latestUnreadNotification = auth()->user()?->unreadNotifications()->latest()->first();
            $initialDashboardNotification = null;

            if ($latestUnreadNotification !== null) {
                $notificationData = $latestUnreadNotification->data;
                $notificationTitle = $notificationData['title'] ?? null;
                $notificationMessage = $notificationData['message'] ?? null;
                $notificationBadge = \App\Support\Notifications\NotificationBadge::forData($notificationData);
                $initialTitle = is_string($notificationTitle) && trim($notificationTitle) !== ''
                    ? $notificationTitle
                    : $notificationBadge['label'];

                $initialDashboardNotification = [
                    'id' => (string) $latestUnreadNotification->getKey(),
                    'title' => $initialTitle,
                    'message' => is_string($notificationMessage)
                        ? $notificationMessage
                        : __('Ouvrez GauDev pour consulter les détails.'),
                ];
            }
        @endphp
        <x-live-notification-alert :initial-notification="$initialDashboardNotification" />
    @endunless

    @persist('toast')
        <flux:toast.group position="top center">
            <flux:toast class="w-[min(84vw,40rem)]! max-w-[min(84vw,40rem)]! rounded-none!" />
        </flux:toast.group>
    @endpersist

    @persist('gaudev-confirm-modal')
        <x-confirm-modal />
    @endpersist

    <x-pwa-status />
    <livewire:passkey-enrollment-prompt />
    </div>

    @if (request()->routeIs('questions.index', 'work-with-us'))
        @filamentScripts
    @endif
    @fluxScripts
    @livewireScriptConfig

    <script>
        // Désactiver les transitions lors du changement de thème pour éviter les effets de "flash" blanc
        document.addEventListener('DOMContentLoaded', () => {
            let isTransitioning = false;
            const observer = new MutationObserver((mutations) => {
                for (let mutation of mutations) {
                    if (mutation.attributeName === 'class' && !isTransitioning) {
                        const oldDark = mutation.oldValue ? mutation.oldValue.includes('dark') : false;
                        const newDark = document.documentElement.classList.contains('dark');

                        // Si la classe 'dark' a été ajoutée ou retirée
                        if (oldDark !== newDark) {
                            isTransitioning = true;
                            document.documentElement.classList.add('no-transition');

                            // Attendre un peu que le navigateur applique les nouvelles couleurs sans animation
                            setTimeout(() => {
                                document.documentElement.classList.remove('no-transition');
                                // Petite pause pour éviter de re-déclencher
                                setTimeout(() => {
                                    isTransitioning = false;
                                }, 10);
                            }, 50);
                        }
                    }
                }
            });
            observer.observe(document.documentElement, {
                attributes: true,
                attributeFilter: ['class'],
                attributeOldValue: true
            });
        });
    </script>
</body>

</html>
