<?php

use App\Models\FormationRegistration;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::main')] class extends Component {
    /** @return Collection<int, array<string, mixed>> */
    #[Computed]
    public function trainers(): Collection
    {
        return User::query()
            ->publicTrainer()
            ->select([
                'id',
                'name',
                'first_name',
                'last_name',
                'professional_title',
                'bio',
                'social_links',
                'trainer_domains',
                'trainer_skills',
                'created_at',
            ])
            ->with([
                'media',
                'formations' => static fn ($query) => $query
                    ->published()
                    ->with('category')
                    ->withCount([
                        'modules as active_modules_count' => static fn ($moduleQuery) => $moduleQuery->where('is_active', true),
                        'registrations as approved_registrations_count' => static fn ($regQuery) => $regQuery->where('status', FormationRegistration::STATUS_APPROVED),
                    ])
                    ->orderByDesc('views_count')
                    ->orderByDesc('published_at'),
            ])
            ->withCount([
                'formations as published_formations_count' => static fn ($query) => $query->published(),
                'posts as published_posts_count' => static fn ($query) => $query->published(),
            ])
            ->orderBy('name')
            ->get()
            ->map(static function (User $trainer): array {
                $profile = $trainer->publicTrainerProfileData();
                $formations = $trainer->formations;
                $derivedDomains = $formations
                    ->map(static fn ($formation): ?string => $formation->category?->name)
                    ->filter()
                    ->countBy()
                    ->sortDesc()
                    ->keys()
                    ->take(5)
                    ->values()
                    ->all();

                $hasExplicitDomains = $profile['domains'] !== [];

                return [
                    'id' => (string) $trainer->getKey(),
                    ...$profile,
                    'display_domains' => $hasExplicitDomains ? $profile['domains'] : $derivedDomains,
                    'domains_are_derived' => ! $hasExplicitDomains && $derivedDomains !== [],
                    'stats' => [
                        'formations' => (int) ($trainer->published_formations_count ?? $formations->count()),
                        'modules' => (int) $formations->sum('active_modules_count'),
                        'posts' => (int) ($trainer->published_posts_count ?? 0),
                        'learners' => (int) $formations->sum('approved_registrations_count'),
                        'views' => (int) $formations->sum('views_count'),
                    ],
                    'preview_formations' => $formations
                        ->take(2)
                        ->map(static fn ($formation): array => [
                            'title' => (string) $formation->title,
                            'url' => route('formations.show', $formation->slug),
                        ])
                        ->values()
                        ->all(),
                    'created_year' => $trainer->created_at?->year,
                    'profile_url' => route('formateurs.show', $trainer->getKey()),
                ];
            });
    }

    public function rendering(View $view): void
    {
        $view->title(__('Nos formateurs'));
        $view->layoutData([
            'seoDescription' => __('Découvrez les formateurs GauDev, leurs domaines d’expertise, leurs compétences et leur approche pédagogique.'),
            'seoType' => 'website',
            'seoUrl' => route('formateurs.index'),
        ]);
    }

    /** @return array{trainers: Collection<int, array<string, mixed>>} */
    public function with(): array
    {
        return ['trainers' => $this->trainers];
    }
};
?>

<div>
    <x-formateurs :trainers="$trainers" />
</div>