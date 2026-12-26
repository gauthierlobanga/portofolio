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
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Number;

class PlatformOverviewStatsWidget extends StatsOverviewWidget
{
    use InteractsWithDashboardFilters;

    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected function getStats(): array
    {
        $usersCount = $this->applyDateRange(User::query())->count();
        $usersTrend = $this->trendSeries($this->applyDateRange(User::query()), 'created_at', 'users');
        $learnersCount = User::query()
            ->whereHas('formationRegistrations')
            ->count();
        $trainersCount = User::query()
            ->whereHas('roles', fn ($query) => $query->whereIn('name', ['super_admin', 'admin', 'Manager', 'trainer', 'formateur']))
            ->count();
        $formationsCount = Formation::query()->where('is_active', true)->count();

        $pendingRegistrationStatuses = [
            FormationRegistration::STATUS_PENDING,
            FormationRegistration::STATUS_WAITLISTED,
        ];
        $pendingRegistrationsCount = $this->applyDateRange(
            FormationRegistration::query()->whereIn('status', $pendingRegistrationStatuses),
        )->count();
        $pendingRegistrationsTrend = $this->trendSeries(
            $this->applyDateRange(FormationRegistration::query()->whereIn('status', $pendingRegistrationStatuses)),
            'created_at',
            'pending-registrations',
        );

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

        $pendingSubmissionsQuery = UserProjectSubmission::query()->where('status', UserProjectSubmission::STATUS_SUBMITTED);
        $pendingSubmissionsCount = $this->applyDateRange(clone $pendingSubmissionsQuery, 'submitted_at')->count();
        $pendingSubmissionsTrend = $this->trendSeries(
            $this->applyDateRange(clone $pendingSubmissionsQuery, 'submitted_at'),
            'submitted_at',
            'pending-submissions',
        );

        $pendingAssessmentsQuery = UserAssessmentAttempt::query()->where('status', 'completed');
        $pendingAssessmentsCount = $this->applyDateRange(clone $pendingAssessmentsQuery, 'completed_at')->count();
        $pendingAssessmentsTrend = $this->trendSeries(
            $this->applyDateRange(clone $pendingAssessmentsQuery, 'completed_at'),
            'completed_at',
            'pending-assessments',
        );

        $openContactsQuery = Contact::query()->whereIn('status', [Contact::STATUS_EN_ATTENTE, Contact::STATUS_LU]);
        $openContactsCount = $this->applyDateRange(clone $openContactsQuery)->count();
        $openContactsTrend = $this->trendSeries($this->applyDateRange(clone $openContactsQuery), 'created_at', 'open-contacts');

        $pendingModulePurchasesQuery = FormationModulePurchase::query()->where('status', FormationModulePurchase::STATUS_PENDING);
        $pendingModulePurchasesCount = $this->applyDateRange(clone $pendingModulePurchasesQuery)->count();
        $pendingModulePurchasesTrend = $this->trendSeries(
            $this->applyDateRange(clone $pendingModulePurchasesQuery),
            'created_at',
            'pending-module-purchases',
        );

        $newsletterSubscribersCount = Newsletter::query()->where('is_active', true)->count();

        $publishedCertificatesQuery = FormationCertificate::query()
            ->whereNotNull('published_at')
            ->whereNull('revoked_at');
        $publishedCertificatesCount = $this->applyDateRange(clone $publishedCertificatesQuery, 'published_at')->count();
        $publishedCertificatesTrend = $this->trendSeries(
            $this->applyDateRange(clone $publishedCertificatesQuery, 'published_at'),
            'published_at',
            'published-certificates',
        );

        return [
            Stat::make('Comptes utilisateurs', $usersCount)
                ->description(__('Nouveaux comptes sur la période'))
                ->color('primary')
                ->icon(Heroicon::OutlinedUsers)
                ->chart($usersTrend),
            Stat::make('Apprenants', $learnersCount)
                ->description(__('Comptes avec un parcours apprenant'))
                ->color('info')
                ->icon(Heroicon::OutlinedAcademicCap),
            Stat::make('Formateurs', $trainersCount)
                ->description(__('Comptes avec un espace formateur'))
                ->color('info')
                ->icon(Heroicon::OutlinedUserGroup),
            Stat::make('Formations actives', $formationsCount)
                ->description(__('Formations disponibles dans la plateforme'))
                ->color('success')
                ->icon(Heroicon::OutlinedBookOpen),
            Stat::make('Inscriptions à traiter', $pendingRegistrationsCount)
                ->description(__('Demandes et listes d’attente'))
                ->color('warning')
                ->icon(Heroicon::OutlinedClipboardDocumentList)
                ->chart($pendingRegistrationsTrend),
            Stat::make('Paiements encaissés', $revenueByCurrency ?: Number::currency(0, 'USD'))
                ->description(__('Total confirmé, regroupé par devise'))
                ->color('success')
                ->icon(Heroicon::OutlinedBanknotes),
            Stat::make('Projets à corriger', $pendingSubmissionsCount)
                ->description(__('Soumissions en attente de retour'))
                ->color('warning')
                ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                ->chart($pendingSubmissionsTrend),
            Stat::make('Évaluations à noter', $pendingAssessmentsCount)
                ->description(__('Tentatives terminées à noter'))
                ->color('warning')
                ->icon(Heroicon::OutlinedCheckBadge)
                ->chart($pendingAssessmentsTrend),
            Stat::make('Messages ouverts', $openContactsCount)
                ->description(__('Demandes de contact ouvertes'))
                ->color('info')
                ->icon(Heroicon::OutlinedEnvelope)
                ->chart($openContactsTrend),
            Stat::make('Achats de modules', $pendingModulePurchasesCount)
                ->description(__('En attente de validation'))
                ->color('warning')
                ->icon(Heroicon::OutlinedShoppingBag)
                ->chart($pendingModulePurchasesTrend),
            Stat::make('Abonnés newsletter', $newsletterSubscribersCount)
                ->description(__('Contacts actifs de la newsletter'))
                ->color('primary')
                ->icon(Heroicon::OutlinedNewspaper),
            Stat::make('Certificats publiés', $publishedCertificatesCount)
                ->description(__('Certificats accessibles aux apprenants'))
                ->color('success')
                ->icon(Heroicon::OutlinedTrophy)
                ->chart($publishedCertificatesTrend),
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

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return list<float>
     */
    private function trendSeries(Builder $query, string $dateColumn, string $key): array
    {
        abort_unless(in_array($dateColumn, ['created_at', 'submitted_at', 'completed_at', 'published_at'], true), 500);

        $start = $this->startDate()?->toDateString() ?? 'any';
        $end = $this->endDate()?->toDateString() ?? 'any';
        $cacheKey = "admin-overview-stat-trend:{$key}:{$start}:{$end}";

        return Cache::remember($cacheKey, now()->addSeconds(60), function () use ($query, $dateColumn): array {
            return array_values($query
                ->whereNotNull($dateColumn)
                ->selectRaw("DATE({$dateColumn}) as trend_day, COUNT(*) as aggregate")
                ->groupBy('trend_day')
                ->orderByDesc('trend_day')
                ->limit(7)
                ->get()
                ->pluck('aggregate')
                ->reverse()
                ->map(fn (mixed $count): float => (float) $count)
                ->values()
                ->all());
        });
    }
}
