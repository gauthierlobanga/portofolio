<?php

namespace App\View\Components;

use App\Models\Announcement;
use App\Models\AnnouncementRegistration;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

final class AnnouncementBanner extends Component
{
    public ?Announcement $announcement;

    public ?AnnouncementRegistration $registration = null;

    public function __construct()
    {
        $user = auth()->user();
        $audiences = ['all'];

        if ($user?->canAccessTrainerDashboard()) {
            $audiences[] = 'vendors';
        } elseif ($user?->hasActiveFormationRegistration()) {
            $audiences[] = 'buyers';
        }

        $this->announcement = Announcement::query()
            ->where('is_active', true)
            ->where(function ($query): void {
                $query->whereNull('starts_at')
                    ->orWhere('starts_at', '<=', now());
            })
            ->where(function ($query): void {
                $query->where(function ($query): void {
                    $query->whereNull('event_starts_at')
                        ->where(function ($query): void {
                            $query->whereNull('ends_at')
                                ->orWhere('ends_at', '>=', now());
                        });
                })->orWhere(function ($query): void {
                    $query->whereNotNull('event_starts_at')
                        ->where(function ($query): void {
                            $query->where(function ($query): void {
                                $query->where('event_starts_at', '>', now())
                                    ->where(function ($query): void {
                                        $query->whereNull('ends_at')
                                            ->orWhere('ends_at', '>=', now());
                                    });
                            })->orWhere(function ($query): void {
                                $query->where('event_starts_at', '<=', now())
                                    ->where(function ($query): void {
                                        $query->where(function ($query): void {
                                            $query->whereNotNull('event_ends_at')
                                                ->where('event_ends_at', '>=', now());
                                        })->orWhere(function ($query): void {
                                            $query->whereNull('event_ends_at')
                                                ->where(function ($query): void {
                                                    $query->whereNull('ends_at')
                                                        ->orWhere('ends_at', '>=', now());
                                                });
                                        });
                                    });
                            });
                        });
                });
            })
            ->whereNotNull('event_type')
            ->whereIn('target_audience', $audiences)
            ->with('formation')
            ->orderByRaw('COALESCE(event_starts_at, starts_at) ASC')
            ->first();

        if ($this->announcement?->isCompetition()
            && $user !== null
            && request()->routeIs('dashboard')
            && ! $user->canAccessTrainerDashboard()
            && ! $user->canAccessLearnerDashboard()) {
            $dashboardCompetitionId = Announcement::query()->visibleCompetition()->value('id');

            if ($dashboardCompetitionId !== null && (string) $dashboardCompetitionId === (string) $this->announcement->getKey()) {
                $this->announcement = null;
            }
        }

        if ($this->announcement?->requires_paid_registration && $user !== null) {
            $this->registration = $this->announcement->registrationFor($user);
        }
    }

    public function render(): View
    {
        return view('components.announcement-banner');
    }
}
