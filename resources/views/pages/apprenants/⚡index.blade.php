<?php

use App\Models\FormationRegistration;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::main')] #[Title('Communauté des apprenants')] class extends Component
{
    public function rendering(View $view): void
    {
        $view->layoutData([
            'seoDescription' => __('Découvrez les apprenants qui ont choisi de partager leur parcours et leurs formations professionnelles.'),
            'seoType' => 'website',
        ]);
    }

    #[Computed]
    public function learners(): LengthAwarePaginator
    {
        $activeRegistrations = static function (Builder|HasMany $query): void {
            $query
                ->withActiveAccess()
                ->whereHas('formation', fn (Builder $formationQuery): Builder => $formationQuery->published())
                ->with('formation:id,title,slug');
        };

        return User::query()
            ->where('public_learning_profile', true)
            ->where('is_active', true)
            ->whereNotNull('email_verified_at')
            ->with('media')
            ->withWhereHas('formationRegistrations', $activeRegistrations)
            ->with(['pinnedProjects' => static function (BelongsToMany $projects): void {
                $projects
                    ->active()
                    ->with('media')
                    ->withCount('stars');
            }])
            ->orderBy('name')
            ->paginate(12);
    }
}; ?>

<main class="min-h-screen bg-white text-zinc-800 dark:bg-zinc-950 dark:text-zinc-200">
    <section class="relative isolate overflow-hidden border-b border-emerald-950/10 bg-slate-50 dark:border-zinc-800 dark:bg-zinc-950">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
            <div class="absolute -right-48 -top-64 size-[42rem] rounded-full border-[5rem] border-emerald-500/[0.06] sm:-right-36 sm:-top-72"></div>
            <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_15%_30%,rgba(16,185,129,.09),transparent_46%)] dark:bg-[radial-gradient(ellipse_at_15%_30%,rgba(16,185,129,.12),transparent_46%)]"></div>
            <div class="absolute inset-0 opacity-[0.035] [background-image:linear-gradient(rgba(15,23,42,.45)_1px,transparent_1px),linear-gradient(90deg,rgba(15,23,42,.45)_1px,transparent_1px)] [background-size:48px_48px] [mask-image:linear-gradient(to_right,black,transparent_80%)] dark:opacity-[0.08]"></div>
        </div>

        <div class="relative z-10 mx-auto max-w-7xl px-5 py-16 sm:px-8 sm:py-20 lg:px-8 lg:py-24">
            <div class="grid items-center gap-8 lg:grid-cols-12 lg:gap-8">
                <div class="max-w-3xl lg:col-span-7">
                    <a href="{{ route('formations.index') }}" wire:navigate class="mb-5 inline-flex items-center gap-2 text-sm font-medium text-emerald-800 transition-colors hover:text-emerald-950 dark:text-emerald-300 dark:hover:text-white">
                        <flux:icon.arrow-left class="size-4" /> {{ __('Retour aux formations') }}
                    </a>
                    <p class="mb-3 text-xs font-semibold uppercase tracking-[0.16em] text-emerald-800 dark:text-emerald-300">{{ __('Communauté d’apprentissage') }}</p>
                    <h1 class="max-w-3xl text-pretty text-3xl font-semibold leading-[1.12] tracking-tight text-zinc-950 sm:text-4xl lg:text-[3.25rem] dark:text-white">{{ __('Des parcours réels, des compétences qui avancent.') }}</h1>
                    <p class="mt-4 max-w-2xl text-base leading-7 text-zinc-600 sm:text-lg sm:leading-8 dark:text-zinc-300">{{ __('Rencontrez les apprenants qui ont choisi de rendre leur parcours visible et découvrez les formations qu’ils suivent.') }}</p>

                    <div class="mt-7 flex flex-wrap items-center gap-x-6 gap-y-4">
                        <a href="{{ route('profile.edit') }}" wire:navigate class="group inline-flex min-h-11 items-center gap-2 rounded-lg bg-emerald-700 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:bg-emerald-500 dark:text-zinc-950 dark:hover:bg-emerald-400">
                            {{ __('Partager mon parcours') }} <flux:icon.arrow-right class="size-4 transition-transform group-hover:translate-x-0.5" />
                        </a>
                        <div class="border-l-2 border-emerald-400 pl-3.5">
                            <p class="text-xl font-semibold tabular-nums tracking-tight text-zinc-950 dark:text-white">{{ number_format($this->learners->total(), 0, ',', ' ') }}</p>
                            <p class="mt-0.5 text-xs font-medium text-zinc-500 dark:text-zinc-400">{{ __('Profils publics partagés') }}</p>
                        </div>
                    </div>
                </div>

                <x-editorial-hero-art class="lg:col-span-5">
                    <flux:icon.user-group class="size-9" />
                </x-editorial-hero-art>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-5 py-12 sm:px-8 lg:px-12 lg:py-16" aria-label="{{ __('Profils des apprenants') }}">
        @if ($this->learners->isEmpty())
            <div class="rounded-3xl border border-dashed border-zinc-300 bg-zinc-50 px-6 py-16 text-center dark:border-zinc-800 dark:bg-zinc-900/50">
                <flux:icon.user-group class="mx-auto size-10 text-zinc-400" />
                <h2 class="mt-4 text-xl font-semibold text-zinc-950 dark:text-white">{{ __('La communauté se construit') }}</h2>
                <p class="mx-auto mt-2 max-w-lg text-sm leading-6 text-zinc-600 dark:text-zinc-400">{{ __('Les apprenants qui activent le partage de leur profil apparaîtront ici avec leurs formations approuvées.') }}</p>
            </div>
        @else
            <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($this->learners as $learner)
                    @php($registrations = $learner->formationRegistrations->filter(fn ($registration) => $registration->formation))
                    <article wire:key="public-learner-{{ $learner->getKey() }}" class="flex h-full flex-col rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900/60 sm:p-6">
                        <div class="flex items-center gap-4">
                            <x-user-avatar :user="$learner" size="size-14" shape="rounded-2xl" class="ring-1 ring-zinc-200 dark:ring-zinc-700" />
                            <div class="min-w-0">
                                <h2 class="truncate text-lg font-semibold text-zinc-950 dark:text-white"><a class="rounded-sm underline-offset-4 hover:text-emerald-700 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:hover:text-emerald-300 dark:focus-visible:ring-emerald-400" href="{{ route('learners.show', $learner) }}" wire:navigate>{{ $learner->name }}</a></h2>
                                <p class="mt-0.5 text-sm text-zinc-500 dark:text-zinc-400">{{ $registrations->count() > 1 ? __('Apprenant · :count formations', ['count' => $registrations->count()]) : __('Apprenant') }}</p>
                            </div>
                        </div>
                        <div class="mt-5 border-t border-zinc-200 pt-4 dark:border-zinc-800">
                            <h3 class="text-xs font-semibold uppercase tracking-[0.14em] text-zinc-500 dark:text-zinc-400">{{ __('Formations suivies') }}</h3>
                            <ul class="mt-3 space-y-2.5">
                                @foreach ($registrations as $registration)
                                    <li wire:key="learner-{{ $learner->getKey() }}-formation-{{ $registration->getKey() }}">
                                        <a href="{{ route('formations.show', $registration->formation) }}" wire:navigate class="group flex items-start gap-2.5 text-sm font-medium leading-5 text-zinc-700 hover:text-emerald-700 dark:text-zinc-300 dark:hover:text-emerald-300">
                                            <flux:icon.academic-cap class="mt-0.5 size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                            <span class="group-hover:underline group-hover:underline-offset-4">{{ $registration->formation->localized('title') }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                        @if ($learner->pinnedProjects->isNotEmpty())
                            <div class="mt-5 border-t border-zinc-200 pt-4 dark:border-zinc-800">
                                <h3 class="text-xs font-semibold uppercase tracking-[0.14em] text-zinc-500 dark:text-zinc-400">{{ __('Projets épinglés') }}</h3>
                                <ul class="mt-3 space-y-2.5">
                                    @foreach ($learner->pinnedProjects as $project)
                                        <li wire:key="learner-{{ $learner->getKey() }}-project-{{ $project->getKey() }}">
                                            <a href="{{ route('projects.show', $project) }}" wire:navigate class="group flex items-center gap-2.5 text-sm font-medium leading-5 text-zinc-700 hover:text-emerald-700 dark:text-zinc-300 dark:hover:text-emerald-300">
                                                <flux:icon.bookmark class="size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                                <span class="min-w-0 flex-1 truncate group-hover:underline group-hover:underline-offset-4">{{ $project->localized('title') }}</span>
                                                <span class="inline-flex shrink-0 items-center gap-1 text-xs text-amber-700 dark:text-amber-300"><flux:icon.star class="size-3.5 fill-current" />{{ number_format((int) $project->stars_count) }}</span>
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        <a href="{{ route('learners.show', $learner) }}" wire:navigate class="mt-auto inline-flex min-h-10 items-center gap-2 self-start pt-5 text-sm font-semibold text-emerald-800 underline-offset-4 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:text-emerald-300 dark:focus-visible:ring-emerald-400">
                            {{ __('Voir le profil public') }} <flux:icon.arrow-right class="size-4" />
                        </a>
                    </article>
                @endforeach
            </div>

            <div class="mt-8">{{ $this->learners->links() }}</div>
        @endif
    </section>
</main>
