<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\InteractsWithDashboardFilters;
use App\Models\Contact;
use App\Models\Formation;
use App\Models\FormationCertificate;
use App\Models\FormationModulePurchase;
use App\Models\FormationRegistration;
use App\Models\Newsletter;
use App\Models\User;
use App\Models\UserAssessmentAttempt;
use App\Models\UserProjectSubmission;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Number;

class PlatformOverviewStatsWidget extends StatsOverviewWidget
{
    use InteractsWithDashboardFilters;

    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected function getStats(): array
    {
        $usersCount = $this->applyDateRange(User::query())->count();
        $learnersCount = User::query()
            ->whereHas('formationRegistrations')
            ->count();
        $trainersCount = User::query()
            ->whereHas('roles', fn ($query) => $query->whereIn('name', ['super_admin', 'admin', 'Manager', 'trainer', 'formateur']))
            ->count();
        $formationsCount = Formation::query()->where('is_active', true)->count();

        $pendingRegistrationsCount = $this->applyDateRange(
            FormationRegistration::query()->whereIn('status', [
                FormationRegistration::STATUS_PENDING,
                FormationRegistration::STATUS_WAITLISTED,
            ]),
        )->count();

        $revenueQuery = $this->applyDateRange(
            FormationRegistration::query()->where('payment_status', FormationRegistration::PAYMENT_PAID),
        );
        $paymentStatus = $this->paymentStatusFilter();
        if ($paymentStatus !== null && $paymentStatus !== FormationRegistration::PAYMENT_PAID) {
            $revenueQuery->whereRaw('1 = 0');
        }

        $revenueByCurrency = $revenueQuery
            ->selectRaw('currency, SUM(amount) as total')
            ->groupBy('currency')
            ->get()
            ->map(fn ($row): string => Number::currency((float) $row->total, $row->currency ?: 'USD'))
            ->implode(' · ');

        $pendingSubmissionsCount = $this->applyDateRange(
            UserProjectSubmission::query()->where('status', UserProjectSubmission::STATUS_SUBMITTED),
            'submitted_at',
        )->count();

        $pendingAssessmentsCount = $this->applyDateRange(
            UserAssessmentAttempt::query()->where('status', 'completed'),
            'completed_at',
        )->count();

        $openContactsCount = $this->applyDateRange(
            Contact::query()->whereIn('status', [Contact::STATUS_EN_ATTENTE, Contact::STATUS_LU]),
        )->count();

        $pendingModulePurchasesCount = $this->applyDateRange(
            FormationModulePurchase::query()->where('status', FormationModulePurchase::STATUS_PENDING),
        )->count();

        $newsletterSubscribersCount = Newsletter::query()->where('is_active', true)->count();

        $publishedCertificatesCount = $this->applyDateRange(
            FormationCertificate::query()
                ->whereNotNull('published_at')
                ->whereNull('revoked_at'),
            'published_at',
        )->count();

        return [
            Stat::make('Comptes utilisateurs', $usersCount)
                ->description(__('Nouveaux comptes sur la période'))
                ->color('primary'),
            Stat::make('Apprenants', $learnersCount)
                ->description(__('Comptes avec un parcours apprenant'))
                ->color('info'),
            Stat::make('Formateurs', $trainersCount)
                ->description(__('Comptes avec un espace formateur'))
                ->color('info'),
            Stat::make('Formations actives', $formationsCount)
                ->description(__('Formations disponibles dans la plateforme'))
                ->color('success'),
            Stat::make('Inscriptions à traiter', $pendingRegistrationsCount)
                ->description(__('Demandes et listes d’attente'))
                ->color('warning'),
            Stat::make('Paiements encaissés', $revenueByCurrency ?: Number::currency(0, 'USD'))
                ->description(__('Total confirmé, regroupé par devise'))
                ->color('success'),
            Stat::make('Projets à corriger', $pendingSubmissionsCount)
                ->description(__('Soumissions en attente de retour'))
                ->color('warning'),
            Stat::make('Évaluations à noter', $pendingAssessmentsCount)
                ->description(__('Tentatives terminées à noter'))
                ->color('warning'),
            Stat::make('Messages ouverts', $openContactsCount)
                ->description(__('Demandes de contact ouvertes'))
                ->color('info'),
            Stat::make('Achats de modules', $pendingModulePurchasesCount)
                ->description(__('En attente de validation'))
                ->color('warning'),
            Stat::make('Abonnés newsletter', $newsletterSubscribersCount)
                ->description(__('Contacts actifs de la newsletter'))
                ->color('primary'),
            Stat::make('Certificats publiés', $publishedCertificatesCount)
                ->description(__('Certificats accessibles aux apprenants'))
                ->color('success'),
        ];
    }

    protected function getColumns(): int|array
    {
        return [
            'default' => 1,
            'sm' => 2,
            'xl' => 4,
        ];
    }
}
