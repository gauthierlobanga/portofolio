<?php

namespace App\Http\Middleware;

use App\Actions\Analytics\TrackPortfolioEvent;
use App\Mail\PortfolioVisitAlert;
use App\Models\Formation;
use App\Models\Post;
use App\Models\Project;
use App\Models\Service;
use App\Models\User;
use App\Settings\SettingApp;
use App\Support\RuntimeIntegrationSettings;
use Closure;
use Filament\Notifications\Notification;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class TrackPortfolioPageView
{
    public function __construct(private TrackPortfolioEvent $trackPortfolioEvent) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $this->notifyAdminsOfServerFailure($request, $response);
        $routeName = $request->route()?->getName();

        if (! is_string($routeName) || $this->isAnalyticsRoute($routeName)) {
            $this->trackPortfolioEvent->touchPresence($request);

            return $response;
        }

        if ($request->isMethod('GET')) {
            ($this->trackPortfolioEvent)('page_view', $this->routeSubject($request->route()), [
                'route_name' => $routeName,
                'http_method' => $request->method(),
                'status_code' => $response->getStatusCode(),
            ]);

            if ($this->shouldNotifyOwnerOfVisit($routeName)) {
                $this->notifyOwnerOfVisit($request);
            }
        } elseif ($request->isMethod('HEAD') || $request->isMethod('OPTIONS')) {
            // Only refresh presence for non-mutating probe requests.
        } elseif (str_ends_with($routeName, 'livewire.update')) {
            $this->trackLivewireActions($request, $response);
        } else {
            ($this->trackPortfolioEvent)('user_action', $this->routeSubject($request->route()), [
                'route_name' => $routeName,
                'http_method' => $request->method(),
                'status_code' => $response->getStatusCode(),
            ]);
        }

        $this->trackPortfolioEvent->touchPresence($request);

        return $response;
    }

    private function notifyAdminsOfServerFailure(Request $request, Response $response): void
    {
        $statusCode = $response->getStatusCode();

        if ($statusCode < 500) {
            return;
        }

        $routeName = $request->route()?->getName();
        $safeRouteName = is_string($routeName) && preg_match('/^[a-z0-9._-]{1,80}$/i', $routeName) === 1
            ? $routeName
            : 'route inconnue';
        $throttleKey = 'filament-server-failure:'.hash('sha256', $statusCode.'|'.$safeRouteName);

        try {
            if (! Cache::add($throttleKey, true, now()->addMinutes(10))) {
                return;
            }

            $recipients = User::query()
                ->where('is_active', true)
                ->whereNotNull('email_verified_at')
                ->whereHas('roles', fn ($query) => $query->where('name', 'super_admin'))
                ->get();
        } catch (Throwable $exception) {
            report($exception);

            return;
        }

        if ($recipients->isEmpty()) {
            return;
        }

        $notification = Notification::make()
            ->warning()
            ->title("Erreur serveur HTTP {$statusCode}")
            ->body("La route {$safeRouteName} a renvoyé une erreur. Consultez les journaux Laravel pour identifier la cause.")
            ->persistent();

        try {
            $notification->sendToDatabase($recipients);
        } catch (Throwable $exception) {
            report($exception);
        }

        try {
            if (app(RuntimeIntegrationSettings::class)->publicBroadcastConfiguration()['enabled']) {
                $notification->broadcast($recipients);
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function isAnalyticsRoute(string $routeName): bool
    {
        return str_contains($routeName, 'portfolio-analytics')
            || $routeName === 'analytics.page-performance'
            || str_starts_with($routeName, 'pulse');
    }

    private function shouldNotifyOwnerOfVisit(string $routeName): bool
    {
        return in_array($routeName, [
            'home',
            'posts.show',
            'projects.show',
            'services.show',
            'formations.show',
            'formations.index',
            'skill',
            'contact',
        ], true);
    }

    private function trackLivewireActions(Request $request, Response $response): void
    {
        $components = $request->input('components', []);

        if (! is_array($components)) {
            return;
        }

        if ($components === []) {
            $components = [$request->only(['snapshot', 'calls', 'updates'])];
        }

        foreach ($components as $component) {
            if (! is_array($component)) {
                continue;
            }

            $snapshot = $component['snapshot'] ?? null;
            $snapshot = is_string($snapshot) ? json_decode($snapshot, true) : null;
            $componentName = is_array($snapshot) && is_array($snapshot['memo'] ?? null)
                ? (string) ($snapshot['memo']['name'] ?? '')
                : '';

            if (preg_match('/^[A-Za-z0-9_:.-]{1,80}$/', $componentName) !== 1) {
                continue;
            }

            if (Str::contains(Str::lower($componentName), ['portfolio-analytics', 'portfolioanalytics'])) {
                continue;
            }

            $calls = is_array($component['calls'] ?? null) ? $component['calls'] : [];

            foreach ($calls as $call) {
                $method = is_array($call) && is_string($call['method'] ?? null)
                    ? $call['method']
                    : null;

                if ($method === null || preg_match('/^[A-Za-z][A-Za-z0-9_]{0,79}$/', $method) !== 1) {
                    continue;
                }

                ($this->trackPortfolioEvent)('user_action', null, [
                    'route_name' => $request->route()?->getName(),
                    'http_method' => $request->method(),
                    'status_code' => $response->getStatusCode(),
                    'action_name' => substr($componentName, 0, 55).'::'.substr($method, 0, 23),
                ]);
            }

            if ($calls === [] && ! empty($component['updates'])) {
                ($this->trackPortfolioEvent)('user_action', null, [
                    'route_name' => $request->route()?->getName(),
                    'http_method' => $request->method(),
                    'status_code' => $response->getStatusCode(),
                    'action_name' => substr($componentName, 0, 64).'::state_update',
                ]);
            }
        }
    }

    private function notifyOwnerOfVisit(Request $request): void
    {
        if (! $request->hasSession() || $request->session()->get('portfolio_visit_notified', false)) {
            return;
        }

        $settings = app(SettingApp::class);

        if (! $settings->notify_site_visits || blank($settings->email)) {
            return;
        }

        $request->session()->put('portfolio_visit_notified', true);

        try {
            Mail::to($settings->email)->queue(new PortfolioVisitAlert(
                $request->url(),
                now()->translatedFormat('d F Y à H:i'),
            ));
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function routeSubject(?Route $route): Post|Project|Service|Formation|null
    {
        if (! $route) {
            return null;
        }

        foreach (['post', 'project', 'service', 'formation'] as $parameter) {
            $subject = $route->parameter($parameter);

            if ($subject instanceof Post || $subject instanceof Project || $subject instanceof Service || $subject instanceof Formation) {
                return $subject;
            }
        }

        return null;
    }
}
