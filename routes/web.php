<?php

use App\Http\Controllers\Admin\PlatformDocumentationController;
use App\Http\Controllers\Announcements\StartAnnouncementRegistrationController;
use App\Http\Controllers\Assessments\ExamRetakeCheckoutController;
use App\Http\Controllers\Assessments\FinishAssessmentAttemptController;
use App\Http\Controllers\Auth\SocialiteController;
use App\Http\Controllers\Community\CampusGroupAssetController;
use App\Http\Controllers\Community\CampusGroupInvitationController;
use App\Http\Controllers\Community\CampusGroupMessageMediaController;
use App\Http\Controllers\Community\SearchMentionableMembersController;
use App\Http\Controllers\EventCalendarController;
use App\Http\Controllers\Events\AnnouncementEventAccessController;
use App\Http\Controllers\FormationCertificateController;
use App\Http\Controllers\FormationMediaController;
use App\Http\Controllers\FormationModuleMediaController;
use App\Http\Controllers\Formations\ReviewUserProjectSubmissionController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\Notifications\PusherBeamsAuthController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PostPreviewController;
use App\Http\Controllers\site\SitemapController;
use App\Http\Controllers\StorePortfolioPageTelemetryController;
use App\Http\Controllers\UserProjectEvidenceController;
use App\Http\Controllers\WorldLocationController;
use App\Livewire\Announcements\RegisterForAnnouncement;
use App\Livewire\Assessments\TakeAssessment;
use App\Livewire\Community\CampusGroupConversation as CampusGroupPrivateConversation;
use App\Livewire\Dashboard\CommunityManagement;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/
// ==================== Routes principales ====================
// Rediriger l'ancienne URL de connexion Filament vers la page de connexion publique
Route::redirect('/admin/login', '/login');
Route::get('/admin/documentation', PlatformDocumentationController::class)
    ->middleware('admin')
    ->name('admin.documentation');
Route::post('/locale', [LocaleController::class, 'update'])->middleware('throttle:20,1')->name('locale.update');
Route::post('/analytics/page-performance', StorePortfolioPageTelemetryController::class)
    ->middleware('throttle:30,1')
    ->name('analytics.page-performance');
Route::post('/webhooks/stripe', [PaymentController::class, 'stripeWebhook'])
    ->name('payments.stripe.webhook');
Route::get('/locations/city-search', [WorldLocationController::class, 'cities'])->middleware('throttle:120,1')->name('locations.cities');
Route::get('/auth/{provider}/redirect', [SocialiteController::class, 'redirect'])
    ->whereIn('provider', ['google', 'github', 'facebook'])
    ->middleware('throttle:10,1')
    ->name('socialite.redirect');
Route::get('/auth/{provider}/callback', [SocialiteController::class, 'callback'])
    ->whereIn('provider', ['google', 'github', 'facebook'])
    ->middleware('throttle:10,1')
    ->name('socialite.callback');
Route::get('/auth/{provider}/reauth/redirect', [SocialiteController::class, 'reauthRedirect'])
    ->whereIn('provider', ['google', 'github', 'facebook'])
    ->middleware(['auth', 'verified', 'throttle:10,1'])
    ->name('socialite.reauth.redirect');
Route::post('/auth/password/setup', [SocialiteController::class, 'requestPasswordSetup'])
    ->middleware(['auth', 'verified', 'throttle:3,10'])
    ->name('socialite.password-setup');
Route::livewire('/', 'pages::site.home')->name('home');
Route::livewire('/about', 'pages::site.about')->name('about');
Route::livewire('/contact', 'pages::site.contact')->name('contact');
Route::livewire('/travaillons-ensemble', 'pages::site.work-with-us')->name('work-with-us');
Route::livewire('/support', 'pages::site.contact')->name('support');
Route::livewire('/gallery', 'pages::site.gallery')->name('gallery');
Route::livewire('/aide', 'pages::aide')->name('help.center');
Route::livewire('/faq', 'pages::faq.index')->name('faq');
Route::livewire('/communaute', 'pages::community')->name('community');
Route::livewire('/formateurs', 'pages::formateurs.index')->name('formateurs.index');
Route::livewire('/formateurs/{user}', 'pages::formateurs.show')->name('formateurs.show');
Route::get('/campus/group-invitations/{token}', [CampusGroupInvitationController::class, 'show'])
    ->middleware(['signed', 'throttle:10,1'])
    ->name('campus.group-invitations.show');
Route::get('/campus/groups/{group}/assets/{asset}', [CampusGroupAssetController::class, 'show'])
    ->middleware('throttle:120,1')
    ->name('campus.groups.assets');
Route::post('/campus/group-invitations/{token}', [CampusGroupInvitationController::class, 'accept'])
    ->middleware(['signed', 'auth', 'verified', 'throttle:5,1'])
    ->name('campus.group-invitations.accept');
Route::get('/communaute/membres', SearchMentionableMembersController::class)
    ->middleware(['auth', 'throttle:60,1'])
    ->name('community.mentions.search');
Route::livewire('/concours', 'pages::concours.index')->name('concours.index');
Route::livewire('/concours/classement', 'pages::concours.leaderboard')->name('concours.leaderboard');
Route::livewire('/concours/{announcement}/epreuve', 'pages::concours.exam-start')->middleware(['auth', 'verified'])->name('concours.exam.start');
Route::livewire('/concours/{announcement}/resultats', 'pages::concours.results')->name('concours.results');
Route::livewire('/concours/{announcement}', 'pages::concours.show')->name('concours.show');
Route::livewire('/premium', 'pages::premium')->name('premium.index');
Route::get('/events/{announcement}/ics', EventCalendarController::class)
    ->middleware('throttle:30,1')
    ->name('events.ics');
Route::get('/events/{announcement}/access/{registration?}', AnnouncementEventAccessController::class)
    ->middleware('throttle:30,1')
    ->name('events.access');
Route::get('/announcements/{announcement}/registration', StartAnnouncementRegistrationController::class)
    ->middleware(['auth', 'verified', 'throttle:5,1'])
    ->name('announcements.registration.start');
Route::get('/announcements/{announcement}/register/{token}', RegisterForAnnouncement::class)
    ->middleware(['signed', 'auth', 'verified', 'throttle:10,1'])
    ->name('announcements.register');
Route::view('/announcements/registration/submitted', 'pages.announcements.registration-submitted')
    ->name('announcements.registration.complete');

// ==================== Services ====================

Route::livewire('/services', 'pages::services.index')->name('services.index');
Route::livewire('/services/{service}', 'pages::services.show')->name('services.show');

// ==================== Projets ====================
Route::livewire('/projects', 'pages::projets.index')->name('projects.index');
Route::livewire('/projects/{project}', 'pages::projets.show')->name('projects.show');

// ==================== Projets ====================
Route::livewire('/skills', 'pages::skills.index')->name('skill');

// ==================== Articles / Actualités ====================
Route::livewire('/posts', 'pages::posts.index')->name('posts.index');
Route::get('/posts/{post:slug}/preview', PostPreviewController::class)->middleware('signed')->name('posts.preview');
Route::livewire('/posts/{post:slug}', 'pages::posts.show')->name('posts.show');

// ==================== Formations ====================
// // ==================== Newsletter ====================

Route::post('/newsletter/subscribe', [NewsletterController::class, 'subscribe'])->middleware('throttle:3,1')->name('newsletter.subscribe');
Route::get('/newsletter/confirm/{token}', [NewsletterController::class, 'confirm'])->middleware('throttle:10,1')->name('newsletter.confirm');
Route::get('/newsletter/preferences/{token}', [NewsletterController::class, 'showPreferences'])->middleware('throttle:15,1')->name('newsletter.preferences');
Route::post('/newsletter/preferences/{token}', [NewsletterController::class, 'updatePreferences'])->middleware('throttle:10,1')->name('newsletter.preferences.update');
Route::get('/newsletter/track/open/{send}', [NewsletterController::class, 'trackOpen'])->middleware(['signed', 'throttle:60,1'])->name('newsletter.track.open');
Route::get('/newsletter/track/click/{send}', [NewsletterController::class, 'trackClick'])->middleware(['signed', 'throttle:60,1'])->name('newsletter.track.click');
Route::get('/newsletter/unsubscribe/{token}', [NewsletterController::class, 'showUnsubscribe'])->middleware('throttle:10,1')->name('newsletter.unsubscribe');
Route::post('/newsletter/unsubscribe/{token}', [NewsletterController::class, 'unsubscribe'])->middleware('throttle:3,1')->name('newsletter.unsubscribe.confirm');

// ==================== Pages légales ====================

Route::view('/mentions-legales', 'pages.legal')->name('legal');
Route::view('/politique-confidentialite', 'pages.privacy')->name('privacy');
Route::view('/suppression-donnees', 'pages.data-deletion')->name('data-deletion');
Route::view('/conditions-utilisation', 'pages.terms')->name('terms');
Route::view('/cookies', 'pages.cookies')->name('cookies');

// ==================== Plan du site ====================
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('/robots.txt', static function (): Response {
    $content = implode("\n", [
        'User-agent: *',
        'Disallow: /admin/',
        'Disallow: /livewire/',
        'Disallow: /api/',
        '',
        'Sitemap: '.route('sitemap'),
        '',
    ]);

    return response($content, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
})->name('robots');

Route::livewire('/search', 'pages::site.search')->name('search');
Route::view('/offline', 'pages.offline')->name('pwa.offline');
Route::livewire('/assistant', 'pages::assistant')->middleware('throttle:30,1')->name('assistant');

// Tableau de bord
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/notifications/push/beams-auth', PusherBeamsAuthController::class)
        ->middleware('throttle:30,1')
        ->name('notifications.push.beams-auth');
    Route::livewire('/dashboard/favoris', 'pages::wishlist')->name('dashboard.favorites');
    Route::livewire('/dashboard/evenements', 'pages::my-events')->name('dashboard.events');
    Route::livewire('/dashboard/recompenses', 'pages::rewards')->name('dashboard.rewards');
    Route::livewire('/dashboard/campus', 'pages::campus')->name('dashboard.campus');
    Route::livewire('/dashboard/campus/groups/{group}', 'pages::campus-group')->name('dashboard.community.groups.show');
    Route::get('/dashboard/campus/groups/{group}/messages/{member}', CampusGroupPrivateConversation::class)
        ->name('dashboard.community.groups.messages.show');
    Route::get('/dashboard/campus/group-messages/{message}/media', CampusGroupMessageMediaController::class)
        ->middleware('throttle:60,1')
        ->name('dashboard.community.groups.messages.media');
    Route::post('/dashboard/campus/group-messages/{message}/view-once', [CampusGroupMessageMediaController::class, 'viewOnce'])
        ->middleware('throttle:10,1')
        ->name('dashboard.community.groups.messages.view-once');
    Route::livewire('/dashboard/community-management', CommunityManagement::class)->name('dashboard.community.manage');
    Route::livewire('/dashboard/taches', 'pages::learning-tasks')->name('learning.tasks');
    Route::livewire('/guide-utilisation', 'pages::usage-guide')->name('learning.guide');
    Route::livewire('/formations/suivi', 'pages::formations.suivi')->name('formations.suivi');
    Route::livewire('/trainer/campus', 'pages::trainer-campus')->name('trainer.campus');
    Route::livewire('/trainer/competitions', 'pages::trainer-competitions')->name('trainer.competitions');
    Route::livewire('/trainer/competitions/{announcement}/corrections', 'pages::trainer-competition-corrections')->name('trainer.competitions.corrections');
    Route::livewire('/dashboard/paiements', 'pages::billing')->name('dashboard.billing');
    Route::get('/dashboard/factures/{type}/{id}', [PaymentController::class, 'invoice'])->name('payments.invoice');
    Route::get('/paiements/stripe/success', [PaymentController::class, 'stripeSuccess'])
        ->name('payments.stripe.success');
    Route::get('/assessments/{assessment}/take', TakeAssessment::class)->name('assessments.take');
    Route::post('/assessments/{assessment}/retake', ExamRetakeCheckoutController::class)
        ->middleware('throttle:10,1')->name('assessments.retake.checkout');
    Route::post('/assessments/{assessment}/retake/start', [ExamRetakeCheckoutController::class, 'start'])
        ->middleware('throttle:10,1')->name('assessments.retake.start');
    Route::get('/dashboard/evaluations/{assessment}/result/{resultAttempt}', TakeAssessment::class)
        ->name('dashboard.assessments.result');
    Route::post('/assessments/attempts/{attempt}/finish-on-leave', FinishAssessmentAttemptController::class)
        ->middleware('throttle:30,1')
        ->name('assessments.finish-on-leave');
    Route::livewire('/formations/{formation:slug}/inscription', 'pages::formations.registration')
        ->name('formations.registration');

    Route::middleware('formation.registered')->group(function (): void {
        Route::livewire('/notifications', 'pages::notifications')->name('notifications');
        Route::livewire('/notifications/{notificationId}', 'pages::notification-show')->name('notifications.show');
        Route::livewire('/assessments', 'pages::assessments')->name('assessments.index');
        Route::livewire('/assessments/{assessment}/exam', 'pages::assessments.exam')->name('assessments.exams.show');
    });
    Route::livewire('/questions-reponses', 'pages::questions')->name('questions.index');
    Route::livewire('/formations/{formation:slug}/projects/{project:slug}', 'pages::formations.project')->name('formations.projects.show');
    Route::livewire('/trainer/portfolio-analytics', 'pages::portfolio-analytics')
        ->middleware('can:viewPortfolioAnalytics')
        ->name('trainer.portfolio-analytics');
    Route::livewire('/trainer/learners', 'pages::trainer-learners')->name('trainer.learners');
    Route::livewire('/trainer/exams', 'pages::trainer-exams')->name('trainer.exams');
    Route::livewire('/trainer/exams/{attempt}/review', 'pages::trainer-exam-review')->name('trainer.exams.review');
    Route::livewire('/trainer/events', 'pages::trainer-events')->name('trainer.events');
    Route::livewire('/trainer/submissions', 'pages::trainer-reviewed-submissions')
        ->name('trainer.submissions.index');
    Route::livewire('/trainer/submissions/reviewed', 'pages::trainer-reviewed-submissions')
        ->name('trainer.submissions.reviewed');
    Route::livewire('/trainer/submissions/{submission}/review', 'pages::trainer-submission-review')->name('trainer.submissions.review');
    Route::post('/trainer/submissions/{submission}/review', ReviewUserProjectSubmissionController::class)
        ->name('trainer.submissions.review.store');
    Route::livewire('dashboard', 'pages::dashboard')->name('dashboard');
});

// ==================== Formations ====================
Route::livewire('/formations', 'pages::formations.index')->name('formations.index');
Route::livewire('/apprenants', 'pages::apprenants.index')->name('learners.index');
Route::livewire('/apprenants/{user}', 'pages::apprenants.show')->name('learners.show');
Route::get('/certificats/{certificate:certificate_number}/telecharger', [FormationCertificateController::class, 'download'])
    ->middleware('throttle:30,1')
    ->name('formations.certificates.download');
Route::get('/certificats/{certificate:certificate_number}', FormationCertificateController::class)
    ->name('formations.certificates.show');
Route::livewire('/verification/{code?}', 'pages::certificates.verify')
    ->name('certificates.verify');

// Route de suivi (doit être placée AVANT la route avec paramètre)
Route::livewire('/formations/{formation:slug}/apprendre', 'pages::formations.learn')->name('formations.learn');
Route::livewire('/formations/{formation:slug}/corrections/{project:slug}', 'pages::formations.correction-demo')
    ->scopeBindings()
    ->name('formations.corrections.show');

// Route show (générique) – en dernier
Route::livewire('/formations/{formation:slug}', 'pages::formations.show')->name('formations.show');
Route::get('/formations/{formation:slug}/media/{media}', FormationMediaController::class)
    ->middleware('throttle:60,1')
    ->name('formations.media');
Route::get('/formations/{formation:slug}/modules/{module:slug}/media/{media}', FormationModuleMediaController::class)
    ->middleware('throttle:60,1')
    ->name('formations.modules.media');
Route::get('/formation-submissions/{submission}/evidence/{media}', UserProjectEvidenceController::class)
    ->middleware(['auth', 'verified', 'throttle:60,1'])
    ->name('formations.project-evidence');
Route::feeds();

require __DIR__.'/settings.php';
