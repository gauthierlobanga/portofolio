<flux:main class="gaudev-shared-design community-interface min-h-dvh w-full min-w-0 overflow-x-clip bg-[#f4faf8] px-3 py-5 text-[#10231c] dark:bg-[#050d0b] dark:text-[#e8f2ef] sm:px-7 sm:py-7 lg:px-10">
    <div class="mx-auto max-w-7xl space-y-7">
        <header class="relative overflow-hidden rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-8">
            <div class="pointer-events-none absolute inset-0 bg-[linear-gradient(to_right,rgba(16,185,129,0.035)_1px,transparent_1px),linear-gradient(to_bottom,rgba(16,185,129,0.035)_1px,transparent_1px)] bg-[size:28px_28px]"></div>
            <div class="relative flex flex-col justify-between gap-5 lg:flex-row lg:items-end">
                <div class="max-w-3xl">
                    <p class="inline-flex items-center gap-2 font-mono text-xs font-semibold uppercase tracking-[.16em] text-emerald-700 dark:text-emerald-300">
                        <flux:icon.user-group class="size-4" />
                        {{ __('Espace de pilotage') }}
                    </p>
                    <h1 class="mt-3 text-3xl font-semibold tracking-tight text-[#10231c] dark:text-white sm:text-4xl">{{ __('Gestion de la communauté') }}</h1>
                    <p class="mt-2 max-w-2xl text-sm leading-6 text-[#566b62] dark:text-[#a4b9b1]">{{ __('Modérez les échanges, gérez les groupes Campus et traitez les demandes avec une visibilité claire sur les membres.') }}</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <flux:button :href="route('community')" wire:navigate variant="outline" icon="arrow-top-right-on-square">{{ __('Ouvrir la communauté') }}</flux:button>
                    <flux:button :href="route('trainer.campus')" wire:navigate variant="primary" icon="building-library">{{ __('Suivi Campus') }}</flux:button>
                </div>
            </div>
        </header>

        <section class="grid min-w-0 gap-3 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-6" aria-label="{{ __('Indicateurs de la communauté') }}">
            @foreach ([
                ['label' => __('Membres vérifiés'), 'value' => $stats['members'], 'icon' => 'users', 'color' => 'emerald'],
                ['label' => __('Publications publiques'), 'value' => $stats['posts'], 'icon' => 'chat-bubble-left-right', 'color' => 'blue'],
                ['label' => __('Groupes Campus'), 'value' => $stats['groups'], 'icon' => 'user-group', 'color' => 'violet'],
                ['label' => __('Demandes d’adhésion'), 'value' => $stats['requests'], 'icon' => 'clock', 'color' => 'amber'],
                ['label' => __('Signalements ouverts'), 'value' => $stats['reports'], 'icon' => 'flag', 'color' => 'rose'],
                ['label' => __('Alertes automatiques'), 'value' => $stats['alerts'], 'icon' => 'shield-exclamation', 'color' => 'rose'],
            ] as $stat)
                <article class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-white p-4 transition-colors hover:border-emerald-500/25 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-5">
                    <div class="flex items-center justify-between gap-3">
                        <p class="text-xs font-medium text-[#64776f] dark:text-[#91a89f]">{{ $stat['label'] }}</p>
                        <span @class([
                            'grid size-9 shrink-0 place-items-center rounded-xs border',
                            'border-emerald-600/15 bg-emerald-50/80 text-emerald-700 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-300' => $stat['color'] === 'emerald',
                            'border-sky-600/15 bg-sky-50/80 text-sky-700 dark:border-sky-400/20 dark:bg-sky-400/10 dark:text-sky-300' => $stat['color'] === 'blue',
                            'border-violet-600/15 bg-violet-50/80 text-violet-700 dark:border-violet-400/20 dark:bg-violet-400/10 dark:text-violet-300' => $stat['color'] === 'violet',
                            'border-amber-600/15 bg-amber-50/80 text-amber-700 dark:border-amber-400/20 dark:bg-amber-400/10 dark:text-amber-300' => $stat['color'] === 'amber',
                            'border-rose-600/15 bg-rose-50/80 text-rose-700 dark:border-rose-400/20 dark:bg-rose-400/10 dark:text-rose-300' => $stat['color'] === 'rose',
                        ])><flux:icon :name="$stat['icon']" class="size-4.5" /></span>
                    </div>
                    <p class="mt-3 text-2xl font-semibold tracking-tight">{{ number_format($stat['value'], 0, ',', ' ') }}</p>
                </article>
            @endforeach
        </section>

        <nav class="flex min-w-0 gap-1.5 overflow-x-auto rounded-sm border border-emerald-950/[0.08] bg-white p-1.5 dark:border-white/[0.08] dark:bg-[#0c1815]" aria-label="{{ __('Sections de gestion') }}">
            @foreach ([
                'overview' => ['label' => __('Vue d’ensemble'), 'icon' => 'squares-2x2'],
                'posts' => ['label' => __('Publications'), 'icon' => 'chat-bubble-left-right'],
                'groups' => ['label' => __('Groupes et membres'), 'icon' => 'user-group'],
                'rules' => ['label' => __('Charte et règles'), 'icon' => 'shield-check'],
                'reports' => ['label' => __('Signalements'), 'icon' => 'flag'],
            ] as $key => $item)
                <button type="button" wire:click="setTab('{{ $key }}')" @class([
                    'inline-flex min-h-10 shrink-0 items-center gap-2 rounded-xs px-3 text-sm font-semibold transition-colors sm:px-3.5',
                    'bg-emerald-600/10 text-emerald-800 ring-1 ring-inset ring-emerald-600/20 dark:bg-emerald-400/12 dark:text-emerald-300 dark:ring-emerald-400/20' => $tab === $key,
                    'text-[#64776f] hover:bg-[#f4faf8] hover:text-[#10231c] dark:text-[#91a89f] dark:hover:bg-white/[0.04] dark:hover:text-white' => $tab !== $key,
                ])>
                    <flux:icon :name="$item['icon']" class="size-4" />
                    {{ $item['label'] }}
                    @if ($key === 'reports' && $stats['reports'] > 0)
                        <flux:badge size="sm" color="rose">{{ $stats['reports'] }}</flux:badge>
                    @elseif ($key === 'groups' && $stats['requests'] > 0)
                        <flux:badge size="sm" color="amber">{{ $stats['requests'] }}</flux:badge>
                    @elseif ($key === 'rules' && $stats['alerts'] > 0)
                        <flux:badge size="sm" color="rose">{{ $stats['alerts'] }}</flux:badge>
                    @endif
                </button>
            @endforeach
        </nav>

        @if ($tab === 'overview')
            <div class="grid min-w-0 gap-5 xl:grid-cols-[minmax(0,1.2fr)_minmax(18rem,.8fr)]">
                <section class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-7">
                    <div class="flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <p class="font-mono text-[11px] font-semibold uppercase tracking-[.14em] text-emerald-700 dark:text-emerald-300">{{ __('Activité') }}</p>
                            <h2 class="mt-1 text-xl font-semibold">{{ __('Publications récentes') }}</h2>
                        </div>
                        <button type="button" wire:click="setTab('posts')" class="inline-flex items-center gap-1.5 text-sm font-semibold text-emerald-800 hover:underline dark:text-emerald-300">{{ __('Tout gérer') }} <flux:icon.arrow-right class="size-4" /></button>
                    </div>
                    <div class="mt-5 divide-y divide-[#e4eee9] dark:divide-white/10">
                        @forelse ($posts->getCollection()->take(5) as $post)
                            <article wire:key="community-overview-post-{{ $post->id }}" class="flex min-w-0 items-start gap-3 py-4 first:pt-0 last:pb-0">
                                <x-user-avatar :user="$post->user" size="size-10" shape="rounded-full" :alt="$post->user?->name ?? __('Membre')" />
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-semibold">{{ $post->title }}</p>
                                    <p class="mt-1 line-clamp-2 text-xs leading-5 text-[#64776f] dark:text-[#91a89f]">{{ Str::limit(strip_tags($post->body), 140) }}</p>
                                    <div class="mt-2 flex flex-wrap items-center gap-2 text-[11px] text-[#64776f] dark:text-[#91a89f]">
                                        <span>{{ $post->user?->name ?? __('Membre inconnu') }}</span>
                                        <span aria-hidden="true">·</span>
                                        <time>{{ $post->created_at?->diffForHumans() }}</time>
                                        @if ($post->pending_reports_count > 0)<flux:badge size="sm" color="rose" icon="flag">{{ $post->pending_reports_count }} {{ __('signalement(s)') }}</flux:badge>@endif
                                    </div>
                                </div>
                                <flux:button type="button" wire:click="togglePostLock('{{ $post->id }}')" variant="ghost" size="sm" :icon="$post->is_locked ? 'lock-open' : 'lock-closed'" aria-label="{{ $post->is_locked ? __('Déverrouiller') : __('Verrouiller') }}" />
                            </article>
                        @empty
                            <flux:callout variant="secondary" icon="chat-bubble-left-right" :heading="__('Aucune publication pour le moment.')" />
                        @endforelse
                    </div>
                </section>

                <div class="space-y-5">
                    <section class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-6">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p class="font-mono text-[11px] font-semibold uppercase tracking-[.14em] text-amber-700 dark:text-amber-300">{{ __('À traiter') }}</p>
                                <h2 class="mt-1 text-lg font-semibold">{{ __('Demandes de groupe') }}</h2>
                            </div>
                            <flux:badge color="amber" icon="clock">{{ $stats['requests'] }}</flux:badge>
                        </div>
                        @if ($stats['requests'] > 0)
                            <p class="mt-3 text-sm leading-6 text-[#566b62] dark:text-[#a4b9b1]">{{ __('Des étudiants attendent une validation pour rejoindre un groupe Campus.') }}</p>
                            <button type="button" wire:click="setTab('groups')" class="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold text-emerald-800 hover:underline dark:text-emerald-300">{{ __('Examiner les demandes') }} <flux:icon.arrow-right class="size-4" /></button>
                        @else
                            <p class="mt-3 text-sm text-[#64776f] dark:text-[#91a89f]">{{ __('Aucune demande d’adhésion en attente.') }}</p>
                        @endif
                    </section>

                    <section class="min-w-0 border border-[#d7e4dd] bg-white p-5 dark:border-white/10 dark:bg-[#0c1815] sm:p-6">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p class="font-mono text-[11px] font-semibold uppercase tracking-[.14em] text-rose-700 dark:text-rose-300">{{ __('Modération') }}</p>
                                <h2 class="mt-1 text-lg font-semibold">{{ __('Signalements communautaires') }}</h2>
                            </div>
                            <flux:badge color="rose" icon="flag">{{ $stats['reports'] }}</flux:badge>
                        </div>
                        @if ($stats['reports'] > 0)
                            <p class="mt-3 text-sm leading-6 text-[#566b62] dark:text-[#a4b9b1]">{{ __('Les publications signalées sont à examiner pour préserver un espace utile et respectueux.') }}</p>
                            <button type="button" wire:click="setTab('reports')" class="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold text-emerald-800 hover:underline dark:text-emerald-300">{{ __('Ouvrir la modération') }} <flux:icon.arrow-right class="size-4" /></button>
                        @else
                            <p class="mt-3 text-sm text-[#64776f] dark:text-[#91a89f]">{{ __('Aucun signalement communautaire en attente.') }}</p>
                        @endif
                    </section>
                </div>
            </div>
        @elseif ($tab === 'groups')
            <div class="grid min-w-0 gap-5 2xl:grid-cols-[minmax(19rem,.72fr)_minmax(0,1.28fr)]">
                <section class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-white p-4 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-5">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h2 class="text-lg font-semibold">{{ __('Groupes Campus') }}</h2>
                            <p class="mt-1 text-xs text-[#64776f] dark:text-[#91a89f]">{{ __('Visibilité, adhésions et capacité.') }}</p>
                        </div>
                        <flux:button type="button" wire:click="startNewGroup" variant="primary" size="sm" icon="plus">{{ __('Créer') }}</flux:button>
                    </div>
                    <div class="mt-4">
                        <flux:input wire:model.live.debounce.300ms="search" type="search" icon="magnifying-glass" :placeholder="__('Rechercher un groupe…')" />
                    </div>
                    <div class="mt-4 space-y-2.5">
                        @forelse ($groups as $group)
                            <article wire:key="community-managed-group-{{ $group->id }}" @class([
                                'min-w-0 rounded-sm border p-3.5 transition-colors',
                                'border-emerald-500/45 bg-emerald-50/60 dark:border-emerald-400/45 dark:bg-emerald-950/20' => $selectedGroup?->id === $group->id,
                                'border-emerald-950/[0.08] bg-[#f8fbf9] dark:border-white/[0.08] dark:bg-[#08120f]' => $selectedGroup?->id !== $group->id,
                            ])>
                                @if ($group->coverUrl())
                                    <img src="{{ $group->coverUrl() }}" alt="{{ __('Couverture du groupe :name', ['name' => $group->name]) }}" class="mb-3 aspect-[12/5] w-full rounded-sm bg-[#eaf4ef] object-cover dark:bg-[#08120e]" />
                                @endif
                                <button type="button" wire:click="selectGroup('{{ $group->id }}')" class="w-full min-w-0 text-left">
                                    <span class="flex min-w-0 items-start justify-between gap-3">
                                        <span class="flex min-w-0 items-center gap-3">
                                            @if ($group->avatarUrl())
                                                <img src="{{ $group->avatarUrl() }}" alt="{{ __('Avatar du groupe :name', ['name' => $group->name]) }}" class="size-10 shrink-0 rounded-full border border-[#d7e4dd] bg-white object-contain p-0.5 dark:border-white/10 dark:bg-[#0c1815]" />
                                            @else
                                                <span class="grid size-10 shrink-0 place-items-center bg-emerald-100 font-semibold text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">{{ mb_strtoupper(mb_substr($group->name, 0, 1)) }}</span>
                                            @endif
                                            <span class="min-w-0">
                                                <span class="block truncate text-sm font-semibold">{{ $group->name }}</span>
                                                <span class="mt-1 block text-xs text-[#64776f] dark:text-[#91a89f]">{{ $group->active_members_count }} {{ __('membres') }} · {{ $group->pending_members_count }} {{ __('demandes') }}</span>
                                            </span>
                                        </span>
                                        <flux:badge size="sm" :color="$group->visibility === \App\Models\CampusGroup::VISIBILITY_PRIVATE ? 'zinc' : 'emerald'" :icon="$group->visibility === \App\Models\CampusGroup::VISIBILITY_PRIVATE ? 'lock-closed' : 'globe-alt'">
                                            {{ $group->visibility === \App\Models\CampusGroup::VISIBILITY_PRIVATE ? __('Privé') : __('Public') }}
                                        </flux:badge>
                                    </span>
                                </button>
                                <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-[#d7e4dd] pt-2.5 dark:border-white/10">
                                    <span class="text-[11px] {{ $group->is_active ? 'text-emerald-800 dark:text-emerald-300' : 'text-[#64776f] dark:text-[#91a89f]' }}">{{ $group->is_active ? __('Actif') : __('En pause') }} · {{ $group->join_policy === \App\Models\CampusGroup::JOIN_POLICY_APPROVAL ? __('Sur demande') : __('Adhésion immédiate') }}</span>
                                    <div class="flex items-center gap-1">
                                        <flux:button :href="route('dashboard.community.groups.show', ['group' => $group->getKey()])" variant="ghost" size="sm" icon="arrow-top-right-on-square" aria-label="{{ __('Ouvrir :name', ['name' => $group->name]) }}" />
                                        <flux:button type="button" wire:click="editGroup('{{ $group->id }}')" variant="ghost" size="sm" icon="pencil-square" aria-label="{{ __('Modifier :name', ['name' => $group->name]) }}" />
                                        <flux:button type="button" wire:click="toggleGroupActive('{{ $group->id }}')" variant="ghost" size="sm" :icon="$group->is_active ? 'pause' : 'play'" aria-label="{{ $group->is_active ? __('Fermer') : __('Réouvrir') }}" />
                                    </div>
                                </div>
                            </article>
                        @empty
                            <flux:callout variant="secondary" icon="user-group" :heading="__('Aucun groupe trouvé.')" />
                        @endforelse
                    </div>
                    <div class="mt-4">{{ $groups->links() }}</div>
                </section>

                <div class="min-w-0 space-y-5">
                    <section class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-white p-4 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-6">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p class="font-mono text-[11px] font-semibold uppercase tracking-[.14em] text-emerald-700 dark:text-emerald-300">{{ $editingGroupId ? __('Configuration') : __('Nouveau groupe') }}</p>
                                <h2 class="mt-1 text-lg font-semibold">{{ $editingGroupId ? __('Modifier les règles du groupe') : __('Créer un groupe Campus') }}</h2>
                            </div>
                            @if ($editingGroupId)<flux:button type="button" wire:click="startNewGroup" variant="ghost" size="sm">{{ __('Annuler') }}</flux:button>@endif
                        </div>
                        <form wire:submit="saveGroup" class="mt-5 grid min-w-0 gap-4 sm:grid-cols-2">
                            <flux:field class="sm:col-span-2">
                                <flux:label>{{ __('Nom du groupe') }}</flux:label>
                                <flux:input wire:model="groupName" required maxlength="140" :placeholder="__('Ex. Atelier Laravel')" />
                                <flux:error name="groupName" />
                            </flux:field>
                            <flux:field class="sm:col-span-2">
                                <flux:label>{{ __('Description') }}</flux:label>
                                <flux:textarea wire:model="groupDescription" rows="2" maxlength="1000" :placeholder="__('Objectif, public et sujets du groupe')" />
                                <flux:error name="groupDescription" />
                            </flux:field>
                            <flux:field>
                                <flux:label>{{ __('Visibilité') }}</flux:label>
                                <x-listbox-select wire:model="groupVisibility" :options="\App\Models\CampusGroup::visibilityOptions()" />
                                <flux:error name="groupVisibility" />
                            </flux:field>
                            <flux:field>
                                <flux:label>{{ __('Règle d’adhésion') }}</flux:label>
                                <x-listbox-select wire:model="groupJoinPolicy" :options="\App\Models\CampusGroup::joinPolicyOptions()" />
                                <flux:error name="groupJoinPolicy" />
                            </flux:field>
                            <flux:field>
                                <x-date-picker
                                    wire:model="groupStartsAt"
                                    mode="datetime"
                                    :label="__('Prochaine rencontre (facultatif)')"
                                    :placeholder="__('Choisir une date et heure')"
                                />
                                <flux:error name="groupStartsAt" />
                            </flux:field>
                            <div class="flex items-end">
                                <flux:checkbox wire:model="groupIsActive" :label="__('Groupe ouvert aux adhésions')" />
                            </div>
                            <flux:callout class="sm:col-span-2" variant="secondary" icon="shield-check" :heading="__('Règles de confidentialité')">
                                <flux:callout.text>{{ __('Un groupe public apparaît dans l’espace Campus. Un groupe privé est visible uniquement à ses membres actifs et aux responsables. Les groupes privés sont remplis par ajout direct depuis cette page.') }}</flux:callout.text>
                            </flux:callout>
                            <div class="sm:col-span-2 flex flex-wrap justify-end gap-2">
                                <flux:button type="submit" variant="primary" icon="check" wire:loading.attr="disabled" wire:target="saveGroup">
                                    <span wire:loading.remove wire:target="saveGroup">{{ $editingGroupId ? __('Enregistrer les changements') : __('Créer le groupe') }}</span>
                                    <span wire:loading wire:target="saveGroup">{{ __('Enregistrement…') }}</span>
                                </flux:button>
                            </div>
                        </form>
                    </section>

                    <section class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-white p-4 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-6">
                        @if ($selectedGroup)
                            <div>
                                <p class="font-mono text-[11px] font-semibold uppercase tracking-[.14em] text-emerald-700 dark:text-emerald-300">{{ __('Thèmes du groupe') }}</p>
                                <h2 class="mt-1 break-words text-lg font-semibold">{{ $selectedGroup->name }}</h2>
                                <p class="mt-1 text-sm leading-6 text-[#64776f] dark:text-[#91a89f]">{{ __('Ces thèmes aident les membres à classer leurs publications. Ils ne sont proposés que dans ce groupe.') }}</p>
                            </div>
                            <form wire:submit="saveGroupTopic" class="mt-4 flex min-w-0 flex-col gap-3 sm:flex-row sm:items-end">
                                <flux:field class="min-w-0 flex-1">
                                    <flux:label>{{ __('Nouveau thème') }}</flux:label>
                                    <flux:input wire:model="topicName" maxlength="80" :placeholder="__('Ex. Sécurité')" />
                                    <flux:error name="topicName" />
                                </flux:field>
                                <flux:button type="submit" variant="primary" icon="plus" wire:loading.attr="disabled" wire:target="saveGroupTopic">
                                    <span wire:loading.remove wire:target="saveGroupTopic">{{ __('Ajouter') }}</span>
                                    <span wire:loading wire:target="saveGroupTopic">{{ __('Ajout…') }}</span>
                                </flux:button>
                            </form>
                            @if ($groupTopics->isNotEmpty())
                                <ul class="mt-4 flex flex-wrap gap-2">
                                    @foreach ($groupTopics as $topic)
                                        <li wire:key="managed-campus-group-topic-{{ $topic->getKey() }}" class="inline-flex min-h-10 items-center gap-2 rounded-full border border-[#d7e4dd] bg-[#f8fbf9] py-1 pl-3 pr-1 text-sm font-medium dark:border-white/10 dark:bg-[#08120f]">
                                            <span>{{ $topic->name }}</span>
                                            <flux:button
                                                type="button"
                                                wire:click="deleteGroupTopic('{{ $topic->getKey() }}')"
                                                wire:confirm="{{ __('Supprimer le thème :name ?', ['name' => $topic->name]) }}"
                                                wire:loading.attr="disabled"
                                                wire:target="deleteGroupTopic('{{ $topic->getKey() }}')"
                                                variant="ghost"
                                                size="sm"
                                                icon="x-mark"
                                                aria-label="{{ __('Supprimer le thème :name', ['name' => $topic->name]) }}"
                                            />
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                <flux:callout class="mt-4" variant="secondary" icon="tag" :heading="__('Aucun thème défini pour ce groupe.')" />
                            @endif
                        @else
                            <flux:callout variant="secondary" icon="tag" :heading="__('Sélectionnez un groupe pour gérer ses thèmes.')" />
                        @endif
                    </section>

                    <section class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-white p-4 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-6">
                        @if ($selectedGroup)
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="font-mono text-[11px] font-semibold uppercase tracking-[.14em] text-emerald-700 dark:text-emerald-300">{{ __('Membres et accès') }}</p>
                                    <h2 class="mt-1 break-words text-lg font-semibold">{{ $selectedGroup->name }}</h2>
                                    <p class="mt-1 text-xs text-[#64776f] dark:text-[#91a89f]">{{ __('Ajoutez des étudiants vérifiés, approuvez les demandes ou retirez un accès.') }}</p>
                                </div>
                                <flux:badge color="emerald" icon="users">{{ $selectedGroup->active_members_count }} {{ __('membres actifs') }}</flux:badge>
                            </div>
                            <div class="mt-4 grid gap-3 sm:grid-cols-[minmax(0,1fr)_auto]">
                                <flux:input wire:model.live.debounce.250ms="memberSearch" type="search" icon="magnifying-glass" :placeholder="__('Rechercher un étudiant vérifié…')" />
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach (['pending' => __('En attente'), 'active' => __('Actifs'), 'rejected' => __('Refusés')] as $filter => $label)
                                        <button type="button" wire:click="setMemberFilter('{{ $filter }}')" @class([
                                            'min-h-9 rounded-xs border px-2.5 text-xs font-semibold transition-colors',
                                            'border-emerald-600/35 bg-emerald-500/10 text-emerald-800 dark:text-emerald-300' => $memberFilter === $filter,
                                            'border-emerald-950/[0.08] text-[#64776f] hover:border-emerald-500/25 dark:border-white/[0.08] dark:text-[#91a89f]' => $memberFilter !== $filter,
                                        ])>{{ $label }}</button>
                                    @endforeach
                                </div>
                            </div>

                            @if ($memberCandidates->isNotEmpty())
                                <div class="mt-3 border border-emerald-500/25 bg-emerald-50/50 p-3 dark:bg-emerald-950/15">
                                    <p class="mb-2 text-xs font-semibold text-emerald-800 dark:text-emerald-300">{{ __('Ajouter un étudiant Campus vérifié') }}</p>
                                    <div class="divide-y divide-emerald-900/10 dark:divide-white/10">
                                        @foreach ($memberCandidates as $candidate)
                                            <div wire:key="campus-candidate-{{ $candidate->id }}" class="flex min-w-0 items-center justify-between gap-3 py-2 first:pt-0 last:pb-0">
                                                <div class="min-w-0"><p class="truncate text-sm font-medium">{{ $candidate->name }}</p><p class="truncate text-xs text-[#64776f] dark:text-[#91a89f]">{{ $candidate->campus_university }}</p></div>
                                                <flux:button type="button" wire:click="addMember('{{ $selectedGroup->id }}', '{{ $candidate->id }}')" size="sm" variant="outline" icon="user-plus">{{ __('Ajouter') }}</flux:button>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            <div class="mt-4 divide-y divide-[#e4eee9] dark:divide-white/10">
                                @forelse ($groupMembers as $member)
                                    <article wire:key="campus-group-member-{{ $selectedGroup->id }}-{{ $member->id }}" class="flex min-w-0 flex-wrap items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                                        <div class="flex min-w-0 items-center gap-3">
                                            <x-user-avatar :user="$member" size="size-9" shape="rounded-full" :alt="$member->name" />
                                            <div class="min-w-0"><p class="truncate text-sm font-semibold">{{ $member->name }}</p><p class="truncate text-xs text-[#64776f] dark:text-[#91a89f]">{{ $member->campus_university ?: __('Membre Campus vérifié') }}</p></div>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            @if ($memberFilter === 'pending')
                                                <flux:button type="button" wire:click="approveMember('{{ $selectedGroup->id }}', '{{ $member->id }}')" size="sm" variant="primary" icon="check">{{ __('Approuver') }}</flux:button>
                                                <flux:button type="button" wire:click="rejectMember('{{ $selectedGroup->id }}', '{{ $member->id }}')" size="sm" variant="outline" icon="x-mark">{{ __('Refuser') }}</flux:button>
                                            @else
                                                <flux:badge size="sm" :color="$memberFilter === 'active' ? 'emerald' : 'zinc'">{{ $memberFilter === 'active' ? __('Membre actif') : __('Refusé') }}</flux:badge>
                                                @if ($memberFilter === 'active')
                                                    <flux:button
                                                        type="button"
                                                        x-on:click="$dispatch('gaudev-confirm', {
                                                            componentId: $el.closest('[wire\\:id]')?.getAttribute('wire:id'),
                                                            method: 'removeMember',
                                                            params: ['{{ $selectedGroup->id }}', '{{ $member->id }}'],
                                                            kicker: @js(__('Accès au groupe')),
                                                            title: @js(__('Retirer ce membre du groupe ?')),
                                                            message: @js(__(':name n’aura plus accès aux échanges de ce groupe tant qu’il ne sera pas réintégré.', ['name' => $member->name])),
                                                            confirmLabel: @js(__('Retirer')),
                                                            variant: 'danger',
                                                            icon: 'user-minus',
                                                        })"
                                                        variant="ghost"
                                                        size="sm"
                                                        icon="user-minus"
                                                        aria-label="{{ __('Retirer :name', ['name' => $member->name]) }}"
                                                    />
                                                @endif
                                            @endif
                                        </div>
                                    </article>
                                @empty
                                    <flux:callout variant="secondary" icon="user-group" :heading="match ($memberFilter) { 'pending' => __('Aucune demande en attente.'), 'active' => __('Aucun membre actif.'), default => __('Aucune demande refusée.') }" />
                                @endforelse
                            </div>
                        @else
                            <flux:callout variant="secondary" icon="user-group" :heading="__('Créez ou sélectionnez un groupe pour gérer ses membres.')" />
                        @endif
                    </section>
                </div>
            </div>
        @elseif ($tab === 'posts')
            <section class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-white p-4 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-6">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                    <div>
                        <p class="font-mono text-[11px] font-semibold uppercase tracking-[.14em] text-emerald-700 dark:text-emerald-300">{{ __('Modération éditoriale') }}</p>
                        <h2 class="mt-1 text-xl font-semibold">{{ __('Publications de la communauté') }}</h2>
                    </div>
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                        <div class="flex flex-wrap gap-1.5" role="group" aria-label="{{ __('Filtrer les publications') }}">
                            @foreach ([
                                'all' => ['label' => __('Toutes'), 'icon' => 'squares-2x2'],
                                'pinned' => ['label' => __('Épinglées'), 'icon' => 'bookmark'],
                                'locked' => ['label' => __('Verrouillées'), 'icon' => 'lock-closed'],
                                'reported' => ['label' => __('Signalées'), 'icon' => 'flag'],
                            ] as $filterKey => $filterItem)
                                <button
                                    type="button"
                                    wire:click="$set('postsFilter', '{{ $filterKey }}')"
                                    @class([
                                        'inline-flex min-h-9 items-center gap-1.5 rounded-xs border px-2.5 text-xs font-semibold transition-colors',
                                        'border-emerald-600/35 bg-emerald-500/10 text-emerald-800 dark:border-emerald-400/35 dark:text-emerald-300' => $postsFilter === $filterKey,
                                        'border-emerald-950/[0.08] text-[#64776f] hover:border-emerald-500/25 dark:border-white/[0.08] dark:text-[#91a89f]' => $postsFilter !== $filterKey,
                                    ])
                                >
                                    <flux:icon :name="$filterItem['icon']" class="size-3.5" />
                                    {{ $filterItem['label'] }}
                                </button>
                            @endforeach
                        </div>
                        <div class="w-full sm:w-64"><flux:input wire:model.live.debounce.300ms="search" type="search" icon="magnifying-glass" :placeholder="__('Titre, contenu ou auteur…')" /></div>
                    </div>
                </div>
                <div class="mt-5 grid min-w-0 gap-3 lg:grid-cols-2">
                    @forelse ($posts as $post)
                        <article wire:key="managed-community-post-{{ $post->id }}" class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-4 dark:border-white/[0.08] dark:bg-[#08120f]">
                            <div class="flex min-w-0 items-start gap-3">
                                <x-user-avatar :user="$post->user" size="size-10" shape="rounded-full" :alt="$post->user?->name ?? __('Membre')" />
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2"><h3 class="min-w-0 break-words text-sm font-semibold">{{ $post->title }}</h3>@if ($post->campusGroup)<flux:badge size="sm" color="violet" icon="user-group">{{ $post->campusGroup->name }}</flux:badge>@endif @if ($post->is_pinned)<flux:badge size="sm" color="amber" icon="bookmark">{{ __('Épinglée') }}</flux:badge>@endif</div>
                                    <p class="mt-1 text-xs text-[#64776f] dark:text-[#91a89f]">{{ $post->user?->name ?? __('Membre inconnu') }} · {{ $post->created_at?->translatedFormat('d M Y · H:i') }}</p>
                                </div>
                            </div>
                            <p class="mt-3 line-clamp-3 whitespace-pre-line text-sm leading-6 text-[#345448] dark:text-[#b8cdc4]">{{ Str::limit(strip_tags($post->body), 260) }}</p>
                            <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-[#d7e4dd] pt-3 dark:border-white/10">
                                <div class="flex flex-wrap gap-1.5">
                                    @if ($post->campusGroup)
                                        <flux:button :href="route('dashboard.community.groups.show', ['group' => $post->campusGroup->getKey()])" variant="outline" size="sm" icon="arrow-top-right-on-square">{{ __('Ouvrir le groupe') }}</flux:button>
                                    @endif
                                    @if ($post->is_locked)<flux:badge size="sm" color="zinc" icon="lock-closed">{{ __('Verrouillée') }}</flux:badge>@endif
                                    @if ($post->pending_reports_count > 0)<flux:badge size="sm" color="rose" icon="flag">{{ $post->pending_reports_count }} {{ __('signalement(s)') }}</flux:badge>@endif
                                </div>
                                <div class="flex flex-wrap gap-1">
                                    <flux:button type="button" wire:click="togglePostPin('{{ $post->id }}')" variant="ghost" size="sm" :icon="$post->is_pinned ? 'bookmark-slash' : 'bookmark'">{{ $post->is_pinned ? __('Désépingler') : __('Épingler') }}</flux:button>
                                    <flux:button type="button" wire:click="togglePostLock('{{ $post->id }}')" variant="ghost" size="sm" :icon="$post->is_locked ? 'lock-open' : 'lock-closed'">{{ $post->is_locked ? __('Déverrouiller') : __('Verrouiller') }}</flux:button>
                                    <flux:button
                                        type="button"
                                        x-on:click="$dispatch('gaudev-confirm', {
                                            componentId: $el.closest('[wire\\:id]')?.getAttribute('wire:id'),
                                            method: 'removePost',
                                            params: ['{{ $post->id }}'],
                                            kicker: @js(__('Modération éditoriale')),
                                            title: @js(__('Masquer définitivement cette publication ?')),
                                            message: @js(__('Cette publication ne sera plus visible par les membres dans la communauté.')),
                                            confirmLabel: @js(__('Masquer')),
                                            variant: 'danger',
                                            icon: 'eye-slash',
                                        })"
                                        variant="danger"
                                        size="sm"
                                        icon="eye-slash"
                                    >{{ __('Masquer') }}</flux:button>
                                </div>
                            </div>
                        </article>
                    @empty
                        <div class="lg:col-span-2"><flux:callout variant="secondary" icon="chat-bubble-left-right" :heading="__('Aucune publication ne correspond à cette recherche.')" /></div>
                    @endforelse
                </div>
                <div class="mt-5">{{ $posts->links() }}</div>
            </section>
        @elseif ($tab === 'rules')
            <div class="grid min-w-0 gap-5 xl:grid-cols-[minmax(18rem,.8fr)_minmax(0,1.2fr)]">
                <section class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-white p-4 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-6">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="font-mono text-[11px] font-semibold uppercase tracking-[.14em] text-emerald-700 dark:text-emerald-300">{{ __('Prévention et modération') }}</p>
                            <h2 class="mt-1 text-xl font-semibold">{{ $editingRuleId ? __('Modifier une règle') : __('Ajouter une règle') }}</h2>
                        </div>
                        @if ($editingRuleId)
                            <flux:button type="button" wire:click="resetModerationRuleForm" variant="ghost" size="sm">{{ __('Annuler') }}</flux:button>
                        @endif
                    </div>
                    <form wire:submit="saveModerationRule" class="mt-5 space-y-4">
                        <flux:field>
                            <flux:label>{{ __('Nom de la règle') }}</flux:label>
                            <flux:input wire:model="ruleName" maxlength="140" required />
                            <flux:error name="ruleName" />
                        </flux:field>
                        <flux:field>
                            <flux:label>{{ __('Consigne affichée aux membres') }}</flux:label>
                            <flux:textarea wire:model="ruleDescription" rows="3" maxlength="1000" required />
                            <flux:error name="ruleDescription" />
                        </flux:field>
                        <flux:field>
                            <flux:label>{{ __('Détection automatique') }}</flux:label>
                            <flux:select wire:model.live="ruleType">
                                @foreach (\App\Models\CommunityModerationRule::triggerTypeOptions() as $value => $label)
                                    <flux:select.option :value="$value">{{ $label }}</flux:select.option>
                                @endforeach
                            </flux:select>
                            <flux:error name="ruleType" />
                        </flux:field>
                        <flux:field>
                            <flux:label>{{ __('Portée') }}</flux:label>
                            <flux:select wire:model="ruleScope">
                                @foreach (\App\Models\CommunityModerationRule::scopeOptions() as $value => $label)
                                    <flux:select.option :value="$value">{{ $label }}</flux:select.option>
                                @endforeach
                            </flux:select>
                            <flux:error name="ruleScope" />
                        </flux:field>
                        @if ($ruleType === \App\Models\CommunityModerationRule::TYPE_PHRASES)
                            <flux:field>
                                <flux:label>{{ __('Expressions à repérer') }}</flux:label>
                                <flux:textarea wire:model="ruleTerms" rows="5" maxlength="2000" :placeholder="__('Une expression par ligne')" />
                                <flux:description>{{ __('La détection ignore la casse et les accents. Limite : 20 expressions.') }}</flux:description>
                                <flux:error name="ruleTerms" />
                            </flux:field>
                        @endif
                        @if ($ruleType === \App\Models\CommunityModerationRule::TYPE_EXCESSIVE_LINKS)
                            <flux:field>
                                <flux:label>{{ __('Seuil de liens dans un contenu') }}</flux:label>
                                <flux:input type="number" wire:model="ruleThreshold" min="1" max="20" required />
                                <flux:error name="ruleThreshold" />
                            </flux:field>
                        @endif
                        <flux:checkbox wire:model="ruleIsActive" :label="__('Activer la détection et afficher cette règle dans la charte')" />
                        <flux:callout variant="warning" icon="shield-exclamation" :heading="__('Une alerte demande une vérification humaine')">
                            <flux:callout.text>{{ __('Le système signale les correspondances aux responsables. Il ne supprime et ne masque jamais un contenu automatiquement.') }}</flux:callout.text>
                        </flux:callout>
                        <flux:button type="submit" variant="primary" icon="check" wire:loading.attr="disabled" wire:target="saveModerationRule">
                            {{ $editingRuleId ? __('Enregistrer la règle') : __('Ajouter la règle') }}
                        </flux:button>
                    </form>
                </section>

                <section class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-white p-4 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-6">
                    <div class="flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <p class="font-mono text-[11px] font-semibold uppercase tracking-[.14em] text-emerald-700 dark:text-emerald-300">{{ __('Charte applicable') }}</p>
                            <h2 class="mt-1 text-xl font-semibold">{{ __('Règles et contrôles') }}</h2>
                        </div>
                        <flux:badge color="rose" icon="shield-exclamation">{{ $alerts->count() }} {{ __('alertes à examiner') }}</flux:badge>
                    </div>
                    <div class="mt-5 divide-y divide-[#e4eee9] dark:divide-white/10">
                        @forelse ($moderationRules as $rule)
                            <article wire:key="moderation-rule-{{ $rule->id }}" class="flex min-w-0 flex-col items-start gap-3 py-4 first:pt-0 last:pb-0 sm:flex-row sm:justify-between sm:gap-4">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="font-semibold">{{ $rule->name }}</h3>
                                        @if ($rule->is_system)<flux:badge size="sm" color="blue">{{ __('Système') }}</flux:badge>@endif
                                        <flux:badge size="sm" :color="$rule->is_active ? 'emerald' : 'zinc'">{{ $rule->is_active ? __('Active') : __('Suspendue') }}</flux:badge>
                                    </div>
                                    <p class="mt-1 text-sm leading-6 text-[#566b62] dark:text-[#a4b9b1]">{{ $rule->description }}</p>
                                    <p class="mt-2 text-xs text-[#64776f] dark:text-[#91a89f]">
                                        {{ \App\Models\CommunityModerationRule::triggerTypeOptions()[$rule->trigger_type] ?? $rule->trigger_type }}
                                        · {{ \App\Models\CommunityModerationRule::scopeOptions()[$rule->applies_to] ?? $rule->applies_to }}
                                        @if ($rule->trigger_type === \App\Models\CommunityModerationRule::TYPE_PHRASES)
                                            · {{ count($rule->trigger_terms ?? []) }} {{ __('expression(s)') }}
                                        @elseif ($rule->trigger_type === \App\Models\CommunityModerationRule::TYPE_EXCESSIVE_LINKS)
                                            · {{ __('seuil :count liens', ['count' => $rule->threshold]) }}
                                        @endif
                                    </p>
                                </div>
                                <div class="grid w-full min-w-0 grid-cols-2 gap-2 sm:flex sm:w-auto sm:shrink-0 sm:flex-wrap sm:gap-1">
                                    <flux:button type="button" wire:click="editModerationRule('{{ $rule->id }}')" variant="ghost" size="sm" icon="pencil-square" class="w-full justify-center sm:w-auto">{{ __('Modifier') }}</flux:button>
                                    <flux:button type="button" wire:click="toggleModerationRule('{{ $rule->id }}')" variant="outline" size="sm" :icon="$rule->is_active ? 'pause' : 'play'" class="w-full justify-center sm:w-auto">{{ $rule->is_active ? __('Suspendre') : __('Activer') }}</flux:button>
                                </div>
                            </article>
                        @empty
                            <flux:callout variant="secondary" icon="shield-check" :heading="__('Aucune règle configurée.')" />
                        @endforelse
                    </div>
                </section>
            </div>
        @else
            <div class="space-y-5">
                <section class="min-w-0 rounded-sm border border-rose-600/15 bg-white p-4 dark:border-rose-400/15 dark:bg-[#0c1815] sm:p-6">
                    <div class="flex flex-wrap items-end justify-between gap-3">
                        <div><p class="font-mono text-[11px] font-semibold uppercase tracking-[.14em] text-rose-700 dark:text-rose-300">{{ __('Détection automatique') }}</p><h2 class="mt-1 text-xl font-semibold">{{ __('Contenus signalés par les règles') }}</h2></div>
                        <flux:badge color="rose" icon="shield-exclamation">{{ $alerts->count() }} {{ __('à examiner') }}</flux:badge>
                    </div>
                    <div class="mt-5 space-y-3">
                        @forelse ($alerts as $alert)
                            <article wire:key="community-moderation-alert-{{ $alert->id }}" class="min-w-0 border border-rose-600/15 bg-rose-50/40 p-4 dark:border-rose-400/15 dark:bg-rose-950/10 sm:p-5">
                                <div class="flex min-w-0 flex-col items-start gap-3 sm:flex-row sm:justify-between">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2"><flux:badge size="sm" color="rose">{{ $alert->rule?->name ?? __('Règle supprimée') }}</flux:badge><span class="text-xs text-[#64776f] dark:text-[#91a89f]">{{ __('Détecté :date', ['date' => $alert->created_at?->diffForHumans() ?? __('à l’instant')]) }} · {{ __('Auteur :name', ['name' => $alert->author?->name ?? __('Membre inconnu')]) }}</span></div>
                                        @if ($alert->content instanceof \App\Models\CommunityPost)
                                            <h3 class="mt-2 break-words font-semibold">{{ $alert->content->title }}</h3>
                                            <p class="mt-2 line-clamp-3 whitespace-pre-line text-sm leading-6 text-[#345448] dark:text-[#b8cdc4]">{{ Str::limit(strip_tags($alert->content->body), 320) }}</p>
                                        @elseif ($alert->content instanceof \App\Models\Comment)
                                            <h3 class="mt-2 font-semibold">{{ __('Commentaire sur une publication') }}</h3>
                                            <p class="mt-2 line-clamp-3 whitespace-pre-line text-sm leading-6 text-[#345448] dark:text-[#b8cdc4]">{{ Str::limit(strip_tags($alert->content->content), 320) }}</p>
                                        @else
                                            <p class="mt-2 text-sm text-[#64776f] dark:text-[#91a89f]">{{ __('Le contenu associé a été supprimé.') }}</p>
                                        @endif
                                        @if ($alert->matched_term)<p class="mt-2 text-xs font-medium text-rose-800 dark:text-rose-200">{{ __('Déclencheur : :term', ['term' => $alert->matched_term]) }}</p>@endif
                                    </div>
                                    <div class="grid w-full min-w-0 grid-cols-2 gap-2 sm:flex sm:w-auto sm:shrink-0 sm:flex-wrap">
                                        <flux:button type="button" wire:click="resolveModerationAlert('{{ $alert->id }}')" variant="outline" size="sm" icon="check" class="w-full justify-center sm:w-auto">{{ __('Garder') }}</flux:button>
                                        @if ($alert->content)
                                            <flux:button
                                                type="button"
                                                x-on:click="$dispatch('gaudev-confirm', {
                                                    componentId: $el.closest('[wire\\:id]')?.getAttribute('wire:id'),
                                                    method: 'hideModerationAlert',
                                                    params: ['{{ $alert->id }}'],
                                                    kicker: @js(__('Détection automatique')),
                                                    title: @js(__('Masquer ce contenu et résoudre l’alerte ?')),
                                                    message: @js(__('Le contenu détecté sera retiré de l’affichage public et l’alerte marquée comme traitée.')),
                                                    confirmLabel: @js(__('Masquer')),
                                                    variant: 'danger',
                                                    icon: 'eye-slash',
                                                })"
                                                variant="danger"
                                                size="sm"
                                                icon="eye-slash"
                                                class="w-full justify-center sm:w-auto"
                                            >{{ __('Masquer') }}</flux:button>
                                        @endif
                                        <flux:button type="button" wire:click="dismissModerationAlert('{{ $alert->id }}')" variant="ghost" size="sm" class="w-full justify-center sm:w-auto">{{ __('Faux positif') }}</flux:button>
                                    </div>
                                </div>
                            </article>
                        @empty
                            <flux:callout variant="secondary" icon="shield-check" :heading="__('Aucune alerte automatique en attente.')" />
                        @endforelse
                    </div>
                </section>

                <section class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-white p-4 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-6">
                    <div class="flex flex-wrap items-end justify-between gap-3">
                        <div><p class="font-mono text-[11px] font-semibold uppercase tracking-[.14em] text-amber-700 dark:text-amber-300">{{ __('Revue communautaire') }}</p><h2 class="mt-1 text-xl font-semibold">{{ __('Signalements des membres') }}</h2></div>
                        <flux:badge color="amber" icon="flag">{{ $reports->count() }} {{ __('à examiner') }}</flux:badge>
                    </div>
                    <div class="mt-5 space-y-3">
                        @forelse ($reports as $report)
                            <article wire:key="community-report-{{ $report->id }}" class="min-w-0 border border-amber-600/15 bg-amber-50/40 p-4 dark:border-amber-400/15 dark:bg-amber-950/10 sm:p-5">
                                <div class="flex min-w-0 flex-wrap items-start justify-between gap-3">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2"><flux:badge size="sm" color="amber">{{ $report->reason }}</flux:badge><span class="text-xs text-[#64776f] dark:text-[#91a89f]">{{ __('Signalé par :name', ['name' => $report->user?->name ?? __('Membre inconnu')]) }} · {{ $report->created_at?->diffForHumans() }}</span></div>
                                        @if ($report->communityPost)
                                            <h3 class="mt-2 break-words font-semibold">{{ $report->communityPost->title }}</h3>
                                            <p class="mt-2 line-clamp-3 text-sm leading-6 text-[#345448] dark:text-[#b8cdc4]">{{ Str::limit(strip_tags($report->communityPost->body), 320) }}</p>
                                        @elseif ($report->comment)
                                            <h3 class="mt-2 font-semibold">{{ __('Commentaire signalé') }}</h3>
                                            <p class="mt-2 line-clamp-3 whitespace-pre-line text-sm leading-6 text-[#345448] dark:text-[#b8cdc4]">{{ Str::limit(strip_tags($report->comment->content), 320) }}</p>
                                        @else
                                            <h3 class="mt-2 font-semibold">{{ __('Contenu supprimé') }}</h3>
                                        @endif
                                        @if ($report->details)<p class="mt-2 whitespace-pre-line text-sm leading-6 text-[#566b62] dark:text-[#a4b9b1]">{{ $report->details }}</p>@endif
                                    </div>
                                    <div class="flex shrink-0 flex-wrap gap-2">
                                        <flux:button type="button" wire:click="resolveReport('{{ $report->id }}')" variant="outline" size="sm" icon="check">{{ __('Garder') }}</flux:button>
                                        @if ($report->communityPost || $report->comment)
                                            <flux:button
                                                type="button"
                                                x-on:click="$dispatch('gaudev-confirm', {
                                                    componentId: $el.closest('[wire\\:id]')?.getAttribute('wire:id'),
                                                    method: 'hideReportedContent',
                                                    params: ['{{ $report->id }}'],
                                                    kicker: @js(__('Revue communautaire')),
                                                    title: @js(__('Masquer ce contenu et résoudre le signalement ?')),
                                                    message: @js(__('Le contenu signalé ne sera plus visible et le signalement sera clos.')),
                                                    confirmLabel: @js(__('Masquer')),
                                                    variant: 'danger',
                                                    icon: 'eye-slash',
                                                })"
                                                variant="danger"
                                                size="sm"
                                                icon="eye-slash"
                                            >{{ __('Masquer') }}</flux:button>
                                        @endif
                                        <flux:button type="button" wire:click="dismissReport('{{ $report->id }}')" variant="ghost" size="sm">{{ __('Écarter') }}</flux:button>
                                    </div>
                                </div>
                            </article>
                        @empty
                            <flux:callout variant="secondary" icon="shield-check" :heading="__('Aucun signalement de membre en attente.')" />
                        @endforelse
                    </div>
                </section>
            </div>
        @endif
    </div>
</flux:main>
