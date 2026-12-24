<?php

use App\Enums\NavigationGroup;
use App\Filament\Resources\AssessmentOptions\AssessmentOptionResource;
use App\Filament\Resources\AssessmentQuestions\AssessmentQuestionResource;
use App\Filament\Resources\CampusAcademicAttendances\CampusAcademicAttendanceResource;
use App\Filament\Resources\CampusAcademicSessions\CampusAcademicSessionResource;
use App\Filament\Resources\CampusAccessLogs\CampusAccessLogResource;
use App\Filament\Resources\CampusCohortMembers\CampusCohortMemberResource;
use App\Filament\Resources\CampusCohorts\CampusCohortResource;
use App\Filament\Resources\CampusCohorts\Pages\ListCampusCohorts;
use App\Filament\Resources\CampusGroups\CampusGroupResource;
use App\Filament\Resources\CampusInstitutions\CampusInstitutionResource;
use App\Filament\Resources\CampusJournalEntries\CampusJournalEntryResource;
use App\Filament\Resources\CampusMeetingMinutes\CampusMeetingMinuteResource;
use App\Filament\Resources\CampusMeetings\CampusMeetingResource;
use App\Filament\Resources\CampusMeetingTasks\CampusMeetingTaskResource;
use App\Filament\Resources\CampusPrivacyRequests\CampusPrivacyRequestResource;
use App\Filament\Resources\CampusProjects\CampusProjectResource;
use App\Filament\Resources\CareerOpportunities\CareerOpportunityResource;
use App\Filament\Resources\CareerOpportunityApplications\CareerOpportunityApplicationResource;
use App\Filament\Resources\CodeSubmissions\CodeSubmissionResource;
use App\Filament\Resources\CommunityPosts\CommunityPostResource;
use App\Filament\Resources\CompetitionReviewRequests\CompetitionReviewRequestResource;
use App\Filament\Resources\CompetitionRewardClaims\CompetitionRewardClaimResource;
use App\Filament\Resources\CompetitionRewardMeetings\CompetitionRewardMeetingResource;
use App\Filament\Resources\CompetitionSeasons\CompetitionSeasonResource;
use App\Filament\Resources\CookieConsents\CookieConsentResource;
use App\Filament\Resources\FormationCertificates\FormationCertificateResource;
use App\Filament\Resources\FormationChapters\FormationChapterResource;
use App\Filament\Resources\FormationLessonProgress\FormationLessonProgressResource;
use App\Filament\Resources\FormationLessons\FormationLessonResource;
use App\Filament\Resources\FormationQuestionReplies\FormationQuestionReplyResource;
use App\Filament\Resources\FormationQuestions\FormationQuestionResource;
use App\Filament\Resources\LearnerPortfolioEntries\LearnerPortfolioEntryResource;
use App\Filament\Resources\LearnerPortfolios\LearnerPortfolioResource;
use App\Filament\Resources\LearnerRepositoryConnections\LearnerRepositoryConnectionResource;
use App\Filament\Resources\LearningCredentials\LearningCredentialResource;
use App\Filament\Resources\LearningPeerReviews\LearningPeerReviewResource;
use App\Filament\Resources\LearningQuestionBankItems\LearningQuestionBankItemResource;
use App\Filament\Resources\LearningQuestionBanks\LearningQuestionBankResource;
use App\Filament\Resources\LocalizedContentTranslations\LocalizedContentTranslationResource;
use App\Filament\Resources\PaymentCoupons\PaymentCouponResource;
use App\Filament\Resources\PaymentTransactions\PaymentTransactionResource;
use App\Filament\Resources\Permissions\PermissionResource;
use App\Filament\Resources\PlanAbonnements\PlanAbonnementResource;
use App\Filament\Resources\PlatformAiRequests\PlatformAiRequestResource;
use App\Filament\Resources\PlatformAuditLogs\PlatformAuditLogResource;
use App\Filament\Resources\PlatformUserConsents\PlatformUserConsentResource;
use App\Filament\Resources\PostRevisions\PostRevisionResource;
use App\Filament\Resources\ProjectRubricCriteria\ProjectRubricCriterionResource;
use App\Filament\Resources\ProjectRubrics\ProjectRubricResource;
use App\Filament\Resources\RewardCatalogItems\RewardCatalogItemResource;
use App\Filament\Resources\RewardRedemptions\RewardRedemptionResource;
use App\Filament\Resources\RewardTransactions\RewardTransactionResource;
use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Resources\Tags\TagResource;
use App\Filament\Resources\TrainerAvailabilities\TrainerAvailabilityResource;
use App\Filament\Resources\TypeDocumentLegals\TypeDocumentLegalResource;
use App\Filament\Resources\UserAssessmentAnswers\UserAssessmentAnswerResource;
use App\Filament\Resources\UserProjectSubmissionReviews\UserProjectSubmissionReviewResource;
use App\Filament\Resources\UserProjectSubmissionVersions\UserProjectSubmissionVersionResource;
use App\Models\CampusCohort;
use App\Models\Role;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Support\Icons\Heroicon;
use Livewire\Livewire;

it('places roles and permissions in the same security navigation group', function (): void {
    Filament::setCurrentPanel('admin');

    expect(RoleResource::getNavigationGroup())
        ->toBe(NavigationGroup::Security)
        ->and(PermissionResource::getNavigationGroup())
        ->toBe(NavigationGroup::Security);
});

it('groups Campus and learning resources together in admin navigation', function (): void {
    Filament::setCurrentPanel('admin');

    $resources = [
        CampusAcademicAttendanceResource::class,
        CampusAcademicSessionResource::class,
        CampusCohortMemberResource::class,
        CampusCohortResource::class,
        CampusMeetingMinuteResource::class,
        CampusMeetingTaskResource::class,
        CareerOpportunityResource::class,
        CareerOpportunityApplicationResource::class,
        FormationChapterResource::class,
        FormationLessonProgressResource::class,
        FormationLessonResource::class,
        LearnerPortfolioEntryResource::class,
        LearnerPortfolioResource::class,
        LearnerRepositoryConnectionResource::class,
        LearningCredentialResource::class,
        LearningPeerReviewResource::class,
        LearningQuestionBankItemResource::class,
        LearningQuestionBankResource::class,
        PaymentTransactionResource::class,
        PlatformAiRequestResource::class,
        PlatformAuditLogResource::class,
        PlatformUserConsentResource::class,
        ProjectRubricCriterionResource::class,
        ProjectRubricResource::class,
        TrainerAvailabilityResource::class,
    ];

    foreach ($resources as $resource) {
        expect(class_exists($resource))->toBeTrue()
            ->and($resource::getNavigationGroup())->toBe(NavigationGroup::Campus)
            ->and($resource::getNavigationBadge())->toBe('0')
            ->and($resource::getNavigationBadgeColor())->toBe('warning');
    }

    $navigationIcons = array_map(
        static fn (string $resource): Heroicon => $resource::getNavigationIcon(),
        $resources,
    );

    expect($navigationIcons)
        ->not->toContain(Heroicon::OutlinedRectangleStack)
        ->and(array_unique(array_map(
            static fn (Heroicon $icon): string => $icon->value,
            $navigationIcons,
        )))->toHaveCount(count($resources));
});

it('provides count badges for every other resource that lacked them', function (): void {
    $resources = [
        AssessmentOptionResource::class,
        AssessmentQuestionResource::class,
        CampusAccessLogResource::class,
        CampusGroupResource::class,
        CampusInstitutionResource::class,
        CampusJournalEntryResource::class,
        CampusMeetingResource::class,
        CampusPrivacyRequestResource::class,
        CampusProjectResource::class,
        CodeSubmissionResource::class,
        CommunityPostResource::class,
        CompetitionReviewRequestResource::class,
        CompetitionRewardClaimResource::class,
        CompetitionRewardMeetingResource::class,
        CompetitionSeasonResource::class,
        CookieConsentResource::class,
        FormationCertificateResource::class,
        FormationQuestionReplyResource::class,
        FormationQuestionResource::class,
        LocalizedContentTranslationResource::class,
        PaymentCouponResource::class,
        PlanAbonnementResource::class,
        PostRevisionResource::class,
        RewardCatalogItemResource::class,
        RewardRedemptionResource::class,
        RewardTransactionResource::class,
        RoleResource::class,
        TagResource::class,
        TypeDocumentLegalResource::class,
        UserAssessmentAnswerResource::class,
        UserProjectSubmissionReviewResource::class,
        UserProjectSubmissionVersionResource::class,
    ];

    foreach ($resources as $resource) {
        $recordCount = $resource::getModel()::count();

        expect($resource::getNavigationBadge())->toBe((string) $recordCount)
            ->and($resource::getNavigationBadgeColor())->toBe($recordCount > 10 ? 'success' : 'warning');
    }
});

it('colors Campus resource badges based on the record count threshold', function (): void {
    foreach (range(1, 10) as $index) {
        CampusCohort::query()->create([
            'name' => "Cohorte {$index}",
            'academic_year' => '2026-2027',
        ]);
    }

    expect(CampusCohortResource::getNavigationBadge())->toBe('10')
        ->and(CampusCohortResource::getNavigationBadgeColor())->toBe('warning');

    CampusCohort::query()->create([
        'name' => 'Cohorte 11',
        'academic_year' => '2026-2027',
    ]);

    expect(CampusCohortResource::getNavigationBadge())->toBe('11')
        ->and(CampusCohortResource::getNavigationBadgeColor())->toBe('success');
});

it('renders the Campus resource overview and contextual empty state', function (): void {
    Filament::setCurrentPanel('admin');

    $superAdmin = User::factory()->create([
        'email_verified_at' => now(),
    ]);

    $superAdmin->assignRole(Role::findOrCreate('super_admin', 'web'));

    $this->actingAs($superAdmin);

    $this->withoutVite()
        ->get('/admin/project-rubrics')
        ->assertOk();

    expect(app(ListCampusCohorts::class)->getWidgetData())
        ->toBe([
            'totalRecords' => 0,
            'monthlyRecords' => [0, 0, 0, 0, 0, 0],
        ]);

    Livewire::test(ListCampusCohorts::class)
        ->assertOk()
        ->assertSee('Total enregistrements')
        ->assertSee('Nouveaux ce mois')
        ->assertSee('Mois dernier')
        ->assertSee('Moyenne / mois')
        ->assertSee('Aucune cohorte');
});

it('calculates resource statistics and monthly trends from existing records', function (): void {
    Filament::setCurrentPanel('admin');

    $superAdmin = User::factory()->create([
        'email_verified_at' => now(),
    ]);

    $superAdmin->assignRole(Role::findOrCreate('super_admin', 'web'));

    $this->actingAs($superAdmin);

    $startOfCurrentMonth = now()->startOfMonth();
    $createdAtDates = [
        $startOfCurrentMonth->copy()->subMonths(2)->addDay(),
        $startOfCurrentMonth->copy()->subMonth()->addDay(),
        $startOfCurrentMonth->copy()->addDay(),
        $startOfCurrentMonth->copy()->addDays(2),
    ];

    foreach ($createdAtDates as $index => $createdAt) {
        $cohort = new CampusCohort([
            'name' => "Cohorte {$index}",
            'academic_year' => '2026-2027',
        ]);
        $cohort->created_at = $createdAt;
        $cohort->updated_at = $createdAt;
        $cohort->save();
    }

    $widgetData = app(ListCampusCohorts::class)->getWidgetData();

    expect($widgetData['totalRecords'])->toBe(4)
        ->and($widgetData['monthlyRecords'])->toBe([0, 0, 0, 1, 1, 2]);

    Livewire::test(ListCampusCohorts::class)
        ->assertOk()
        ->assertSee('+100,0 % par rapport au mois dernier');
});
