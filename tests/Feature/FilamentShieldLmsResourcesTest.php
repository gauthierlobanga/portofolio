<?php

use App\Filament\Resources\CampusAcademicSessions\CampusAcademicSessionResource;
use App\Filament\Resources\CampusCohorts\CampusCohortResource;
use App\Filament\Resources\CareerOpportunities\CareerOpportunityResource;
use App\Filament\Resources\FormationChapters\FormationChapterResource;
use App\Filament\Resources\FormationLessons\FormationLessonResource;
use App\Filament\Resources\LearnerPortfolios\LearnerPortfolioResource;
use App\Filament\Resources\LearningCredentials\LearningCredentialResource;
use App\Filament\Resources\PaymentTransactions\PaymentTransactionResource;
use App\Filament\Resources\PlatformAiRequests\PlatformAiRequestResource;
use App\Filament\Resources\PlatformAuditLogs\PlatformAuditLogResource;
use App\Filament\Resources\ProjectRubrics\ProjectRubricResource;
use App\Models\CampusAcademicSession;
use App\Models\CampusCohort;
use App\Models\CareerOpportunity;
use App\Models\FormationChapter;
use App\Models\FormationLesson;
use App\Models\LearnerPortfolio;
use App\Models\LearningCredential;
use App\Models\PaymentTransaction;
use App\Models\PlatformAiRequest;
use App\Models\PlatformAuditLog;
use App\Models\ProjectRubric;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

it('registers LMS and Campus resources with Shield policies for the super admin', function (): void {
    $newResources = [
        FormationChapterResource::class,
        FormationLessonResource::class,
        CampusCohortResource::class,
        CampusAcademicSessionResource::class,
        LearnerPortfolioResource::class,
        LearningCredentialResource::class,
        CareerOpportunityResource::class,
        PaymentTransactionResource::class,
        PlatformAiRequestResource::class,
        PlatformAuditLogResource::class,
        ProjectRubricResource::class,
    ];

    foreach ($newResources as $resource) {
        expect(class_exists($resource))->toBeTrue();
    }

    $models = [
        FormationChapter::class,
        FormationLesson::class,
        CampusCohort::class,
        CampusAcademicSession::class,
        LearnerPortfolio::class,
        LearningCredential::class,
        CareerOpportunity::class,
        PaymentTransaction::class,
        PlatformAiRequest::class,
        PlatformAuditLog::class,
        ProjectRubric::class,
    ];

    foreach ($models as $model) {
        $policy = Gate::getPolicyFor($model);

        expect($policy)->not->toBeNull();
    }

    $superAdmin = User::factory()->create();
    Role::findOrCreate('super_admin', 'web');
    $superAdmin->assignRole('super_admin');

    expect($superAdmin->hasRole('super_admin'))->toBeTrue()
        ->and(Gate::forUser($superAdmin)->allows('viewAny', CampusCohort::class))->toBeTrue()
        ->and(Gate::forUser($superAdmin)->allows('viewAny', PaymentTransaction::class))->toBeTrue()
        ->and(Gate::forUser($superAdmin)->allows('viewAny', PlatformAiRequest::class))->toBeTrue();
});
