<?php

namespace App\Console\Commands;

use App\Models\FormationRegistration;
use App\Models\ModuleProject;
use App\Models\UserProjectSubmission;
use App\Notifications\ProjectDeadlineReminder;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

final class SendProjectDeadlineReminders extends Command
{
    protected $signature = 'app:send-project-deadline-reminders';

    protected $description = 'Envoie un rappel trois jours avant les échéances de projets';

    public function handle(): int
    {
        $today = now();

        FormationRegistration::query()
            ->with(['user', 'formation.modules'])
            ->withActiveAccess()
            ->whereHas('formation', fn ($query) => $query
                ->where('is_active', true)
                ->whereNotNull('published_at')
                ->where('published_at', '<=', $today))
            ->lazyById(100)
            ->each(function (FormationRegistration $registration) use ($today): void {
                $user = $registration->user;

                if (! $user || ! $user->is_active || ! $registration->created_at) {
                    return;
                }

                foreach ($registration->formation->modules as $module) {
                    if (! $module->is_active) {
                        continue;
                    }

                    foreach ($module->projects as $project) {
                        $this->notifyAboutProject($registration, $project, $today);
                    }
                }
            });

        return self::SUCCESS;
    }

    private function notifyAboutProject(FormationRegistration $registration, ModuleProject $project, Carbon $today): void
    {
        if (! $project->deadline_days || ! $registration->created_at) {
            return;
        }

        $deadlineAt = $registration->created_at->copy()->addDays($project->deadline_days);

        if (! $deadlineAt->copy()->subDays(3)->isSameDay($today)) {
            return;
        }

        $user = $registration->user;

        if (! $user) {
            return;
        }

        $hasSubmitted = UserProjectSubmission::query()
            ->where('user_id', $user->getKey())
            ->where('module_project_id', $project->getKey())
            ->whereIn('status', [UserProjectSubmission::STATUS_SUBMITTED, UserProjectSubmission::STATUS_GRADED])
            ->exists();

        if ($hasSubmitted) {
            return;
        }

        $alreadySent = $user->notifications()
            ->where('type', ProjectDeadlineReminder::class)
            ->where('data->project_id', (string) $project->getKey())
            ->where('data->registration_id', (string) $registration->getKey())
            ->exists();

        if (! $alreadySent) {
            $user->notify(new ProjectDeadlineReminder($project, $deadlineAt, (string) $registration->getKey()));
        }
    }
}
