<?php

use App\Models\Formation;
use App\Models\FormationModule;
use App\Models\FormationModulePurchase;
use App\Models\FormationRegistration;
use App\Models\ModuleProject;
use App\Models\User;
use App\Models\UserModuleProgress;
use App\Models\UserProjectSubmission;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Suivi des apprenants')] #[Layout('layouts::app.sidebar')] class extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'formation', except: 'all')]
    public string $formationFilter = 'all';

    public function mount(): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->canAccessTrainerDashboard(), 403);

        if ($this->formationFilter !== 'all') {
            abort_unless($this->availableFormationsQuery()->whereKey($this->formationFilter)->exists(), 404);
        }
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFormationFilter(): void
    {
        if ($this->formationFilter !== 'all') {
            abort_unless($this->availableFormationsQuery()->whereKey($this->formationFilter)->exists(), 404);
        }

        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->formationFilter = 'all';
        $this->resetPage();
    }

    /** @return array<string, mixed> */
    public function with(): array
    {
        $cutoff = now()->subDays(14);
        $summary = DB::query()
            ->fromSub($this->withProgressMetrics($this->filteredRegistrationsQuery())->toBase(), 'cohort_metrics')
            ->selectRaw('COUNT(*) as registration_count')
            ->selectRaw('COUNT(DISTINCT user_id) as learner_count')
            ->selectRaw('COALESCE(SUM(pending_reviews_count), 0) as pending_review_count')
            ->selectRaw('COALESCE(AVG(CASE WHEN active_modules_count > 0 THEN (CASE WHEN completed_modules_count > active_modules_count THEN active_modules_count ELSE completed_modules_count END) * 100.0 / active_modules_count ELSE 0 END), 0) as average_progress')
            ->selectRaw('COUNT(DISTINCT CASE WHEN completed_modules_count < active_modules_count AND ((last_accessed_at IS NOT NULL AND last_accessed_at < ?) OR (last_accessed_at IS NULL AND created_at < ?)) THEN user_id END) as at_risk_count', [$cutoff, $cutoff])
            ->first();

        $registrations = $this->withProgressMetrics($this->filteredRegistrationsQuery());
        $search = trim($this->search);

        if ($search !== '') {
            $like = '%'.$search.'%';
            $registrations->whereHas('user', fn (Builder $users): Builder => $users
                ->where('name', 'like', $like)
                ->orWhere('email', 'like', $like));
        }

        return [
            'summary' => $summary,
            'registrations' => $registrations
                ->with(['user.media', 'formation:id,title,slug'])
                ->orderBy('formation_id')
                ->orderBy('created_at')
                ->paginate(12),
            'formations' => $this->availableFormationsQuery()->orderBy('title')->get(['id', 'title']),
            'inactiveDays' => 14,
        ];
    }

    private function eligibleRegistrationsQuery(): Builder
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        $isAdministrator = $user->hasAnyRole(['super_admin', 'admin', 'Manager']);

        return FormationRegistration::query()
            ->withActiveAccess()
            ->whereHas('formation', function (Builder $formationQuery) use ($user, $isAdministrator): void {
                $formationQuery->where('is_active', true);
                $formationQuery->where(function (Builder $access): void {
                    $access->whereNull('price')
                        ->orWhere('price', '<=', 0)
                        ->orWhere(function (Builder $paidAccess): void {
                            $paidAccess->where('price', '>', 0)
                                ->where('formation_registrations.payment_status', FormationRegistration::PAYMENT_PAID);
                        });
                });

                if (! $isAdministrator) {
                    $formationQuery->where('user_id', $user->getKey());
                }
            });
    }

    private function availableFormationsQuery(): Builder
    {
        return Formation::query()
            ->whereIn('id', $this->eligibleRegistrationsQuery()->select('formation_id')->distinct());
    }

    private function filteredRegistrationsQuery(): Builder
    {
        $query = $this->eligibleRegistrationsQuery()
            ->select('formation_registrations.*');

        if ($this->formationFilter !== 'all') {
            abort_unless($this->availableFormationsQuery()->whereKey($this->formationFilter)->exists(), 404);
            $query->where('formation_id', $this->formationFilter);
        }

        return $query;
    }

    private function withProgressMetrics(Builder $query): Builder
    {
        $activeModules = $this->accessibleActiveModulesQuery()->selectRaw('COUNT(*)');

        $completedModules = UserModuleProgress::query()
            ->selectRaw('COUNT(DISTINCT user_module_progress.formation_module_id)')
            ->whereColumn('user_module_progress.user_id', 'formation_registrations.user_id')
            ->whereIn('user_module_progress.formation_module_id', $this->accessibleActiveModulesQuery()->select('formation_modules.id'))
            ->where('user_module_progress.status', 'completed');

        $lastModuleAccess = UserModuleProgress::query()
            ->selectRaw('MAX(user_module_progress.last_accessed_at)')
            ->whereColumn('user_module_progress.user_id', 'formation_registrations.user_id')
            ->whereIn('user_module_progress.formation_module_id', $this->accessibleActiveModulesQuery()->select('formation_modules.id'));

        $pendingReviews = UserProjectSubmission::query()
            ->selectRaw('COUNT(DISTINCT user_project_submissions.id)')
            ->whereColumn('user_project_submissions.user_id', 'formation_registrations.user_id')
            ->whereIn('user_project_submissions.module_project_id', ModuleProject::query()
                ->select('module_projects.id')
                ->whereIn('module_projects.formation_module_id', $this->accessibleActiveModulesQuery()->select('formation_modules.id')))
            ->where('user_project_submissions.status', UserProjectSubmission::STATUS_SUBMITTED);

        return $query
            ->selectSub($activeModules, 'active_modules_count')
            ->selectSub($completedModules, 'completed_modules_count')
            ->selectSub($lastModuleAccess, 'last_accessed_at')
            ->selectSub($pendingReviews, 'pending_reviews_count');
    }
    private function accessibleActiveModulesQuery(): Builder
    {
        return FormationModule::query()
            ->join('formations', 'formations.id', '=', 'formation_modules.formation_id')
            ->whereColumn('formation_modules.formation_id', 'formation_registrations.formation_id')
            ->where('formation_modules.is_active', true)
            ->where(function (Builder $access): void {
                $access->where(function (Builder $paidFormation): void {
                    $paidFormation->where('formations.price', '>', 0)
                        ->where('formation_registrations.payment_status', FormationRegistration::PAYMENT_PAID);
                })->orWhere(function (Builder $freeFormation): void {
                    $freeFormation->where(function (Builder $price): void {
                        $price->whereNull('formations.price')->orWhere('formations.price', '<=', 0);
                    })->where(function (Builder $moduleAccess): void {
                        $moduleAccess->where('formation_modules.is_paid', false)
                            ->orWhere('formation_registrations.payment_status', FormationRegistration::PAYMENT_PAID)
                            ->orWhereExists(fn (QueryBuilder $purchases): QueryBuilder => $purchases
                                ->selectRaw('1')
                                ->from('formation_module_purchases')
                                ->whereColumn('formation_module_purchases.formation_module_id', 'formation_modules.id')
                                ->whereColumn('formation_module_purchases.user_id', 'formation_registrations.user_id')
                                ->where('formation_module_purchases.status', FormationModulePurchase::STATUS_PAID));
                    });
                });
            });
    }
}; ?>

<flux:main data-no-global-animations class="min-h-dvh w-full min-w-0 overflow-x-clip bg-[#f4faf8] px-4 py-6 text-[#10211c] dark:bg-[#050d0b] dark:text-[#e8f2ef] sm:px-6 lg:px-8 lg:py-9">
    <div class="mx-auto w-full min-w-0 max-w-7xl space-y-7">
        <header class="flex flex-col gap-5 border-b border-[#d5e6df] pb-6 sm:flex-row sm:items-end sm:justify-between dark:border-[#1b332b]">
            <div class="max-w-3xl">
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-emerald-700 dark:text-emerald-400">{{ __('Pilotage pédagogique') }}</p>
                <h1 class="mt-2 text-3xl font-semibold tracking-tight text-[#10211c] dark:text-white sm:text-4xl">{{ __('Suivi des apprenants') }}</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-[#60766e] dark:text-[#a5b7b0] sm:text-base">{{ __('Repérez les avancées, les remises à examiner et les parcours qui ont besoin d’un accompagnement.') }}</p>
            </div>
            <a href="{{ route('trainer.submissions.reviewed') }}" wire:navigate class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-lg border border-[#c8ddd4] bg-white px-4 py-2 text-sm font-semibold text-[#24433a] transition-colors hover:border-emerald-500 hover:text-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:border-[#29463c] dark:bg-[#0d1a16] dark:text-[#d7e6e0] dark:hover:text-emerald-300">
                <flux:icon.clipboard-document-check class="size-4" /> {{ __('Voir les corrections') }}
            </a>
        </header>

        <section aria-label="{{ __('Indicateurs de cohorte') }}" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <article class="rounded-xl border border-[#d5e6df] bg-white p-4 dark:border-[#1b332b] dark:bg-[#0b1713] sm:p-5">
                <p class="text-sm font-medium text-[#60766e] dark:text-[#a5b7b0]">{{ __('Inscriptions actives') }}</p>
                <p class="mt-2 text-3xl font-semibold tabular-nums tracking-tight">{{ number_format((int) $summary->registration_count, 0, ',', ' ') }}</p>
                <p class="mt-1 text-xs text-[#778a83] dark:text-[#8fa49b]">{{ number_format((int) $summary->learner_count, 0, ',', ' ') }} apprenants dans la cohorte</p>
            </article>
            <article class="rounded-xl border border-[#d5e6df] bg-white p-4 dark:border-[#1b332b] dark:bg-[#0b1713] sm:p-5">
                <p class="text-sm font-medium text-[#60766e] dark:text-[#a5b7b0]">{{ __('Progression moyenne') }}</p>
                <p class="mt-2 text-3xl font-semibold tabular-nums tracking-tight">{{ number_format((float) $summary->average_progress, 0, ',', ' ') }} <span class="text-lg text-[#778a83]">%</span></p>
                <p class="mt-1 text-xs text-[#778a83] dark:text-[#8fa49b]">{{ __('Modules actifs terminés par inscription') }}</p>
            </article>
            <article class="rounded-xl border border-amber-200 bg-amber-50/70 p-4 dark:border-amber-900/50 dark:bg-amber-950/20 sm:p-5">
                <p class="text-sm font-medium text-amber-900 dark:text-amber-200">{{ __('À relancer') }}</p>
                <p class="mt-2 text-3xl font-semibold tabular-nums tracking-tight text-amber-950 dark:text-amber-100">{{ number_format((int) $summary->at_risk_count, 0, ',', ' ') }}</p>
                <p class="mt-1 text-xs text-amber-800/80 dark:text-amber-200/75">Aucune activité depuis {{ $inactiveDays }} jours ou plus</p>
            </article>
            <article class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-4 dark:border-emerald-900/50 dark:bg-emerald-950/20 sm:p-5">
                <p class="text-sm font-medium text-emerald-900 dark:text-emerald-200">{{ __('Remises à examiner') }}</p>
                <p class="mt-2 text-3xl font-semibold tabular-nums tracking-tight text-emerald-950 dark:text-emerald-100">{{ number_format((int) $summary->pending_review_count, 0, ',', ' ') }}</p>
                <p class="mt-1 text-xs text-emerald-800/80 dark:text-emerald-200/75">{{ __('Travaux transmis par la cohorte') }}</p>
            </article>
        </section>

        <section class="rounded-xl border border-[#d5e6df] bg-white p-4 dark:border-[#1b332b] dark:bg-[#0b1713] sm:p-5" aria-label="{{ __('Filtres des apprenants') }}">
            <div class="grid gap-3 md:grid-cols-[minmax(0,1fr)_minmax(16rem,0.55fr)_auto] md:items-center">
                <label class="relative block">
                    <span class="sr-only">{{ __('Rechercher un apprenant') }}</span>
                    <flux:icon.magnifying-glass class="pointer-events-none absolute start-3 top-1/2 size-4 -translate-y-1/2 text-[#82968e]" />
                    <input type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('Nom ou adresse e-mail…') }}" class="min-h-11 w-full rounded-lg border border-[#cfe3dc] bg-white ps-10 pe-3 text-sm text-[#10211c] placeholder:text-[#82968e] focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20 dark:border-[#29463c] dark:bg-[#07110e] dark:text-[#e8f2ef] dark:placeholder:text-[#82968e]" autocomplete="off">
                </label>
                <label class="block">
                    <span class="sr-only">{{ __('Filtrer par formation') }}</span>
                    <select wire:model.live="formationFilter" class="min-h-11 w-full rounded-lg border border-[#cfe3dc] bg-white px-3 text-sm text-[#10211c] focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20 dark:border-[#29463c] dark:bg-[#07110e] dark:text-[#e8f2ef]">
                        <option value="all">{{ __('Toutes les formations') }}</option>
                        @foreach ($formations as $formation)
                            <option value="{{ $formation->getKey() }}">{{ $formation->title }}</option>
                        @endforeach
                    </select>
                </label>
                @if ($search !== '' || $formationFilter !== 'all')
                    <button type="button" wire:click="clearFilters" class="min-h-11 rounded-lg px-3 text-sm font-semibold text-[#60766e] underline decoration-[#a8bdb4] underline-offset-4 hover:text-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:text-[#a5b7b0] dark:hover:text-emerald-300">{{ __('Effacer les filtres') }}</button>
                @endif
            </div>
        </section>

        <section aria-label="{{ __('Liste des apprenants') }}" class="space-y-3">
            @forelse ($registrations as $registration)
                @php
                    $activeModules = (int) $registration->active_modules_count;
                    $completedModules = (int) $registration->completed_modules_count;
                    $progressPercent = $activeModules > 0 ? min(100, (int) round(($completedModules / $activeModules) * 100)) : 0;
                    $lastAccess = $registration->last_accessed_at ? \Illuminate\Support\Carbon::parse($registration->last_accessed_at) : null;
                    $inactiveSince = now()->subDays($inactiveDays);
                    $needsFollowUp = $completedModules < $activeModules
                        && ($lastAccess ? $lastAccess->lt($inactiveSince) : $registration->created_at->lt($inactiveSince));
                    $learnerStatus = $activeModules > 0 && $completedModules >= $activeModules
                        ? 'Modules terminés'
                        : ($needsFollowUp ? 'À relancer' : ($lastAccess ? 'En progression' : 'À démarrer'));
                @endphp
                <article wire:key="trainer-learner-{{ $registration->getKey() }}" class="rounded-xl border border-[#d5e6df] bg-white p-4 dark:border-[#1b332b] dark:bg-[#0b1713] sm:p-5">
                    <div class="flex flex-col gap-5 xl:flex-row xl:items-center xl:justify-between">
                        <div class="flex min-w-0 items-start gap-3 sm:gap-4 xl:w-[35%]">
                            <x-user-avatar :user="$registration->user" size="size-11" shape="rounded-xl" class="ring-1 ring-[#d5e6df] dark:ring-[#29463c]" />
                            <div class="min-w-0">
                                <h2 class="truncate font-semibold text-[#10211c] dark:text-white">{{ $registration->user->name }}</h2>
                                <p class="truncate text-sm text-[#60766e] dark:text-[#a5b7b0]">{{ $registration->user->email }}</p>
                                <p class="mt-1 truncate text-xs text-[#778a83] dark:text-[#8fa49b]">{{ $registration->formation->title }}</p>
                            </div>
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-3 text-sm">
                                <span class="font-medium text-[#38564b] dark:text-[#c2d3cc]">{{ __('Progression du parcours') }}</span>
                                <span class="shrink-0 font-semibold tabular-nums text-[#10211c] dark:text-white">{{ $completedModules }} / {{ $activeModules }} modules · {{ $progressPercent }}%</span>
                            </div>
                            <div class="mt-2 h-2 overflow-hidden rounded-full bg-[#e5efeb] dark:bg-[#172a23]" role="progressbar" aria-label="Progression de {{ $registration->user->name }} dans {{ $registration->formation->title }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $progressPercent }}">
                                <div class="h-full rounded-full bg-emerald-600 transition-[width] duration-300 dark:bg-emerald-400" style="width: {{ $progressPercent }}%"></div>
                            </div>
                            <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-[#778a83] dark:text-[#8fa49b]">
                                <span>{{ $lastAccess ? 'Dernière consultation · '.$lastAccess->diffForHumans() : 'Aucun module consulté' }}</span>
                                <span class="rounded-full px-2 py-1 font-semibold {{ $needsFollowUp ? 'bg-amber-100 text-amber-900 dark:bg-amber-950/50 dark:text-amber-200' : 'bg-[#edf5f1] text-[#466257] dark:bg-[#14251f] dark:text-[#bfd2ca]' }}">{{ $learnerStatus }}</span>
                                @if ((int) $registration->pending_reviews_count > 0)
                                    <span class="rounded-full bg-emerald-100 px-2 py-1 font-semibold text-emerald-900 dark:bg-emerald-950/50 dark:text-emerald-200">{{ (int) $registration->pending_reviews_count }} remise(s) à examiner</span>
                                @endif
                            </div>
                        </div>

                        <div class="flex min-w-0 flex-wrap items-center gap-2 xl:justify-end">
                            <a href="{{ route('trainer.submissions.reviewed', ['q' => $registration->user->email]) }}" wire:navigate class="inline-flex min-h-10 flex-1 items-center justify-center gap-2 rounded-lg border border-[#c8ddd4] px-3 py-2 text-sm font-semibold text-[#24433a] transition-colors hover:border-emerald-500 hover:text-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:border-[#29463c] dark:text-[#d7e6e0] dark:hover:text-emerald-300 sm:flex-none">
                                <flux:icon.arrow-top-right-on-square class="size-4" /> {{ __('Voir les remises') }}
                            </a>
                        </div>
                    </div>
                </article>
            @empty
                <div class="rounded-xl border border-dashed border-[#c8ddd4] bg-white px-5 py-14 text-center dark:border-[#29463c] dark:bg-[#0b1713]">
                    <flux:icon.user-group class="mx-auto size-9 text-[#82968e]" />
                    <h2 class="mt-3 text-lg font-semibold text-[#10211c] dark:text-white">{{ __('Aucun apprenant dans ce filtre') }}</h2>
                    <p class="mt-1 text-sm text-[#60766e] dark:text-[#a5b7b0]">{{ __('Les inscriptions actives de vos formations apparaîtront ici.') }}</p>
                </div>
            @endforelse
        </section>

        @if ($registrations->hasPages())
            <nav aria-label="{{ __('Pagination des apprenants') }}">{{ $registrations->links() }}</nav>
        @endif
    </div>
</flux:main>
