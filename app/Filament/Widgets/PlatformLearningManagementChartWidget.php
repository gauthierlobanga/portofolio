<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\InteractsWithDashboardFilters;
use App\Models\FormationCertificate;
use App\Models\FormationRegistration;
use App\Models\UserAssessmentAttempt;
use App\Models\UserProjectSubmission;
use Filament\Widgets\ChartWidget;

class PlatformLearningManagementChartWidget extends ChartWidget
{
    use InteractsWithDashboardFilters;

    protected ?string $heading = 'Activité pédagogique';

    protected static ?int $sort = 11;

    protected function getData(): array
    {
        $registrations = $this->applyDateRange(FormationRegistration::query())->count();
        $submissions = $this->applyDateRange(UserProjectSubmission::query(), 'submitted_at')->count();
        $assessments = $this->applyDateRange(UserAssessmentAttempt::query(), 'completed_at')->count();
        $certificates = $this->applyDateRange(
            FormationCertificate::query()->whereNotNull('published_at')->whereNull('revoked_at'),
            'published_at',
        )->count();

        return [
            'datasets' => [
                [
                    'label' => __('Volume'),
                    'data' => [$registrations, $submissions, $assessments, $certificates],
                    'backgroundColor' => ['#3b82f6', '#f59e0b', '#8b5cf6', '#10b981'],
                    'borderRadius' => 6,
                ],
            ],
            'labels' => [
                __('Inscriptions'),
                __('Projets soumis'),
                __('Évaluations'),
                __('Certificats'),
            ],
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
