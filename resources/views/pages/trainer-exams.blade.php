<?php

use App\Actions\Formations\AutoGradeAssessmentAttempt;
use App\Models\Formation;
use App\Models\User;
use App\Support\SearchTerm;
use App\Models\UserAssessmentAttempt;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Examens finaux & auto-correction')] #[Layout('layouts::app.sidebar')] class extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'statut', except: 'all')]
    public string $statusFilter = 'all';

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

    public function updatedSearch(string $value): void
    {
        $this->search = SearchTerm::normalize($value);
    }

    public function setStatusFilter(string $status): void
    {
        $this->statusFilter = in_array($status, ['all', 'completed', 'graded', 'passed'], true) ? $status : 'all';
        $this->resetPage();
    }

    public function updatedFormationFilter(): void
    {
        if ($this->formationFilter !== 'all') {
            abort_unless($this->availableFormationsQuery()->whereKey($this->formationFilter)->exists(), 404);
        }

        $this->resetPage();
    }

    public function autoGrade(string $attemptId): void
    {
        $attempt = $this->scopedAttemptsQuery()->findOrFail($attemptId);

        app(AutoGradeAssessmentAttempt::class)->execute($attempt);

        Flux::toast(
            heading: __('Auto-correction exécutée'),
            text: __('Les réponses QCM, textuelles attendues et de code ont été recalculées.'),
            variant: 'success',
        );
    }

    /** @return array<string, mixed> */
    public function with(): array
    {
        $baseQuery = $this->scopedAttemptsQuery()->whereIn('status', ['completed', 'graded']);

        $stats = [
            'total' => (clone $baseQuery)->count(),
            'pending_review' => (clone $baseQuery)->where('status', 'completed')->count(),
            'passed' => (clone $baseQuery)->where('status', 'graded')->where('passed', true)->count(),
            'average_score' => round((float) ((clone $baseQuery)->whereNotNull('score')->avg('score') ?? 0), 1),
        ];

        $attemptsQuery = (clone $baseQuery)
            ->with([
                'user.media',
                'assessment.formation:id,title,slug',
                'answers:id,user_assessment_attempt_id,assessment_question_id,is_correct,points_awarded',
            ]);

        if ($this->statusFilter === 'completed') {
            $attemptsQuery->where('status', 'completed');
        } elseif ($this->statusFilter === 'graded') {
            $attemptsQuery->where('status', 'graded');
        } elseif ($this->statusFilter === 'passed') {
            $attemptsQuery->where('status', 'graded')->where('passed', true);
        }

        $search = SearchTerm::normalize($this->search);
        if ($search !== '') {
            $attemptsQuery->where(function (Builder $query) use ($search): void {
                $query->whereHas('user', fn (Builder $u): Builder => SearchTerm::whereLike($u, ['name', 'email'], $search))
                    ->orWhereHas('assessment', fn (Builder $a): Builder => SearchTerm::whereLike($a, 'title', $search));
            });
        }

        return [
            'stats' => $stats,
            'attempts' => $attemptsQuery->latest('completed_at')->latest('updated_at')->paginate(12),
            'formations' => $this->availableFormationsQuery()->orderBy('title')->get(['id', 'title']),
        ];
    }

    private function availableFormationsQuery(): Builder
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        $isAdmin = $user->hasAnyRole(['super_admin', 'admin', 'Manager']);

        return Formation::query()
            ->when(! $isAdmin, fn (Builder $query): Builder => $query->where('user_id', $user->getKey()));
    }

    private function scopedAttemptsQuery(): Builder
    {
        $formationIds = $this->availableFormationsQuery()->pluck('id');

        return UserAssessmentAttempt::query()
            ->whereHas('assessment', function (Builder $query) use ($formationIds): void {
                $query->where('type', 'exam')
                    ->whereIn('formation_id', $formationIds);

                if ($this->formationFilter !== 'all') {
                    $query->where('formation_id', $this->formationFilter);
                }
            });
    }
};
?>

<flux:main data-no-global-animations class="min-h-dvh bg-[#f4faf8] px-4 py-7 text-[#0b1a16] dark:bg-[#050d0b] dark:text-[#e8f2ef] sm:px-6 lg:px-8 lg:py-10">
    <div class="mx-auto w-full max-w-[90rem] space-y-6">
        <nav class="flex flex-wrap items-center gap-2 text-sm text-[#71877f] dark:text-[#8aa39c]" aria-label="{{ __('Fil d’Ariane') }}">
            <a href="{{ route('dashboard') }}" wire:navigate class="hover:text-emerald-700 dark:hover:text-emerald-300">{{ __('Espace formateur') }}</a>
            <flux:icon.chevron-right class="size-4" />
            <span aria-current="page" class="text-[#0b1a16] dark:text-[#e8f2ef]">{{ __('Examens finaux') }}</span>
        </nav>

        <header class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-emerald-800 dark:text-emerald-300">{{ __('Correction automatique & validation') }}</p>
                <h1 class="mt-2 text-3xl font-semibold tracking-tight sm:text-4xl">{{ __('Examens finaux des apprenants') }}</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-[#587068] dark:text-[#a6b9b1]">{{ __('Consultez les scores auto-corrigés, finalisez les réponses ouvertes et déclenchez la délivrance des certificats.') }}</p>
            </div>
            <a href="{{ route('trainer.learners') }}" wire:navigate class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-[#cfe3dc] bg-white px-4 text-sm font-semibold hover:border-emerald-500 dark:border-[#1a332c] dark:bg-[#0c1815]">
                <flux:icon.user-group class="size-4" /> {{ __('Suivi des apprenants') }}
            </a>
        </header>

        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="{{ __('Statistiques des examens finaux') }}">
            @php
                $totalExams = max(1, (int) $stats['total']);
                $examCards = [
                    ['label' => __('Copies soumises'), 'value' => $stats['total'], 'badge' => '100% '.__('soumises'), 'icon' => 'document-check', 'tone' => 'emerald', 'series' => [0, max(1, (int) $stats['total']), max(1, (int) $stats['total'])]],
                    ['label' => __('À finaliser'), 'value' => $stats['pending_review'], 'badge' => round(($stats['pending_review'] / $totalExams) * 100).'% '.__('en attente'), 'icon' => 'clock', 'tone' => 'amber', 'series' => [0, max(1, (int) $stats['pending_review']), max(0, (int) $stats['pending_review'])]],
                    ['label' => __('Examens réussis'), 'value' => $stats['passed'], 'badge' => round(($stats['passed'] / $totalExams) * 100).'% '.__('réussite'), 'icon' => 'trophy', 'tone' => 'blue', 'series' => [0, max(1, (int) round($stats['passed'] / 2)), max(1, (int) $stats['passed'])]],
                    ['label' => __('Moyenne des scores'), 'value' => number_format($stats['average_score'], 1, ',', ' ').' %', 'badge' => __('Moyenne cohorte'), 'icon' => 'chart-bar', 'tone' => 'purple', 'series' => [20, max(25, (int) round($stats['average_score'] * 0.7)), max(30, (int) $stats['average_score'])]],
                ];
            @endphp
            @foreach ($examCards as $kpi)
                <x-stat-card
                    :label="$kpi['label']"
                    :value="$kpi['value']"
                    :badge="$kpi['badge']"
                    :icon="$kpi['icon']"
                    :tone="$kpi['tone']"
                    :series="$kpi['series']"
                />
            @endforeach
        </section>

        <section class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-6">
            <div class="flex min-w-0 flex-col gap-3.5 border-b border-emerald-950/[0.06] pb-5 dark:border-white/[0.06] xl:flex-row xl:items-center xl:justify-between">
                <div class="flex flex-wrap items-center gap-1.5 sm:flex-nowrap" role="tablist" aria-label="{{ __('Filtrer par statut d’examen') }}">
                    @foreach ([
                        'all' => ['label' => __('Tous'), 'icon' => 'squares-2x2'],
                        'completed' => ['label' => __('À finaliser'), 'icon' => 'clock'],
                        'graded' => ['label' => __('Corrigés'), 'icon' => 'clipboard-document-check'],
                        'passed' => ['label' => __('Réussis'), 'icon' => 'trophy'],
                    ] as $key => $tabMeta)
                        <button type="button" role="tab" aria-selected="{{ $statusFilter === $key ? 'true' : 'false' }}" wire:click="setStatusFilter('{{ $key }}')"
                            @class([
                                'inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-xs border px-3 py-1.5 text-xs font-semibold transition',
                                'border-emerald-600/45 bg-emerald-500/15 text-emerald-800 dark:border-emerald-400/45 dark:bg-emerald-500/15 dark:text-emerald-300' => $statusFilter === $key,
                                'border-emerald-950/[0.08] bg-[#f8fbf9] text-[#587068] hover:border-emerald-600/35 hover:text-[#0b1a16] dark:border-white/[0.08] dark:bg-[#08120f] dark:text-[#a6b9b1] dark:hover:border-white/20 dark:hover:text-white' => $statusFilter !== $key,
                            ])>
                            <flux:icon :name="$tabMeta['icon']" class="size-3.5 shrink-0" aria-hidden="true" />
                            <span>{{ $tabMeta['label'] }}</span>
                        </button>
                    @endforeach
                </div>

                @php
                    $formationOptions = ['all' => __('Toutes mes formations')]
                        + $formations->mapWithKeys(static fn (Formation $formation): array => [(string) $formation->getKey() => $formation->localized('title')])->all();
                @endphp

                <div class="grid min-w-0 gap-2.5 sm:grid-cols-[minmax(13rem,17.5rem)_minmax(11rem,15rem)]">
                    <x-listbox-select
                        wire:model.live="formationFilter"
                        :options="$formationOptions"
                        :placeholder="__('Toutes mes formations')"
                        searchable
                        aria-label="{{ __('Filtrer par formation') }}"
                    />
                    <div class="min-w-0">
                        <flux:input wire:model.live.debounce.250ms="search" icon="magnifying-glass" :placeholder="__('Apprenant ou examen…')" />
                    </div>
                </div>
            </div>

            <div class="mt-5 space-y-3">
                @forelse ($attempts as $attempt)
                    @php
                        $autoCount = $attempt->answers->whereNotNull('is_correct')->count();
                        $totalAnswers = $attempt->answers->count();
                    @endphp
                    <article wire:key="trainer-exam-{{ $attempt->getKey() }}" class="flex flex-col justify-between gap-4 rounded-xs border border-emerald-950/[0.07] bg-[#f8fbf9] p-4 dark:border-white/[0.07] dark:bg-[#09120f] lg:flex-row lg:items-center">
                        <div class="flex min-w-0 items-center gap-3.5">
                            <x-user-avatar :user="$attempt->user" size="size-11" />
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="truncate font-semibold">{{ $attempt->user?->name ?? __('Apprenant') }}</h2>
                                    <flux:badge size="sm" color="{{ $attempt->status === 'graded' ? ($attempt->passed ? 'emerald' : 'rose') : 'amber' }}">
                                        {{ $attempt->status === 'graded' ? ($attempt->passed ? __('Réussi') : __('Non validé')) : __('En attente de finalisation') }}
                                    </flux:badge>
                                </div>
                                <p class="mt-1 truncate text-sm text-[#587068] dark:text-[#a6b9b1]">
                                    {{ $attempt->assessment?->formation?->title }} · <span class="font-medium text-[#0b1a16] dark:text-[#e8f2ef]">{{ $attempt->assessment?->title }}</span>
                                </p>
                                <p class="mt-1 text-xs text-[#71877f] dark:text-[#8aa39c]">
                                    {{ __('Auto-corrigé :') }} {{ $autoCount }}/{{ $totalAnswers }} réponse(s)
                                    @if ($attempt->completed_at)
                                        · {{ __('Soumis') }} {{ $attempt->completed_at->diffForHumans() }}
                                    @endif
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-3 shrink-0">
                            <span class="rounded-xl border border-[#cfe3dc] bg-white px-3.5 py-2 text-sm font-bold tabular-nums dark:border-[#1a332c] dark:bg-[#0c1815]">
                                {{ $attempt->score !== null ? number_format((float) $attempt->score, 1, ',', ' ').' %' : '—' }}
                            </span>
                            <flux:button type="button" size="sm" variant="outline" icon="sparkles" wire:click="autoGrade('{{ $attempt->getKey() }}')">
                                {{ __('Auto-corriger') }}
                            </flux:button>
                            <a href="{{ route('trainer.exams.review', $attempt) }}" wire:navigate
                                class="inline-flex min-h-9 items-center gap-1.5 rounded-lg bg-emerald-700 px-3.5 text-sm font-semibold text-white hover:bg-emerald-800 dark:bg-emerald-500 dark:text-zinc-950">
                                {{ __('Détail & correction') }} <flux:icon.arrow-right class="size-4" />
                            </a>
                        </div>
                    </article>
                @empty
                    <div class="rounded-xl border border-dashed border-[#b7d1c7] px-6 py-12 text-center text-sm text-[#587068] dark:border-[#1a332c] dark:text-[#8aa39c]">
                        {{ __('Aucun examen final soumis pour ces critères.') }}
                    </div>
                @endforelse
            </div>

            @if ($attempts->hasPages())
                <div class="mt-6">
                    {{ $attempts->links() }}
                </div>
            @endif
        </section>
    </div>
</flux:main>
