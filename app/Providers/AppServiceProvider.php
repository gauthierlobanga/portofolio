<?php

namespace App\Providers;

use App\Listeners\EmbedApplicationLogoInEmail;
use App\Models\Assessment;
use App\Models\FormationModule;
use App\Models\FormationModulePurchase;
use App\Models\FormationRegistration;
use App\Models\ModuleProject;
use App\Models\Passkey;
use App\Models\Post;
use App\Models\Service;
use App\Models\Skill;
use App\Models\User;
use App\Models\UserAssessmentAttempt;
use App\Models\UserProjectSubmission;
use App\Observers\AssessmentObserver;
use App\Observers\FormationModuleObserver;
use App\Observers\FormationRegistrationObserver;
use App\Observers\ModuleProjectObserver;
use App\Observers\UserAssessmentAttemptObserver;
use App\Observers\UserObserver;
use App\Observers\UserProjectSubmissionObserver;
use App\Settings\SettingApp;
use App\Support\DatabaseReverbApplicationProvider;
use App\Support\MySqlCompatiblePulseDatabaseStorage;
use App\Support\RuntimeIntegrationSettings;
use Carbon\CarbonImmutable;
use Filament\Forms\Components\Select;
use Filament\Notifications\Livewire\Notifications;
use Filament\Notifications\Notification;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\VerticalAlignment;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Auth\Events\Login;
use Illuminate\Contracts\Container\Container;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Passkeys\Passkeys;
use Laravel\Pulse\Contracts\Storage as PulseStorage;
use Laravel\Reverb\ApplicationManager;
use Livewire\Blaze\Blaze;
use Spatie\Health\Checks\Checks\BackupsCheck;
use Spatie\Health\Checks\Checks\CacheCheck;
use Spatie\Health\Checks\Checks\DatabaseCheck;
use Spatie\Health\Checks\Checks\DatabaseConnectionCountCheck;
use Spatie\Health\Checks\Checks\DatabaseTableSizeCheck;
use Spatie\Health\Checks\Checks\DebugModeCheck;
use Spatie\Health\Checks\Checks\EnvironmentCheck;
use Spatie\Health\Checks\Checks\OptimizedAppCheck;
use Spatie\Health\Checks\Checks\QueueCheck;
use Spatie\Health\Checks\Checks\ReverbCheck;
use Spatie\Health\Checks\Checks\ScheduleCheck;
use Spatie\Health\Checks\Checks\UsedDiskSpaceCheck;
use Spatie\Health\Facades\Health;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->environment('testing')) {
            Blaze::disable();
        } else {
            $blazeOptimizer = Blaze::optimize()->in(resource_path('views/components'));
            $componentsExcludedFromBlaze = [
                resource_path('views/components/assistant/⚡floating-coach.blade.php'),
                resource_path('views/components/blog/⚡blog'),
                resource_path('views/components/community/⚡post-thread.blade.php'),
                resource_path('views/components/comments/⚡comments'),
                resource_path('views/components/comments/⚡comment-item'),
                resource_path('views/components/cookie-consent.blade.php'),
                resource_path('views/components/dashboard/⚡formations-widget'),
                resource_path('views/components/equipe/⚡equipe'),
                resource_path('views/components/faq/⚡faq'),
                resource_path('views/components/formation'),
                resource_path('views/components/footer/⚡footer'),
                resource_path('views/components/language-switcher.blade.php'),
                resource_path('views/components/links/⚡socials'),
                resource_path('views/components/partener/⚡partener'),
                resource_path('views/components/projects/⚡projects'),
                resource_path('views/components/service/⚡service'),
                resource_path('views/components/skill/⚡skill'),
                resource_path('views/components/stats/⚡stats'),
                resource_path('views/components/testimonials/⚡testimonials'),
                resource_path('views/components/⚡notification-indicator.blade.php'),
                resource_path('views/components/⚡scroll-to-top'),
                resource_path('views/components/announcement-banner.blade.php'),
                resource_path('views/components/phone-input.blade.php'),
            ];

            foreach ($componentsExcludedFromBlaze as $componentPath) {
                $blazeOptimizer->in($componentPath, compile: false);
            }
        }

        $this->configureDefaults();

        Gate::before(function (?User $user, string $ability): ?bool {
            if ($user instanceof User && $user->hasRole('super_admin')) {
                return (bool) $user->is_active;
            }

            return null;
        });

        $this->app->bind(PulseStorage::class, MySqlCompatiblePulseDatabaseStorage::class);

        if (class_exists(ApplicationManager::class)) {
            $this->app->make(ApplicationManager::class)->extend(
                'database',
                fn (Container $container): DatabaseReverbApplicationProvider => $container->make(DatabaseReverbApplicationProvider::class),
            );

            config(['reverb.apps.provider' => 'database']);
        }

        app(RuntimeIntegrationSettings::class)->apply();
        User::observe(UserObserver::class);
        Assessment::observe(AssessmentObserver::class);
        FormationModule::observe(FormationModuleObserver::class);
        FormationRegistration::observe(FormationRegistrationObserver::class);
        FormationModulePurchase::observe(FormationRegistrationObserver::class);
        ModuleProject::observe(ModuleProjectObserver::class);
        UserAssessmentAttempt::observe(UserAssessmentAttemptObserver::class);
        UserProjectSubmission::observe(UserProjectSubmissionObserver::class);
        Event::listen(MessageSending::class, EmbedApplicationLogoInEmail::class);

        Gate::define('viewPulse', fn (?User $user): bool => $user instanceof User
            && $user->is_active
            && $user->hasRole('super_admin'));
        Gate::define('viewPortfolioAnalytics', fn (User $user): bool => $user->is_active && $user->hasRole('super_admin'));

        Event::listen(Login::class, function (Login $event): void {
            if ($event->user instanceof User) {
                $event->user->updateLastLogin();
            }
        });

        Model::shouldBeStrict();

        // Register a custom passkey model that uses UUIDs so inserts match the
        // project's passkeys migration (which defines a uuid primary key).
        Passkeys::usePasskeyModel(Passkey::class);

        Notifications::alignment(Alignment::Center);
        Notifications::verticalAlignment(VerticalAlignment::Start);

        Notification::configureUsing(static function (Notification $notification): void {
            if (blank($notification->getStatus())) {
                $notification->info();
            }

            if (blank($notification->getTitle())) {
                $notification->title(fn (): string => __(
                    match ($notification->getStatus()) {
                        'success' => 'Action completed',
                        'warning' => 'Attention required',
                        'danger' => 'Action could not be completed',
                        default => 'Information',
                    },
                ));
            }

            if (blank($notification->getBody())) {
                $notification->body(fn (): string => __(
                    match ($notification->getStatus()) {
                        'success' => 'The operation was completed successfully.',
                        'warning' => 'The operation needs your attention before you continue.',
                        'danger' => 'The operation could not be completed. Check the information and try again.',
                        default => 'Your request has been received.',
                    },
                ));
            }

            if (blank($notification->getIcon())) {
                $notification->icon(fn (): Heroicon => match ($notification->getStatus()) {
                    'success' => Heroicon::OutlinedCheckCircle,
                    'warning' => Heroicon::OutlinedExclamationCircle,
                    'danger' => Heroicon::OutlinedXCircle,
                    default => Heroicon::OutlinedInformationCircle,
                });
            }

            if (blank($notification->getIconColor())) {
                $notification->iconColor(fn (): string => match ($notification->getStatus()) {
                    'success' => 'success',
                    'warning' => 'warning',
                    'danger' => 'danger',
                    default => 'info',
                });
            }
        });

        Select::configureUsing(static function (Select $select): void {
            $select->native(false);
        });

        SelectFilter::configureUsing(static function (SelectFilter $filter): void {
            $filter->native(false);
        });

        SelectColumn::configureUsing(static function (SelectColumn $column): void {
            $column->native(false);
        });

        View::share('settings', app(SettingApp::class));

        View::composer('emails.layout.modern', function ($view): void {
            $view->with([
                'featuredServices' => Service::active()->ordered()->limit(2)->get(),
                'featuredPosts' => Post::published()
                    ->with('categories')
                    ->orderByDesc('published_at')
                    ->limit(2)
                    ->get(),
                'featuredSkills' => Skill::query()
                    ->with('categorySkill')
                    ->orderByDesc('level')
                    ->orderBy('name')
                    ->limit(6)
                    ->get(),
            ]);
        });

        Health::checks([
            OptimizedAppCheck::new(),
            DebugModeCheck::new(),
            EnvironmentCheck::new(),
            DatabaseCheck::new(),
            DatabaseTableSizeCheck::new(),
            DatabaseConnectionCountCheck::new(),
            QueueCheck::new(),
            ReverbCheck::new(),
            UsedDiskSpaceCheck::new(),
            ScheduleCheck::new(),
            CacheCheck::new(),
            BackupsCheck::new(),
        ]);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        if (app()->isProduction()) {
            Vite::useHotFile(storage_path('framework/vite.hot'));
        }

        Password::defaults(fn () => Password::min(12)
            ->mixedCase()
            ->letters()
            ->numbers()
            ->symbols()
            ->uncompromised()
        );
    }
}
