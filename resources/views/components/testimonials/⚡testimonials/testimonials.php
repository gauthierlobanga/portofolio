<?php

use App\Models\Formation;
use App\Models\FormationCertificate;
use App\Models\Project;
use App\Models\Testimonial;
use App\Settings\AboutSettings;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    #[Computed]
    public function testimonials()
    {
        return Testimonial::query()
            ->with('media')
            ->active()
            ->ordered()
            ->get();
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    #[Computed]
    public function impactMetrics(): array
    {
        $projectsCount = Project::active()->count();
        $formationsCount = Formation::published()->count();
        $certificatesCount = FormationCertificate::query()->whereNotNull('published_at')->whereNull('revoked_at')->count();
        $avgRating = Testimonial::query()->active()->whereNotNull('rating')->avg('rating');

        return [
            ['value' => (string) $projectsCount.'+', 'label' => __('Projets & études de cas livrés')],
            ['value' => (string) $formationsCount.'+', 'label' => __('Parcours certifiants actifs')],
            ['value' => (string) $certificatesCount, 'label' => __('Certificats délivrés')],
            ['value' => ($avgRating ? number_format((float) $avgRating, 1, ',', ' ') : '5,0').'/5', 'label' => __('Satisfaction client moyenne')],
        ];
    }

    #[Computed]
    public function about(): AboutSettings
    {
        return app(AboutSettings::class);
    }
};
