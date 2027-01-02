<?php

namespace App\Providers\Filament;

use App\Enums\NavigationGroup;
use App\Filament\Livewire\DatabaseNotifications;
use App\Filament\Pages\AdminDashboard;
use App\Filament\Pages\ManageAppSettings;
use App\Filament\Pages\PortfolioAnalytics;
use App\Http\Middleware\ApplyRuntimeIntegrationSettings;
use App\Http\Middleware\EnsureUserIsSuperAdmin;
use App\Http\Middleware\RedirectAdminLogin;
use App\Settings\SettingApp;
use App\Support\Branding\Favicon;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Enums\ThemeMode;
use Filament\FontProviders\GoogleFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Assets\Js;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestsDuringMaintenance;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Vite;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use ShuvroRoy\FilamentSpatieLaravelHealth\FilamentSpatieLaravelHealthPlugin;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->sidebarFullyCollapsibleOnDesktop()
            ->defaultThemeMode(ThemeMode::Dark)
            ->font(
                'Albert Sans',
                url: 'https://fonts.googleapis.com/css2?family=Albert+Sans:wght@100..900&family=Outfit:wght@100..900&display=swap',
                provider: GoogleFontProvider::class,
            )
            ->domain(app()->isProduction() ? (string) parse_url((string) config('app.url'), PHP_URL_HOST) : null)
            ->brandLogo(function () {
                $settings = app(SettingApp::class);
                $lightLogoUrl = $settings->navbarLogoLightUrl();
                $darkLogoUrl = $settings->navbarLogoDarkUrl();
                $name = $settings->name ?: config('app.name');

                return view('filament.admin.logo', compact('lightLogoUrl', 'darkLogoUrl', 'name'));
            })
            ->favicon(fn (): string => Favicon::centralUrl())
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->assets([
                Js::make('portfolio-analytics-charts', Vite::asset('resources/js/portfolio-analytics-charts.js'))->module(),
                Js::make('admin-chart-labels', Vite::asset('resources/js/filament-admin-chart-labels.js'))->module(),
            ])
            ->renderHook(PanelsRenderHook::SCRIPTS_AFTER, fn (): string => app('flux')->scripts())
            ->renderHook(
                PanelsRenderHook::TOPBAR_END,
                fn (): string => app(SettingApp::class)->filament_language_switcher_enabled
                    ? view('components.language-switcher')->render()
                    : '',
            )
            ->colors([
                'danger' => Color::Rose,
                'gray' => [
                    50 => 'oklch(0.985 0.008 155)',
                    100 => 'oklch(0.96 0.013 155)',
                    200 => 'oklch(0.92 0.025 155)',
                    300 => 'oklch(0.86 0.04 155)',
                    400 => 'oklch(0.71 0.05 155)',
                    500 => 'oklch(0.55 0.05 155)',
                    600 => 'oklch(0.44 0.045 155)',
                    700 => 'oklch(0.36 0.04 155)',
                    800 => 'oklch(0.27 0.035 155)',
                    900 => 'oklch(0.21 0.03 155)',
                    950 => 'oklch(0.13 0.025 155)',
                ],
                'info' => Color::Blue,
                'primary' => Color::hex('#00C99A'),
                'success' => Color::Emerald,
                'warning' => Color::Orange,
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->discoverClusters(in: app_path('Filament/Clusters'), for: 'App\\Filament\\Clusters')
            ->pages([
                AdminDashboard::class,
                ManageAppSettings::class,
                PortfolioAnalytics::class,
            ])
            ->navigationItems([
                NavigationItem::make('platform-documentation')
                    ->label(__('Documentation de la plateforme'))
                    ->icon(Heroicon::OutlinedBookOpen)
                    ->group(NavigationGroup::Settings)
                    ->url(fn (): string => route('admin.documentation'), shouldOpenInNewTab: true)
                    ->sort(100),
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->middleware([
                ApplyRuntimeIntegrationSettings::class,
                RedirectAdminLogin::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestsDuringMaintenance::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->plugins([
                FilamentSpatieLaravelHealthPlugin::make()
                    ->dashboardWidget()
                    ->navigationGroup('System')
                    ->navigationSort(10)
                    ->navigationIcon('heroicon-o-cpu-chip')
                    ->navigationLabel('Application Health'),
                FilamentShieldPlugin::make()
                    ->navigationLabel('Bouclier')
                    ->navigationGroup(NavigationGroup::Security)
                    ->navigationIcon(Heroicon::OutlinedShieldCheck)
                    ->activeNavigationIcon(Heroicon::ShieldCheck)
                    ->navigationSort(10)
                    ->navigationBadge()
                    ->globallySearchable(true)
                    ->globalSearchResultsLimit(50)
                    ->navigationBadgeColor('success')
                    ->gridColumns([
                        'default' => 1,
                        'sm' => 2,
                        'lg' => 3,
                    ])
                    ->sectionColumnSpan(1)
                    ->checkboxListColumns([
                        'default' => 1,
                        'sm' => 2,
                        'lg' => 4,
                    ])
                    ->resourceCheckboxListColumns([
                        'default' => 1,
                        'sm' => 2,
                    ]),
            ])
            ->authMiddleware([
                Authenticate::class,
                EnsureUserIsSuperAdmin::class,
            ])
            ->databaseNotifications(livewireComponent: DatabaseNotifications::class)
            ->databaseNotificationsPollingInterval('15s')
            ->resourceCreatePageRedirect('index')
            ->resourceEditPageRedirect('index');
    }
}
