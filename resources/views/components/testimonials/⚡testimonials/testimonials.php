<?php

use App\Models\Formation;
use App\Models\FormationCertificate;
use App\Models\Project;
use App\Models\Testimonial;
use App\Settings\AboutSettings;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    #[Computed]
    public function testimonials(): Collection
    {
        return Testimonial::query()
            ->active()
            ->ordered()
            ->get();
    }

    /**
     * @return array<int, array{id: string, name: string, initials: string, photoUrl: ?string, role: string, company: string, type: ?string, quote: string, rating: ?float, impactMetric: string, videoUrl: ?string}>
     */
    #[Computed]
    public function testimonialItems(): array
    {
        return $this->testimonials
            ->map(function (Testimonial $testimonial): array {
                $nameParts = preg_split('/\s+/u', trim($testimonial->name)) ?: [];
                $initials = collect($nameParts)
                    ->take(2)
                    ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
                    ->implode('');

                return [
                    'id' => (string) $testimonial->getKey(),
                    'name' => $testimonial->name,
                    'initials' => $initials,
                    'photoUrl' => $testimonial->photo_url,
                    'role' => $testimonial->localizedPlainText('role'),
                    'company' => (string) $testimonial->company,
                    'type' => filled($testimonial->type) ? $testimonial->type : null,
                    'quote' => (string) Str::of((string) $testimonial->localized('content'))->sanitizeHtml(),
                    'rating' => is_numeric($testimonial->rating) ? (float) $testimonial->rating : null,
                    'impactMetric' => $testimonial->localizedPlainText('impact_metric'),
                    'videoUrl' => $testimonial->safeVideoUrl(),
                ];
            })
            ->all();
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
